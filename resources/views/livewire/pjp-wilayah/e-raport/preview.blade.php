<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Raport — {{ $generus->name }}</title>

    {{-- Tailwind CDN --}}
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    // Mendaftarkan custom color HEX agar sama dengan Biodata
                    colors: {
                        primary: {
                            DEFAULT: '#1E56A0',
                            dark: '#15407a',
                        }
                    },
                    fontFamily: {
                        serif: ['"Times New Roman"', 'Times', 'serif'],
                        sans:  ['"Helvetica Neue"', 'Arial', 'sans-serif'],
                    }
                }
            }
        }
    </script>

    <style>
        /* ════════════════════════════════════════════════════════
           SCREEN — Tampilan preview di layar (desktop & mobile)
        ════════════════════════════════════════════════════════ */
        html, body {
            background-color: #f4f4f5; /* zinc-100 */
            height: 100%;
            margin: 0;
            padding: 0;
            overflow: hidden; /* Mencegah scrollbar bawaan body */
        }

        /* Container Pembungkus Utama (Area Scroll) */
        .preview-scroll-container {
            height: calc(100vh - 64px); /* Mengurangi tinggi navbar */
            overflow-y: auto;
            overflow-x: hidden; /* Mencegah HP bisa digeser ke samping */
            padding: 24px 0; /* Ruang bernafas di atas dan bawah kertas */
            display: block; /* Kembalikan ke block biasa agar margin auto bekerja maksimal */
        }

        /* Wrapper Penahan Tinggi & Lebar (Penting untuk centering) */
        #a4-wrapper {
            margin: 0 auto; /* Menarik elemen ke tengah layar (desktop & mobile) */
            width: 794px; /* Default lebar sebelum di-scale */
            position: relative;
        }

        /* ── Container Kertas A4 ── */
        .a4-page {
            background: #fff;
            width: 794px !important;  /* Harga mati lebar A4 */
            min-height: 1123px; /* Menggunakan min-height agar kertas putih memanjang otomatis */
            max-width: none !important;
            flex-shrink: 0 !important;
            margin: 0; /* Margin dinolkan, biarkan wrapper yang melakukan centering */
            padding: 20mm 14mm 20mm 18mm;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08), 0 1px 3px rgba(0,0,0,0.02);
            display: flex;
            flex-direction: column;
            box-sizing: border-box;

            /* Font standard e-raport */
            font-family: "Times New Roman", Times, serif;
            font-size: 10.5pt;
            color: #111;

            /* KUNCI CENTERING: Scale ditarik tepat dari pojok kiri atas */
            transform-origin: top left;
            will-change: transform;
        }

        /* ── KOP (HEADER) ── */
        .kop-header { text-align: center; margin-bottom: 6mm; }
        .kop-logo { width: 42pt; height: 42pt; margin-bottom: 4pt; object-fit: contain; }
        .kop-instansi { font-size: 10pt; font-weight: bold; letter-spacing: 0.5px; text-transform: uppercase; }
        .kop-judul { font-size: 13.5pt; font-weight: bold; margin-top: 2pt; text-transform: uppercase; }
        .kop-line-wrap { margin-top: 6pt; border-bottom: 2.5pt double #111; }

        /* ── INFO SISWA ── */
        .info-wrap { width: 100%; border-collapse: collapse; margin-bottom: 10pt; font-size: 10.5pt; }
        .info-wrap > tbody > tr > td { vertical-align: top; }

        .info-kiri { width: 100%; border-collapse: collapse; }
        .info-kiri td { padding: 1.5pt 0; vertical-align: top; }
        .info-kiri .lbl { font-weight: bold; white-space: nowrap; width: 1%; }
        .info-kiri .sep { width: 1%; text-align: center; padding: 0 6pt; }

        .info-kanan { width: 100%; border-collapse: collapse; }
        .info-kanan td { padding: 1.5pt 0; vertical-align: top; }
        .info-kanan .lbl { font-weight: bold; white-space: nowrap; width: 1%; }
        .info-kanan .sep { width: 1%; text-align: center; padding: 0 6pt; }

        /* ── TABEL NILAI ── */
        .tabel-nilai { width: 100%; border-collapse: collapse; font-size: 10pt; margin-bottom: 12pt; table-layout: fixed; }
        .tabel-nilai th, .tabel-nilai td { border: 1pt solid #4b5563; padding: 3pt 4pt; vertical-align: top; }
        .tabel-nilai thead th { background-color: #e5e7eb; font-weight: bold; text-align: center; }
        .tabel-nilai .col-no  { width: 6%;  text-align: center; }
        .tabel-nilai .col-mat { width: 40%; }
        .tabel-nilai .col-val { width: 10%; text-align: center; font-weight: bold; }
        .tabel-nilai .col-cap { width: 44%; font-style: italic; }
        .tabel-nilai .section-row td { background-color: #f3f4f6; font-weight: bold; font-style: normal; font-size: 10.5pt; }

        /* ── BLOK KETERANGAN BAWAH ── */
        .blok-ket-wrap { width: 100%; border-collapse: collapse; margin-top: 5pt; }
        .td-kiri-dinamis { border: 1pt solid #4b5563; padding: 6pt 8pt; vertical-align: top; background-color: #fff; }
        .box-kanan { border: 1pt solid #4b5563; padding: 6pt 8pt; background-color: #fff; }
        .box-title { font-size: 10pt; font-weight: bold; border-bottom: 1pt solid #9ca3af; padding-bottom: 2.5pt; margin-bottom: 4pt; }
        .ket-section-label { font-size: 9.5pt; font-weight: bold; margin-top: 4pt; margin-bottom: 2pt; }
        .ket-table { width: 100%; border-collapse: collapse; font-size: 9.5pt; margin-bottom: 4pt; }
        .ket-table td { padding: 1pt 0; vertical-align: top; }
        .ket-label { width: 50%; text-align: center; font-weight: bold; }
        .ket-sep   { width: 8%; text-align: center; }
        p.catatan-text { margin: 0; font-size: 10pt; line-height: 1.4; min-height: 22pt; }
        .blank-line { height: 16pt; border-bottom: 1pt solid #cbd5e1; }

        /* ── TANDA TANGAN ── */
        .blok-ttd { width: 100%; border-collapse: collapse; margin-top: 12pt; }
        .blok-ttd td { text-align: center; vertical-align: top; font-size: 10pt; width: 33.33%; padding: 0 5pt; }
        .ttd-label { font-weight: bold; margin-bottom: 2pt; }
        .ttd-space { display: block; height: 46pt; }
        .ttd-name  { font-weight: bold; font-size: 10pt; }
        .ttd-date  { font-size: 10pt; }

        /* ── FOOTER ── */
        .footer-table { width: 100%; border-collapse: collapse; margin-top: 4pt; }
        .footer-table td { vertical-align: middle; }
        .footer-line-td { width: 38%; }
        .footer-line { border-top: 1pt solid #9ca3af; margin-top: 1pt; }
        .footer-text-td { width: 24%; text-align: center; padding: 0 5pt; white-space: nowrap; }
        .footer-text { font-family: Arial, Helvetica, sans-serif; font-size: 8.5pt; font-weight: bold; letter-spacing: 2px; text-transform: uppercase; color: #6b7280; }
        .page-number { font-family: Arial, Helvetica, sans-serif; font-size: 8pt; color: #9ca3af; text-align: right; margin-top: 4pt; }

        /* ════════════════════════════════════════════════════════
           PRINT — Mengembalikan ke ukuran fisik asli saat dicetak
        ════════════════════════════════════════════════════════ */
        @media print {
            html, body { background-color: #fff !important; overflow: visible !important; height: auto !important; }
            .preview-scroll-container { overflow: visible !important; padding: 0 !important; display: block !important; height: auto !important; }
            #a4-wrapper { margin: 0 !important; transform: none !important; width: 100% !important; }
            .a4-page {
                width: 210mm !important;
                min-height: 297mm !important;
                margin: 0 auto !important;
                box-shadow: none !important;
                padding: 20mm 14mm 20mm 18mm !important;
            }
            @page {
                size: A4 portrait;
                margin: 0;
            }
        }
    </style>
</head>
<body class="antialiased text-gray-900 bg-zinc-100 flex flex-col h-screen overflow-hidden">

@php
    $jenjangLabel = match($template->jenjang) {
        'CB-PAUD' => 'Caberawit PAUD',
        'CB-A'    => 'Caberawit A',
        'CB-B'    => 'Caberawit B',
        'CB-C'    => 'Caberawit C',
        'PRA-RMJ' => 'Pra Remaja',
        'RMJ'     => 'Remaja',
        default   => $template->jenjang,
    };
    $semesterLabel = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam'][$template->semester] ?? $template->semester;
@endphp

{{-- ── ACTION BAR MODERN ── --}}
<div class="print:hidden w-full bg-white border-b border-gray-200 px-4 sm:px-6 flex items-center justify-between shadow-sm z-50 shrink-0" style="height: 64px;">
    <div class="flex items-center gap-3 sm:gap-4">
        <a href="{{ url()->previous() }}" class="inline-flex items-center gap-2 px-3 py-2 bg-gray-50 hover:bg-gray-200 border border-gray-300 rounded-lg text-xs sm:text-sm font-semibold text-gray-700 transition-colors duration-150 shadow-sm">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            <span class="hidden xs:inline">Kembali</span>
        </a>
        <div class="h-6 w-px bg-gray-300"></div>
        <div>
            <h1 class="text-xs sm:text-base font-bold text-gray-800 leading-tight">Preview E-Raport</h1>
            <p class="text-[10px] sm:text-xs text-gray-500 font-medium truncate max-w-[160px] sm:max-w-none">{{ $generus->name }}</p>
        </div>
    </div>
    <div class="flex items-center gap-3">
        {{-- Diperbarui menggunakan warna bg-primary --}}
        <a href="{{ $pdfRoute }}" class="inline-flex items-center gap-2 px-4 py-2 sm:px-5 sm:py-2.5 bg-primary hover:bg-primary-dark text-white font-bold text-xs sm:text-sm rounded-lg transition-all duration-150 shadow-md tracking-wide transform active:scale-95">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
            </svg>
            Download
        </a>
    </div>
</div>

{{-- ── SCROLLABLE CONTAINER WORKSPACE ── --}}
<div class="preview-scroll-container">
    <div id="a4-wrapper">
        <div id="a4-page" class="a4-page">

            {{-- HEADER (KOP) --}}
            <div class="kop-header">
                <img class="kop-logo mx-auto" src="{{ asset('images/logo.png') }}" alt="Logo TPA" onerror="this.src='{{ asset('images/logo.svg') }}'" />
                <div class="kop-instansi">Taman Pendidikan Al-Qur'an</div>
                <div class="kop-judul">Laporan Hasil Belajar (Rapor)</div>
                <div class="kop-line-wrap"></div>
            </div>

            {{-- INFO SISWA --}}
            <table class="info-wrap">
                <tbody>
                    <tr>
                        <td style="width: 56%; padding-right: 8pt;">
                            <table class="info-kiri">
                                <tr>
                                    <td class="lbl">Nama</td>
                                    <td class="sep">:</td>
                                    <td><strong>{{ $generus->name }}</strong></td>
                                </tr>
                                <tr>
                                    <td class="lbl">Kelas</td>
                                    <td class="sep">:</td>
                                    <td>{{ $jenjangLabel }}</td>
                                </tr>
                            </table>
                        </td>
                        <td style="width: 44%; padding-left: 4pt;">
                            <table class="info-kanan">
                                <tr>
                                    <td class="lbl">Semester</td>
                                    <td class="sep">:</td>
                                    <td><strong>{{ $template->semester }} ({{ $semesterLabel }})</strong></td>
                                </tr>
                                <tr>
                                    <td class="lbl">Tahun Ajaran</td>
                                    <td class="sep">:</td>
                                    <td>{{ $template->tahun_ajaran }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </tbody>
            </table>

            {{-- TABEL NILAI --}}
            @php $no = 1; @endphp
            <table class="tabel-nilai">
                <colgroup>
                    <col style="width: 6%;" />
                    <col style="width: 40%;" />
                    <col style="width: 10%;" />
                    <col style="width: 44%;" />
                </colgroup>
                <thead>
                    <tr>
                        <th class="col-no">No</th>
                        <th style="text-align:left;">Materi</th>
                        <th class="col-val">Nilai</th>
                        <th style="text-align:left;">Capaian Target</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($sections as $section)
                        <tr class="section-row">
                            <td colspan="4">{{ $section->getSectionName() }}</td>
                        </tr>
                        @foreach ($section->items as $item)
                            @php
                                $ev      = $entry->values->firstWhere('template_item_id', $item->id);
                                $nilai   = $ev?->nilai;
                                $capaian = $ev?->capaian_target;
                            @endphp
                            <tr>
                                <td class="col-no">{{ $no++ }}</td>
                                <td class="col-mat">{{ $item->nama_materi }}</td>
                                <td class="col-val">{{ $nilai ?? '-' }}</td>
                                <td class="col-cap">{{ $capaian ?? '-' }}</td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>

            {{-- BLOK BAWAH --}}
            <table class="blok-ket-wrap">
                <tbody>
                    <tr>
                        <td class="td-kiri-dinamis" style="width: 38%;">
                            <div class="box-title">Keterangan Nilai</div>
                            <div class="ket-section-label">Nilai:</div>
                            <table class="ket-table">
                                <tr><td class="ket-label">91 – 100</td><td class="ket-sep">:</td><td>Sangat Baik</td></tr>
                                <tr><td class="ket-label">81 – 90</td><td class="ket-sep">:</td><td>Baik</td></tr>
                                <tr><td class="ket-label">71 – 80</td><td class="ket-sep">:</td><td>Cukup</td></tr>
                            </table>
                            <div class="ket-section-label">Predikat:</div>
                            <table class="ket-table">
                                <tr><td class="ket-label">A</td><td class="ket-sep">:</td><td>Sangat Baik</td></tr>
                                <tr><td class="ket-label">B</td><td class="ket-sep">:</td><td>Baik</td></tr>
                                <tr><td class="ket-label">C</td><td class="ket-sep">:</td><td>Cukup</td></tr>
                            </table>
                        </td>
                        <td style="width: 2%; border: none; padding: 0;"></td>
                        <td style="width: 60%; padding: 0; border: none; vertical-align: top;">
                            <div class="box-kanan">
                                <div class="box-title">Catatan Guru</div>
                                <p class="catatan-text">{{ $entry->catatan_guru ?? '—' }}</p>
                            </div>
                            <div style="height: 6pt;"></div>
                            <div class="box-kanan">
                                <div class="box-title">Tanggapan Orang Tua / Wali</div>
                                <div class="blank-line"></div>
                                <div class="blank-line"></div>
                                <div class="blank-line"></div>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>

            {{-- TANDA TANGAN --}}
            <table class="blok-ttd">
                <tbody>
                    <tr>
                        <td></td>
                        <td></td>
                        <td style="text-align: center; padding-bottom: 6pt;">
                            @if ($entry->tempat_tanda_tangan || $entry->tanggal_tanda_tangan)
                                <div class="ttd-date">
                                    {{ $entry->tempat_tanda_tangan ?? 'Kediri' }},
                                    {{ $entry->tanggal_tanda_tangan?->translatedFormat('d F Y') ?? '.............' }}
                                </div>
                            @else
                                <div class="ttd-date" style="visibility: hidden;">&nbsp;</div>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <div class="ttd-label">Orang Tua / Wali</div>
                            <span class="ttd-space"></span>
                            <div class="ttd-name">( {{ $entry->nama_orang_tua_wali ?? '.................................' }} )</div>
                        </td>
                        <td>
                            <div class="ttd-label">Kepala TPA</div>
                            <span class="ttd-space"></span>
                            <div class="ttd-name">( {{ $entry->nama_kepala_tpa ?? '.................................' }} )</div>
                        </td>
                        <td>
                            <div class="ttd-label">Guru Kelas</div>
                            <span class="ttd-space"></span>
                            <div class="ttd-name">( {{ $entry->nama_guru_kelas ?? '.................................' }} )</div>
                        </td>
                    </tr>
                </tbody>
            </table>

            {{-- FOOTER --}}
            <div class="mt-auto pt-6">
                <table class="footer-table">
                    <tr>
                        <td class="footer-line-td"><div class="footer-line"></div></td>
                        <td class="footer-text-td">
                            <span class="footer-text">PPG Kediri Barat</span>
                        </td>
                        <td class="footer-line-td"><div class="footer-line"></div></td>
                    </tr>
                </table>
                <div class="page-number">Hal. 1</div>
            </div>

        </div>{{-- #a4-page --}}
    </div>{{-- #a4-wrapper --}}
</div>{{-- .preview-scroll-container --}}

{{-- ── JAVASCRIPT OTOMATISASI RESPONSIVE SCALE (ZOOM OUT) ── --}}
<script>
    function performA4ResponsiveScaling() {
        if (window.matchMedia('print').matches) return;

        const page = document.getElementById('a4-page');
        const wrapper = document.getElementById('a4-wrapper');
        const container = document.querySelector('.preview-scroll-container');

        if (!page || !wrapper || !container) return;

        // Reset style saat kalkulasi
        page.style.transform = 'none';
        wrapper.style.width = '794px';
        wrapper.style.height = 'auto';

        const baseA4Width = 794;
        const paddingAman = 32;
        const availableWidth = container.clientWidth - paddingAman;

        if (availableWidth < baseA4Width) {
            const scaleFactor = availableWidth / baseA4Width;

            // 1. Zoom out ditarik persis dari KIRI ATAS (.a4-page transform-origin: top left)
            page.style.transform = `scale(${scaleFactor})`;

            // 2. KUNCI CENTERING: Kecilkan kotak wrapper selebar hasil scaling.
            wrapper.style.width = `${baseA4Width * scaleFactor}px`;
            wrapper.style.height = `${page.offsetHeight * scaleFactor}px`;
        }
    }

    window.addEventListener('DOMContentLoaded', performA4ResponsiveScaling);
    window.addEventListener('load', performA4ResponsiveScaling);
    window.addEventListener('resize', performA4ResponsiveScaling);
</script>

</body>
</html>