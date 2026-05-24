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
        }

        /* Kontainer kertas A4 — di layar hanya sebagai preview visual */
        .a4-page {
            background: #fff;
            width: min(210mm, 100vw - 2rem);
            min-height: 297mm;
            padding: 12mm 12mm 12mm 14mm;
            box-shadow: 0 8px 32px rgba(0,0,0,0.18);
        }

        .page-body {
            overflow-x: auto;
        }

        /* ════════════════════════════════════════════════════════
           PRINT — layout A4 identik di semua device
        ════════════════════════════════════════════════════════ */
        @media print {
            .no-print {
                display: none !important;
            }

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

            table { page-break-inside: avoid; break-inside: avoid; }

            @page {
                size: A4 portrait;
                margin: 0;
            }
        }

        /* ── Lined-paper rows (titik-titik padat sepanjang baris) ──────── */
        .lined-row {
            border-bottom: 1px solid #94a3b8;
            height: 26px;
            overflow: hidden;
            white-space: nowrap;
            color: #94a3b8;
            font-size: 9pt;
            letter-spacing: 2px;
            padding: 0;
            line-height: 20px;
        }

        .blank-row {
            /* border-bottom: 1px solid #94a3b8; */
            height: 22.3px;
            overflow: hidden;
            white-space: nowrap;
            color: #94a3b8;
            font-size: 9pt;
            letter-spacing: 2px;
            padding: 0;
            line-height: 20px;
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
    <div
        class="no-print sticky top-0 z-50 bg-zinc-900 dark:bg-zinc-950 text-zinc-100
                flex items-center justify-between px-6 py-3 shadow-lg gap-4">
        <div>
            <p class="font-sans font-semibold text-base leading-tight">Preview Raport</p>
            <p class="font-sans text-sm text-zinc-400 leading-tight mt-0.5">
                {{ $generus->name }} — {{ $jenjangLabel }} Semester {{ $template->semester }}
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('pjp-wilayah.e-raport.detail', $entry->id) }}"
                class="font-sans inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg
                      bg-zinc-700 hover:bg-zinc-600 text-zinc-100 text-xs font-semibold
                      transition-colors no-underline min-h-10">
                ← Kembali
            </a>
            <button onclick="window.print()"
                class="font-sans inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg
                           bg-blue-600 hover:bg-blue-500 text-white text-xs font-semibold
                           transition-colors min-h-10">
                🖨️ Cetak PDF
            </button>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════ --}}
    {{-- HALAMAN RAPORT — kertas A4                                        --}}
    {{-- ══════════════════════════════════════════════════════════════════ --}}
    <div class="print-wrapper flex justify-center pt-16 pb-10 min-h-screen bg-zinc-200 dark:bg-zinc-950 overflow-x-auto">
        <div class="a4-page bg-white my-6 flex flex-col">

            {{-- ── KOP SURAT / JUDUL ─────────────────────────────────────────────── --}}
            <div class="flex flex-col items-center border-b-[3px] border-double border-gray-900 pb-3 mb-3">

                {{-- Logo (Di Atas) --}}
                <img src="{{ asset('images/logo.svg') }}" class="w-[50px] h-[50px] object-contain shrink-0 mb-2" alt="Logo TPA">

                {{-- Teks (Di Bawah Logo) --}}
                <div class="text-center">
                    <div class="text-[10pt] font-bold tracking-[0.5px]">
                        TAMAN PENDIDIKAN AL-QUR'AN
                    </div>
                    <div class="text-[14pt] font-bold mt-0.5">
                        LAPORAN HASIL BELAJAR (RAPOR)
                    </div>
                </div>

            </div>

            {{-- ── INFO SISWA ────────────────────────────────────────── --}}
            <table class="w-full mb-3 text-[10.5pt]">
                <tr>
                    <td class="w-28 font-semibold py-0.5">Nama</td>
                    <td class="w-3">:</td>
                    <td class="font-bold">{{ $generus->name }}</td>
                    <td class="w-8"></td>
                    {{-- Ubah w-24 menjadi w-28 dan tambahkan whitespace-nowrap di sini --}}
                    <td class="w-28 whitespace-nowrap font-semibold">Semester</td>
                    <td class="w-3">:</td>
                    <td class="font-bold">{{ $template->semester }}
                        ({{ ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam'][$template->semester] ?? $template->semester }})
                    </td>
                </tr>
                <tr>
                    <td class="font-semibold py-0.5">Kelas</td>
                    <td>:</td>
                    <td>{{ $jenjangLabel }}</td>
                    <td></td>
                    {{-- Tambahkan juga whitespace-nowrap untuk berjaga-jaga --}}
                    <td class="font-semibold whitespace-nowrap">Tahun Ajaran</td>
                    <td>:</td>
                    <td>{{ $template->tahun_ajaran }}</td>
                </tr>
            </table>

            {{-- ── TABEL NILAI ───────────────────────────────────────── --}}
            @php $no = 1; @endphp
            <table class="w-full border-collapse text-[10pt] mb-3" style="table-layout: fixed;">
                <colgroup>
                    <col style="width: 28px;" /> {{-- No --}}
                    <col style="width: 45%;" /> {{-- Materi --}}
                    <col style="width: 10%;" /> {{-- Nilai --}}
                    <col style="width: 45%;" /> {{-- Capaian Target --}}
                </colgroup>
                <thead>
                    <tr class="bg-gray-200">
                        <th class="border border-gray-600 px-1.5 py-1 text-center">No</th>
                        <th class="border border-gray-600 px-2 py-1 text-left">Materi</th>
                        <th class="border border-gray-600 px-1.5 py-1 text-center">Nilai</th>
                        <th class="border border-gray-600 px-2 py-1 text-left">Capaian Target</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($sections as $section)
                        <tr class="bg-gray-100">
                            <td colspan="4"
                                class="border border-gray-600 px-2 py-1
                                       font-bold text-[10.5pt]">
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
                                <td class="border border-gray-600 px-2 py-1">{{ $item->nama_materi }}</td>
                                <td class="border border-gray-600 px-1 py-1 text-center font-bold">
                                    {{ $nilai ?? '-' }}
                                </td>
                                <td class="border border-gray-600 px-2 py-1 italic text-[9.5pt]">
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
            {{-- Kiri & kanan sejajar top, kanan ditumpuk vertikal        --}}
            {{-- ══════════════════════════════════════════════════════════ --}}
            <div class="grid gap-2 mt-3" style="grid-template-columns: 180px 1fr; align-items: start;">

                {{-- KIRI: Keterangan Nilai --}}
                <div class="border border-gray-600 p-2 self-start">
                    <h4 class="text-[10pt] font-bold border-b border-gray-400 pb-1 mb-2">
                        Keterangan Nilai
                    </h4>

                    {{-- Menampilkan Nilai Angka secara permanen --}}
                    <p class="text-[8.5pt] font-bold mb-1">Nilai:</p>
                    <table class="w-full text-[9pt] mb-2">
                        <tr>
                            <td class="font-bold text-center w-16">91 – 100</td>
                            <td class="w-3">:</td>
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

                    {{-- Menampilkan Predikat Huruf secara permanen --}}
                    <p class="text-[8.5pt] font-bold mb-1">Predikat:</p>
                    <table class="w-full text-[9pt]">
                        <tr>
                            <td class="font-bold text-center w-16">A</td>
                            <td class="w-3">:</td>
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

                {{-- KANAN: Catatan Guru + Catatan Orang Tua ditumpuk --}}
                <div class="flex flex-col gap-2">

                    {{-- Catatan Guru --}}
                    <div class="border border-gray-600 p-2">
                        <h4 class="text-[10pt] font-bold border-b border-gray-400 pb-1 mb-2">
                            Catatan Guru
                        </h4>
                        <p class="text-[9.5pt] min-h-[44px]">
                            {{ $entry->catatan_guru ?? '—' }}
                        </p>
                    </div>

                    {{-- Tanggapan Orang Tua — lined paper --}}
                    <div class="border border-gray-600 p-2">
                        <h4 class="text-[10pt] font-bold border-b border-gray-400 pb-1 mb-2">
                            Tanggapan Orang Tua / Wali
                        </h4>
                        <div class="flex flex-col gap-0">
                            {{-- <div class="lined-row">
                                {{ str_repeat('· ', 120) }}
                            </div> --}}
                            @for ($i = 0; $i < 3; $i++)
                                <div class="blank-row">
                                    {{-- {{ str_repeat('· ', 120) }} --}}
                                </div>
                            @endfor
                        </div>
                    </div>

                </div>{{-- kanan --}}
            </div>

            {{-- ══════════════════════════════════════════════════════════ --}}
            {{-- TANDA TANGAN                                              --}}
            {{-- Orang Tua | Guru Kelas (+ kota/tgl) | Kepala TPA         --}}
            {{-- Kolom tengah memiliki kota/tgl, jadi perlu align bottom   --}}
            {{-- ══════════════════════════════════════════════════════════ --}}
            <div class="grid grid-cols-3 gap-2 mt-4 text-[10pt] text-center" style="align-items: end;">

                {{-- Orang Tua --}}
                <div>
                    <div class="font-bold mb-1">Orang Tua / Wali</div>
                    <div class="mx-4" style="height:52px;"></div>
                    <div class="font-bold mt-1 text-[9.5pt]">
                        ( {{ $entry->nama_orang_tua_wali ?? '.................................' }} )
                    </div>
                </div>

                {{-- Kepala TPA --}}
                <div>
                    <div class="font-bold mb-1">Kepala TPA</div>
                    <div class="mx-4" style="height:52px;"></div>
                    <div class="font-bold mt-1 text-[9.5pt]">
                        ( {{ $entry->nama_kepala_tpa ?? '.................................' }} )
                    </div>
                </div>

                {{-- Guru Kelas — kota & tanggal di atas nama sehingga align bottom --}}
                <div>
                    {{-- Baris kota/tanggal hanya muncul jika ada data,
                         sehingga kolom ini lebih tinggi dari dua kolom lain
                         dan align-items: end membuatnya sejajar di garis tanda tangan --}}
                    @if ($entry->tempat_tanda_tangan || $entry->tanggal_tanda_tangan)
                        <div class="text-[9pt] mb-1">
                            {{ $entry->tempat_tanda_tangan }},
                            {{ $entry->tanggal_tanda_tangan?->translatedFormat('d F Y') ?? '.............' }}
                        </div>
                    @endif
                    <div class="font-bold mb-1">Guru Kelas</div>
                    <div class="mx-4" style="height:52px;"></div>
                    <div class="font-bold mt-1 text-[9.5pt]">
                        ( {{ $entry->nama_guru_kelas ?? '.................................' }} )
                    </div>
                </div>

            </div>

            <div class="mt-auto pt-8 w-full print:pt-4">
                <div class="flex items-center justify-center w-full text-gray-400">

                    {{-- Garis Putus/Lurus Kiri --}}
                    <div class="flex-grow border-t border-gray-400"></div>

                    {{-- Logo dan Teks Tengah --}}
                    <div class="flex items-center gap-2 px-4">

                        {{-- Ganti URL src di bawah dengan path file logo Anda --}}
                        {{-- Contoh: <img src="{{ asset('images/logo.png') }}" class="w-5 h-5 object-contain grayscale" alt="Logo"> --}}
                        {{-- <img src="{{ asset('images/logo.svg') }}" class="w-5 h-5 object-contain" alt="Logo"> --}}

                        {{-- Ini adalah placeholder icon SVG (Hapus jika sudah pakai tag <img> di atas) --}}
                        {{-- <svg class="w-4 h-4 text-gray-500" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>
                        </svg> --}}

                        <span class="text-[8.5pt] font-sans font-bold tracking-widest uppercase text-gray-500">
                            PPG Kediri Barat
                        </span>
                    </div>

                    {{-- Garis Putus/Lurus Kanan --}}
                    <div class="flex-grow border-t border-gray-400"></div>

                </div>
            </div>

        </div>{{-- .a4-page --}}
    </div>

</body>

</html>
