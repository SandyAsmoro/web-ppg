<?php

namespace App\Exceptions\ERaport;

/**
 * Raport belum memenuhi syarat untuk diselesaikan.
 */
class RaportIncompleteException extends RaportException
{
    /** @param string[] $errors */
    public function __construct(public readonly array $errors)
    {
        parent::__construct($errors[0] ?? 'Raport belum lengkap.');
    }
}
