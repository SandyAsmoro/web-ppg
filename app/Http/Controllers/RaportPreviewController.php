<?php

namespace App\Http\Controllers;

use App\Models\RaportEntry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Spatie\Browsershot\Browsershot;

class RaportPreviewController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | PREVIEW — tampilan layar (tetap seperti sebelumnya)
    |--------------------------------------------------------------------------
    | Route: GET preview/{entryId}
    */
    public function show(int $entryId)
    {
        $entry = RaportEntry::with([
            'generus',
            'template.sections.items',
            'values',
        ])->findOrFail($entryId);

        $this->authorizeAccess($entry);

        $sections = $entry->template->sections()->with('items')->orderBy('sort_order')->get();

        return view('pjp-wilayah.e-raport.preview', [
            'entry'    => $entry,
            'generus'  => $entry->generus,
            'template' => $entry->template,
            'sections' => $sections,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | DOWNLOAD PDF — generate via Browsershot (Puppeteer)
    |--------------------------------------------------------------------------
    | Route: GET preview/{entryId}/pdf
    |
    | Strategi kop/footer repeat:
    |   Menggunakan <thead> / <tfoot> dalam tabel pembungkus halaman.
    |   Chromium menghormati display:table-header-group &
    |   display:table-footer-group sehingga kop & footer otomatis muncul
    |   di setiap halaman — tanpa CSS Paged Media (yang tidak didukung
    |   Chromium/Puppeteer).
    |
    |   Logo dikirim sebagai path absolut ke blade; konversi ke base64
    |   dilakukan di dalam blade agar Puppeteer tidak perlu akses file://
    |   langsung (menghindari masalah sandbox di Windows/Linux).
    */
    public function downloadPdf(int $entryId)
    {
        $entry = RaportEntry::with([
            'generus',
            'template.sections.items',
            'values',
        ])->findOrFail($entryId);

        $this->authorizeAccess($entry);

        $sections = $entry->template->sections()->with('items')->orderBy('sort_order')->get();

        // Render HTML dari view khusus PDF
        $html = view('pjp-wilayah.e-raport.raport-pdf', [
            'entry'    => $entry,
            'generus'  => $entry->generus,
            'template' => $entry->template,
            'sections' => $sections,
            // Path absolut — blade akan encode ke base64 sebelum masuk img src
            'logoPath' => public_path('images/logo.svg'),
        ])->render();

        // Nama file PDF
        $filename = sprintf(
            'Raport_%s_%s_Sem%s.pdf',
            str_replace(' ', '_', $entry->generus->name),
            str_replace('/', '-', $entry->template->tahun_ajaran),
            $entry->template->semester,
        );

        // ── Browsershot ──────────────────────────────────────────────────────
        //
        // PENTING — tidak memakai ->margins() di sini karena margin halaman
        // sudah diatur via padding sel tabel pembungkus di dalam blade.
        // Menggabungkan ->margins() dengan padding tabel akan menyebabkan
        // margin ganda (konten tergeser & terpotong).
        //
        // @page { margin: 0 } ditetapkan di CSS blade agar Chromium tidak
        // menambahkan margin browser default.
        // ────────────────────────────────────────────────────────────────────
        $browsershot = Browsershot::html($html)
            ->format('A4')
            ->showBackground()       // render background-color & background-image
            ->waitUntilNetworkIdle() // tunggu semua resource (font, dsb) selesai
            ->timeout(60);

        // Path node/npm dari .env (wajib di Windows, opsional di Linux)
        if ($nodeBinary = env('NODE_BINARY')) {
            $browsershot->setNodeBinary($nodeBinary);
        }
        if ($npmBinary = env('NPM_BINARY')) {
            $browsershot->setNpmBinary($npmBinary);
        }

        // Chromium args
        $browsershot->addChromiumArguments([
            '--no-sandbox',
            '--disable-setuid-sandbox',
            '--disable-dev-shm-usage',
            '--run-all-compositor-stages-before-draw', // pastikan render selesai
        ]);

        $pdfContent = $browsershot->pdf();

        return response($pdfContent, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Helper — cek akses berdasarkan role
    |--------------------------------------------------------------------------
    */
    private function authorizeAccess(RaportEntry $entry): void
    {
        $user = Auth::user();

        // PJP hanya bisa akses raport miliknya sendiri
        if ($user->hasRole('pjp-wilayah') && $entry->pjp_id !== $user->id) {
            abort(403, 'Anda tidak memiliki akses ke raport ini.');
        }

        // super-admin dan admin-bidang boleh akses semua
    }
}
