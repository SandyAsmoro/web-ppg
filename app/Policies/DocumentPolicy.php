<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\User;

class DocumentPolicy
{
    /**
     * LOGIC UTAMA: Super Admin Bypass
     * Method ini dijalankan sebelum method lain. Jika return true,
     * maka user dianggap boleh melakukan apapun tanpa cek lanjutan.
     */
    public function before(User $user, $ability)
    {
        if ($user->hasRole('super-admin')) {
            return true;
        }
    }

    /**
     * Determine whether the user can view the list of models.
     * Digunakan untuk mengecek akses ke halaman Index/Menu Arsip.
     */
    public function viewAny(User $user): bool
    {
        // Semua role ini boleh membuka menu Arsip
        // (Filter data spesifik nanti dilakukan di Query Controller/Livewire)
        return $user->hasAnyRole(['pembina', 'admin-bidang', 'anggota-bidang']);
    }

    /**
     * Determine whether the user can view the model.
     * Digunakan saat klik tombol "Detail" atau "Download".
     */
    public function view(User $user, Document $document): bool
    {
        // 1. Pembina boleh melihat SEMUA arsip dari bidang manapun
        if ($user->hasRole('pembina')) {
            return true;
        }

        // 2. Admin Bidang & Anggota Bidang (Scope Access)
        // Mereka boleh lihat HANYA JIKA kategori dokumen sama dengan bidang mereka
        if ($user->hasAnyRole(['admin-bidang', 'anggota-bidang'])) {
            return $user->scope_bidang === $document->category;
        }

        return false;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        // Hanya Admin Bidang yang boleh upload.
        // Anggota Bidang & Pembina TIDAK BOLEH upload.
        return $user->hasRole('admin-bidang');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Document $document): bool
    {
        // Hanya Admin Bidang yang boleh edit,
        // DAN dokumen tersebut harus milik bidangnya sendiri.
        if ($user->hasRole('admin-bidang')) {
            return $user->scope_bidang === $document->category;
        }

        return false;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Document $document): bool
    {
        // Logic sama dengan Update
        if ($user->hasRole('admin-bidang')) {
            return $user->scope_bidang === $document->category;
        }

        return false;
    }
}
