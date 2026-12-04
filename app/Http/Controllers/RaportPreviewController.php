<?php

namespace App\Http\Controllers;

use App\Models\RaportEntry;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class RaportPreviewController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | PREVIEW — tampilan layar (tetap seperti sebelumnya)
    |--------------------------------------------------------------------------
    | Route: GET preview/{entryId}
    | Nama : *.e-raport.*.preview  (admin, bidang, pjp-wilayah)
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

        $user = Auth::user();
        $pdfRoute = match (true) {
            $user->hasRole('super-admin')  => route('admin.e-raport.entry.preview.pdf', $entryId),
            $user->hasRole('admin-bidang') => route('bidang.e-raport.entry.preview.pdf', $entryId),
            default                        => route('pjp-wilayah.e-raport.preview.pdf', $entryId),
        };

        return view('pjp-wilayah.e-raport.preview', [
            'entry'    => $entry,
            'generus'  => $entry->generus,
            'template' => $entry->template,
            'sections' => $sections,
            'pdfRoute' => $pdfRoute,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | DOWNLOAD PDF — generate via DomPDF (barryvdh/laravel-dompdf)
    |--------------------------------------------------------------------------
    | Route: GET preview/{entryId}/pdf
    | Nama : *.e-raport.*.preview.pdf  (admin, bidang, pjp-wilayah)
    |
    | Catatan DomPDF position:fixed:
    |   - Koordinat dihitung dari content area, bukan tepi kertas.
    |   - Agar elemen naik ke margin: gunakan nilai negatif (top: -48mm).
    |   - isPhpEnabled diperlukan agar <span class="pagenum"> bekerja.
    |   - dpi 150 sudah cukup untuk cetak A4; naikkan ke 192 jika butuh
    |     resolusi lebih tinggi (tapi generate lebih lambat).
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

        $filename = sprintf(
            'Raport_%s_%s_Sem%s.pdf',
            str_replace(' ', '_', $entry->generus->name),
            str_replace('/', '-', $entry->template->tahun_ajaran),
            $entry->template->semester,
        );

        $pdf = Pdf::loadView('pjp-wilayah.e-raport.raport-pdf', [
            'entry'    => $entry,
            'generus'  => $entry->generus,
            'template' => $entry->template,
            'sections' => $sections,
            'logoPath' => public_path('images/logo.svg'),
        ])
        ->setPaper('a4', 'portrait')
        ->setOptions([
            'defaultFont'             => 'serif',
            'isRemoteEnabled'         => false,
            'isHtml5ParserEnabled'    => true,
            'isFontSubsettingEnabled' => true,
            'isPhpEnabled'            => true,   // diperlukan untuk <span class="pagenum">
            'dpi'                     => 150,
        ]);

        return $pdf->download($filename);
    }

    /*
    |--------------------------------------------------------------------------
    | Helper — cek akses lewat RaportEntryPolicy (sama dengan detail & entry)
    |--------------------------------------------------------------------------
    */
    private function authorizeAccess(RaportEntry $entry): void
    {
        abort_unless(
            Gate::allows('view', $entry),
            403,
            'Anda tidak memiliki akses ke raport ini.'
        );
    }
}
