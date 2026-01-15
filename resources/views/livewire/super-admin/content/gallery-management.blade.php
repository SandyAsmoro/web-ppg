<div class="flex h-full w-full flex-1 flex-col gap-8">
    <div class="flex items-center justify-between">
        <div>
            <flux:heading size="xl">Galeri Kegiatan</flux:heading>
            <flux:subheading>Kelola dokumentasi kegiatan dengan dukungan banyak foto.</flux:subheading>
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
                <thead
                    class="bg-zinc-50 text-xs uppercase text-zinc-500 dark:bg-zinc-900/50 dark:text-zinc-400 border-b border-zinc-200 dark:border-zinc-700">
                    <tr>
                        <th scope="col" class="px-6 py-4 font-medium w-16">No</th>
                        <th scope="col" class="px-6 py-4 font-medium">Cover</th>
                        <th scope="col" class="px-6 py-4 font-medium">Judul & Tanggal</th>
                        <th scope="col" class="px-6 py-4 font-medium">Kategori</th>
                        <th scope="col" class="px-6 py-4 font-medium">Jumlah Foto</th>
                        <th scope="col" class="px-6 py-4 font-medium text-end">Aksi</th>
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
                                    class="h-16 w-24 overflow-hidden rounded-lg bg-zinc-100 border border-zinc-200 dark:bg-zinc-800 dark:border-zinc-700 relative">
                                    @if ($item->images->count() > 0)
                                        <img src="{{ Storage::url($item->images->first()->image_path) }}"
                                            class="h-full w-full object-cover" loading="lazy">
                                    @else
                                        <div class="flex h-full w-full items-center justify-center text-zinc-400">
                                            <flux:icon icon="photo" class="size-6" />
                                        </div>
                                    @endif
                                </div>
                            </td>

                            <td class="px-6 py-4">
                                <div class="font-bold text-zinc-900 dark:text-white mb-1">{{ $item->title }}</div>
                                <div class="flex items-center gap-1 text-xs text-zinc-500">
                                    <flux:icon icon="calendar-days" class="size-3" />
                                    {{ $item->date->format('d M Y') }}
                                </div>
                            </td>

                            <td class="px-6 py-4 whitespace-nowrap">
                                <flux:badge size="sm" color="zinc">{{ ucfirst($item->category) }}</flux:badge>
                            </td>

                            <td class="px-6 py-4 whitespace-nowrap">
                                <span
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300 border border-blue-100 dark:border-blue-800">
                                    {{ $item->images->count() }} Foto
                                </span>
                            </td>

                            <td class="px-6 py-4 whitespace-nowrap text-end">
                                <div class="flex justify-end gap-2">
                                    <flux:button wire:click="view({{ $item->id }})" size="sm" icon="eye"
                                        variant="ghost"
                                        class="text-zinc-500 hover:text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-900/20" />
                                    <flux:button wire:click="edit({{ $item->id }})" size="sm"
                                        icon="pencil-square" variant="ghost" />
                                    <flux:button wire:confirm="Hapus galeri ini beserta seluruh fotonya?"
                                        wire:click="delete({{ $item->id }})" size="sm" icon="trash"
                                        variant="ghost" class="text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-zinc-500">
                                <div class="flex flex-col items-center justify-center gap-2">
                                    <flux:icon icon="photo" class="size-10 text-zinc-300" />
                                    <p>Belum ada galeri kegiatan.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- MOBILE & TABLET VIEW (CARDS) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 lg:hidden">
        @forelse($galleries as $item)
            <div
                class="flex flex-col bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-700 rounded-2xl overflow-hidden shadow-sm hover:shadow-md transition-shadow">

                <div
                    class="relative h-48 w-full bg-zinc-100 dark:bg-zinc-800 border-b border-zinc-100 dark:border-zinc-800">

                    <div
                        class="absolute top-3 left-3 z-10 bg-white/90 dark:bg-black/60 text-zinc-800 dark:text-white text-xs font-bold px-2 py-1 rounded shadow-sm backdrop-blur-sm border border-zinc-200 dark:border-zinc-600">
                        #{{ $galleries->firstItem() + $loop->index }}
                    </div>

                    @if ($item->images->count() > 0)
                        <img src="{{ Storage::url($item->images->first()->image_path) }}"
                            class="h-full w-full object-cover" loading="lazy">
                    @else
                        <div class="flex h-full w-full items-center justify-center text-zinc-400">
                            <flux:icon icon="photo" class="size-10 opacity-50" />
                        </div>
                    @endif
                    <div class="absolute top-3 right-3">
                        <span
                            class="px-2.5 py-1 rounded-lg text-xs font-bold uppercase tracking-wide bg-white/90 dark:bg-black/80 backdrop-blur-sm text-zinc-800 dark:text-zinc-200 border border-zinc-200 dark:border-zinc-700 shadow-sm">
                            {{ ucfirst($item->category) }}
                        </span>
                    </div>
                </div>

                <div class="p-4 flex flex-col flex-1">
                    <div class="flex justify-between items-start mb-2">
                        <div>
                            <h3 class="font-bold text-zinc-900 dark:text-white text-lg leading-tight mb-1 line-clamp-2">
                                {{ $item->title }}
                            </h3>
                            <div class="flex items-center gap-1.5 text-xs text-zinc-500 dark:text-zinc-400">
                                <flux:icon icon="calendar-days" class="size-3.5" />
                                {{ $item->date->format('d M Y') }}
                            </div>
                        </div>
                    </div>

                    <p class="text-sm text-zinc-600 dark:text-zinc-400 line-clamp-2 mb-4">
                        {{ $item->description ?: 'Tidak ada deskripsi.' }}
                    </p>

                    <div
                        class="mt-auto pt-4 border-t border-zinc-100 dark:border-zinc-800 flex justify-between items-center">
                        <span
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-blue-50 text-blue-700 dark:bg-blue-900/20 dark:text-blue-400">
                            <flux:icon icon="photo" class="size-3.5" />
                            {{ $item->images->count() }} Foto
                        </span>

                        <div class="flex gap-1">
                            <flux:button wire:click="view({{ $item->id }})" size="sm" icon="eye"
                                variant="ghost"
                                class="text-zinc-500 hover:text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-900/20" />
                            <flux:button wire:click="edit({{ $item->id }})" size="sm" icon="pencil-square"
                                variant="ghost" />
                            <flux:button wire:confirm="Hapus galeri ini?" wire:click="delete({{ $item->id }})"
                                size="sm" icon="trash" variant="ghost"
                                class="text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20" />
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div
                class="col-span-full py-12 text-center text-zinc-500 bg-white rounded-xl border border-dashed border-zinc-300 dark:bg-zinc-900 dark:border-zinc-700">
                <div class="flex flex-col items-center justify-center gap-3">
                    <flux:icon icon="photo" class="size-10 text-zinc-300" />
                    <p>Belum ada galeri kegiatan.</p>
                </div>
            </div>
        @endforelse
    </div>

    <div class="p-2 lg:p-4 border-t border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-900/50 rounded-b-xl">
        {{ $galleries->links() }}
    </div>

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
                        <p class="flex items-center gap-1.5">
                            <span class="w-1 h-1 rounded-full bg-zinc-400"></span>
                            Tekan <strong class="text-zinc-700 dark:text-zinc-300">CTRL + Klik</strong> untuk memilih
                            banyak.
                        </p>
                        <p class="flex items-center gap-1.5">
                            <span class="w-1 h-1 rounded-full bg-zinc-400"></span>
                            Max: <strong class="text-zinc-700 dark:text-zinc-300">10MB / foto</strong>.
                        </p>
                    </div>
                </div>

                <div class="flex gap-2">
                    {{-- TOMBOL PREVIEW --}}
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

                    {{-- TOMBOL KOMPRES --}}
                    <a href="https://www.iloveimg.com/id/kompres-gambar" target="_blank" rel="noopener noreferrer"
                        class="group flex items-center gap-2 px-3 py-1.5 rounded-lg border border-zinc-200 bg-white shadow-sm hover:border-blue-300 hover:bg-blue-50 transition-all dark:bg-zinc-800 dark:border-zinc-700 dark:hover:bg-zinc-700">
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
                {{-- MENGGUNAKAN UPLOADS (TEMPORARY) AGAR FOTO SEBELUMNYA TIDAK HILANG --}}
                <input type="file" wire:model="uploads" multiple
                    class="block w-full text-sm text-zinc-500
                    file:mr-4 file:py-2 file:px-4
                    file:rounded-full file:border-0
                    file:text-sm file:font-semibold
                    file:bg-blue-50 file:text-blue-700 dark:file:bg-blue-900/30 dark:file:text-blue-300
                    hover:file:bg-blue-100 transition-colors
                    cursor-pointer
                    border border-zinc-200 dark:border-zinc-700 rounded-lg p-1"
                    accept="image/png, image/jpeg, image/jpg, image/webp" />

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

                @error('uploads.*')
                    <span class="text-red-500 text-xs block mt-1">{{ $message }}</span>
                @enderror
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
    </x-modal-form>

    {{-- ================= MODAL VIEW GALLERY (READ ONLY) ================= --}}
    <flux:modal wire:model="viewModalOpen" class="min-w-[600px] md:min-w-[900px]">
        @if ($selectedGallery)
            <div class="space-y-6">
                <div class="flex justify-between items-start">
                    <div>
                        <flux:heading size="lg">{{ $selectedGallery->title }}</flux:heading>
                        <div class="flex items-center gap-3 mt-1 text-sm text-zinc-500">
                            <span class="flex items-center gap-1">
                                <flux:icon icon="calendar-days" class="size-4" />
                                {{ $selectedGallery->date->format('d M Y') }}
                            </span>
                            <span>&bull;</span>
                            <flux:badge size="sm" color="zinc">{{ ucfirst($selectedGallery->category) }}
                            </flux:badge>
                        </div>
                    </div>
                    <flux:button wire:click="$set('viewModalOpen', false)" icon="x-mark" variant="ghost"
                        size="sm" />
                </div>

                @if ($selectedGallery->description)
                    <div
                        class="p-4 bg-zinc-50 dark:bg-zinc-800 rounded-xl text-sm text-zinc-600 dark:text-zinc-300 border border-zinc-100 dark:border-zinc-700">
                        {{ $selectedGallery->description }}
                    </div>
                @endif

                <div>
                    <div class="flex items-center justify-between mb-3">
                        <flux:heading size="sm">Dokumentasi ({{ $selectedGallery->images->count() }} Foto)
                        </flux:heading>
                    </div>

                    @if ($selectedGallery->images->count() > 0)
                        <div
                            class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 max-h-[60vh] overflow-y-auto pr-2 custom-scrollbar">
                            @foreach ($selectedGallery->images as $img)
                                <div wire:click="openZoom('{{ Storage::url($img->image_path) }}')"
                                    class="group relative aspect-square rounded-xl overflow-hidden bg-zinc-100 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 cursor-zoom-in">

                                    <img src="{{ Storage::url($img->image_path) }}"
                                        class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-110"
                                        loading="lazy">


                                    <div
                                        class="absolute inset-0 flex items-center justify-center bg-black/20 opacity-0 group-hover:opacity-100 transition-opacity duration-300">
                                        <flux:icon icon="magnifying-glass-plus"
                                            class="text-white size-8 drop-shadow-md" />
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div
                            class="text-center py-12 bg-zinc-50 dark:bg-zinc-800/50 rounded-xl border border-dashed border-zinc-200 dark:border-zinc-700">
                            <flux:icon icon="photo" class="size-10 text-zinc-300 mx-auto mb-2" />
                            <p class="text-zinc-500 text-sm">Belum ada foto yang diupload.</p>
                        </div>
                    @endif
                </div>

                <div class="flex justify-end gap-2 pt-4 border-t border-zinc-100 dark:border-zinc-700">
                    <flux:button wire:click="edit({{ $selectedGallery->id }})" icon="pencil-square">
                        Edit Galeri
                    </flux:button>
                    <flux:button wire:click="$set('viewModalOpen', false)">
                        Tutup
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

            {{-- Tombol Tutup Floating --}}
            <button wire:click="$set('zoomModalOpen', false)"
                class="absolute top-6 right-6 p-2 bg-black/50 hover:bg-black/70 text-white rounded-full backdrop-blur-sm transition-all shadow-lg hover:scale-110">
                <flux:icon icon="x-mark" class="size-6" />
            </button>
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
