<?php

namespace App\Services\ERaport;

use App\Exceptions\ERaport\TemplateProtectedException;
use App\Models\RaportTemplate;
use App\Models\RaportTemplateItem;
use App\Models\RaportTemplateSection;
use Illuminate\Support\Facades\DB;

/**
 * Seluruh perubahan struktur template melewati service ini sehingga aturan
 * perlindungan data historis berlaku di backend (bukan hanya di UI).
 *
 * Aturan inti: template yang sudah punya entry raport (status apa pun) adalah
 * "digunakan" dan strukturnya dibekukan. Perubahan dilakukan lewat duplikasi.
 */
class RaportTemplateService
{
    /** Template dianggap digunakan jika sudah punya satu entry raport pun. */
    public function isUsed(RaportTemplate $template): bool
    {
        return $template->entries()->exists();
    }

    /** @throws TemplateProtectedException */
    public function updateTemplate(RaportTemplate $template, array $attributes, ?int $userId = null): RaportTemplate
    {
        return DB::transaction(function () use ($template, $attributes, $userId) {
            $locked = $this->lockUnused($template);

            $locked->update(array_merge(
                array_intersect_key($attributes, array_flip(['jenjang', 'semester', 'tahun_ajaran', 'deskripsi'])),
                ['updated_by' => $userId],
            ));

            return $locked;
        });
    }

    /** @throws TemplateProtectedException */
    public function deleteTemplate(RaportTemplate $template): void
    {
        DB::transaction(function () use ($template) {
            $locked = $this->lockUnused($template);

            if ($locked->status === 'aktif') {
                throw TemplateProtectedException::activeCannotBeDeleted();
            }

            $locked->delete();
        });
    }

    /** @throws TemplateProtectedException */
    public function createItem(RaportTemplateSection $section, string $namaMateri, string $tipeNilai): RaportTemplateItem
    {
        return DB::transaction(function () use ($section, $namaMateri, $tipeNilai) {
            $this->lockUnusedByTemplateId($section->template_id);

            $maxSort = RaportTemplateItem::where('section_id', $section->id)->max('sort_order') ?? 0;

            return RaportTemplateItem::create([
                'section_id' => $section->id,
                'nama_materi' => $namaMateri,
                'tipe_nilai' => $tipeNilai,
                'sort_order' => $maxSort + 1,
            ]);
        });
    }

    /** @throws TemplateProtectedException */
    public function updateItem(RaportTemplateItem $item, array $attributes): RaportTemplateItem
    {
        return DB::transaction(function () use ($item, $attributes) {
            $this->lockUnusedByTemplateId($item->section->template_id);

            $item->update(array_intersect_key($attributes, array_flip(['nama_materi', 'tipe_nilai'])));

            return $item;
        });
    }

    /** @throws TemplateProtectedException */
    public function deleteItem(RaportTemplateItem $item): void
    {
        DB::transaction(function () use ($item) {
            $templateId = $item->section->template_id;

            // Pesan paling spesifik lebih dulu: item yang sudah bernilai.
            if ($item->entryValues()->exists()) {
                throw TemplateProtectedException::itemHasValues();
            }

            $this->lockUnusedByTemplateId($templateId);

            $item->delete();
        });
    }

    /** @throws TemplateProtectedException */
    public function moveItem(RaportTemplateItem $item, string $direction): void
    {
        DB::transaction(function () use ($item, $direction) {
            $this->lockUnusedByTemplateId($item->section->template_id);

            $query = RaportTemplateItem::where('section_id', $item->section_id);

            $neighbour = $direction === 'up'
                ? $query->where('sort_order', '<', $item->sort_order)->orderByDesc('sort_order')->first()
                : $query->where('sort_order', '>', $item->sort_order)->orderBy('sort_order')->first();

            if (! $neighbour) {
                return;
            }

            $current = $item->sort_order;
            $item->update(['sort_order' => $neighbour->sort_order]);
            $neighbour->update(['sort_order' => $current]);
        });
    }

    /** @throws TemplateProtectedException */
    public function deleteSection(RaportTemplateSection $section): void
    {
        DB::transaction(function () use ($section) {
            $hasValues = RaportTemplateItem::where('section_id', $section->id)
                ->whereHas('entryValues')
                ->exists();

            if ($hasValues) {
                throw TemplateProtectedException::sectionInUse();
            }

            $this->lockUnusedByTemplateId($section->template_id);

            $section->delete();
        });
    }

    /**
     * Buat versi baru (draft) dari template — termasuk yang sudah digunakan.
     * Hanya struktur (section + item) yang disalin; entry, nilai, dan status
     * template sumber tidak disentuh. Penugasan lokasi ikut disalin agar versi
     * baru berlaku untuk cakupan yang sama.
     *
     * @param  array  $overrides  jenjang | semester | tahun_ajaran | deskripsi
     */
    public function duplicate(RaportTemplate $source, ?int $userId, array $overrides = []): RaportTemplate
    {
        return DB::transaction(function () use ($source, $userId, $overrides) {
            $source = RaportTemplate::with('sections.items')->findOrFail($source->id);

            $copy = RaportTemplate::create(array_merge(
                $source->only(['jenjang', 'semester', 'tahun_ajaran', 'deskripsi']),
                array_intersect_key($overrides, array_flip(['jenjang', 'semester', 'tahun_ajaran', 'deskripsi'])),
                ['status' => 'draft', 'created_by' => $userId ?? $source->created_by, 'updated_by' => $userId],
            ));

            foreach ($source->sections as $section) {
                $newSection = RaportTemplateSection::create([
                    'template_id' => $copy->id,
                    'section' => $section->section,
                    'sort_order' => $section->sort_order,
                ]);

                foreach ($section->items as $item) {
                    RaportTemplateItem::create([
                        'section_id' => $newSection->id,
                        'nama_materi' => $item->nama_materi,
                        'tipe_nilai' => $item->tipe_nilai,
                        'sort_order' => $item->sort_order,
                    ]);
                }
            }

            $copy->assignedLocations()->sync($source->assignedLocations()->pluck('locations.id')->all());

            return $copy;
        });
    }

    // ─── internal ───────────────────────────────────────────────────────

    private function lockUnused(RaportTemplate $template): RaportTemplate
    {
        return $this->lockUnusedByTemplateId($template->id);
    }

    /**
     * Kunci baris template lalu pastikan belum digunakan, di dalam transaksi
     * pemanggil, supaya tidak berpacu dengan pembuatan entry.
     */
    private function lockUnusedByTemplateId(int $templateId): RaportTemplate
    {
        $template = RaportTemplate::whereKey($templateId)->lockForUpdate()->firstOrFail();

        if ($this->isUsed($template)) {
            throw TemplateProtectedException::templateUsed();
        }

        return $template;
    }
}
