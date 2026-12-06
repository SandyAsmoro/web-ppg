<?php

namespace App\Exceptions\ERaport;

use RuntimeException;

/**
 * Kegagalan proses bisnis E-Raport yang pesannya aman ditampilkan ke PJP.
 */
class RaportException extends RuntimeException
{
    public static function invalidValues(array $errors): self
    {
        return new self($errors[0] ?? 'Data nilai tidak valid.');
    }

    public static function locked(): self
    {
        return new self('Raport sudah selesai dan terkunci. Buka kembali raport untuk melakukan koreksi.');
    }

    public static function unknownItem(): self
    {
        return new self('Materi penilaian tidak ditemukan pada template raport ini.');
    }

    public static function templateMismatch(): self
    {
        return new self('Template raport tidak sesuai dengan data raport yang dibuka.');
    }
}
