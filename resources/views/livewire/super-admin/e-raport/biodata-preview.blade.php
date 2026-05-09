<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=900" />
    <title>Biodata {{ $generus->name }}</title>

    {{-- Tailwind CDN — identik dengan preview raport --}}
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
        /* ── Force desktop layout ─────────────────────────────────── */
        html, body {
            min-width: 900px;
        }

        .page-body {
            overflow-x: auto;
        }

        /* ── Foto 3×4 ─────────────────────────────────────────────── */
        .foto-box {
            width: 4cm;
            height: 6cm;
            /* width: 3cm;
            height: 4cm; */
            object-fit: cover;
            object-position: top;
        }

        .foto-placeholder {
            width: 4cm;
            height: 6cm;
            /* width: 3cm;
            height: 4cm; */
        }

        /* ── Print ─────────────────────────────────────────────────── */
        @media print {
            .no-print {
                display: none !important;
            }

            .page-body {
                padding-top: 0 !important;
                background: white !important;
            }

            .a4-page {
                margin: 0 !important;
                box-shadow: none !important;
                width: 100% !important;
                padding: 12mm 14mm 12mm 18mm !important;
            }

            @page {
                size: A4 portrait;
                margin: 0;
            }
        }
    </style>
</head>

<body class="font-serif text-gray-900 bg-gray-200 page-body">

    {{-- ══════════════════════════════════════════════════════════════════ --}}
    {{-- TOOLBAR — hanya di layar                                          --}}
    {{-- ══════════════════════════════════════════════════════════════════ --}}
    <div class="no-print sticky top-0 z-50 bg-zinc-900 text-zinc-100
                flex items-center justify-between px-6 py-3 shadow-lg gap-4">
        <div>
            <p class="font-sans font-semibold text-base leading-tight">Preview Biodata</p>
            <p class="font-sans text-sm text-zinc-400 leading-tight mt-0.5">
                {{ $generus->name }} — {{ $kelas }}
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ $backRoute }}"
               class="font-sans inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg
                      bg-zinc-700 hover:bg-zinc-600 text-zinc-100 text-xs font-semibold
                      transition-colors no-underline min-h-10">
                ← Kembali
            </a>
            <button onclick="window.print()"
                    class="font-sans inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg
                           bg-blue-600 hover:bg-blue-500 text-white text-xs font-semibold
                           transition-colors min-h-10">
                🖨️ Cetak / Simpan PDF
            </button>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════ --}}
    {{-- HALAMAN BIODATA — A4, identik struktur dengan raport preview      --}}
    {{-- ══════════════════════════════════════════════════════════════════ --}}
    <div class="flex justify-center pt-16 pb-10 min-h-screen page-body bg-zinc-100">
        <div class="a4-page bg-white my-6 flex flex-col
                    shadow-[0_8px_32px_rgba(0,0,0,0.18)]"
             style="width:210mm; min-height:297mm; padding:12mm 12mm 12mm 14mm;">

            {{-- ── KOP SURAT ─────────────────────────────────────────────────── --}}
            <div class="flex flex-col items-center border-b-[3px] border-double border-gray-900 pb-3 mb-5">
                <img src="{{ asset('images/logo.svg') }}"
                     class="w-[50px] h-[50px] object-contain shrink-0 mb-2"
                     alt="Logo TPA">
                <div class="text-center">
                    <div class="text-[10pt] font-bold tracking-[0.5px]">
                        TAMAN PENDIDIKAN AL-QUR'AN
                    </div>
                    <div class="text-[14pt] font-bold mt-0.5">
                        IDENTITAS SANTRI
                    </div>
                </div>
            </div>

            {{-- ══════════════════════════════════════════════════════════════════
                 TABEL DATA — 4 kolom tetap:
                   col-no   : nomor / huruf sub-item  (26px)
                   col-label : label field             (200px)
                   col-sep  : titik dua               (18px)
                   col-val  : nilai / isi              (sisa lebar)
            ══════════════════════════════════════════════════════════════════ --}}
            <table class="w-full text-[12pt]" style="border-collapse:collapse; table-layout:fixed;">
                <colgroup>
                    <col style="width:26px;" />   {{-- nomor --}}
                    <col style="width:200px;" />  {{-- label --}}
                    <col style="width:18px;" />   {{-- : --}}
                    <col />                        {{-- nilai --}}
                </colgroup>

                {{-- 1. Nama Lengkap --}}
                <tr>
                    <td class="py-[6px] align-top">1.</td>
                    <td class="py-[6px] font-semibold align-top">Nama Lengkap</td>
                    <td class="py-[6px] align-top">:</td>
                    <td class="py-[6px] align-top font-bold">{{ $generus->name }}</td>
                </tr>

                {{-- 2. Tempat & Tanggal Lahir --}}
                <tr>
                    <td class="py-[6px] align-top">2.</td>
                    <td class="py-[6px] font-semibold align-top">Tempat dan Tanggal Lahir</td>
                    <td class="py-[6px] align-top">:</td>
                    <td class="py-[6px] align-top">
                        {{ $generus->birth_place ?? '-' }},
                        {{ $tglLahir }}
                    </td>
                </tr>

                {{-- 3. Jenis Kelamin --}}
                <tr>
                    <td class="py-[6px] align-top">3.</td>
                    <td class="py-[6px] font-semibold align-top">Jenis Kelamin</td>
                    <td class="py-[6px] align-top">:</td>
                    <td class="py-[6px] align-top">{{ $generus->gender ?? '-' }}</td>
                </tr>

                {{-- 4. Alamat --}}
                <tr>
                    <td class="py-[6px] align-top">4.</td>
                    <td class="py-[6px] font-semibold align-top">Alamat</td>
                    <td class="py-[6px] align-top">:</td>
                    <td class="py-[6px] align-top">{{ $generus->current_address ?? '-' }}</td>
                </tr>

                {{-- 5. Masuk TPA --}}
                <tr>
                    <td class="pt-[6px] align-top">5.</td>
                    <td class="pt-[6px] font-semibold align-top">Masuk TPA</td>
                    <td class="pt-[6px] align-top">:</td>
                    <td class="pt-[6px] align-top"></td>
                </tr>
                <tr>
                    <td class="py-[3px] align-top"></td>
                    <td class="py-[3px] align-top pl-4">a. Tanggal</td>
                    <td class="py-[3px] align-top">:</td>
                    <td class="py-[3px] align-top">{{ $tglMasuk ?? '—' }}</td>
                </tr>
                <tr>
                    <td class="py-[3px] pb-[6px] align-top"></td>
                    <td class="py-[3px] pb-[6px] align-top pl-4">b. Di Kelas</td>
                    <td class="py-[3px] pb-[6px] align-top">:</td>
                    <td class="py-[3px] pb-[6px] align-top">{{ $kelas }}</td>
                </tr>

                {{-- 6. Nama Orang Tua --}}
                <tr>
                    <td class="pt-[6px] align-top">6.</td>
                    <td class="pt-[6px] font-semibold align-top">Nama Orang Tua</td>
                    <td class="pt-[6px] align-top">:</td>
                    <td class="pt-[6px] align-top"></td>
                </tr>
                <tr>
                    <td class="py-[3px] align-top"></td>
                    <td class="py-[3px] align-top pl-4">a. Ayah</td>
                    <td class="py-[3px] align-top">:</td>
                    <td class="py-[3px] align-top">{{ $namaAyah }}</td>
                </tr>
                <tr>
                    <td class="py-[3px] pb-[6px] align-top"></td>
                    <td class="py-[3px] pb-[6px] align-top pl-4">b. Ibu</td>
                    <td class="py-[3px] pb-[6px] align-top">:</td>
                    <td class="py-[3px] pb-[6px] align-top">{{ $namaIbu }}</td>
                </tr>

                {{-- 7. Telp./HP --}}
                <tr>
                    <td class="py-[6px] align-top">7.</td>
                    <td class="py-[6px] font-semibold align-top">Telp/HP</td>
                    <td class="py-[6px] align-top">:</td>
                    <td class="py-[6px] align-top">{{ $generus->parent_phone ?? '-' }}</td>
                </tr>

            </table>

            {{-- ══════════════════════════════════════════════════════════════════
                 BARIS BAWAH: TTD (kiri–tengah–kanan) | FOTO sejajar TTD
            ══════════════════════════════════════════════════════════════════ --}}
            {{-- Class mt-10 diubah menjadi mt-24 (bisa juga mt-[80px] / mt-32) --}}
            {{-- ══════════════════════════════════════════════════════════════════
                 BARIS BAWAH: FOTO (Kiri) | TTD (Kanan)
            ══════════════════════════════════════════════════════════════════ --}}
            {{-- Menggunakan flex justify-between dan px-8 agar posisinya seimbang --}}
            <div class="flex justify-between mt-24 text-[11pt] text-center px-8"
                 style="align-items: flex-end;">

                {{-- Foto (diberi fixed width misal w-[220px] agar margin tengah seimbang) --}}
                <div class="flex flex-col items-center justify-end gap-1 w-[220px]">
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
                    {{-- <span class="text-[9pt] text-gray-500">Foto 3 × 4</span> --}}
                </div>

                {{-- Ketua TPA (diberi width sama persis w-[220px] agar center-nya sama dengan kiri) --}}
                <div class="flex flex-col items-start w-[220px]">
                    <div class="text-[10pt] mb-1">
                        {{ 'Kediri' }},
                        {{ $tglCetak }}
                    </div>
                    <div class="font-bold mb-1">Ketua TPA</div>
                    <div class="mx-4" style="height:60px;"></div>
                    <div class="font-bold mt-1 text-[10pt]">
                        ( {{ $tpaHead?->name ?? '.................................' }} )
                    </div>
                </div>

            </div>

            {{-- ── FOOTER ────────────────────────────────────────────────────── --}}
            <div class="mt-auto pt-8 w-full print:pt-4">
                <div class="flex items-center justify-center w-full text-gray-400">
                    <div class="flex-grow border-t border-gray-400"></div>
                    <div class="flex items-center gap-2 px-4">
                        <span class="text-[8.5pt] font-sans font-bold tracking-widest uppercase text-gray-500">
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
