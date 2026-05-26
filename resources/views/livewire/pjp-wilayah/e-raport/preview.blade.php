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

        /* Grid keterangan — scalable, bukan hardcode 180px */
        .grid-ket {
            display: grid;
            grid-template-columns: minmax(120px, 30%) 1fr;
            gap: clamp(4px, 1vw, 8px);
            align-items: start;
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

            .grid-ket { grid-template-columns: 180px 1fr !important; }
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
    {{-- TOOLBAR — hanya di layar ──────────────────────────────────────── --}}
    {{-- ══════════════════════════════════════════════════════════════════ --}}
    <div class="no-print sticky top-0 z-50 bg-zinc-900 text-zinc-100
                flex items-center justify-between px-4 sm:px-6 py-3 shadow-lg gap-3">
        <div class="min-w-0">
            <p class="font-sans font-semibold text-sm sm:text-base leading-tight truncate">Preview Raport</p>
            <p class="font-sans text-xs text-zinc-400 leading-tight mt-0.5 truncate">
                {{ $generus->name }} — {{ $jenjangLabel }} Sem. {{ $template->semester }}
            </p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <a href="{{ route('pjp-wilayah.e-raport.detail', $entry->id) }}"
                class="font-sans inline-flex items-center justify-center gap-1 px-3 py-2 rounded-lg
                      bg-zinc-700 hover:bg-zinc-600 text-zinc-100 text-xs font-semibold
                      transition-colors no-underline min-h-10">
                ← Kembali
            </a>
            <button onclick="window.print()"
                class="font-sans inline-flex items-center justify-center gap-1 px-3 py-2 rounded-lg
                           bg-blue-600 hover:bg-blue-500 text-white text-xs font-semibold
                           transition-colors min-h-10">
                🖨️ <span class="hidden sm:inline">Cetak / </span>PDF
            </button>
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
            {{-- Desktop: 2 kolom sejajar | Mobile: stack 1 kolom --}}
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
                    <col style="width: 6%;" />   {{-- No --}}
                    <col style="width: 40%;" />  {{-- Materi --}}
                    <col style="width: 10%;" />  {{-- Nilai --}}
                    <col />                       {{-- Capaian Target --}}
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

            {{-- ══════════════════════════════════════════════════════════ --}}
            {{-- KETERANGAN NILAI  |  CATATAN GURU                        --}}
            {{--                   |  CATATAN ORANG TUA                   --}}
            {{-- ══════════════════════════════════════════════════════════ --}}
            <div class="tabel-ket grid-ket mt-3">

                {{-- KIRI: Keterangan Nilai --}}
                <div class="border border-gray-600 p-2 self-start">
                    <h4 class="font-bold border-b border-gray-400 pb-1 mb-2">
                        Keterangan Nilai
                    </h4>

                    {{-- Nilai Angka --}}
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

                    {{-- Predikat Huruf --}}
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

                    {{-- Catatan Guru --}}
                    <div class="border border-gray-600 p-2">
                        <h4 class="font-bold border-b border-gray-400 pb-1 mb-2">
                            Catatan Guru
                        </h4>
                        <p style="min-height: clamp(28px, 6vw, 44px);">
                            {{ $entry->catatan_guru ?? '—' }}
                        </p>
                    </div>

                    {{-- Tanggapan Orang Tua —  blank lines --}}
                    <div class="border border-gray-600 p-2">
                        <h4 class="font-bold border-b border-gray-400 pb-1 mb-2">
                            Tanggapan Orang Tua / Wali
                        </h4>
                        <div class="flex flex-col gap-0">
                            @for ($i = 0; $i < 3; $i++)
                                <div class="blank-row"></div>
                            @endfor
                        </div>
                    </div>

                </div>{{-- kanan --}}
            </div>

            {{-- ══════════════════════════════════════════════════════════ --}}
            {{-- TANDA TANGAN                                              --}}
            {{-- Orang Tua | Kepala TPA | Guru Kelas (+ kota/tgl)         --}}
            {{-- Stack ke 1 kolom di layar < 480px                         --}}
            {{-- ══════════════════════════════════════════════════════════ --}}
            <div class="teks-ttd grid-ttd mt-4 text-center">

                {{-- Orang Tua --}}
                <div>
                    <div class="font-bold mb-1">Orang Tua / Wali</div>
                    <div class="ruang-ttd mx-4"></div>
                    <div class="font-bold mt-1">
                        ( {{ $entry->nama_orang_tua_wali ?? '.................................' }} )
                    </div>
                </div>

                {{-- Kepala TPA --}}
                <div>
                    <div class="font-bold mb-1">Kepala TPA</div>
                    <div class="ruang-ttd mx-4"></div>
                    <div class="font-bold mt-1">
                        ( {{ $entry->nama_kepala_tpa ?? '.................................' }} )
                    </div>
                </div>

                {{-- Guru Kelas — kota & tanggal di atas nama --}}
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

            {{-- ── FOOTER ────────────────────────────────────────────── --}}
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
