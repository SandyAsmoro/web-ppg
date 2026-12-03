<?php

namespace App\Services\ERaport;

use App\Models\RaportTemplateItem;
use Illuminate\Support\Collection;

/**
 * Aturan validasi nilai dan kelengkapan raport — satu sumber kebenaran
 * untuk UI (canComplete), penyimpanan, dan penyelesaian.
 */
class RaportValidationService
{
    /** Field header yang wajib terisi sebelum raport boleh diselesaikan. */
    public const REQUIRED_HEADER = [
        'nama_guru_kelas'     => 'Nama Guru Kelas',
        'nama_kepala_tpa'     => 'Nama Kepala TPA',
        'nama_orang_tua_wali' => 'Nama Orang Tua / Wali',
        'tempat_tanda_tangan' => 'Tempat tanda tangan',
        'tanggal_tanda_tangan' => 'Tanggal tanda tangan',
    ];

    /** Pesan error untuk satu nilai, atau null jika valid/kosong. */
    public function valueError(RaportTemplateItem $item, mixed $nilai): ?string
    {
        if ($nilai === null || $nilai === '') {
            return null;
        }

        if ($item->tipe_nilai === 'angka') {
            if (! is_numeric($nilai) || $nilai < 70 || $nilai > 100) {
                return "Nilai harus angka 70-100 untuk materi: {$item->nama_materi}";
            }
        } elseif ($item->tipe_nilai === 'huruf') {
            if (! in_array($nilai, ['A', 'B', 'C', 'D'], true)) {
                return "Nilai harus A/B/C/D untuk materi: {$item->nama_materi}";
            }
        }

        return null;
    }

    /**
     * Validasi nilai yang sudah diisi (nilai kosong diabaikan).
     *
     * @param  Collection<int, RaportTemplateItem>  $items
     * @return string[]
     */
    public function valueErrors(Collection $items, array $values): array
    {
        $errors = [];

        foreach ($items as $item) {
            $error = $this->valueError($item, $values[$item->id] ?? null);
            if ($error !== null) {
                $errors[] = $error;
            }
        }

        return $errors;
    }

    /**
     * Semua alasan raport belum boleh diselesaikan. Array kosong = boleh.
     * Catatan guru tidak wajib.
     *
     * @param  Collection<int, RaportTemplateItem>  $items
     * @return string[]
     */
    public function completionErrors(Collection $items, array $values, array $header): array
    {
        $errors = [];

        foreach ($items as $item) {
            $nilai = $values[$item->id] ?? null;

            if ($nilai === null || $nilai === '') {
                $errors[] = "Nilai belum diisi untuk materi: {$item->nama_materi}";
                continue;
            }

            $error = $this->valueError($item, $nilai);
            if ($error !== null) {
                $errors[] = $error;
            }
        }

        foreach (self::REQUIRED_HEADER as $field => $label) {
            if (trim((string) ($header[$field] ?? '')) === '') {
                $errors[] = "{$label} wajib diisi.";
            }
        }

        return $errors;
    }
}
