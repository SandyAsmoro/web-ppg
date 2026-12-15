<?php

namespace App\Http\Controllers;

use App\Models\Generus;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BiodataPreviewController extends Controller
{
    // ─────────────────────────────────────────────────────────────────────────
    // DETAIL — Halaman cek data + input joined_tpa_at
    // ─────────────────────────────────────────────────────────────────────────

    public function detail(Request $request, int $generusId)
    {
        $user = Auth::user();
        $generus = Generus::with(['location.tpaHead'])
            ->whereNull('deleted_at')
            ->findOrFail($generusId);

        $this->authorizeAccess($user, $generus);

        $data = $this->baseViewData($generus, $user);

        // Route untuk form POST update (detail → update)
        $data['updateRoute'] = $this->resolveUpdateRoute('detail', $user, $generus->id);

        // Route untuk tombol Preview di halaman detail
        $data['previewRoute'] = $this->resolvePreviewRoute($user, $generus->id);

        return view('pjp-wilayah.e-raport.biodata-detail', $data);
    }

    /**
     * Simpan joined_tpa_at dari halaman detail, lalu redirect kembali ke detail.
     */
    public function detailUpdate(Request $request, int $generusId)
    {
        $user = Auth::user();
        $generus = Generus::whereNull('deleted_at')->findOrFail($generusId);

        $this->authorizeAccess($user, $generus);

        $request->validate(
            ['joined_tpa_at' => 'required|date'],
            [
                'joined_tpa_at.required' => 'Tanggal masuk TPA wajib diisi.',
                'joined_tpa_at.date' => 'Format tanggal tidak valid.',
            ]
        );

        $generus->update(['joined_tpa_at' => $request->joined_tpa_at]);

        return redirect()->back()->with('success', 'Tanggal masuk TPA berhasil disimpan.');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PREVIEW — Halaman cetak/print biodata (hanya kembali + cetak)
    // ─────────────────────────────────────────────────────────────────────────

    public function show(Request $request, int $generusId)
    {
        $user = Auth::user();
        $generus = Generus::with(['location.tpaHead'])
            ->whereNull('deleted_at')
            ->findOrFail($generusId);

        $this->authorizeAccess($user, $generus);

        $data = $this->baseViewData($generus, $user);

        // Tombol Kembali di preview → kembali ke halaman detail
        $data['backRoute'] = $this->resolveDetailRoute($user, $generus->id);

        // Tombol Download PDF → named route yang aman
        $data['pdfRoute'] = $this->resolvePdfRoute($user, $generus->id);

        return view('pjp-wilayah.e-raport.biodata-preview', $data);
    }

    /**
     * Simpan joined_tpa_at dari halaman preview (tetap dipertahankan untuk kompatibilitas).
     */
    public function update(Request $request, int $generusId)
    {
        $user = Auth::user();
        $generus = Generus::whereNull('deleted_at')->findOrFail($generusId);

        $this->authorizeAccess($user, $generus);

        $request->validate(
            ['joined_tpa_at' => 'required|date'],
            [
                'joined_tpa_at.required' => 'Tanggal masuk TPA wajib diisi.',
                'joined_tpa_at.date' => 'Format tanggal tidak valid.',
            ]
        );

        $generus->update(['joined_tpa_at' => $request->joined_tpa_at]);

        return redirect()->back()->with('success', 'Tanggal masuk TPA berhasil disimpan.');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Private helpers
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Validasi akses berdasarkan pjp_level.
     * - kelompok : hanya generus di location_id yang sama
     * - desa     : hanya generus yang locationnya ada di village yang sama (scope_bidang)
     */
    private function authorizeAccess($user, Generus $generus): void
    {
        if (! $user->hasRole('pjp-wilayah')) {
            return;
        }

        if ($user->pjp_level === 'kelompok') {
            if ($generus->location_id !== $user->location_id) {
                abort(403, 'Anda tidak memiliki akses ke biodata ini.');
            }
        } elseif ($user->pjp_level === 'desa') {
            $village = $generus->location?->village;
            if (! $village || $village !== $user->scope_bidang) {
                abort(403, 'Anda tidak memiliki akses ke biodata ini.');
            }
        }
    }

    /**
     * Data dasar yang dipakai oleh semua view (detail & preview).
     */
    private function baseViewData(Generus $generus, $user): array
    {
        $tpaHead = $generus->location?->tpaHead;

        Carbon::setLocale('id');
        $tglLahir = $generus->birth_date
            ? Carbon::parse($generus->birth_date)->isoFormat('DD MMMM YYYY')
            : '-';
        $tglMasuk = $generus->joined_tpa_at
            ? Carbon::parse($generus->joined_tpa_at)->isoFormat('DD MMMM YYYY')
            : null;
        $tglCetak = Carbon::now()->isoFormat('DD MMMM YYYY');

        // $kelas = ($generus->level === 'Caberawit' && $generus->caberawit_level)
        //     ? 'Caberawit '.$generus->caberawit_level
        //     : ($generus->level ?? '-');

        $kelas = $generus->caberawit_level
            ? ($generus->level . ' (' . $generus->caberawit_level . ')')
            : ($generus->level ?? '-');

        // Ambil langsung dari kolom father_name & mother_name (pengganti parent_name lama).
        // Fallback ke parsing parent_name hanya untuk data lama yang belum sempat dimigrasi.
        $namaAyah = $generus->father_name ?: '-';
        $namaIbu = $generus->mother_name ?: '-';

        if (! $generus->father_name && ! $generus->mother_name && $generus->parent_name) {
            $parts = preg_split('/[&\/]|[Dd]an/', $generus->parent_name, 2);
            $namaAyah = trim($parts[0] ?? '-') ?: '-';
            $namaIbu = trim($parts[1] ?? '-') ?: '-';
        }

        // Back route dari daftar biodata (dipakai di detail; di preview di-override ke detail)
        $backRoute = match (true) {
            $user->hasRole('super-admin') => route('admin.e-raport.biodata.index'),
            $user->hasRole('admin-bidang') => route('bidang.e-raport.biodata.index'),
            default => route('pjp-wilayah.e-raport.biodata.index'),
        };

        return compact(
            'generus',
            'tpaHead',
            'kelas',
            'tglLahir',
            'tglMasuk',
            'tglCetak',
            'namaAyah',
            'namaIbu',
            'backRoute',
        );
    }

    /**
     * Resolve route halaman detail sesuai role.
     */
    private function resolveDetailRoute($user, int $generusId): string
    {
        return match (true) {
            $user->hasRole('super-admin') => route('admin.e-raport.biodata.detail', $generusId),
            $user->hasRole('admin-bidang') => route('bidang.e-raport.biodata.detail', $generusId),
            default => route('pjp-wilayah.e-raport.biodata.detail', $generusId),
        };
    }

    /**
     * Resolve route halaman preview sesuai role.
     */
    private function resolvePreviewRoute($user, int $generusId): string
    {
        return match (true) {
            $user->hasRole('super-admin') => route('admin.e-raport.biodata.preview', $generusId),
            $user->hasRole('admin-bidang') => route('bidang.e-raport.biodata.preview', $generusId),
            default => route('pjp-wilayah.e-raport.biodata.preview', $generusId),
        };
    }

    /**
     * Resolve route update (PATCH) sesuai konteks (detail atau preview) dan role.
     */
    private function resolveUpdateRoute(string $context, $user, int $generusId): string
    {
        if ($context === 'detail') {
            return match (true) {
                $user->hasRole('super-admin') => route('admin.e-raport.biodata.detail.update', $generusId),
                $user->hasRole('admin-bidang') => route('bidang.e-raport.biodata.detail.update', $generusId),
                default => route('pjp-wilayah.e-raport.biodata.detail.update', $generusId),
            };
        }

        // context === 'preview' (legacy)
        return match (true) {
            $user->hasRole('super-admin') => route('admin.e-raport.biodata.preview.update', $generusId),
            $user->hasRole('admin-bidang') => route('bidang.e-raport.biodata.preview.update', $generusId),
            default => route('pjp-wilayah.e-raport.biodata.preview.update', $generusId),
        };
    }

    /**
     * Resolve route download PDF sesuai role.
     */
    private function resolvePdfRoute($user, int $generusId): string
    {
        return match (true) {
            $user->hasRole('super-admin')  => route('admin.e-raport.biodata.preview.pdf', $generusId),
            $user->hasRole('admin-bidang') => route('bidang.e-raport.biodata.preview.pdf', $generusId),
            default                        => route('pjp-wilayah.e-raport.biodata.preview.pdf', $generusId),
        };
    }

    public function downloadPdf(Request $request, int $generusId)
    {
        $user = Auth::user();
        $generus = Generus::with(['location.tpaHead'])
            ->whereNull('deleted_at')
            ->findOrFail($generusId);

        $this->authorizeAccess($user, $generus);

        $data = $this->baseViewData($generus, $user);

        // Cari file logo secara dinamis — coba semua kandidat path & ekstensi
        // Pola ini sama dengan RaportPreviewController yang sudah terbukti bekerja
        $logoCandidates = [
            public_path('images/logo.svg'),
            public_path('images/logo.jpg'),
            public_path('images/logo.jpeg'),
            public_path('img/logo.png'),
            public_path('img/logo.jpg'),
            public_path('logo.png'),
            public_path('logo.jpg'),
        ];
        $data['logoPath'] = collect($logoCandidates)->first(fn ($p) => file_exists($p)) ?? '';

        $filename = sprintf(
            'Biodata_%s_%s.pdf',
            str_replace(' ', '_', $generus->name),
            str_replace('/', '-', $data['kelas'])
        );

        $pdf = Pdf::loadView('pjp-wilayah.e-raport.biodata-pdf', $data)
            ->setPaper('a4', 'portrait')
            ->setOptions([
                'defaultFont'             => 'serif',
                'isRemoteEnabled'         => true,
                'isHtml5ParserEnabled'    => true,
                'isFontSubsettingEnabled' => true,
                'isPhpEnabled'            => true,
                'dpi'                     => 150,
                'chroot'                  => public_path(),
            ]);

        return $pdf->download($filename);
    }
}
