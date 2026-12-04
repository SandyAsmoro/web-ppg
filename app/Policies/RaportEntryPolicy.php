<?php

namespace App\Policies;

use App\Models\RaportEntry;
use App\Models\User;
use App\Services\ERaport\RaportAccess;

/**
 * Otorisasi terpusat untuk entry raport: halaman detail, preview, unduh PDF,
 * dan form pengisian memakai aturan yang sama.
 */
class RaportEntryPolicy
{
    public function __construct(private RaportAccess $access)
    {
    }

    public function before(User $user, string $ability): ?bool
    {
        return $user->hasRole('super-admin') ? true : null;
    }

    /** Detail, preview, dan PDF. */
    public function view(User $user, RaportEntry $entry): bool
    {
        return $this->access->isRaportAdmin($user)
            || $this->access->pjpCoversLocation($user, $entry->location);
    }

    /** Mengisi / menyelesaikan / membuka kembali entry. */
    public function fill(User $user, RaportEntry $entry): bool
    {
        return $this->access->pjpCoversLocation($user, $entry->location);
    }
}
