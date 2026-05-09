<!DOCTYPE html>
{{--
    biodata-detail.blade.php
    Halaman detail biodata generus:
      - Tampilkan semua data identitas santri
      - Input & simpan joined_tpa_at (bisa diedit kembali)
      - Button Preview → biodata-preview.blade.php
      - Button Kembali → daftar biodata
--}}
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Detail Biodata – {{ $generus->name }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Inter"', '"Helvetica Neue"', 'Arial', 'sans-serif'],
                    },
                    colors: {
                        primary: {
                            DEFAULT: '#2563eb',
                            dark: '#1d4ed8',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Inter', 'Helvetica Neue', Arial, sans-serif; }
        @media print { .no-print { display: none !important; } }
    </style>
</head>

<body class="bg-zinc-100 dark:bg-zinc-900 min-h-screen">

    {{-- ══════════════════════════════════════════════════════
         TOOLBAR
    ══════════════════════════════════════════════════════ --}}
    <div class="no-print sticky top-0 z-50 bg-zinc-900 text-zinc-100
                flex items-center justify-between px-4 sm:px-6 py-3 shadow-lg gap-4">
        <div>
            <p class="font-semibold text-base leading-tight">Detail Biodata</p>
            <p class="text-sm text-zinc-400 leading-tight mt-0.5">{{ $generus->name }} — {{ $kelas }}</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ $backRoute }}"
               class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg
                      bg-zinc-700 hover:bg-zinc-600 text-zinc-100 text-xs font-semibold
                      transition-colors no-underline min-h-10">
                ← Kembali
            </a>
            <a href="{{ $previewRoute }}"
               target="_blank"
               class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg
                      bg-blue-600 hover:bg-blue-500 text-white text-xs font-semibold
                      transition-colors no-underline min-h-10">
                🖨️ Preview Biodata
            </a>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════
         KONTEN UTAMA
    ══════════════════════════════════════════════════════ --}}
    <div class="max-w-4xl mx-auto px-4 sm:px-6 py-8 space-y-6">

        {{-- Flash success --}}
        @if (session('success'))
            <div class="flex items-center gap-3 bg-emerald-50 border border-emerald-200 text-emerald-800
                        rounded-xl px-4 py-3 text-sm">
                <svg class="size-5 shrink-0 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                {{ session('success') }}
            </div>
        @endif

        {{-- ── CARD UTAMA ─────────────────────────────────── --}}
        <div class="bg-white rounded-2xl shadow-sm border border-zinc-200 overflow-hidden">

            {{-- Header card --}}
            <div class="flex items-center gap-3 px-6 py-4 border-b border-zinc-100 bg-zinc-50">
                <div class="w-1.5 h-6 rounded-full bg-blue-600 shrink-0"></div>
                <div>
                    <h2 class="font-bold text-zinc-900 text-base leading-none">Identitas Santri</h2>
                    <p class="text-xs text-zinc-400 mt-0.5">Periksa dan lengkapi data sebelum mencetak biodata</p>
                </div>
            </div>

            {{-- Body: foto + data --}}
            <div class="p-6 grid grid-cols-1 lg:grid-cols-[180px_1fr] gap-8">

                {{-- Kolom kiri: foto --}}
                <div class="space-y-4">
                    <div class="relative overflow-hidden rounded-xl border-2 border-zinc-200
                                bg-zinc-100 shadow-sm mx-auto lg:mx-0"
                         style="width:150px; aspect-ratio:3/4;">
                        @if ($generus->photo)
                            <img src="{{ Storage::url($generus->photo) }}"
                                 class="w-full h-full object-cover object-top"
                                 alt="Foto {{ $generus->name }}">
                        @else
                            <div class="flex flex-col items-center justify-center w-full h-full gap-1.5 text-zinc-300">
                                <svg class="size-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                          d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/>
                                </svg>
                                <span class="text-[10px] text-zinc-400">Foto 3 × 4</span>
                            </div>
                        @endif
                    </div>

                    {{-- Info cepat --}}
                    <div class="bg-zinc-50 rounded-xl p-3.5 space-y-2.5 text-xs border border-zinc-100
                                mx-auto lg:mx-0" style="width:150px; min-width:150px;">
                        <p class="font-bold text-zinc-400 uppercase tracking-wider text-[10px]">Info Cepat</p>
                        <div>
                            <span class="text-zinc-400">J/K</span>
                            <p class="font-semibold text-zinc-800 mt-0.5">{{ $generus->gender ?? '-' }}</p>
                        </div>
                        <div>
                            <span class="text-zinc-400">Kelas</span>
                            <p class="font-semibold text-zinc-800 mt-0.5">{{ $kelas }}</p>
                        </div>
                        <div>
                            <span class="text-zinc-400">Masuk TPA</span>
                            <p class="font-semibold mt-0.5
                                {{ $tglMasuk ? 'text-emerald-600' : 'text-zinc-400 italic' }}">
                                {{ $tglMasuk ?? '— belum diisi —' }}
                            </p>
                        </div>
                        <div>
                            <span class="text-zinc-400">Kepala TPA</span>
                            <p class="font-semibold text-zinc-800 mt-0.5">{{ $tpaHead?->name ?? '-' }}</p>
                        </div>
                        @if ($generus->parent_phone)
                        <div>
                            <span class="text-zinc-400">No. HP Ortu</span>
                            <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $generus->parent_phone) }}"
                               target="_blank"
                               class="flex items-center gap-1 font-semibold text-emerald-600 hover:underline mt-0.5">
                                <svg class="size-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z"/>
                                </svg>
                                {{ $generus->parent_phone }}
                            </a>
                        </div>
                        @endif
                    </div>
                </div>

                {{-- Kolom kanan: detail data --}}
                <div>

                    {{-- ── JUDUL FORMULIR ── --}}
                    <div class="border-b border-zinc-100 pb-4 mb-5">
                        <h3 class="text-sm font-bold uppercase tracking-widest text-zinc-500">Data Identitas</h3>
                    </div>

                    <ol class="space-y-5 list-none">

                        {{-- 1. Nama Lengkap --}}
                        <li class="flex gap-3">
                            <span class="font-bold text-zinc-300 text-sm w-5 shrink-0 pt-0.5">1.</span>
                            <div class="flex-1 min-w-0">
                                <p class="text-[11px] text-zinc-400 mb-0.5">Nama Lengkap</p>
                                <p class="font-semibold text-zinc-900">{{ $generus->name }}</p>
                            </div>
                            <span class="shrink-0 self-start px-1.5 py-0.5 rounded text-[9px] font-semibold
                                         bg-zinc-100 text-zinc-400 border border-zinc-200">DB: name</span>
                        </li>

                        {{-- 2. TTL --}}
                        <li class="flex gap-3">
                            <span class="font-bold text-zinc-300 text-sm w-5 shrink-0 pt-0.5">2.</span>
                            <div class="flex-1 min-w-0">
                                <p class="text-[11px] text-zinc-400 mb-0.5">Tempat dan Tanggal Lahir</p>
                                <p class="font-medium text-zinc-800">
                                    {{ $generus->birth_place ?? '-' }}, {{ $tglLahir }}
                                </p>
                            </div>
                            <span class="shrink-0 self-start px-1.5 py-0.5 rounded text-[9px] font-semibold
                                         bg-zinc-100 text-zinc-400 border border-zinc-200">DB: birth_place / birth_date</span>
                        </li>

                        {{-- 3. Jenis Kelamin --}}
                        <li class="flex gap-3">
                            <span class="font-bold text-zinc-300 text-sm w-5 shrink-0 pt-0.5">3.</span>
                            <div class="flex-1 min-w-0">
                                <p class="text-[11px] text-zinc-400 mb-0.5">Jenis Kelamin</p>
                                <p class="font-medium text-zinc-800">{{ $generus->gender ?? '-' }}</p>
                            </div>
                            <span class="shrink-0 self-start px-1.5 py-0.5 rounded text-[9px] font-semibold
                                         bg-zinc-100 text-zinc-400 border border-zinc-200">DB: gender</span>
                        </li>

                        {{-- 4. Alamat --}}
                        <li class="flex gap-3">
                            <span class="font-bold text-zinc-300 text-sm w-5 shrink-0 pt-0.5">4.</span>
                            <div class="flex-1 min-w-0">
                                <p class="text-[11px] text-zinc-400 mb-0.5">Alamat</p>
                                @if ($generus->current_address)
                                    <p class="font-medium text-zinc-800 leading-relaxed">{{ $generus->current_address }}</p>
                                @else
                                    <p class="text-zinc-400 italic text-sm">— belum diisi —</p>
                                @endif
                            </div>
                            <span class="shrink-0 self-start px-1.5 py-0.5 rounded text-[9px] font-semibold
                                         bg-zinc-100 text-zinc-400 border border-zinc-200">DB: current_address</span>
                        </li>

                        {{-- 5. Masuk TPA ── INPUT MANUAL ── --}}
                        <li class="flex gap-3">
                            <span class="font-bold text-zinc-300 text-sm w-5 shrink-0 pt-0.5">5.</span>
                            <div class="flex-1 min-w-0 space-y-3">
                                <p class="text-[11px] text-zinc-400">Masuk TPA</p>

                                {{-- 5a. Tanggal (editable) --}}
                                <div class="bg-amber-50 border border-amber-200 rounded-xl p-4">
                                    <p class="text-[11px] text-amber-700 font-semibold mb-2 flex items-center gap-1">
                                        <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                        </svg>
                                        a. Tanggal Masuk TPA
                                    </p>
                                    @if ($tglMasuk)
                                        <p class="text-sm font-semibold text-emerald-700 mb-3">
                                            ✓ {{ $tglMasuk }}
                                        </p>
                                    @else
                                        <p class="text-xs text-amber-600 italic mb-3">Belum diisi — silakan lengkapi di bawah.</p>
                                    @endif

                                    <form action="{{ $updateRoute }}" method="POST" class="flex flex-col sm:flex-row gap-2 items-stretch sm:items-center">
                                        @csrf
                                        @method('PATCH')
                                        <input
                                            type="date"
                                            name="joined_tpa_at"
                                            value="{{ $generus->joined_tpa_at ? \Carbon\Carbon::parse($generus->joined_tpa_at)->format('Y-m-d') : '' }}"
                                            class="flex-1 sm:w-44 sm:flex-none px-3 py-2 rounded-lg text-sm
                                                   border border-zinc-300 focus:outline-none focus:ring-2 focus:ring-blue-500
                                                   bg-white text-zinc-800"
                                        />
                                        <button type="submit"
                                                class="px-4 py-2 rounded-lg text-sm font-semibold
                                                       bg-blue-600 hover:bg-blue-500 text-white
                                                       transition-colors min-h-10">
                                            Simpan
                                        </button>
                                    </form>

                                    @if ($errors->has('joined_tpa_at'))
                                        <p class="text-xs text-red-600 mt-1">{{ $errors->first('joined_tpa_at') }}</p>
                                    @endif
                                </div>

                                {{-- 5b. Di Kelas --}}
                                <div>
                                    <p class="text-[11px] text-zinc-400 mb-0.5">b. Di Kelas</p>
                                    <p class="font-medium text-zinc-800">{{ $kelas }}</p>
                                </div>
                            </div>
                            <span class="shrink-0 self-start px-1.5 py-0.5 rounded text-[9px] font-semibold
                                         bg-amber-100 text-amber-600 border border-amber-200">Input manual</span>
                        </li>

                        {{-- 6. Nama Orang Tua --}}
                        <li class="flex gap-3">
                            <span class="font-bold text-zinc-300 text-sm w-5 shrink-0 pt-0.5">6.</span>
                            <div class="flex-1 min-w-0 space-y-1">
                                <p class="text-[11px] text-zinc-400">Nama Orang Tua</p>
                                <p class="font-medium text-zinc-800">a. Ayah &nbsp;: {{ $namaAyah }}</p>
                                <p class="font-medium text-zinc-800">b. Ibu &nbsp;&nbsp;&nbsp;: {{ $namaIbu }}</p>
                            </div>
                            <span class="shrink-0 self-start px-1.5 py-0.5 rounded text-[9px] font-semibold
                                         bg-zinc-100 text-zinc-400 border border-zinc-200">DB: parent_name</span>
                        </li>

                        {{-- 7. Telp./HP --}}
                        <li class="flex gap-3">
                            <span class="font-bold text-zinc-300 text-sm w-5 shrink-0 pt-0.5">7.</span>
                            <div class="flex-1 min-w-0">
                                <p class="text-[11px] text-zinc-400 mb-0.5">Telp./HP</p>
                                @if ($generus->parent_phone)
                                    <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $generus->parent_phone) }}"
                                       target="_blank"
                                       class="inline-flex items-center gap-1.5 font-medium text-emerald-600 hover:underline">
                                        <svg class="size-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z"/>
                                        </svg>
                                        {{ $generus->parent_phone }}
                                    </a>
                                @else
                                    <p class="text-zinc-400 italic text-sm">— belum diisi —</p>
                                @endif
                            </div>
                            <span class="shrink-0 self-start px-1.5 py-0.5 rounded text-[9px] font-semibold
                                         bg-zinc-100 text-zinc-400 border border-zinc-200">DB: parent_phone</span>
                        </li>

                    </ol>

                    {{-- Tanda tangan Kepala TPA --}}
                    <div class="mt-10 flex justify-end">
                        <div class="text-center w-52">
                            <p class="text-sm text-zinc-500">
                                {{ $generus->location->name ?? 'Kediri' }}, {{ $tglCetak }}
                            </p>
                            <p class="text-sm text-zinc-500 mt-0.5">Kepala TPA</p>
                            <div class="my-12 border-b border-dashed border-zinc-300"></div>
                            <p class="text-sm font-semibold text-zinc-800">
                                {{ $tpaHead?->name ?? '................................' }}
                            </p>
                        </div>
                    </div>

                </div>{{-- kolom kanan --}}
            </div>{{-- grid --}}
        </div>{{-- card --}}

        {{-- ── TOMBOL BAWAH ─────────────────────────────── --}}
        <div class="flex flex-col sm:flex-row justify-between gap-3 no-print">
            <a href="{{ $backRoute }}"
               class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl
                      bg-zinc-200 hover:bg-zinc-300 text-zinc-700 text-sm font-semibold
                      transition-colors no-underline">
                ← Kembali ke Daftar
            </a>
            <a href="{{ $previewRoute }}"
               target="_blank"
               class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl
                      bg-blue-600 hover:bg-blue-500 text-white text-sm font-semibold
                      transition-colors no-underline">
                🖨️ Preview &amp; Cetak Biodata
            </a>
        </div>

    </div>{{-- container --}}

</body>
</html>
