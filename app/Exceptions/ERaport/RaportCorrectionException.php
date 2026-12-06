<?php

namespace App\Exceptions\ERaport;

/**
 * Pembukaan kembali (koreksi) raport ditolak karena alasan atau status tidak valid.
 */
class RaportCorrectionException extends RaportException
{
    public const REASON_MAX_LENGTH = 1000;

    public static function reasonRequired(): self
    {
        return new self('Alasan koreksi wajib diisi.');
    }

    public static function reasonTooLong(): self
    {
        return new self('Alasan koreksi maksimal '.self::REASON_MAX_LENGTH.' karakter.');
    }

    public static function notCompleted(?string $status = null): self
    {
        return new self(
            'Raport tidak dapat dibuka kembali karena tidak berstatus selesai'
            .($status ? " (status saat ini: {$status})" : '')
            .'. Mungkin sudah dibuka oleh pengguna lain.'
        );
    }
}
