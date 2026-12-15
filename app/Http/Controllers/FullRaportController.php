<?php

namespace App\Http\Controllers;

use App\Models\CoverSetting;
use App\Models\Generus;
use App\Models\Location;
use App\Models\RaportEntry;
use App\Models\AcademicPeriod;
use App\Services\ERaport\AcademicCalendarService;
use App\Services\ERaport\RaportAccess;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use setasign\Fpdi\Fpdi;

class FullRaportController extends Controller
{
    /**
     * Download Full Raport — Cover + Biodata + Raport dalam satu PDF.
     *
     * Urutan halaman:
     *   1. Cover raport         (cover-pdf.blade.php)
     *   2. Identitas santri     (biodata-pdf.blade.php)
     *   3. Raport hasil belajar (raport-pdf.blade.php)
     *
     * Strategi:
     *   - Setiap bagian di-render ke PDF binary terpisah via DomPDF,
     *     sehingga @page margin & position:fixed header/footer masing-masing tetap benar.
     *   - Tiga PDF digabung halaman-per-halaman via setasign/fpdi + setasign/fpdf.
     *
     * Requirement (jalankan satu kali di terminal):
     *   composer require setasign/fpdf
     *   (setasign/fpdi sudah terinstall — fpdf adalah backend PDF writer-nya)
     */
    public function downloadPdf(Request $request, int $generusId): mixed
    {
        $user = Auth::user();

        // ── 1. Ambil generus dengan relasi yang dibutuhkan ─────────────────
        $generus = Generus::with(['location.tpaHead'])->findOrFail($generusId);

        // Otorisasi terpusat: PJP di luar cakupan (atau tanpa level/lokasi/desa
        // yang jelas) ditolak. Sebelumnya cakupan yang kosong berarti tanpa filter.
        abort_unless(
            app(RaportAccess::class)->canViewGenerus($user, $generus),
            403,
            'Anda tidak memiliki akses ke raport generus ini.'
        );

        // ── 2. Validasi jenjang ────────────────────────────────────────────
        $allowedLevels = ['Caberawit', 'Pra-Remaja', 'Remaja'];
        if (! in_array($generus->level, $allowedLevels)) {
            abort(403, 'Full Raport hanya tersedia untuk jenjang Caberawit, Pra Remaja, dan Remaja.');
        }

        // ── 3. Ambil raport entry terbaru yang sudah selesai ───────────────
        // Periode bisa diminta lewat ?periode=ID; jika tidak, periode aktif / terbaru.
        $periodId = $request->query('periode');
        if ($periodId !== null) {
            $periodId = (int) $periodId;
            abort_unless(AcademicPeriod::whereKey($periodId)->exists(), 404, 'Periode akademik tidak ditemukan.');
        }

        $entry = app(AcademicCalendarService::class)->entryForFullRaport($generus, $periodId ?: null);

        // ── 4. Siapkan aset gambar ─────────────────────────────────────────
        $assetPaths = $this->resolveAssets();

        // ── 5. Generate tiap bagian sebagai PDF binary string ──────────────
        $parts = [];
        $parts[] = $this->buildCoverPdf($generus, $assetPaths);
        $parts[] = $this->buildBiodataPdf($generus, $assetPaths['logoPath']);
        if ($entry) {
            $parts[] = $this->buildRaportPdf($entry, $generus, $assetPaths['logoPath']);
        }

        // ── 6. Merge semua bagian menjadi satu PDF ─────────────────────────
        $mergedPdf = $this->mergePdfs($parts);

        // ── 7. Kembalikan sebagai download ─────────────────────────────────
        $filename = 'Full_Raport_' . Str::slug($generus->name) . '.pdf';

        return response($mergedPdf, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Content-Length'      => strlen($mergedPdf),
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PDF BUILDERS — setiap bagian pakai @page & header/footer-nya sendiri
    // ─────────────────────────────────────────────────────────────────────────

    private function buildCoverPdf(Generus $generus, array $assetPaths): string
    {
        [$logoBase64, $namaInstansi, $alamatInstansi] = $this->resolveCoverData(
            Auth::user(), $generus
        );

        return Pdf::loadView('pjp-wilayah.e-raport.cover-pdf', [
            'frameBase64'         => $assetPaths['frameBase64'],
            'coverElementsBase64' => $assetPaths['coverElementsBase64'],
            'logoBase64'          => $logoBase64,
            'namaInstansi'        => $namaInstansi,
            'alamatInstansi'      => $alamatInstansi,
            'generuses'           => collect([$generus]),
            'tagline'             => 'Mewujudkan Generasi Penerus yang Profesional Religius, '
                                   . 'memiliki 29 Karakter Luhur dan meraih Tri Sukses Generus',
        ])
        ->setPaper('a4', 'portrait')
        ->setOptions([
            'defaultFont'             => 'serif',
            'isRemoteEnabled'         => false,
            'isHtml5ParserEnabled'    => true,
            'isFontSubsettingEnabled' => true,
            'isPhpEnabled'            => true,
            'dpi'                     => 150,
        ])
        ->output();
    }

    private function buildBiodataPdf(Generus $generus, string $logoPath): string
    {
        return Pdf::loadView('pjp-wilayah.e-raport.biodata-pdf', array_merge(
            $this->buildBiodataData($generus),
            ['logoPath' => $logoPath]
        ))
        ->setPaper('a4', 'portrait')
        ->setOptions([
            'defaultFont'             => 'serif',
            'isRemoteEnabled'         => true,
            'isHtml5ParserEnabled'    => true,
            'isFontSubsettingEnabled' => true,
            'isPhpEnabled'            => true,
            'dpi'                     => 150,
            'chroot'                  => public_path(),
        ])
        ->output();
    }

    private function buildRaportPdf(RaportEntry $entry, Generus $generus, string $logoPath): string
    {
        $sections = $entry->template->sections()->with('items')->orderBy('sort_order')->get();

        return Pdf::loadView('pjp-wilayah.e-raport.raport-pdf', [
            'entry'    => $entry,
            'generus'  => $generus,
            'template' => $entry->template,
            'sections' => $sections,
            'logoPath' => $logoPath,
        ])
        ->setPaper('a4', 'portrait')
        ->setOptions([
            'defaultFont'             => 'serif',
            'isRemoteEnabled'         => false,
            'isHtml5ParserEnabled'    => true,
            'isFontSubsettingEnabled' => true,
            'isPhpEnabled'            => true,
            'dpi'                     => 150,
        ])
        ->output();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // MERGE — FPDI copy halaman dari tiap PDF ke dokumen baru
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Merge array of PDF binary strings menjadi satu PDF binary string.
     *
     * Cara kerja FPDI v2:
     *   1. setSourceFile()  → daftarkan PDF sumber (dari temp file)
     *   2. importPage()     → buat "template" dari satu halaman sumber
     *   3. AddPage()        → tambah halaman baru di dokumen output
     *   4. useTemplate()    → gambar template ke halaman baru (full-size, 0,0)
     *
     * FPDI v2 membutuhkan setasign/fpdf sebagai PDF writer backend.
     * Pastikan sudah menjalankan: composer require setasign/fpdf
     *
     * @param  string[]  $pdfBinaries
     * @return string  merged PDF binary
     */
    private function mergePdfs(array $pdfBinaries): string
    {
        $fpdi = new Fpdi('P', 'mm', 'A4');
        $fpdi->SetAutoPageBreak(false);
        $fpdi->SetMargins(0, 0, 0);

        $tmpFiles = [];

        try {
            foreach ($pdfBinaries as $pdfBin) {
                // FPDI v2 butuh file path — tulis ke temp file
                $tmpPath = tempnam(sys_get_temp_dir(), 'fullraport_');
                file_put_contents($tmpPath, $pdfBin);
                $tmpFiles[] = $tmpPath;

                $pageCount = $fpdi->setSourceFile($tmpPath);

                for ($pageNum = 1; $pageNum <= $pageCount; $pageNum++) {
                    $tplId = $fpdi->importPage($pageNum);
                    $size  = $fpdi->getTemplateSize($tplId);

                    // Orientasi halaman menyesuaikan ukuran sumber
                    $orientation = ($size['width'] > $size['height']) ? 'L' : 'P';

                    $fpdi->AddPage($orientation, [$size['width'], $size['height']]);

                    // Gambar halaman sumber tepat penuh (x=0, y=0, lebar=penuh, tinggi=penuh)
                    $fpdi->useTemplate($tplId, 0, 0, $size['width'], $size['height']);
                }
            }

            // 'S' = return sebagai string (tidak ditulis ke file atau browser)
            return $fpdi->Output('', 'S');

        } finally {
            // Bersihkan temp file apapun yang terjadi
            foreach ($tmpFiles as $tmpPath) {
                if (file_exists($tmpPath)) {
                    @unlink($tmpPath);
                }
            }
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // DATA BUILDERS
    // ─────────────────────────────────────────────────────────────────────────

    private function buildBiodataData(Generus $generus): array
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
        //     ? 'Caberawit ' . $generus->caberawit_level
        //     : ($generus->level ?? '-');

        $kelas = $generus->caberawit_level
            ? ($generus->level . ' (' . $generus->caberawit_level . ')')
            : ($generus->level ?? '-');

        $namaAyah = '-';
        $namaIbu  = '-';
        if ($generus->parent_name) {
            $parts    = preg_split('/[&\/]|[Dd]an/', $generus->parent_name, 2);
            $namaAyah = trim($parts[0] ?? '-') ?: '-';
            $namaIbu  = trim($parts[1] ?? '-') ?: '-';
        }

        return compact(
            'generus', 'tpaHead', 'kelas',
            'tglLahir', 'tglMasuk', 'tglCetak',
            'namaAyah', 'namaIbu'
        );
    }

    private function resolveAssets(): array
    {
        $framePath   = public_path('images/frame.png');
        $frameBase64 = file_exists($framePath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($framePath))
            : '';

        $coverElementsPath   = public_path('images/cover-elements.png');
        $coverElementsBase64 = file_exists($coverElementsPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($coverElementsPath))
            : '';

        $logoCandidates = [
            public_path('images/logo.svg'),
            public_path('images/logo.png'),
            public_path('images/logo.jpg'),
            public_path('images/logo.jpeg'),
        ];
        $logoPath = collect($logoCandidates)->first(fn ($p) => file_exists($p)) ?? '';

        return compact('frameBase64', 'coverElementsBase64', 'logoPath');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // SCOPING & RESOLVING
    // ─────────────────────────────────────────────────────────────────────────

    private function resolveCoverData($user, $generus): array
    {
        $locationId = $generus->location_id
            ?? ($user->pjp_level === 'kelompok' ? $user->location_id : null);

        $setting = $locationId ? CoverSetting::findByLocation($locationId) : null;

        $logoBase64 = $setting
            ? $setting->logoBase64()
            : $this->defaultLogoBase64();

        if ($setting && $setting->nama_instansi) {
            $namaInstansi = $setting->nama_instansi;
        } elseif ($generus->location) {
            $namaInstansi = 'KELOMPOK ' . $generus->location->name;
        } elseif ($user->pjp_level === 'kelompok' && $user->location_id) {
            $loc = Location::find($user->location_id);
            $namaInstansi = $loc ? 'KELOMPOK ' . $loc->name : "Taman Pendidikan Al-Qur'an";
        } else {
            $namaInstansi = "Taman Pendidikan Al-Qur'an";
        }

        $alamatInstansi = $setting?->alamat_instansi ?? '';

        return [$logoBase64, $namaInstansi, $alamatInstansi];
    }

    private function defaultLogoBase64(): string
    {
        $path = public_path('images/logo.png');
        return file_exists($path)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($path))
            : '';
    }
}
