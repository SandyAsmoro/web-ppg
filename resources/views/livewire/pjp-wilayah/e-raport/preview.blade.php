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
                    fontFamily: {
                        serif: ['"Times New Roman"', 'Times', 'serif'],
                        sans: ['"Helvetica Neue"', 'Arial', 'sans-serif'],
                    }
                }
            }
        }
    </script>

    <style>
        /* ════════════════════════════════════════════════════════
           SCREEN — tampilan preview di layar (desktop & mobile)
        ════════════════════════════════════════════════════════ */

        html, body {
            background-color: #e4e4e7; /* zinc-200 */
            overflow-y: scroll; /* pastikan scroll vertikal selalu aktif */
        }

        /* Kontainer kertas A4 — scalable di semua lebar layar */
        .a4-page {
            background: #fff;
            width: min(210mm, 100vw - 1.5rem);
            min-height: 297mm;
            padding: clamp(6mm, 3vw, 14mm) clamp(5mm, 3vw, 12mm);
            box-shadow: 0 8px 32px rgba(0,0,0,0.18);
        }

        /* Font utama — scale antara 8pt (mobile kecil) s/d 10.5pt (A4) */
        .raport-body { font-size: clamp(7pt, 2.8vw, 10.5pt); }

        /* Tabel nilai — ukuran font independen */
        .tabel-nilai  { font-size: clamp(6.5pt, 2.5vw, 10pt); }

        /* Keterangan & catatan */
        .tabel-ket    { font-size: clamp(6pt, 2.2vw, 9.5pt); }

        /* Tanda tangan */
        .teks-ttd     { font-size: clamp(6.5pt, 2.5vw, 10pt); }

        /* Footer */
        .teks-footer  { font-size: clamp(6pt, 1.8vw, 8.5pt); }

        /* Grid keterangan — Mengunci lebar kolom & memaksa tinggi sama rata */
        .grid-ket {
            display: grid;
            grid-template-columns: 180px 1fr;
            gap: 12px;
            align-items: stretch !important; /* Menggunakan !important agar tidak ditimpa class lain */
        }

        /* TTD 3 kolom → stack di layar sangat sempit */
        .grid-ttd {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: clamp(4px, 1vw, 8px);
            align-items: end;
        }

        @media (max-width: 480px) {
            .grid-ttd {
                grid-template-columns: 1fr;
                align-items: start;
                gap: 12px;
            }
            .grid-ttd > div {
                border-top: 1px solid #e5e7eb;
                padding-top: 8px;
            }
        }

        /* Tinggi ruang TTD — scale bersamaan font */
        .ruang-ttd { height: clamp(28px, 8vw, 52px); }

        /* Blank row catatan ortu */
        .blank-row {
            height: clamp(14px, 4vw, 22px);
            border-bottom: 1px solid #cbd5e1;
        }

        /* ════════════════════════════════════════════════════════
           TOOLBAR STYLE (PURE CSS)
           ════════════════════════════════════════════════════════ */
        .toolbar-container {
            position: sticky;
            top: 0;
            z-index: 50;
            background-color: #18181b; /* zinc-900 */
            color: #f4f4f5; /* zinc-100 */
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 16px; /* py-3 px-4 */
            gap: 12px; /* gap-3 */
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05); /* shadow-lg */
            box-sizing: border-box;
        }

        .toolbar-left {
            min-width: 0;
        }

        .toolbar-title {
            font-family: "Helvetica Neue", Arial, sans-serif;
            font-weight: 600;
            font-size: 14px; /* text-sm */
            line-height: 1.25;
            margin: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .toolbar-subtitle {
            font-family: "Helvetica Neue", Arial, sans-serif;
            font-size: 12px; /* text-xs */
            color: #a1a1aa; /* zinc-400 */
            line-height: 1.25;
            margin: 2px 0 0 0; /* mt-0.5 */
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .toolbar-right {
            display: flex;
            align-items: center;
            gap: 8px; /* gap-2 */
            flex-shrink: 0; /* shrink-0 */
        }

        /* Base Button Style */
        .btn-toolbar {
            font-family: "Helvetica Neue", Arial, sans-serif;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 4px; /* gap-1 */
            padding: 8px 12px; /* py-2 px-3 */
            border-radius: 8px; /* rounded-lg */
            vertical-align: middle;
            font-size: 12px; /* text-xs */
            font-weight: 600; /* font-semibold */
            text-decoration: none;
            min-height: 40px; /* min-h-10 */
            box-sizing: border-box;
            transition: background-color 0.2s ease;
            cursor: pointer;
            border: none;
        }

        /* Button Kembali */
        .btn-toolbar-back {
            background-color: #3f3f46; /* zinc-700 */
            color: #f4f4f5; /* zinc-100 */
        }

        .btn-toolbar-back:hover {
            background-color: #52525b; /* zinc-600 */
        }

        /* Button Cetak / PDF */
        .btn-toolbar-print {
            background-color: #2563eb; /* blue-600 */
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            gap: 6px; /* memberi jarak antara SVG dan Teks */
        }

        .btn-toolbar-print:hover {
            background-color: #3b82f6; /* blue-500 */
        }

        /* Responsive Text Cetak / */
        .sm-inline-text {
            display: none;
        }

        /* Media Queries untuk layar ukuran sm (>= 640px) */
        @media (min-width: 640px) {
            .toolbar-container {
                padding-left: 24px;
                padding-right: 24px;
            }
            .toolbar-title {
                font-size: 16px; /* sm:text-base */
            }
            .sm-inline-text {
                display: inline; /* sm:inline */
            }
        }

        /* ════════════════════════════════════════════════════════
           PRINT — layout A4 eksplisit, font dalam pt
        ════════════════════════════════════════════════════════ */
        @media print {
            .no-print { display: none !important; }

            html, body {
                background: #fff !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            .print-wrapper {
                padding: 0 !important;
                background: transparent !important;
            }

            .a4-page {
                width: 210mm !important;
                min-height: 297mm !important;
                padding: 12mm 14mm 12mm 18mm !important;
                margin: 0 auto !important;
                box-shadow: none !important;
                page-break-inside: avoid;
                break-inside: avoid;
            }

            /* Override clamp dengan nilai pt eksplisit */
            .raport-body { font-size: 10.5pt !important; }
            .tabel-nilai  { font-size: 10pt !important; }
            .tabel-ket    { font-size: 9.5pt !important; }
            .teks-ttd     { font-size: 10pt !important; }
            .teks-footer  { font-size: 8.5pt !important; }

            .grid-ket {
                grid-template-columns: 180px 1fr !important;
                align-items: stretch !important; /* Wajib di sini agar saat dicetak/PDF tingginya tetap simetris */
            }
            .grid-ttd { grid-template-columns: repeat(3, 1fr) !important; align-items: end !important; }
            .grid-ttd > div { border-top: none !important; padding-top: 0 !important; }
            .ruang-ttd { height: 52px !important; }
            .blank-row { height: 22px !important; }

            table { page-break-inside: avoid; break-inside: avoid; }

            @page { size: A4 portrait; margin: 0; }
        }
    </style>
</head>

<body class="font-serif text-gray-900">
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
    @endphp

    {{-- ══════════════════════════════════════════════════════════════════ --}}
    {{-- TOOLBAR — hanya di layar (PURE CSS dengan Download Route) ──────── --}}
    {{-- ══════════════════════════════════════════════════════════════════ --}}
    @php
        $downloadRoute = '#';
        $backRoute = '#';

        if (request()->routeIs('admin.*')) {
            $downloadRoute = route('admin.e-raport.entry.preview.pdf', $entry->id);
            $backRoute     = route('admin.e-raport.entry.detail', $entry->id);
        } elseif (request()->routeIs('bidang.*')) {
            $downloadRoute = route('bidang.e-raport.entry.preview.pdf', $entry->id);
            $backRoute     = route('bidang.e-raport.entry.detail', $entry->id);
        } elseif (request()->routeIs('pjp-wilayah.*')) {
            $downloadRoute = route('pjp-wilayah.e-raport.preview.pdf', $entry->id);
            $backRoute     = route('pjp-wilayah.e-raport.detail', $entry->id);
        }
    @endphp

    <div class="no-print toolbar-container">
        <div class="toolbar-left">
            <p class="toolbar-title">Preview Raport</p>
            <p class="toolbar-subtitle">
                {{ $generus->name }} — {{ $jenjangLabel }} Sem. {{ $template->semester }}
            </p>
        </div>
        <div class="toolbar-right">
            <a href="{{ $backRoute }}" class="btn-toolbar btn-toolbar-back">
                ← Kembali
            </a>
            <a href="{{ $downloadRoute }}" class="btn-toolbar btn-toolbar-print">
                <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" style="width: 16px; height: 16px;">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                </svg>
                <span>Download PDF / Cetak</span>
            </a>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════ --}}
    {{-- HALAMAN RAPORT — kertas A4                                        --}}
    {{-- ══════════════════════════════════════════════════════════════════ --}}
    <div class="print-wrapper flex justify-center pt-16 pb-10 min-h-screen bg-zinc-200"
         style="overflow-x: hidden; overflow-y: visible;">
        <div class="a4-page raport-body bg-white my-6 flex flex-col">

            {{-- ── KOP SURAT / JUDUL ─────────────────────────────────────────────── --}}
            <div class="flex flex-col items-center border-b-[3px] border-double border-gray-900 pb-3 mb-3">

                {{-- Logo (Di Atas) --}}
                <img src="{{ asset('images/logo.svg') }}"
                     class="object-contain shrink-0 mb-2"
                     style="width: clamp(32px, 8vw, 50px); height: clamp(32px, 8vw, 50px);"
                     alt="Logo TPA">

                {{-- Teks (Di Bawah Logo) --}}
                <div class="text-center">
                    <div class="font-bold tracking-[0.5px]" style="font-size: clamp(8pt, 2.5vw, 10pt);">
                        TAMAN PENDIDIKAN AL-QUR'AN
                    </div>
                    <div class="font-bold mt-0.5" style="font-size: clamp(11pt, 3.5vw, 14pt);">
                        LAPORAN HASIL BELAJAR (RAPOR)
                    </div>
                </div>

            </div>

            {{-- ── INFO SISWA ────────────────────────────────────────── --}}
            <div class="mb-3" style="font-size: clamp(8pt, 2.8vw, 10.5pt);">
                <div class="grid gap-x-3 gap-y-0.5" style="grid-template-columns: 1fr 1fr;">
                    {{-- Kolom kiri --}}
                    <div>
                        <table class="w-full">
                            <tr>
                                <td class="font-semibold whitespace-nowrap py-0.5" style="width: 35%">Nama</td>
                                <td class="py-0.5" style="width: 5%">:</td>
                                <td class="font-bold py-0.5">{{ $generus->name }}</td>
                            </tr>
                            <tr>
                                <td class="font-semibold whitespace-nowrap py-0.5">Kelas</td>
                                <td class="py-0.5">:</td>
                                <td class="py-0.5">{{ $jenjangLabel }}</td>
                            </tr>
                        </table>
                    </div>
                    {{-- Kolom kanan --}}
                    <div>
                        <table class="w-full">
                            <tr>
                                <td class="font-semibold whitespace-nowrap py-0.5" style="width: 40%">Semester</td>
                                <td class="py-0.5" style="width: 5%">:</td>
                                <td class="font-bold py-0.5">
                                    {{ $template->semester }}
                                    ({{ ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam'][$template->semester] ?? $template->semester }})
                                </td>
                            </tr>
                            <tr>
                                <td class="font-semibold whitespace-nowrap py-0.5">Tahun Ajaran</td>
                                <td class="py-0.5">:</td>
                                <td class="py-0.5">{{ $template->tahun_ajaran }}</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>

            {{-- ── TABEL NILAI ───────────────────────────────────────── --}}
            @php $no = 1; @endphp
            <table class="tabel-nilai w-full border-collapse mb-3" style="table-layout: fixed;">
                <colgroup>
                    <col style="width: 6%;" />
                    <col style="width: 40%;" />
                    <col style="width: 10%;" />
                    <col />
                </colgroup>
                <thead>
                    <tr class="bg-gray-200">
                        <th class="border border-gray-600 px-1 py-1 text-center">No</th>
                        <th class="border border-gray-600 px-1.5 py-1 text-left">Materi</th>
                        <th class="border border-gray-600 px-1 py-1 text-center">Nilai</th>
                        <th class="border border-gray-600 px-1.5 py-1 text-left">Capaian Target</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($sections as $section)
                        <tr class="bg-gray-100">
                            <td colspan="4"
                                class="border border-gray-600 px-2 py-1 font-bold">
                                {{ $section->getSectionName() }}
                            </td>
                        </tr>
                        @foreach ($section->items as $item)
                            @php
                                $ev = $entry->values->firstWhere('template_item_id', $item->id);
                                $nilai = $ev?->nilai;
                                $capaian = $ev?->capaian_target;
                            @endphp
                            <tr>
                                <td class="border border-gray-600 px-1 py-1 text-center">{{ $no++ }}</td>
                                <td class="border border-gray-600 px-1.5 py-1">{{ $item->nama_materi }}</td>
                                <td class="border border-gray-600 px-1 py-1 text-center font-bold">
                                    {{ $nilai ?? '-' }}
                                </td>
                                <td class="border border-gray-600 px-1.5 py-1 italic">
                                    {{ $capaian ?? '-' }}
                                </td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>

            {{-- ── KETERANGAN NILAI | CATATAN GURU ── --}}
            <div class="tabel-ket grid-ket mt-3">
                {{-- KIRI: Keterangan Nilai --}}
                <div class="border border-gray-600 p-2"> {{-- ← Class 'self-start' telah DIHAPUS --}}
                    <h4 class="font-bold border-b border-gray-400 pb-1 mb-2">Keterangan Nilai</h4>
                    <p class="font-bold mb-1">Nilai:</p>
                    <table class="w-full mb-2">
                        <tr>
                            <td class="font-bold text-center" style="width: 50%">91 – 100</td>
                            <td style="width: 8%">:</td>
                            <td>Sangat Baik</td>
                        </tr>
                        <tr>
                            <td class="font-bold text-center">81 – 90</td>
                            <td>:</td>
                            <td>Baik</td>
                        </tr>
                        <tr>
                            <td class="font-bold text-center">71 – 80</td>
                            <td>:</td>
                            <td>Cukup</td>
                        </tr>
                    </table>

                    <p class="font-bold mb-1">Predikat:</p>
                    <table class="w-full">
                        <tr>
                            <td class="font-bold text-center" style="width: 50%">A</td>
                            <td style="width: 8%">:</td>
                            <td>Sangat Baik</td>
                        </tr>
                        <tr>
                            <td class="font-bold text-center">B</td>
                            <td>:</td>
                            <td>Baik</td>
                        </tr>
                        <tr>
                            <td class="font-bold text-center">C</td>
                            <td>:</td>
                            <td>Cukup</td>
                        </tr>
                    </table>
                </div>

                {{-- KANAN: Catatan Guru + Tanggapan Orang Tua --}}
                <div class="flex flex-col gap-2">
                    {{-- Kotak Catatan Guru (Tinggi dinamis sesuai teks) --}}
                    <div class="border border-gray-600 p-2">
                        <h4 class="font-bold border-b border-gray-400 pb-1 mb-2">Catatan Guru</h4>
                        <p style="min-height: clamp(28px, 6vw, 44px);">
                            {{ $entry->catatan_guru ?? '—' }}
                        </p>
                    </div>

                    {{-- Kotak Tanggapan Orang Tua (Diberi flex-1 agar otomatis melar ke bawah mengisi sisa ruang) --}}
                    <div class="border border-gray-600 p-2 flex-1 flex flex-col"> {{-- ← PERUBAHAN DI SINI --}}
                        <h4 class="font-bold border-b border-gray-400 pb-1 mb-2">Tanggapan Orang Tua / Wali</h4>
                        <div class="flex flex-col gap-0 flex-1 justify-start"> {{-- ← flex-1 di sini menjaga kerapatan baris --}}
                            @for ($i = 0; $i < 3; $i++)
                                <div class="blank-row"></div>
                            @endfor
                        </div>
                    </div>
                </div>
            </div>

            {{-- ── TANDA TANGAN ── --}}
            <div class="teks-ttd grid-ttd mt-4 text-center">
                <div>
                    <div class="font-bold mb-1">Orang Tua / Wali</div>
                    <div class="ruang-ttd mx-4"></div>
                    <div class="font-bold mt-1">
                        ( {{ $entry->nama_orang_tua_wali ?? '.................................' }} )
                    </div>
                </div>

                <div>
                    <div class="font-bold mb-1">Kepala TPA</div>
                    <div class="ruang-ttd mx-4"></div>
                    <div class="font-bold mt-1">
                        ( {{ $entry->nama_kepala_tpa ?? '.................................' }} )
                    </div>
                </div>

                <div>
                    @if ($entry->tempat_tanda_tangan || $entry->tanggal_tanda_tangan)
                        <div class="mb-1">
                            {{ $entry->tempat_tanda_tangan }},
                            {{ $entry->tanggal_tanda_tangan?->translatedFormat('d F Y') ?? '.............' }}
                        </div>
                    @endif
                    <div class="font-bold mb-1">Guru Kelas</div>
                    <div class="ruang-ttd mx-4"></div>
                    <div class="font-bold mt-1">
                        ( {{ $entry->nama_guru_kelas ?? '.................................' }} )
                    </div>
                </div>
            </div>

            {{-- ── FOOTER ── --}}
            <div class="mt-auto pt-6 w-full">
                <div class="flex items-center justify-center w-full text-gray-400">
                    <div class="flex-grow border-t border-gray-400"></div>
                    <div class="px-4">
                        <span class="teks-footer font-sans font-bold tracking-widest uppercase text-gray-500">
                            PPG Kediri Barat
                        </span>
                    </div>
                    <div class="flex-grow border-t border-gray-400"></div>
                </div>
            </div>

        </div>{{-- .a4-page --}}
    </div>

</body>

</html>
