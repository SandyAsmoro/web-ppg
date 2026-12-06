<?php

namespace App\Exceptions\ERaport;

/**
 * Perubahan template ditolak karena akan merusak atau menghilangkan data
 * raport historis (atau melanggar aturan status template).
 */
class TemplateProtectedException extends RaportException
{
    public static function templateUsed(): self
    {
        return new self(
            'Template ini sudah digunakan oleh raport sehingga tidak dapat diubah atau dihapus. '
            .'Gunakan "Duplikat" untuk membuat versi baru.'
        );
    }

    public static function itemHasValues(): self
    {
        return new self('Item materi ini sudah memiliki nilai raport sehingga tidak dapat dihapus.');
    }

    public static function sectionInUse(): self
    {
        return new self('Bagian ini memuat item yang sudah memiliki nilai raport sehingga tidak dapat dihapus.');
    }

    public static function activeCannotBeDeleted(): self
    {
        return new self('Template aktif tidak dapat dihapus. Nonaktifkan terlebih dahulu.');
    }
}
