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

    /**
     * Membuka kembali raport yang sudah selesai (koreksi).
     * Sengaja terpisah dari view/fill: hak melihat atau mengelola template
     * (mis. Admin Bidang Kurikulum) tidak otomatis memberi hak koreksi.
     */
    public function reopen(User $user, RaportEntry $entry): bool
    {
        return $this->access->pjpCoversLocation($user, $entry->location);
    }

    /** Melihat riwayat audit raport: sama dengan cakupan melihat raport. */
    public function viewHistory(User $user, RaportEntry $entry): bool
    {
        return $this->view($user, $entry);
    }
}
