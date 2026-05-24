<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    {{-- ✅ Viewport normal — biarkan browser mobile render di lebar layar sendiri --}}
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Biodata {{ $generus->name }}</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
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
           SCREEN — tampilan preview di layar (desktop & mobile)
        ════════════════════════════════════════════════════════ */

        html, body {
            background-color: #e4e4e7; /* zinc-200 */
        }

        /* Kontainer kertas A4 — di layar hanya sebagai preview visual */
        .a4-page {
            background: #fff;
            box-shadow: 0 8px 32px rgba(0,0,0,0.18);
        }

        /* Foto 3×4 — ukuran cm agar konsisten antara screen & print */
        .foto-box {
            width: 3cm;
            height: 4cm;
            object-fit: cover;
            object-position: top;
        }

        .foto-placeholder {
            width: 3cm;
            height: 4cm;
        }

        /* ════════════════════════════════════════════════════════
           PRINT — layout A4 yang identik di semua device
        ════════════════════════════════════════════════════════ */

        @media print {

            /* Sembunyikan toolbar */
            .no-print { display: none !important; }

            /* Reset background wrapper */
            html, body {
                background: #fff !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            /* Wrapper luar tidak perlu padding saat print */
            .print-wrapper {
                padding: 0 !important;
                background: transparent !important;
            }

            /* Kertas A4 — ukuran eksplisit, padding mm,
               hapus shadow & margin agar pas di @page      */
            .a4-page {
                width: 210mm !important;
                min-height: 297mm !important;
                padding: 12mm 12mm 12mm 14mm !important;
                margin: 0 auto !important;
                box-shadow: none !important;

                /* Pastikan tidak terpotong antar halaman */
                page-break-inside: avoid;
                break-inside: avoid;
            }

            /* Tabel tidak terpotong */
            table { page-break-inside: avoid; break-inside: avoid; }

            /* Ukuran font dalam satuan pt agar identik di semua printer */
            .tabel-data    { font-size: 12pt !important; }
            .teks-ttd      { font-size: 10pt !important; }
            .teks-footer   { font-size: 8.5pt !important; }

            @page {
                size: A4 portrait;
                margin: 0;
            }
        }
    </style>
</head>

<body class="font-serif text-gray-900">

    <!-- {{-- ════════════════════════════════════════════════════════════════
         TOOLBAR — hanya di layar, tidak ikut cetak
    ════════════════════════════════════════════════════════════════ --}} -->
    <div class="no-print sticky top-0 z-50 bg-zinc-900 text-zinc-100
                flex items-center justify-between px-4 sm:px-6 py-3 shadow-lg gap-3">
        <div class="min-w-0">
            <p class="font-sans font-semibold text-sm sm:text-base leading-tight truncate">Preview Biodata</p>
            <p class="font-sans text-xs text-zinc-400 leading-tight mt-0.5 truncate">
                {{ $generus->name }} — {{ $kelas }}
            </p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <a href="{{ $backRoute }}"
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

    <!-- {{-- ════════════════════════════════════════════════════════════════
         WRAPPER — padding layar, tidak masuk ke print
    ════════════════════════════════════════════════════════════════ --}} -->
    <div class="print-wrapper flex justify-center pt-16 pb-10 min-h-screen bg-zinc-200 overflow-x-auto">

        {{-- ── KERTAS A4 ───────────────────────────────────────────────── --}}
        <div class="a4-page my-6 flex flex-col"
             style="width: min(210mm, 100vw - 2rem); min-height: 297mm; padding: 12mm 12mm 12mm 14mm;">

            {{-- ── KOP SURAT ─────────────────────────────────────────────── --}}
            <div class="flex flex-col items-center border-b-[3px] border-double border-gray-900 pb-3 mb-5">
                <img src="{{ asset('images/logo.svg') }}"
                     class="w-[50px] h-[50px] object-contain shrink-0 mb-2"
                     alt="Logo TPA">
                <div class="text-center">
                    <div class="font-bold tracking-[0.5px]" style="font-size: clamp(9pt, 2.5vw, 10pt);">
                        TAMAN PENDIDIKAN AL-QUR'AN
                    </div>
                    <div class="font-bold mt-0.5" style="font-size: clamp(12pt, 4vw, 14pt);">
                        IDENTITAS SANTRI
                    </div>
                </div>
            </div>

            {{-- ══════════════════════════════════════════════════════════════
                 TABEL DATA — 4 kolom tetap, ukuran font clamp agar
                 proporsional di layar kecil namun tetap 12pt saat print
            ══════════════════════════════════════════════════════════════ --}}
            <table class="w-full tabel-data"
                   style="border-collapse: collapse;
                          table-layout: fixed;
                          font-size: clamp(9pt, 3vw, 12pt);">
                <colgroup>
                    {{-- Lebar kolom dalam % agar skalabel di semua lebar kertas --}}
                    <col style="width: 5%;" />   {{-- nomor --}}
                    <col style="width: 38%;" />  {{-- label --}}
                    <col style="width: 4%;" />   {{-- : --}}
                    <col />                       {{-- nilai --}}
                </colgroup>

                {{-- 1. Nama Lengkap --}}
                <tr>
                    <td class="py-[5px] align-top">1.</td>
                    <td class="py-[5px] font-semibold align-top">Nama Lengkap</td>
                    <td class="py-[5px] align-top">:</td>
                    <td class="py-[5px] align-top font-bold">{{ $generus->name }}</td>
                </tr>

                {{-- 2. Tempat & Tanggal Lahir --}}
                <tr>
                    <td class="py-[5px] align-top">2.</td>
                    <td class="py-[5px] font-semibold align-top">Tempat dan Tanggal Lahir</td>
                    <td class="py-[5px] align-top">:</td>
                    <td class="py-[5px] align-top">
                        {{ $generus->birth_place ?? '-' }}, {{ $tglLahir }}
                    </td>
                </tr>

                {{-- 3. Jenis Kelamin --}}
                <tr>
                    <td class="py-[5px] align-top">3.</td>
                    <td class="py-[5px] font-semibold align-top">Jenis Kelamin</td>
                    <td class="py-[5px] align-top">:</td>
                    <td class="py-[5px] align-top">{{ $generus->gender ?? '-' }}</td>
                </tr>

                {{-- 4. Alamat --}}
                <tr>
                    <td class="py-[5px] align-top">4.</td>
                    <td class="py-[5px] font-semibold align-top">Alamat</td>
                    <td class="py-[5px] align-top">:</td>
                    <td class="py-[5px] align-top">{{ $generus->current_address ?? '-' }}</td>
                </tr>

                {{-- 5. Masuk TPA --}}
                <tr>
                    <td class="pt-[5px] align-top">5.</td>
                    <td class="pt-[5px] font-semibold align-top">Masuk TPA</td>
                    <td class="pt-[5px] align-top">:</td>
                    <td class="pt-[5px] align-top"></td>
                </tr>
                <tr>
                    <td class="py-[3px] align-top"></td>
                    <td class="py-[3px] align-top pl-4">a. Tanggal</td>
                    <td class="py-[3px] align-top">:</td>
                    <td class="py-[3px] align-top">{{ $tglMasuk ?? '—' }}</td>
                </tr>
                <tr>
                    <td class="py-[3px] pb-[5px] align-top"></td>
                    <td class="py-[3px] pb-[5px] align-top pl-4">b. Di Kelas</td>
                    <td class="py-[3px] pb-[5px] align-top">:</td>
                    <td class="py-[3px] pb-[5px] align-top">{{ $kelas }}</td>
                </tr>

                {{-- 6. Nama Orang Tua --}}
                <tr>
                    <td class="pt-[5px] align-top">6.</td>
                    <td class="pt-[5px] font-semibold align-top">Nama Orang Tua</td>
                    <td class="pt-[5px] align-top">:</td>
                    <td class="pt-[5px] align-top"></td>
                </tr>
                <tr>
                    <td class="py-[3px] align-top"></td>
                    <td class="py-[3px] align-top pl-4">a. Ayah</td>
                    <td class="py-[3px] align-top">:</td>
                    <td class="py-[3px] align-top">{{ $namaAyah }}</td>
                </tr>
                <tr>
                    <td class="py-[3px] pb-[5px] align-top"></td>
                    <td class="py-[3px] pb-[5px] align-top pl-4">b. Ibu</td>
                    <td class="py-[3px] pb-[5px] align-top">:</td>
                    <td class="py-[3px] pb-[5px] align-top">{{ $namaIbu }}</td>
                </tr>

                {{-- 7. Telp./HP --}}
                <tr>
                    <td class="py-[5px] align-top">7.</td>
                    <td class="py-[5px] font-semibold align-top">Telp/HP</td>
                    <td class="py-[5px] align-top">:</td>
                    <td class="py-[5px] align-top">{{ $generus->parent_phone ?? '-' }}</td>
                </tr>

            </table>

            {{-- ── BARIS BAWAH: FOTO (kiri) | TTD Ketua TPA (kanan) ──────── --}}
            <div class="flex justify-between mt-16 teks-ttd text-center"
                 style="align-items: flex-end; font-size: clamp(8pt, 2.5vw, 11pt); padding: 0 4%;">

                {{-- Foto --}}
                <div class="flex flex-col items-center justify-end gap-1" style="width: 38%;">
                    @if ($generus->photo)
                        <img src="{{ Storage::url($generus->photo) }}"
                             class="foto-box border border-gray-400"
                             alt="Foto {{ $generus->name }}" />
                    @else
                        <div class="foto-placeholder border-2 border-dashed border-gray-400
                                    flex flex-col items-center justify-center gap-1 text-gray-400">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                    d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75
                                       0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998
                                       0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/>
                            </svg>
                        </div>
                    @endif
                </div>

                {{-- TTD Ketua TPA --}}
                <div class="flex flex-col items-start text-left" style="width: 38%;">
                    <div class="mb-1">
                        {{ $generus->location->name ?? 'Kediri' }}, {{ $tglCetak }}
                    </div>
                    <div class="font-bold mb-1">Ketua TPA</div>
                    <div style="height: 52px;"></div>
                    <div class="font-bold mt-1">
                        ( {{ $tpaHead?->name ?? '.................................' }} )
                    </div>
                </div>

            </div>

            {{-- ── FOOTER ────────────────────────────────────────────────── --}}
            <div class="mt-auto pt-6 w-full">
                <div class="flex items-center justify-center w-full text-gray-400">
                    <div class="flex-grow border-t border-gray-400"></div>
                    <div class="px-4">
                        <span class="teks-footer font-sans font-bold tracking-widest uppercase text-gray-500"
                              style="font-size: clamp(7pt, 2vw, 8.5pt);">
                            PPG Kediri Barat
                        </span>
                    </div>
                    <div class="flex-grow border-t border-gray-400"></div>
                </div>
            </div>

        </div>{{-- .a4-page --}}
    </div>{{-- .print-wrapper --}}

</body>
</html>
