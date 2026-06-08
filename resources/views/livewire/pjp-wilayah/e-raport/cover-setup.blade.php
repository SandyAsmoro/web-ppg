<x-layouts.app title="Pengaturan Cover Raport">

    <div class="flex flex-col gap-6 max-w-3xl mx-auto">

        {{-- ── PAGE HEADER ──────────────────────────────────────────────────── --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
            <div>
                <h1 class="text-xl md:text-2xl font-bold text-zinc-800 dark:text-zinc-100">
                    {{ $setting ? 'Perbarui Pengaturan Cover' : 'Atur Cover Raport' }}
                </h1>
                <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">
                    {{ $setting
                        ? 'Ubah logo, nama, atau alamat instansi yang tercetak pada cover raport santri.'
                        : 'Atur logo dan identitas instansi yang akan tercetak pada cover raport semua santri Anda.' }}
                </p>
            </div>
            <flux:button
                href="{{ $backRoute }}"
                variant="ghost"
                icon="arrow-left"
                class="w-full sm:w-auto justify-center sm:justify-start shrink-0">
                Kembali
            </flux:button>
        </div>

        {{-- ── INFO: sudah pernah diatur ──────────────────────────────────── --}}
        @if ($setting)
            <div class="bg-emerald-50 dark:bg-emerald-900/20
                border border-emerald-200 dark:border-emerald-800 rounded-xl p-4">
                <p class="text-sm text-emerald-700 dark:text-emerald-400 flex items-start gap-2">
                    <flux:icon.check-circle class="size-4 shrink-0 mt-0.5" />
                    <span>
                        Pengaturan cover sudah tersimpan. Anda bisa memperbarui data di bawah ini
                        kapan saja — perubahan akan langsung berlaku untuk download berikutnya.
                    </span>
                </p>
            </div>
        @else
            <div class="bg-cyan-50 dark:bg-cyan-900/20
                border border-cyan-200 dark:border-cyan-800 rounded-xl p-4">
                <p class="text-sm text-cyan-700 dark:text-cyan-400 flex items-start gap-2">
                    <flux:icon.information-circle class="size-4 shrink-0 mt-0.5" />
                    <span>
                        Pengaturan ini hanya perlu dilakukan <strong>sekali</strong>. Setelah disimpan,
                        setiap cover PDF yang diunduh akan otomatis menggunakan data di bawah ini.
                    </span>
                </p>
            </div>
        @endif

        {{-- ── FORM ─────────────────────────────────────────────────────────── --}}
        <form method="POST" action="{{ $saveRoute }}" enctype="multipart/form-data"
              x-data="{
                  logoOption: '{{ $setting && $setting->logo_path ? 'custom' : 'default' }}',
                  namaOption: '{{ $setting && $setting->nama_instansi ? 'custom' : 'default' }}'
              }">
            @csrf

            {{-- ── SEKSI 1: LOGO INSTANSI ──────────────────────────────────── --}}
            <div class="bg-white dark:bg-zinc-900 rounded-xl shadow-sm
                border border-zinc-200 dark:border-zinc-700 overflow-hidden mb-4">

                <div class="flex items-center gap-3 px-5 py-4
                    border-b border-zinc-100 dark:border-zinc-800
                    bg-zinc-50 dark:bg-zinc-800/50">
                    <flux:icon.photo class="size-4 text-zinc-400 dark:text-zinc-500 shrink-0" />
                    <h2 class="font-semibold text-zinc-800 dark:text-zinc-100 text-base leading-none">
                        Logo Instansi
                    </h2>
                </div>

                <div class="p-5 space-y-3">

                    {{-- Opsi: Logo default --}}
                    <label class="flex items-start gap-3 p-4 rounded-xl border cursor-pointer transition-colors"
                        :class="logoOption === 'default'
                            ? 'border-primary bg-primary/5 dark:bg-primary/10'
                            : 'border-zinc-200 dark:border-zinc-700 hover:border-zinc-300 dark:hover:border-zinc-600'">
                        <input type="radio" name="logo_option" value="default"
                            x-model="logoOption"
                            class="mt-0.5 shrink-0 accent-primary" />
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-zinc-800 dark:text-zinc-100">
                                Gunakan logo default sistem
                            </p>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5">
                                Logo dari
                                <code class="bg-zinc-100 dark:bg-zinc-800 text-zinc-600 dark:text-zinc-300
                                    px-1 py-0.5 rounded text-[11px]">public/images/logo.svg</code>
                            </p>
                        </div>
                    </label>

                    {{-- Opsi: Logo custom --}}
                    <label class="flex items-start gap-3 p-4 rounded-xl border cursor-pointer transition-colors"
                        :class="logoOption === 'custom'
                            ? 'border-primary bg-primary/5 dark:bg-primary/10'
                            : 'border-zinc-200 dark:border-zinc-700 hover:border-zinc-300 dark:hover:border-zinc-600'">
                        <input type="radio" name="logo_option" value="custom"
                            x-model="logoOption"
                            class="mt-0.5 shrink-0 accent-primary" />
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-zinc-800 dark:text-zinc-100">
                                Unggah logo sendiri
                            </p>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5">
                                Format: JPG, PNG (maks. 2 MB)
                            </p>
                        </div>
                    </label>

                    {{-- Preview logo yang sudah ada (jika pernah upload) --}}
                    @if ($setting && $setting->logo_path)
                        <div x-show="logoOption === 'custom'" x-cloak
                            class="flex items-center gap-3 p-3 rounded-xl
                                bg-zinc-50 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700">
                            <img src="{{ $setting->logoUrl() }}"
                                alt="Logo tersimpan"
                                class="size-14 object-contain rounded-lg
                                    bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-700 p-1 shrink-0" />
                            <div class="min-w-0">
                                <p class="text-xs font-semibold text-zinc-700 dark:text-zinc-300">Logo saat ini</p>
                                <p class="text-xs text-zinc-400 dark:text-zinc-500 mt-0.5 truncate">
                                    {{ basename($setting->logo_path) }}
                                </p>
                                <p class="text-xs text-zinc-400 dark:text-zinc-500 mt-0.5">
                                    Unggah file baru di bawah untuk mengganti.
                                </p>
                            </div>
                        </div>
                    @endif

                    {{-- Input file — tampil saat custom dipilih --}}
                    <div x-show="logoOption === 'custom'" x-transition x-cloak class="pt-1">
                        <input type="file" name="logo_custom" accept="image/*"
                            class="block w-full text-sm text-zinc-500 dark:text-zinc-400
                                file:mr-3 file:py-2 file:px-4
                                file:rounded-full file:border-0
                                file:text-sm file:font-semibold
                                file:bg-primary/10 file:text-primary
                                hover:file:bg-primary/20
                                cursor-pointer" />
                        @error('logo_custom')
                            <span class="text-danger-600 dark:text-danger-400 text-xs mt-1 block">
                                {{ $message }}
                            </span>
                        @enderror
                    </div>
                </div>
            </div>

            {{-- ── SEKSI 2: NAMA & ALAMAT INSTANSI ──────────────────────────── --}}
            <div class="bg-white dark:bg-zinc-900 rounded-xl shadow-sm
                border border-zinc-200 dark:border-zinc-700 overflow-hidden mb-6">

                <div class="flex items-center gap-3 px-5 py-4
                    border-b border-zinc-100 dark:border-zinc-800
                    bg-zinc-50 dark:bg-zinc-800/50">
                    <flux:icon.building-office class="size-4 text-zinc-400 dark:text-zinc-500 shrink-0" />
                    <h2 class="font-semibold text-zinc-800 dark:text-zinc-100 text-base leading-none">
                        Nama &amp; Alamat Instansi
                    </h2>
                </div>

                <div class="p-5 space-y-5">

                    {{-- Pilihan nama --}}
                    <div class="space-y-3">

                        <label class="flex items-start gap-3 p-4 rounded-xl border cursor-pointer transition-colors"
                            :class="namaOption === 'default'
                                ? 'border-primary bg-primary/5 dark:bg-primary/10'
                                : 'border-zinc-200 dark:border-zinc-700 hover:border-zinc-300 dark:hover:border-zinc-600'">
                            <input type="radio" name="nama_instansi_option" value="default"
                                x-model="namaOption"
                                class="mt-0.5 shrink-0 accent-primary" />
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-zinc-800 dark:text-zinc-100">
                                    Gunakan nama instansi default
                                </p>
                                <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5">
                                    Akan tercetak:
                                    <span class="font-semibold text-zinc-700 dark:text-zinc-300">
                                        {{ $defaultNamaInstansi }}
                                    </span>
                                </p>
                            </div>
                        </label>

                        <label class="flex items-start gap-3 p-4 rounded-xl border cursor-pointer transition-colors"
                            :class="namaOption === 'custom'
                                ? 'border-primary bg-primary/5 dark:bg-primary/10'
                                : 'border-zinc-200 dark:border-zinc-700 hover:border-zinc-300 dark:hover:border-zinc-600'">
                            <input type="radio" name="nama_instansi_option" value="custom"
                                x-model="namaOption"
                                class="mt-0.5 shrink-0 accent-primary" />
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-zinc-800 dark:text-zinc-100">
                                    Tulis nama instansi sendiri
                                </p>
                                <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5">
                                    Ketik nama yang ingin dicetak pada cover.
                                </p>
                            </div>
                        </label>

                        <div x-show="namaOption === 'custom'" x-transition x-cloak>
                            <flux:input
                                name="nama_instansi_custom"
                                placeholder="Contoh: TPA Bina Generus"
                                value="{{ old('nama_instansi_custom', $setting?->nama_instansi ?? '') }}"
                                class="w-full" />
                            @error('nama_instansi_custom')
                                <span class="text-danger-600 dark:text-danger-400 text-xs mt-1 block">
                                    {{ $message }}
                                </span>
                            @enderror
                        </div>
                    </div>

                    <hr class="border-zinc-100 dark:border-zinc-800" />

                    {{-- Alamat --}}
                    <flux:field>
                        <flux:label>
                            Alamat Instansi
                            <span class="text-red-500 font-semibold ml-0.5">*</span>
                        </flux:label>
                        <flux:textarea
                            name="alamat_instansi"
                            rows="2"
                            required
                            placeholder="Contoh: Kelurahan Mrican, Kec. Mojoroto, Kota Kediri"
                            value="{{ old('alamat_instansi', $setting?->alamat_instansi ?? '') }}" />
                        <flux:description>
                            Format: Desa/Kelurahan, Kecamatan, Kota/Kab.
                        </flux:description>
                        @error('alamat_instansi')
                            <span class="text-danger-600 dark:text-danger-400 text-xs mt-1 block">
                                {{ $message }}
                            </span>
                        @enderror
                    </flux:field>
                </div>
            </div>

            {{-- ── TOMBOL AKSI ──────────────────────────────────────────────── --}}
            <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3 pb-8">
                <flux:button
                    href="{{ $backRoute }}"
                    variant="ghost"
                    class="w-full sm:w-auto justify-center">
                    Batal
                </flux:button>
                <flux:button
                    type="submit"
                    variant="primary"
                    icon="check"
                    class="w-full sm:w-auto justify-center">
                    {{ $setting ? 'Perbarui Pengaturan' : 'Simpan Pengaturan' }}
                </flux:button>
            </div>

        </form>
    </div>

</x-layouts.app>
