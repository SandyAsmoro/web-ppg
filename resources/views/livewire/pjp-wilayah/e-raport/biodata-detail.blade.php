<x-layouts.app :title="'Detail Biodata – ' . $generus->name">

    <div class="flex flex-col gap-6 max-w-4xl mx-auto">

        {{-- ══════════════════════════════════════════════════════
             PAGE HEADER — tombol navigasi
        ══════════════════════════════════════════════════════ --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl md:text-2xl font-bold text-zinc-800 dark:text-zinc-100">
                    Detail Biodata
                </h1>
                <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">
                    {{ $generus->name }} — {{ $kelas }}
                </p>
            </div>
            {{-- <div class="flex items-center gap-2 shrink-0">
                <a href="{{ $backRoute }}"
                   class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-lg
                          bg-zinc-100 hover:bg-zinc-200 dark:bg-zinc-800 dark:hover:bg-zinc-700
                          text-zinc-700 dark:text-zinc-300 text-sm font-semibold
                          transition-colors no-underline">
                    ← Kembali
                </a>
                <a href="{{ $previewRoute }}" target="_blank"
                   class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-lg
                          bg-primary hover:bg-primary-dark text-white text-sm font-semibold
                          transition-colors no-underline">
                    🖨️ Preview Biodata
                </a>
            </div> --}}
        </div>

        {{-- Flash success --}}
        @if (session('success'))
            <div class="flex items-center gap-3 bg-emerald-50 dark:bg-emerald-900/20
                        border border-emerald-200 dark:border-emerald-700
                        text-emerald-800 dark:text-emerald-300
                        rounded-xl px-4 py-3 text-sm">
                <svg class="size-5 shrink-0 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                {{ session('success') }}
            </div>
        @endif

        {{-- ══════════════════════════════════════════════════════
             CARD UTAMA
        ══════════════════════════════════════════════════════ --}}
        <div class="bg-white dark:bg-zinc-900 rounded-2xl shadow-sm
                    border border-zinc-200 dark:border-zinc-700 overflow-hidden">

            {{-- Header card --}}
            <div class="flex items-center gap-3 px-6 py-4
                        border-b border-zinc-100 dark:border-zinc-800
                        bg-zinc-50 dark:bg-zinc-800/50">
                <div class="w-1.5 h-6 rounded-full bg-primary shrink-0"></div>
                <div>
                    <h2 class="font-bold text-zinc-900 dark:text-zinc-100 text-base leading-none">
                        Identitas Santri
                    </h2>
                    <p class="text-xs text-zinc-400 dark:text-zinc-500 mt-0.5">
                        Periksa dan lengkapi data sebelum mencetak biodata
                    </p>
                </div>
            </div>

            {{-- Body: foto + data --}}
            <div class="p-6 grid grid-cols-1 lg:grid-cols-[180px_1fr] gap-8">

                {{-- ── Kolom kiri: foto + info cepat ──────────────── --}}
                <div class="space-y-4">

                    {{-- Foto --}}
                    <div class="relative overflow-hidden rounded-xl border-2
                                border-zinc-200 dark:border-zinc-700
                                bg-zinc-100 dark:bg-zinc-800 shadow-sm mx-auto lg:mx-0"
                         style="width:150px; aspect-ratio:3/4;">
                        @if ($generus->photo)
                            <img src="{{ Storage::url($generus->photo) }}"
                                 class="w-full h-full object-cover object-top"
                                 alt="Foto {{ $generus->name }}">
                        @else
                            <div class="flex flex-col items-center justify-center w-full h-full gap-1.5 text-zinc-300 dark:text-zinc-600">
                                <svg class="size-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                          d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/>
                                </svg>
                                <span class="text-[10px] text-zinc-400 dark:text-zinc-500">Foto 3 × 4</span>
                            </div>
                        @endif
                    </div>

                    {{-- Info cepat --}}
                    <div class="bg-zinc-50 dark:bg-zinc-800 rounded-xl p-3.5 space-y-2.5 text-xs
                                border border-zinc-100 dark:border-zinc-700 mx-auto lg:mx-0"
                         style="width:150px; min-width:150px;">
                        <p class="font-bold text-zinc-400 uppercase tracking-wider text-[10px]">Info Cepat</p>

                        <div>
                            <span class="text-zinc-400 dark:text-zinc-500">J/K</span>
                            <p class="font-semibold text-zinc-800 dark:text-zinc-200 mt-0.5">{{ $generus->gender ?? '-' }}</p>
                        </div>
                        <div>
                            <span class="text-zinc-400 dark:text-zinc-500">Kelas</span>
                            <p class="font-semibold text-zinc-800 dark:text-zinc-200 mt-0.5">{{ $kelas }}</p>
                        </div>
                        <div>
                            <span class="text-zinc-400 dark:text-zinc-500">Masuk TPA</span>
                            <p class="font-semibold mt-0.5
                                {{ $tglMasuk ? 'text-emerald-600 dark:text-emerald-400' : 'text-zinc-400 italic dark:text-zinc-500' }}">
                                {{ $tglMasuk ?? '— belum diisi —' }}
                            </p>
                        </div>
                        <div>
                            <span class="text-zinc-400 dark:text-zinc-500">Kepala TPA</span>
                            <p class="font-semibold text-zinc-800 dark:text-zinc-200 mt-0.5">{{ $tpaHead?->name ?? '-' }}</p>
                        </div>
                        @if ($generus->parent_phone)
                            <div>
                                <span class="text-zinc-400 dark:text-zinc-500">No. HP Ortu</span>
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

                {{-- ── Kolom kanan: daftar data identitas ─────────── --}}
                <div>

                    <div class="border-b border-zinc-100 dark:border-zinc-800 pb-4 mb-5">
                        <h3 class="text-sm font-bold uppercase tracking-widest text-zinc-400 dark:text-zinc-500">
                            Data Identitas
                        </h3>
                    </div>

                    <ol class="space-y-5 list-none">

                        {{-- 1. Nama Lengkap --}}
                        <li class="flex gap-3">
                            <span class="font-bold text-zinc-300 dark:text-zinc-600 text-sm w-5 shrink-0 pt-0.5">1.</span>
                            <div class="flex-1 min-w-0">
                                <p class="text-[11px] text-zinc-400 mb-0.5">Nama Lengkap</p>
                                <p class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $generus->name }}</p>
                            </div>
                        </li>

                        {{-- 2. TTL --}}
                        <li class="flex gap-3">
                            <span class="font-bold text-zinc-300 dark:text-zinc-600 text-sm w-5 shrink-0 pt-0.5">2.</span>
                            <div class="flex-1 min-w-0">
                                <p class="text-[11px] text-zinc-400 mb-0.5">Tempat dan Tanggal Lahir</p>
                                <p class="font-medium text-zinc-800 dark:text-zinc-200">
                                    {{ $generus->birth_place ?? '-' }}, {{ $tglLahir }}
                                </p>
                            </div>
                        </li>

                        {{-- 3. Jenis Kelamin --}}
                        <li class="flex gap-3">
                            <span class="font-bold text-zinc-300 dark:text-zinc-600 text-sm w-5 shrink-0 pt-0.5">3.</span>
                            <div class="flex-1 min-w-0">
                                <p class="text-[11px] text-zinc-400 mb-0.5">Jenis Kelamin</p>
                                <p class="font-medium text-zinc-800 dark:text-zinc-200">{{ $generus->gender ?? '-' }}</p>
                            </div>
                        </li>

                        {{-- 4. Alamat --}}
                        <li class="flex gap-3">
                            <span class="font-bold text-zinc-300 dark:text-zinc-600 text-sm w-5 shrink-0 pt-0.5">4.</span>
                            <div class="flex-1 min-w-0">
                                <p class="text-[11px] text-zinc-400 mb-0.5">Alamat</p>
                                @if ($generus->current_address)
                                    <p class="font-medium text-zinc-800 dark:text-zinc-200 leading-relaxed">
                                        {{ $generus->current_address }}
                                    </p>
                                @else
                                    <p class="text-zinc-400 dark:text-zinc-500 italic text-sm">— belum diisi —</p>
                                @endif
                            </div>
                        </li>

                        {{-- 5. Masuk TPA ── INPUT MANUAL ── --}}
                        <li class="flex gap-3">
                            <span class="font-bold text-zinc-300 dark:text-zinc-600 text-sm w-5 shrink-0 pt-0.5">5.</span>
                            <div class="flex-1 min-w-0 space-y-3">
                                <p class="text-[11px] text-zinc-400">Masuk TPA</p>

                                {{-- 5a. Tanggal (editable) --}}
                                <div class="bg-amber-50 dark:bg-amber-900/20
                                            border border-amber-200 dark:border-amber-700
                                            rounded-xl p-4">
                                    <p class="text-[11px] text-amber-700 dark:text-amber-400 font-semibold mb-2 flex items-center gap-1">
                                        <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                        </svg>
                                        a. Tanggal Masuk TPA
                                    </p>

                                    @if ($tglMasuk)
                                        <p class="text-sm font-semibold text-emerald-700 dark:text-emerald-400 mb-3">
                                            ✓ {{ $tglMasuk }}
                                        </p>
                                    @else
                                        <p class="text-xs text-amber-600 dark:text-amber-400 italic mb-3">
                                            Belum diisi — silakan lengkapi di bawah.
                                        </p>
                                    @endif

                                    <form action="{{ $updateRoute }}" method="POST"
                                          class="flex flex-col sm:flex-row gap-2 items-stretch sm:items-center">
                                        @csrf
                                        @method('PATCH')
                                        <input
                                            type="date"
                                            name="joined_tpa_at"
                                            value="{{ $generus->joined_tpa_at
                                                ? \Carbon\Carbon::parse($generus->joined_tpa_at)->format('Y-m-d')
                                                : '' }}"
                                            class="flex-1 sm:w-44 sm:flex-none px-3 py-2 rounded-lg text-sm
                                                   border border-zinc-300 dark:border-zinc-600
                                                   bg-white dark:bg-zinc-800
                                                   text-zinc-800 dark:text-zinc-200
                                                   focus:outline-none focus:ring-2 focus:ring-primary"
                                        />
                                        <button type="submit"
                                                class="px-4 py-2 rounded-lg text-sm font-semibold
                                                       bg-primary hover:bg-primary-dark text-white
                                                       transition-colors min-h-10">
                                            Simpan
                                        </button>
                                    </form>

                                    @if ($errors->has('joined_tpa_at'))
                                        <p class="text-xs text-red-600 dark:text-red-400 mt-1">
                                            {{ $errors->first('joined_tpa_at') }}
                                        </p>
                                    @endif
                                </div>

                                {{-- 5b. Di Kelas --}}
                                <div>
                                    <p class="text-[11px] text-zinc-400 mb-0.5">b. Di Kelas</p>
                                    <p class="font-medium text-zinc-800 dark:text-zinc-200">{{ $kelas }}</p>
                                </div>
                            </div>
                        </li>

                        {{-- 6. Nama Orang Tua --}}
                        <li class="flex gap-3">
                            <span class="font-bold text-zinc-300 dark:text-zinc-600 text-sm w-5 shrink-0 pt-0.5">6.</span>
                            <div class="flex-1 min-w-0 space-y-1">
                                <p class="text-[11px] text-zinc-400">Nama Orang Tua</p>
                                <p class="font-medium text-zinc-800 dark:text-zinc-200">a. Ayah &nbsp;: {{ $namaAyah }}</p>
                                <p class="font-medium text-zinc-800 dark:text-zinc-200">b. Ibu &nbsp;&nbsp;&nbsp;: {{ $namaIbu }}</p>
                            </div>
                        </li>

                        {{-- 7. Telp./HP --}}
                        <li class="flex gap-3">
                            <span class="font-bold text-zinc-300 dark:text-zinc-600 text-sm w-5 shrink-0 pt-0.5">7.</span>
                            <div class="flex-1 min-w-0">
                                <p class="text-[11px] text-zinc-400 mb-0.5">Telp./HP</p>
                                @if ($generus->parent_phone)
                                    <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $generus->parent_phone) }}"
                                       target="_blank"
                                       class="inline-flex items-center gap-1.5 font-medium text-emerald-600 dark:text-emerald-400 hover:underline">
                                        <svg class="size-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z"/>
                                        </svg>
                                        {{ $generus->parent_phone }}
                                    </a>
                                @else
                                    <p class="text-zinc-400 dark:text-zinc-500 italic text-sm">— belum diisi —</p>
                                @endif
                            </div>
                        </li>

                    </ol>

                    {{-- Tanda tangan Kepala TPA --}}
                    <div class="mt-10 flex justify-end">
                        <div class="text-center w-52">
                            <p class="text-sm text-zinc-500 dark:text-zinc-400">
                                {{-- {{ $generus->location->name ?? 'Kediri' }}, {{ $tglCetak }} --}}
                                {{ 'Kediri' }}, {{ $tglCetak }}
                            </p>
                            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-0.5">Kepala TPA</p>
                            <div class="my-12 border-b border-dashed border-zinc-300 dark:border-zinc-600"></div>
                            <p class="text-sm font-semibold text-zinc-800 dark:text-zinc-200">
                                {{ $tpaHead?->name ?? '................................' }}
                            </p>
                        </div>
                    </div>

                </div>{{-- kolom kanan --}}
            </div>{{-- grid --}}
        </div>{{-- card --}}

        {{-- Tombol bawah --}}
        <div class="flex flex-col sm:flex-row justify-between gap-3">
            <a href="{{ $backRoute }}"
               class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl
                      bg-zinc-100 hover:bg-zinc-200 dark:bg-zinc-800 dark:hover:bg-zinc-700
                      text-zinc-700 dark:text-zinc-300 text-sm font-semibold
                      transition-colors no-underline">
                ← Kembali ke Daftar
            </a>
            
            {{-- Hapus target="_blank" pada baris di bawah ini --}}
            <a href="{{ $previewRoute }}"
               class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl
                      bg-primary hover:bg-primary-dark text-white text-sm font-semibold
                      transition-colors no-underline">
                🖨️ Preview Biodata
            </a>
        </div>

    </div>{{-- max-w container --}}

</x-layouts.app>
