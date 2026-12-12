<?php

namespace App\Exceptions\ERaport;

/**
 * Pelanggaran aturan kalender akademik (tahun ajaran / periode / pemetaan semester).
 * Pesannya aman ditampilkan kepada pengguna.
 */
class AcademicCalendarException extends RaportException
{
    public static function because(string $message): self
    {
        return new self($message);
    }

    public static function noActivePeriod(): self
    {
        return new self(
            'Belum ada periode akademik aktif, sehingga raport baru belum dapat dibuat. '
            .'Hubungi admin kurikulum untuk mengaktifkan tahun ajaran dan periode akademik.'
        );
    }

    public static function invalidMaterialSemester(int $semester): self
    {
        return new self("Semester materi {$semester} tidak valid. Nilai yang didukung adalah 1 sampai 6.");
    }

    public static function invalidAcademicSemester(int $semester): self
    {
        return new self("Periode akademik {$semester} tidak valid. Hanya Semester 1 dan Semester 2.");
    }

    public static function entryNotEditable(): self
    {
        return new self(
            'Raport ini berasal dari tahun ajaran yang sudah tidak aktif. '
            .'Data hanya dapat dilihat dan tidak dapat diubah.'
        );
    }

    public static function entryLegacy(): self
    {
        return new self(
            'Raport ini adalah data historis tanpa periode akademik, sehingga tidak dapat diubah. '
            .'Data hanya dapat dilihat.'
        );
    }

    public static function concurrentChange(): self
    {
        return new self('Perubahan bersamaan terdeteksi: status aktif sudah diubah oleh pengguna lain. Muat ulang halaman lalu coba lagi.');
    }
}
