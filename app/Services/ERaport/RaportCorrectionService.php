<?php

namespace App\Services\ERaport;

use App\Exceptions\ERaport\RaportCorrectionException;
use App\Models\RaportAuditLog;
use App\Models\RaportEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Satu-satunya jalur sah untuk membuka kembali raport yang sudah selesai.
 */
class RaportCorrectionService
{
    public function __construct(
        private RaportAuditService $audit,
        private AcademicCalendarService $calendar,
    ) {
    }

    /**
     * Buka kembali raport (selesai → sedang-diisi) beserta audit log, atomik.
     *
     * Urutan pemeriksaan di dalam transaksi, atas baris yang sudah dikunci:
     * otorisasi → alasan → status. Model yang dikirim pemanggil hanya dipakai
     * untuk mencari baris; status selalu dibaca ulang dari database.
     *
     * @throws \Illuminate\Auth\Access\AuthorizationException jika tidak berwenang
     * @throws RaportCorrectionException alasan tidak valid / raport tidak berstatus selesai
     */
    public function reopen(User $user, RaportEntry $entry, string $reason): RaportAuditLog
    {
        return DB::transaction(function () use ($user, $entry, $reason) {
            $locked = RaportEntry::whereKey($entry->getKey())->lockForUpdate()->firstOrFail();

            Gate::forUser($user)->authorize('reopen', $locked);

            // Tahun ajaran nonaktif (atau data legacy tanpa periode) tidak
            // dapat dibuka kembali untuk koreksi, apa pun alasannya.
            $this->calendar->assertEntryEditable($locked);

            $reason = $this->normalizeReason($reason);

            if ($locked->status !== 'selesai') {
                throw RaportCorrectionException::notCompleted($locked->status);
            }

            $locked->update(['status' => 'sedang-diisi']);

            return $this->audit->record(
                $locked,
                RaportAuditLog::ACTION_REOPENED,
                $user->id,
                'selesai',
                'sedang-diisi',
                $reason,
            );
        });
    }

    /** Pangkas spasi (termasuk spasi unicode/kontrol) lalu validasi. */
    private function normalizeReason(string $reason): string
    {
        $reason = preg_replace('/^[\s\p{Z}\p{C}]+|[\s\p{Z}\p{C}]+$/u', '', $reason) ?? '';

        if ($reason === '') {
            throw RaportCorrectionException::reasonRequired();
        }

        if (mb_strlen($reason) > RaportCorrectionException::REASON_MAX_LENGTH) {
            throw RaportCorrectionException::reasonTooLong();
        }

        return $reason;
    }
}
