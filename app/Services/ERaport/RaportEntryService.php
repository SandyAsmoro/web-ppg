<?php

namespace App\Services\ERaport;

use App\Exceptions\ERaport\RaportException;
use App\Models\RaportEntry;
use App\Models\RaportEntryValue;
use App\Models\RaportTemplate;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RaportEntryService
{
    public function __construct(private RaportValidationService $validator)
    {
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
        $attributes = [
            'nama_guru_kelas'     => $this->nullIfBlank($header['nama_guru_kelas'] ?? null),
            'nama_kepala_tpa'     => $this->nullIfBlank($header['nama_kepala_tpa'] ?? null),
            'nama_orang_tua_wali' => $this->nullIfBlank($header['nama_orang_tua_wali'] ?? null),
            'tempat_tanda_tangan' => $this->nullIfBlank($header['tempat_tanda_tangan'] ?? null),
            'tanggal_tanda_tangan' => $this->nullIfBlank($header['tanggal_tanda_tangan'] ?? null),
            'catatan_guru'        => $header['catatan_guru'] ?? null,
        ];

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
