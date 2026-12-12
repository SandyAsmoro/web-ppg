<?php

namespace App\Services\ERaport;

use App\Exceptions\ERaport\RaportIncompleteException;
use App\Models\RaportAuditLog;
use App\Models\RaportEntry;
use App\Models\RaportTemplate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RaportCompletionService
{
    public function __construct(
        private RaportEntryService $entries,
        private RaportValidationService $validator,
        private RaportAuditService $audit,
        private AcademicCalendarService $calendar,
    ) {
    }

    /**
     * Simpan nilai dan ubah status menjadi 'selesai' dalam satu transaksi.
     * Jika validasi atau penyimpanan gagal, tidak ada perubahan yang tersimpan.
     *
     * @return bool true jika raport baru saja diselesaikan; false jika sudah
     *              selesai sebelumnya (request berulang tidak mengubah apa pun).
     *
     * @throws RaportIncompleteException jika masih ada data wajib yang belum valid.
     */
    public function complete(
        RaportEntry $entry,
        RaportTemplate $template,
        array $header,
        array $values,
        array $capaian,
        ?int $userId = null,
    ): bool {
        $this->entries->assertTemplateMatches($entry, $template);

        $items = $template->getAllItems();

        return DB::transaction(function () use ($entry, $items, $header, $values, $capaian, $userId) {
            $locked = RaportEntry::whereKey($entry->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status === 'selesai') {
                return false;
            }

            // Baru ditegakkan DI SINI (bukan sebelum shortcut di atas): retry
            // idempoten atas raport yang sudah selesai tetap diam-diam no-op
            // meski tahun ajarannya kini sudah nonaktif. Tegak lurus hanya
            // saat benar-benar akan mengubah data.
            $this->calendar->assertEntryEditable($locked);

            $errors = $this->validator->completionErrors($items, $values, $header);
            if ($errors !== []) {
                throw new RaportIncompleteException($errors);
            }

            $previousStatus = $locked->status;

            // Apakah penyelesaian ini menutup koreksi? (pembukaan terakhir belum diikuti penyelesaian)
            $lastLog = RaportAuditLog::where('raport_entry_id', $locked->id)->latest('id')->first();
            $afterCorrection = $lastLog?->action === RaportAuditLog::ACTION_REOPENED;

            $this->entries->persist($locked, $items, $header, $values, $capaian, 'selesai');

            $this->audit->record(
                $locked,
                RaportAuditLog::ACTION_COMPLETED,
                $userId,
                $previousStatus,
                'selesai',
                null,
                [
                    'after_correction' => $afterCorrection,
                    'reopen_log_id' => $afterCorrection ? $lastLog->id : null,
                ],
            );

            Log::info('e-raport.completed', [
                'entry_id'   => $locked->id,
                'generus_id' => $locked->generus_id,
                'user_id'    => $userId,
            ]);

            return true;
        });
    }
}
