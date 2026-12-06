<?php

namespace App\Services\ERaport;

use App\Models\RaportAuditLog;
use App\Models\RaportEntry;
use App\Models\User;

/**
 * Satu-satunya penulis jejak audit E-Raport. HARUS dipanggil di dalam
 * DB::transaction yang sama dengan perubahan yang diauditnya, sehingga
 * perubahan dan catatannya berhasil atau gagal bersama.
 */
class RaportAuditService
{
    /**
     * @param  array  $extra  metadata tambahan (jangan memuat nilai raport atau data pribadi)
     */
    public function record(
        RaportEntry $entry,
        string $action,
        ?int $userId,
        ?string $oldStatus,
        ?string $newStatus,
        ?string $reason = null,
        array $extra = [],
    ): RaportAuditLog {
        $log = RaportAuditLog::create([
            'raport_entry_id' => $entry->id,
            'user_id' => $userId,
            'action' => $action,
            'reason' => $reason,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            // Snapshot minimal agar riwayat tetap dapat dilacak setelah entry/pengguna dihapus.
            'metadata' => array_merge([
                'generus_id' => $entry->generus_id,
                'template_id' => $entry->template_id,
                'location_id' => $entry->location_id,
                'actor_name' => $userId ? User::whereKey($userId)->value('name') : null,
            ], $extra),
        ]);

        // created_at diisi oleh database (CURRENT_TIMESTAMP); muat ulang agar tersedia.
        return $log->refresh();
    }
}
