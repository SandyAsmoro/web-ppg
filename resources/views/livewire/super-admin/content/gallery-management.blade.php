<div class="flex h-full w-full flex-1 flex-col gap-4 lg:gap-8">
    {{-- HEADER --}}
    <div class="flex items-center justify-between">
        <div>
            <flux:heading size="lg" class="lg:text-xl">Galeri Kegiatan</flux:heading>
            <flux:subheading>Kelola dokumentasi kegiatan dan acara.</flux:subheading>
        </div>

        <flux:button wire:click="create" variant="primary" icon="plus"
            class="max-sm:!px-3 max-sm:!w-10 max-sm:[&_span]:hidden">
            <span class="hidden sm:inline">Tambah Galeri</span>
        </flux:button>
    </div>

    {{-- ================= DESKTOP VIEW (TABLE) ================= --}}
    <div class="hidden lg:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
        <div class="relative w-full overflow-auto">
            <table class="w-full text-left text-sm text-zinc-600 dark:text-zinc-400">
                <thead class="bg-zinc-50 text-xs uppercase text-zinc-500 dark:bg-zinc-900 dark:text-zinc-400">
                    <tr>
                        <th class="px-6 py-4 font-medium w-16">No</th>
                        <th class="px-6 py-4 font-medium">Cover</th>
                        <th class="px-6 py-4 font-medium">Informasi Kegiatan</th>
                        <th class="px-6 py-4 font-medium">Kategori</th>
                        <th class="px-6 py-4 font-medium">Jumlah Foto</th>
                        <th class="px-6 py-4 font-medium text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">
                    @forelse($galleries as $item)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                            <td class="px-6 py-4 font-medium text-zinc-500">
                                {{ $galleries->firstItem() + $loop->index }}
                            </td>

                            <td class="px-6 py-4 whitespace-nowrap">
                                <div
                                    class="h-12 w-16 overflow-hidden rounded-lg bg-zinc-100 border border-zinc-200 dark:bg-zinc-800 dark:border-zinc-700 relative">
                                    @if ($item->images->count() > 0)
                                        <img src="{{ Storage::url($item->images->first()->image_path) }}"
                                            class="h-full w-full object-cover" loading="lazy">
                                    @else
                                        <div class="flex h-full w-full items-center justify-center text-zinc-400">
                                            <flux:icon icon="photo" class="size-5" />
                                        </div>
                                    @endif
                                </div>
                            </td>

                            <td class="px-6 py-4">
                                <div class="font-medium text-zinc-900 dark:text-white">{{ $item->title }}</div>
                                <div class="text-xs text-zinc-500 flex items-center gap-1 mt-0.5">
                                    <flux:icon icon="calendar-days" class="size-3" />
                                    {{ $item->date->format('d M Y') }}
                                </div>
                            </td>

                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex flex-col items-start gap-1">
                                    <span
                                        class="inline-flex items-center rounded-md bg-zinc-100 px-2 py-1 text-xs font-medium text-zinc-600 ring-1 ring-inset ring-zinc-500/10 dark:bg-zinc-800 dark:text-zinc-400 dark:ring-zinc-700/30">
                                        {{ ucfirst($item->category) }}
                                    </span>
                                </div>
                            </td>

                            <td class="px-6 py-4 whitespace-nowrap">
                                <span
                                    class="inline-flex items-center rounded-md bg-blue-50 px-2 py-1 text-xs font-medium text-blue-700 ring-1 ring-inset ring-blue-700/10 dark:bg-blue-900/30 dark:text-blue-400 dark:ring-blue-400/30">
                                    {{ $item->images->count() }} Foto
                                </span>
                            </td>

                            <td class="px-6 py-4 text-end">
                                <div class="flex justify-end gap-2">
                                    <flux:button wire:click="view({{ $item->id }})" size="sm" icon="eye"
                                        variant="ghost" class="text-amber-500 hover:text-amber-600" />

                                    <flux:button wire:click="edit({{ $item->id }})" size="sm"
                                        icon="pencil-square" variant="ghost"
                                        class="text-zinc-500 hover:text-blue-600" />

                                    <flux:button wire:confirm="Hapus galeri ini beserta seluruh fotonya?"
                                        wire:click="delete({{ $item->id }})" size="sm" icon="trash"
                                        variant="ghost" class="text-red-500 hover:text-red-600" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-zinc-500">Belum ada galeri kegiatan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- MOBILE & TABLET VIEW (CARDS) --}}
    {{-- Style disamakan dengan User Management Mobile (Padding 5, Footer Abu-abu Full Width) --}}
    <div class="flex flex-col gap-6 lg:hidden">
        @forelse($galleries as $item)
            <div
                class="relative flex flex-col rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900 p-5">

                <span
                    class="absolute top-4 right-4 text-xs font-bold text-zinc-300 dark:text-zinc-600 z-10 bg-white/50 dark:bg-black/50 px-2 rounded backdrop-blur-sm">
                    #{{ $galleries->firstItem() + $loop->index }}
                </span>

                {{-- Image Area (Negative margin top/x to fill width like a cover, but inside p-5 container) --}}
                <div
                    class="-mx-5 -mt-5 mb-4 relative h-40 bg-zinc-100 dark:bg-zinc-800 border-b border-zinc-100 dark:border-zinc-800 rounded-t-xl overflow-hidden">
                    @if ($item->images->count() > 0)
                        <img src="{{ Storage::url($item->images->first()->image_path) }}"
                            class="h-full w-full object-cover" loading="lazy">
                    @else
                        <div class="flex h-full w-full items-center justify-center text-zinc-400">
                            <flux:icon icon="photo" class="size-10 opacity-50" />
                        </div>
                    @endif

                    {{-- Badge Category overlaid on image --}}
                    <div class="absolute bottom-2 left-3">
                        <span
                            class="inline-flex items-center rounded-md bg-white/90 backdrop-blur-sm px-2 py-1 text-xs font-medium text-zinc-700 shadow-sm dark:bg-zinc-900/80 dark:text-zinc-300">
                            {{ ucfirst($item->category) }}
                        </span>
                    </div>
                </div>

                {{-- Content --}}
                <div class="mb-4">
                    <h3 class="font-bold text-zinc-900 dark:text-white text-lg leading-tight mb-1 line-clamp-2">
                        {{ $item->title }}
                    </h3>
                    <div class="flex items-center gap-1.5 text-xs text-zinc-500 dark:text-zinc-400 mb-2">
                        <flux:icon icon="calendar-days" class="size-3.5" />
                        {{ $item->date->format('d M Y') }}
                    </div>
                    <p class="text-sm text-zinc-600 dark:text-zinc-400 line-clamp-2">
                        {{ $item->description ?: 'Tidak ada deskripsi.' }}
                    </p>
                </div>

                {{-- Tags/Counts --}}
                <div class="flex flex-wrap gap-2 mb-2">
                    <span
                        class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-1 text-xs font-medium text-blue-700 dark:bg-blue-900/30 dark:text-blue-400">
                        <flux:icon icon="photo" class="size-3 mr-1" />
                        {{ $item->images->count() }} Foto
                    </span>
                </div>

                {{-- Footer Aksi (Identik dengan User Management) --}}
                <div
                    class="mt-auto flex items-center justify-between border-t border-zinc-100 bg-zinc-50/50 px-4 py-3 dark:border-zinc-700/50 dark:bg-zinc-800/50 -mx-5 -mb-5 rounded-b-xl">
                    <span class="text-[10px] text-zinc-400 uppercase font-semibold tracking-wider">Aksi</span>
                    <div class="flex gap-3">
                        <button wire:click="view({{ $item->id }})" class="text-amber-500 hover:text-amber-600">
                            <flux:icon icon="eye" class="size-5" />
                        </button>

                        <button wire:click="edit({{ $item->id }})" class="text-zinc-500 hover:text-blue-600">
                            <flux:icon icon="pencil-square" class="size-5" />
                        </button>

                        <button wire:click="delete({{ $item->id }})" wire:confirm="Hapus galeri ini?"
                            class="text-red-500 hover:text-red-600">
                            <flux:icon icon="trash" class="size-5" />
                        </button>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full py-12 text-center text-zinc-500">Belum ada galeri kegiatan.</div>
        @endforelse
    </div>

    @if (method_exists($galleries, 'links'))
        <div class="mt-4">
            {{ $galleries->links() }}
        </div>
    @endif

    {{-- ================= MODAL FORM (CREATE / EDIT) ================= --}}
    <x-modal-form show="modalOpen" :title="$isEdit ? 'Edit Galeri' : 'Buat Galeri Baru'" action="{{ $isEdit ? 'update' : 'store' }}"
        cancelAction="cancel">

        <flux:input wire:model="title" label="Judul Kegiatan" placeholder="Contoh: Festival Anak Sholeh" />

        <div class="grid grid-cols-2 gap-4">
            <flux:input wire:model="date" type="date" label="Tanggal Pelaksanaan" />

            <flux:select wire:model="category" label="Kategori" placeholder="Pilih Kategori...">
                <flux:select.option value="kegiatan">Kegiatan</flux:select.option>
                <flux:select.option value="pengajian">Pengajian</flux:select.option>
                <flux:select.option value="sosial">Sosial</flux:select.option>
            </flux:select>
        </div>

        <flux:textarea wire:model="description" label="Deskripsi Singkat" rows="3"
            placeholder="Deskripsi mengenai kegiatan ini..." />

        {{-- UPLOAD AREA (MULTIPLE) --}}
        <div class="space-y-3 pt-4 border-t border-zinc-100 dark:border-zinc-700">

            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-2">
                <div>
                    <flux:heading size="sm">Foto Dokumentasi</flux:heading>
                    <div class="text-xs text-zinc-500 mt-1.5 space-y-1">
                        {{-- PERUBAHAN TEKS INFORMASI --}}
                        <p class="flex items-center gap-1.5">
                            <span class="w-1 h-1 rounded-full bg-zinc-400"></span>
                            Max: <strong class="text-red-600 dark:text-red-400">2MB / foto</strong>.
                        </p>
                        <p class="flex items-center gap-1.5">
                            <span class="w-1 h-1 rounded-full bg-zinc-400"></span>
                            Format: jpg, jpeg, png, webp.
                        </p>
                    </div>
                </div>

                <div class="flex gap-2">
                    {{-- TOMBOL PREVIEW (Biarkan Tetap Sama) --}}
                    @if (count($photos) > 0)
                        <button type="button" wire:click="$toggle('previewModalOpen')"
                            class="flex items-center gap-2 px-3 py-1.5 rounded-lg border border-zinc-200 bg-zinc-50 hover:bg-zinc-100 hover:border-zinc-300 transition-all dark:bg-zinc-800 dark:border-zinc-700">
                            <flux:icon icon="eye" class="size-4 text-zinc-600 dark:text-zinc-400" />
                            <div class="flex flex-col items-start">
                                <span class="text-[10px] font-semibold text-zinc-900 dark:text-zinc-100">Preview</span>
                                <span class="text-[9px] text-zinc-500">{{ count($photos) }} Foto</span>
                            </div>
                        </button>
                    @endif

                    {{-- TOMBOL KOMPRES (Biarkan Tetap Sama) --}}
                    <a href="https://www.iloveimg.com/id/kompres-gambar" target="_blank" rel="noopener noreferrer"
                        class="group flex items-center gap-2 px-3 py-1.5 rounded-lg border border-zinc-200 bg-white shadow-sm hover:border-blue-300 hover:bg-blue-50 transition-all dark:bg-zinc-800 dark:border-zinc-700 dark:hover:bg-zinc-700">
                        {{-- Icon SVG Code ... --}}
                        <div
                            class="p-1 bg-blue-100 text-blue-600 rounded-md group-hover:bg-blue-200 transition-colors">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"
                                class="size-3.5">
                                <path fill-rule="evenodd"
                                    d="M4.25 2A2.25 2.25 0 0 0 2 4.25v2.5a.75.75 0 0 0 1.5 0v-2.5a.75.75 0 0 1 .75-.75h2.5a.75.75 0 0 0 0-1.5h-2.5ZM13.5 2a.75.75 0 0 0 0 1.5h2.5a.75.75 0 0 1 .75.75v2.5a.75.75 0 0 0 1.5 0v-2.5A2.25 2.25 0 0 0 16 2h-2.5Zm-5.03 3.22a.75.75 0 0 0-1.06 1.06l.97.97h-2.13a.75.75 0 0 0 0 1.5h2.13l-.97.97a.75.75 0 1 0 1.06 1.06l2.25-2.25a.75.75 0 0 0 0-1.06l-2.25-2.25ZM5.5 11.25a.75.75 0 0 0-.75.75v2.5a.75.75 0 0 1-.75.75h-2.5a.75.75 0 0 0 0 1.5h2.5A2.25 2.25 0 0 0 6.25 14.5v-2.5a.75.75 0 0 0-.75-.75Zm12.5 2.5a.75.75 0 0 0-1.5 0v2.5a.75.75 0 0 1-.75.75h-2.5a.75.75 0 0 0 0 1.5h2.5A2.25 2.25 0 0 0 18 16.25v-2.5Z"
                                    clip-rule="evenodd" />
                            </svg>
                        </div>
                        <div class="flex flex-col">
                            <span
                                class="text-[10px] font-semibold text-zinc-900 dark:text-zinc-100 group-hover:text-blue-700">File
                                Besar?</span>
                            <span class="text-[9px] text-zinc-500 group-hover:text-blue-600">Kompres Gratis
                                &nearr;</span>
                        </div>
                    </a>
                </div>
            </div>

            <div class="relative">
                {{-- PERUBAHAN ATTRIBUTE ACCEPT --}}
                <input type="file" wire:model="uploads" multiple
                    class="block w-full text-sm text-zinc-500
                    file:mr-4 file:py-2 file:px-4
                    file:rounded-full file:border-0
                    file:text-sm file:font-semibold
                    file:bg-blue-50 file:text-blue-700 dark:file:bg-blue-900/30 dark:file:text-blue-300
                    hover:file:bg-blue-100 transition-colors
                    cursor-pointer
                    border border-zinc-200 dark:border-zinc-700 rounded-lg p-1"
                    accept="image/png, image/jpeg, image/jpg, image/webp, image/gif, image/svg+xml, image/x-icon" />

                <div wire:loading wire:target="uploads"
                    class="text-xs text-blue-500 mt-2 font-medium flex items-center gap-2">
                    <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none"
                        viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                            stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor"
                            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                        </path>
                    </svg>
                    Sedang memproses foto...
                </div>

                {{--
                   Hapus @error('uploads.*') di sini karena kita sudah menangani
                   error lewat notifikasi (toast) di backend.
                --}}
            </div>

            {{-- PREVIEW FOTO BARU (DIAMBIL DARI $photos) --}}
            @if ($photos)
                <div
                    class="mt-4 p-3 bg-zinc-50 dark:bg-zinc-800/50 rounded-xl border border-zinc-100 dark:border-zinc-700">
                    <p class="text-xs font-bold text-zinc-500 mb-2 uppercase tracking-wider">Akan diupload
                        ({{ count($photos) }}):</p>
                    <div class="flex gap-2 overflow-x-auto pb-2 custom-scrollbar">
                        @foreach ($photos as $photo)
                            <div
                                class="relative shrink-0 w-24 h-24 rounded-lg overflow-hidden border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 shadow-sm">
                                @php
                                    $ext = strtolower($photo->extension());
                                    $isPreviewable = in_array($ext, [
                                        'jpg',
                                        'jpeg',
                                        'png',
                                        'webp',
                                        'gif',
                                        'bmp',
                                        'svg',
                                    ]);
                                @endphp

                                @if ($isPreviewable)
                                    <img src="{{ $photo->temporaryUrl() }}" class="w-full h-full object-cover">
                                @else
                                    <div
                                        class="flex flex-col h-full w-full items-center justify-center text-zinc-400 p-2 text-center">
                                        <flux:icon icon="document" class="size-6 mb-1" />
                                        <span class="text-[10px] font-bold uppercase">{{ $ext }}</span>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- FOTO LAMA (EXISTING) --}}
            @if ($isEdit && count($existingPhotos) > 0)
                <div class="mt-4 pt-4 border-t border-zinc-200 dark:border-zinc-700">
                    <p class="text-xs font-bold text-zinc-500 mb-2 uppercase tracking-wider">Foto Tersimpan:</p>
                    <div class="grid grid-cols-4 sm:grid-cols-5 gap-3">
                        @foreach ($existingPhotos as $img)
                            <div
                                class="relative group w-full aspect-square rounded-lg overflow-hidden border border-zinc-200 dark:border-zinc-700 shadow-sm">
                                <img src="{{ Storage::url($img->image_path) }}" class="w-full h-full object-cover">

                                <button type="button" wire:click="confirmDeletePhoto({{ $img->id }})"
                                    class="absolute top-1 right-1 bg-white/90 text-red-600 p-1.5 rounded-md opacity-0 group-hover:opacity-100 transition-opacity shadow-sm hover:bg-red-50">
                                    <flux:icon icon="trash" class="size-4" />
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </x-modal-form>

    {{-- MODAL PREVIEW UPLOAD FULL --}}
    <flux:modal wire:model="previewModalOpen" class="min-w-[600px] md:min-w-[800px]">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Preview Upload</flux:heading>
                <flux:subheading>Menampilkan {{ count($photos) }} foto yang akan diunggah.</flux:subheading>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-3 gap-4 max-h-[60vh] overflow-y-auto pr-2 custom-scrollbar">
                @foreach ($photos as $index => $photo)
                    <div
                        class="relative group aspect-square rounded-xl overflow-hidden border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-800">
                        @php
                            $ext = strtolower($photo->extension());
                            $isPreviewable = in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp', 'svg']);
                        @endphp

                        @if ($isPreviewable)
                            <img src="{{ $photo->temporaryUrl() }}" class="w-full h-full object-cover">
                        @else
                            <div
                                class="flex flex-col h-full w-full items-center justify-center text-zinc-400 p-4 text-center">
                                <flux:icon icon="document" class="size-10 mb-2" />
                                <span class="text-xs font-bold uppercase">{{ $ext }}</span>
                            </div>
                        @endif

                        <button type="button" wire:click="removePhoto({{ $index }})"
                            class="absolute top-2 right-2 bg-red-500 text-white p-1.5 rounded-lg opacity-0 group-hover:opacity-100 transition-all hover:bg-red-600 shadow-sm">
                            <flux:icon icon="x-mark" class="size-4" />
                        </button>

                        <span
                            class="absolute bottom-2 left-2 bg-black/50 text-white text-[10px] px-2 py-0.5 rounded-md backdrop-blur-sm">
                            #{{ $index + 1 }}
                        </span>
                    </div>
                @endforeach
            </div>

            <div class="flex justify-end pt-4 border-t border-zinc-100 dark:border-zinc-700">
                <flux:button wire:click="$toggle('previewModalOpen')">Tutup Preview</flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- ================= MODAL VIEW GALLERY (READ ONLY) ================= --}}
    <flux:modal wire:model="viewModalOpen" class="w-full sm:w-auto sm:min-w-[600px] md:min-w-[900px] !max-h-[90vh]">

        @if ($selectedGallery)
            <div class="space-y-4 sm:space-y-6">
                {{-- Header Section: Flex col di mobile agar rapi jika judul panjang --}}
                <div class="flex flex-col sm:flex-row sm:justify-between sm:items-start gap-2 sm:gap-4">
                    <div class="w-full">
                        <flux:heading size="lg" class="leading-snug text-lg sm:text-xl">
                            {{ $selectedGallery->title }}
                        </flux:heading>

                        <div
                            class="flex flex-wrap items-center gap-2 sm:gap-3 mt-1.5 text-xs sm:text-sm text-zinc-500">
                            <span class="flex items-center gap-1.5">
                                <flux:icon icon="calendar-days" class="size-3.5 sm:size-4" />
                                {{ $selectedGallery->date->format('d M Y') }}
                            </span>
                            <span class="hidden sm:inline">&bull;</span>
                            <flux:badge size="sm" color="zinc" class="max-sm:scale-90 max-sm:origin-left">
                                {{ ucfirst($selectedGallery->category) }}
                            </flux:badge>
                        </div>
                    </div>
                </div>

                {{-- Description Box --}}
                @if ($selectedGallery->description)
                    <div
                        class="p-3 sm:p-4 bg-zinc-50 dark:bg-zinc-800 rounded-xl text-xs sm:text-sm text-zinc-600 dark:text-zinc-300 border border-zinc-100 dark:border-zinc-700 leading-relaxed">
                        {{ $selectedGallery->description }}
                    </div>
                @endif

                {{-- Image Grid Section --}}
                <div>
                    <div class="flex items-center justify-between mb-2 sm:mb-3">
                        <flux:heading size="sm">
                            Dokumentasi <span
                                class="text-zinc-400 font-normal">({{ $selectedGallery->images->count() }})</span>
                        </flux:heading>
                    </div>

                    @if ($selectedGallery->images->count() > 0)
                        {{-- Grid disesuaikan: gap lebih kecil di mobile, height responsif --}}
                        <div
                            class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-2 sm:gap-4 max-h-[50vh] sm:max-h-[60vh] overflow-y-auto pr-1 sm:pr-2 custom-scrollbar">
                            @foreach ($selectedGallery->images as $img)
                                <div wire:click="openZoom('{{ Storage::url($img->image_path) }}')"
                                    class="group relative aspect-square rounded-lg sm:rounded-xl overflow-hidden bg-zinc-100 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 cursor-zoom-in">

                                    <img src="{{ Storage::url($img->image_path) }}"
                                        class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-110"
                                        loading="lazy">

                                    {{-- Hover Icon (Hidden on mobile touch, visible on desktop hover) --}}
                                    <div
                                        class="absolute inset-0 flex items-center justify-center bg-black/20 opacity-0 group-hover:opacity-100 transition-opacity duration-300">
                                        <flux:icon icon="magnifying-glass-plus"
                                            class="text-white size-6 sm:size-8 drop-shadow-md" />
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div
                            class="text-center py-8 sm:py-12 bg-zinc-50 dark:bg-zinc-800/50 rounded-xl border border-dashed border-zinc-200 dark:border-zinc-700">
                            <flux:icon icon="photo" class="size-8 sm:size-10 text-zinc-300 mx-auto mb-2" />
                            <p class="text-zinc-500 text-xs sm:text-sm">Belum ada foto yang diupload.</p>
                        </div>
                    @endif
                </div>

                {{-- Footer Actions --}}
                <div
                    class="flex flex-col-reverse sm:flex-row justify-end gap-2 sm:gap-3 pt-4 border-t border-zinc-100 dark:border-zinc-700">
                    <flux:button wire:click="$set('viewModalOpen', false)" class="w-full sm:w-auto justify-center">
                        Tutup
                    </flux:button>
                    <flux:button wire:click="edit({{ $selectedGallery->id }})" icon="pencil-square"
                        variant="primary" class="w-full sm:w-auto justify-center">
                        Edit Galeri
                    </flux:button>
                </div>
            </div>
        @endif
    </flux:modal>

    {{-- ================= MODAL KONFIRMASI HAPUS FOTO ================= --}}
    <flux:modal wire:model="confirmDeletePhotoModalOpen" class="min-w-[22rem]">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Hapus Foto?</flux:heading>
                <flux:subheading>Apakah Anda yakin ingin menghapus foto ini secara permanen?</flux:subheading>
            </div>

            <div class="flex justify-end gap-2">
                <flux:button wire:click="$set('confirmDeletePhotoModalOpen', false)" variant="ghost">
                    Batal
                </flux:button>
                <flux:button wire:click="deletePhotoConfirmed" variant="danger">
                    Hapus
                </flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- ================= MODAL ZOOM FOTO ================= --}}
    <flux:modal wire:model="zoomModalOpen"
        class="min-w-[90vw] md:min-w-[80vw] lg:min-w-[1000px] p-0 overflow-hidden bg-transparent border-0 shadow-none">
        <div class="relative w-full h-full flex items-center justify-center p-4">

            @if ($zoomedImageUrl)
                {{-- Gambar Full Size --}}
                <img src="{{ $zoomedImageUrl }}"
                    class="max-w-full max-h-[85vh] object-contain rounded-lg shadow-2xl ring-1 ring-white/10">
            @endif
        </div>
    </flux:modal>

    <style>
        .custom-scrollbar::-webkit-scrollbar {
            height: 6px;
        }

        .custom-scrollbar::-webkit-scrollbar-track {
            background: transparent;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #d4d4d8;
            border-radius: 10px;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            background: #a1a1aa;
        }

        .dark .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #4b5563;
        }
    </style>
</div>
