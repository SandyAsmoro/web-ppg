<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Biodata {{ $generus->name }}</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    // Menambahkan konfigurasi warna primary
                    colors: {
                        primary: {
                            DEFAULT: '#1E56A0',
                            dark: '#15407a',
                        }
                    },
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
           SCREEN — Tampilan preview di layar (desktop & mobile)
        ════════════════════════════════════════════════════════ */
        html,
        body {
            background-color: #f4f4f5;
            /* zinc-100 */
            height: 100%;
            margin: 0;
            padding: 0;
            overflow: hidden;
            /* Mencegah double scrollbar */
        }

        /* Container Pembungkus Utama (Area Scroll) */
        .preview-scroll-container {
            height: calc(100vh - 64px);
            /* Mengurangi tinggi navbar */
            overflow-y: auto;
            overflow-x: hidden;
            /* Mencegah scroll ke samping di HP */
            padding: 24px 0;
            /* Ruang bernafas di atas dan bawah kertas */
            display: block;
        }

        /* Wrapper Transform: Bertugas me-resize tanpa merusak layout kertas */
        #a4-wrapper {
            margin: 0 auto;
            width: 794px;
            /* Kunci lebar absolut */
            position: relative;
        }

        /* ── Container Kertas A4 (Kunci absolut ukuran) ── */
        .a4-page {
            background: #fff;
            width: 794px !important;
            /* Harga mati lebar A4 */
            min-height: 1123px;
            /* Menggunakan min-height agar bisa memanjang */
            max-width: none !important;
            flex-shrink: 0 !important;
            margin: 0;
            padding: 12mm 12mm 12mm 14mm;
            /* Padding standar biodata */
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08), 0 1px 3px rgba(0, 0, 0, 0.02);
            display: flex;
            flex-direction: column;
            position: relative;
            box-sizing: border-box;

            /* KUNCI CENTERING: Scale ditarik tepat dari pojok kiri atas */
            transform-origin: top left;
            will-change: transform;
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
           PRINT — Mengembalikan ke ukuran fisik asli saat dicetak
        ════════════════════════════════════════════════════════ */
        @media print {
            .no-print {
                display: none !important;
            }

            html,
            body {
                background-color: #fff !important;
                overflow: visible !important;
                height: auto !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            .preview-scroll-container {
                overflow: visible !important;
                padding: 0 !important;
                display: block !important;
                height: auto !important;
            }

            #a4-wrapper {
                margin: 0 !important;
                transform: none !important;
                width: 100% !important;
            }

            .a4-page {
                width: 210mm !important;
                min-height: 297mm !important;
                margin: 0 auto !important;
                box-shadow: none !important;
                padding: 12mm 12mm 12mm 14mm !important;
                transform: none !important;
                page-break-inside: avoid;
                break-inside: avoid;
            }

            @page {
                size: A4 portrait;
                margin: 0;
            }
        }
    </style>
</head>

<body class="font-serif text-gray-900 bg-zinc-100 flex flex-col h-screen overflow-hidden">

    {{-- ── ACTION BAR MODERN ── --}}
    <div class="print:hidden w-full bg-white border-b border-gray-200 px-4 sm:px-6 flex items-center justify-between shadow-sm z-50 shrink-0"
        style="height: 64px;">
        <div class="flex items-center gap-3 sm:gap-4">
            <a href="{{ $backRoute }}"
                class="inline-flex items-center gap-2 px-3 py-2 bg-gray-50 hover:bg-gray-200 border border-gray-300 rounded-lg text-xs sm:text-sm font-semibold text-gray-700 transition-colors duration-150 shadow-sm">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                <span class="hidden xs:inline">Kembali</span>
            </a>
            <div class="h-6 w-px bg-gray-300"></div>
            <div>
                <h1 class="text-xs sm:text-base font-bold text-gray-800 leading-tight">Preview Biodata</h1>
                <p class="text-[10px] sm:text-xs text-gray-500 font-medium truncate max-w-[160px] sm:max-w-none">
                    {{ $generus->name }} — {{ $kelas }}</p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ $pdfRoute }}"
                class="inline-flex items-center gap-2 px-4 py-2 sm:px-5 sm:py-2 bg-primary hover:bg-primary-dark active:bg-primary-800 text-white font-bold text-xs sm:text-sm rounded-lg transition-all duration-150 shadow-md tracking-wide transform active:scale-95">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                </svg>
                <span class="hidden sm:inline">Download PDF</span>
                <span class="sm:hidden">Download</span>
            </a>
        </div>
    </div>

    <!-- {{-- ════════════════════════════════════════════════════════════════
         SCROLLABLE CONTAINER WORKSPACE
    ════════════════════════════════════════════════════════════════ --}} -->
    <div class="preview-scroll-container">
        <div id="a4-wrapper">

            {{-- ── KERTAS A4 ───────────────────────────────────────────────── --}}
            <div id="a4-page" class="a4-page">

                {{-- ── KOP SURAT ─────────────────────────────────────────────── --}}
                <div class="flex flex-col items-center border-b-[3px] border-double border-gray-900 pb-3 mb-5">
                    <img src="{{ asset('images/logo.png') }}" onerror="this.src='{{ asset('images/logo.svg') }}'"
                        class="w-[50px] h-[50px] object-contain shrink-0 mb-2" alt="Logo TPA">
                    <div class="text-center">
                        <div class="font-bold tracking-[0.5px]" style="font-size: 10pt;">
                            TAMAN PENDIDIKAN AL-QUR'AN
                        </div>
                        <div class="font-bold mt-0.5" style="font-size: 14pt;">
                            IDENTITAS SANTRI
                        </div>
                    </div>
                </div>

                {{-- ══════════════════════════════════════════════════════════════
                     TABEL DATA (Font size 12pt absolut, tidak pakai clamp lagi)
                ══════════════════════════════════════════════════════════════ --}}
                <table class="w-full" style="border-collapse: collapse; table-layout: fixed; font-size: 12pt;">
                    <colgroup>
                        <col style="width: 5%;" /> {{-- nomor --}}
                        <col style="width: 38%;" /> {{-- label --}}
                        <col style="width: 4%;" /> {{-- : --}}
                        <col /> {{-- nilai --}}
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
                <div class="flex justify-between mt-16 text-center"
                    style="align-items: flex-end; font-size: 11pt; padding: 0 4%;">

                    {{-- Foto --}}
                    <div class="flex flex-col items-center justify-end gap-1" style="width: 38%;">
                        @if ($generus->photo)
                            <img src="{{ Storage::url($generus->photo) }}" class="foto-box border border-gray-400"
                                alt="Foto {{ $generus->name }}" />
                        @else
                            <div
                                class="foto-placeholder border-2 border-dashed border-gray-400
                                        flex flex-col items-center justify-center gap-1 text-gray-400">
                                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75
                                           0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998
                                           0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                                </svg>
                            </div>
                        @endif
                    </div>

                    {{-- TTD Ketua TPA --}}
                    <div class="flex flex-col items-start text-left" style="width: 38%;">
                        <div class="mb-1">
                            {{ 'Kediri' }}, {{ $tglCetak }}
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
                            <span class="font-sans font-bold tracking-widest uppercase text-gray-500"
                                style="font-size: 8.5pt;">
                                PPG Kediri Barat
                            </span>
                        </div>
                        <div class="flex-grow border-t border-gray-400"></div>
                    </div>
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
                // Karena ukuran wrapper menjadi lebih kecil dari layar HP, properti margin: 0 auto
                // pada #a4-wrapper akan sukses meratakannya tepat di tengah layar!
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
