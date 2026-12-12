<?php

namespace App\Services\ERaport;

use App\Exceptions\ERaport\RaportException;
use App\Models\RaportEntry;
use App\Models\Generus;
use App\Models\User;
use App\Models\RaportEntryValue;
use App\Models\RaportTemplate;
use App\Models\RaportTemplateItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RaportEntryService
{
    public function __construct(
        private RaportValidationService $validator,
        private AcademicCalendarService $calendar,
    ) {
    }

    /**
     * Ambil atau buat entry raport untuk generus pada template ini.
     * Entry BARU wajib terikat ke periode akademik aktif yang sesuai dengan
     * template (tahun ajaran dan ganjil-genap). Entry yang sudah ada dikembalikan
     * apa adanya, tidak dipindahkan ke periode lain.
     *
     * @throws \App\Exceptions\ERaport\AcademicCalendarException
     */
    public function findOrCreateEntry(Generus $generus, RaportTemplate $template, User $pjp): RaportEntry
    {
        $existing = RaportEntry::where('template_id', $template->id)->where('generus_id', $generus->id)->first();
        if ($existing) {
            return $existing;
        }

        $period = $this->calendar->requireActivePeriod();
        $this->calendar->assertTemplateMatchesPeriod($template, $period);

        return RaportEntry::firstOrCreate(
            ['template_id' => $template->id, 'generus_id' => $generus->id],
            [
                'academic_period_id' => $period->id,
                'location_id' => $generus->location_id,
                'pjp_id' => $pjp->id,
                'status' => 'sedang-diisi',
            ],
        );
    }

    /**
     * Simpan draf (header + semua nilai) secara atomik.
     *
     * @throws RaportException jika nilai tidak valid, raport terkunci, atau template tidak cocok.
     */
    public function saveDraft(
        RaportEntry $entry,
        RaportTemplate $template,
        array $header,
        array $values,
        array $capaian,
    ): RaportEntry {
        $this->assertTemplateMatches($entry, $template);

        $items = $template->getAllItems();

        $errors = $this->validator->valueErrors($items, $values);
        if ($errors !== []) {
            throw RaportException::invalidValues($errors);
        }

        return DB::transaction(function () use ($entry, $items, $header, $values, $capaian) {
            $locked = RaportEntry::whereKey($entry->getKey())->lockForUpdate()->firstOrFail();

            // Tahun ajaran nonaktif (atau data legacy tanpa periode) mengunci
            // entry terlepas dari status 'selesai'-nya sendiri.
            $this->calendar->assertEntryEditable($locked);

            if ($locked->status === 'selesai') {
                throw RaportException::locked();
            }

            $this->persist($locked, $items, $header, $values, $capaian, 'sedang-diisi');

            return $locked;
        });
    }

    /**
     * Tulis header dan nilai. HARUS dipanggil di dalam DB::transaction
     * dengan entry yang sudah di-lock oleh pemanggil.
     *
     * @param  Collection  $items
     */
    public function persist(
        RaportEntry $lockedEntry,
        Collection $items,
        array $header,
        array $values,
        array $capaian,
        ?string $status = null,
    ): void {
        $attributes = $this->headerAttributes($header);

        if ($status !== null) {
            $attributes['status'] = $status;
        }

        $lockedEntry->update($attributes);

        foreach ($items as $item) {
            $nilai = $values[$item->id] ?? null;
            $cap = $capaian[$item->id] ?? null;

            if ($nilai === null && $cap === null) {
                continue;
            }

            RaportEntryValue::updateOrCreate(
                ['entry_id' => $lockedEntry->id, 'template_item_id' => $item->id],
                [
                    'nilai'          => $this->nullIfBlank($nilai),
                    'capaian_target' => $this->nullIfBlank($cap),
                ],
            );
        }
    }

    /**
     * Autosave satu item: hanya baris nilai untuk item ini yang ditulis.
     * $fields berisi 'nilai' dan/atau 'capaian_target'. Nilai tidak valid
     * DITOLAK (tidak disimpan sebagai draf).
     *
     * @throws RaportException jika item tidak dikenal, nilai tidak valid, atau raport terkunci.
     */
    public function saveItem(RaportEntry $entry, RaportTemplate $template, int $itemId, array $fields): void
    {
        $this->assertTemplateMatches($entry, $template);

        $item = RaportTemplateItem::whereKey($itemId)
            ->whereIn('section_id', $template->sections()->select('id'))
            ->first();

        if (! $item) {
            throw RaportException::unknownItem();
        }

        $attributes = [];

        if (array_key_exists('nilai', $fields)) {
            $nilai = $this->nullIfBlank($fields['nilai']);

            $error = $this->validator->valueError($item, $nilai);
            if ($error !== null) {
                throw RaportException::invalidValues([$error]);
            }

            $attributes['nilai'] = $nilai === null ? null : (string) $nilai;
        }

        if (array_key_exists('capaian_target', $fields)) {
            $attributes['capaian_target'] = $this->nullIfBlank($fields['capaian_target']);
        }

        if ($attributes === []) {
            return;
        }

        DB::transaction(function () use ($entry, $item, $attributes) {
            $locked = RaportEntry::whereKey($entry->getKey())->lockForUpdate()->firstOrFail();

            // Tahun ajaran nonaktif (atau data legacy tanpa periode) mengunci
            // entry terlepas dari status 'selesai'-nya sendiri.
            $this->calendar->assertEntryEditable($locked);

            if ($locked->status === 'selesai') {
                throw RaportException::locked();
            }

            RaportEntryValue::updateOrCreate(
                ['entry_id' => $locked->id, 'template_item_id' => $item->id],
                $attributes,
            );

            if ($locked->status === 'belum-diisi') {
                $locked->update(['status' => 'sedang-diisi']);
            }
        });
    }

    /**
     * Autosave header (tanda tangan, nama guru/kepala TPA/wali, catatan).
     *
     * @throws RaportException jika raport terkunci.
     */
    public function saveHeader(RaportEntry $entry, array $header): void
    {
        DB::transaction(function () use ($entry, $header) {
            $locked = RaportEntry::whereKey($entry->getKey())->lockForUpdate()->firstOrFail();

            // Tahun ajaran nonaktif (atau data legacy tanpa periode) mengunci
            // entry terlepas dari status 'selesai'-nya sendiri.
            $this->calendar->assertEntryEditable($locked);

            if ($locked->status === 'selesai') {
                throw RaportException::locked();
            }

            $attributes = $this->headerAttributes($header);

            if ($locked->status === 'belum-diisi') {
                $attributes['status'] = 'sedang-diisi';
            }

            $locked->update($attributes);
        });
    }

    private function headerAttributes(array $header): array
    {
        return [
            'nama_guru_kelas'      => $this->nullIfBlank($header['nama_guru_kelas'] ?? null),
            'nama_kepala_tpa'      => $this->nullIfBlank($header['nama_kepala_tpa'] ?? null),
            'nama_orang_tua_wali'  => $this->nullIfBlank($header['nama_orang_tua_wali'] ?? null),
            'tempat_tanda_tangan'  => $this->nullIfBlank($header['tempat_tanda_tangan'] ?? null),
            'tanggal_tanda_tangan' => $this->nullIfBlank($header['tanggal_tanda_tangan'] ?? null),
            'catatan_guru'         => $header['catatan_guru'] ?? null,
        ];
    }

    public function assertTemplateMatches(RaportEntry $entry, RaportTemplate $template): void
    {
        if ((int) $entry->template_id !== (int) $template->id) {
            throw RaportException::templateMismatch();
        }
    }

    private function nullIfBlank(mixed $value): mixed
    {
        return ($value === '' || $value === null) ? null : $value;
    }
}
