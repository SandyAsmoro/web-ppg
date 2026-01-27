<div class="flex h-full w-full flex-1 flex-col gap-4 lg:gap-8">

    {{-- ========================================== --}}
    {{-- HEADER PAGE --}}
    {{-- ========================================== --}}
    <div class="flex items-center justify-between">
        <div>
            <flux:heading size="lg" class="lg:text-xl">Agenda & Pengumuman</flux:heading>
            <flux:subheading>Kelola jadwal kegiatan dan informasi penting.</flux:subheading>
        </div>

        <flux:button wire:click="create" variant="primary" icon="plus"
            class="max-sm:!px-3 max-sm:!w-10 max-sm:[&_span]:hidden">
            <span class="hidden sm:inline">Buat Baru</span>
        </flux:button>
    </div>

    {{-- ========================================== --}}
    {{-- FILTER & SEARCH CONTAINER --}}
    {{-- ========================================== --}}
    {{-- Style box putih dengan border zinc-200 --}}
    <div
        class="flex flex-col md:flex-row gap-4 bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari agenda..."
            class="w-full md:w-80" />

        {{-- Filter Dropdown --}}
        <div class="w-full md:w-64">
            <select wire:model.live="filterType"
                class="w-full rounded-lg border-zinc-200 bg-white px-3 py-2 text-sm focus:border-zinc-800 dark:bg-zinc-900 dark:border-zinc-700 dark:text-zinc-200 shadow-sm">
                <option value="">Semua Tipe</option>
                <option value="agenda">Agenda Kegiatan</option>
                <option value="pengumuman">Pengumuman</option>
            </select>
        </div>
    </div>

    {{-- ========================================== --}}
    {{-- VIEW 1: TABLE (DESKTOP) --}}
    {{-- ========================================== --}}
    <div class="hidden lg:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-zinc-600 dark:text-zinc-400">
                {{-- Header Tabel: Abu-abu muda (Zinc-50) --}}
                <thead class="bg-zinc-50 text-xs uppercase text-zinc-500 dark:bg-zinc-900 dark:text-zinc-400">
                    <tr>
                        <th class="px-6 py-4 font-medium w-16">No</th>
                        <th class="px-6 py-4 font-medium">Tanggal & Waktu</th>
                        <th class="px-6 py-4 font-medium">Judul Kegiatan</th>
                        <th class="px-6 py-4 font-medium">Tipe</th>
                        <th class="px-6 py-4 font-medium">Deskripsi</th>
                        <th class="px-6 py-4 font-medium text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">
                    @forelse ($agendas as $item)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                            <td class="px-6 py-4 font-medium text-zinc-500">
                                {{ $loop->iteration + ($agendas->currentPage() - 1) * $agendas->perPage() }}
                            </td>
                            <td class="px-6 py-4">
                                <span class="block font-bold text-zinc-900 dark:text-zinc-100">
                                    {{ $item->date->format('d M Y') }}
                                </span>
                                <span class="text-xs text-zinc-500">
                                    {{ $item->time ? \Carbon\Carbon::parse($item->time)->format('H:i') . ' WIB' : '-' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 font-medium text-zinc-900 dark:text-zinc-100">
                                {{ $item->title }}
                            </td>
                            <td class="px-6 py-4">
                                @if ($item->type === 'agenda')
                                    <flux:badge size="sm" color="blue">Agenda</flux:badge>
                                @else
                                    <flux:badge size="sm" color="amber">Pengumuman</flux:badge>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <span class="block truncate max-w-xs text-zinc-500">
                                    {{ $item->description }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-end">
                                <div class="flex justify-end gap-2">
                                    <flux:button wire:click="edit({{ $item->id }})" size="sm"
                                        icon="pencil-square" variant="ghost"
                                        class="text-zinc-500 hover:text-blue-600" />
                                    <flux:button wire:click="delete({{ $item->id }})"
                                        wire:confirm="Yakin hapus agenda ini?" size="sm" icon="trash"
                                        variant="ghost" class="text-red-500 hover:text-red-600" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-zinc-500">
                                Belum ada data agenda.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ========================================== --}}
    {{-- VIEW 2: CARD (MOBILE) --}}
    {{-- ========================================== --}}
    <div class="grid grid-cols-1 gap-4 lg:hidden">
        @foreach ($agendas as $item)
            <div
                class="relative flex flex-col rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900 p-5">

                {{-- Badge Status Absolut di Kanan Atas --}}
                <span class="absolute top-4 right-4">
                    @if ($item->type === 'agenda')
                        <flux:badge size="xs" color="blue">Agenda</flux:badge>
                    @else
                        <flux:badge size="xs" color="amber">Info</flux:badge>
                    @endif
                </span>

                {{-- Header Card --}}
                <div class="mb-4 pr-16">
                    <h3 class="font-bold text-lg text-zinc-900 dark:text-white leading-tight mb-1">
                        {{ $item->title }}
                    </h3>
                    <p class="text-xs text-zinc-400">
                        {{ $item->date->format('d F Y') }}
                        @if ($item->time)
                            • {{ \Carbon\Carbon::parse($item->time)->format('H:i') }}
                        @endif
                    </p>
                </div>

                {{-- Content Card --}}
                <p class="text-sm text-zinc-500 mb-4 line-clamp-3 leading-relaxed">
                    {{ $item->description }}
                </p>

                {{-- Footer Action Bar (User Management Style) --}}
                <div
                    class="mt-auto flex items-center justify-between border-t border-zinc-100 bg-zinc-50/50 px-4 py-3 dark:border-zinc-700/50 dark:bg-zinc-800/50 -mx-5 -mb-5 rounded-b-xl">
                    <span class="text-[10px] text-zinc-400 uppercase font-semibold tracking-wider">Aksi</span>
                    <div class="flex gap-3">
                        <button wire:click="edit({{ $item->id }})" class="text-zinc-500 hover:text-blue-600">
                            <flux:icon icon="pencil-square" class="size-5" />
                        </button>
                        <button wire:click="delete({{ $item->id }})" wire:confirm="Hapus agenda ini?"
                            class="text-red-500 hover:text-red-600">
                            <flux:icon icon="trash" class="size-5" />
                        </button>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- PAGINATION --}}
    <div class="mt-2">
        {{ $agendas->links() }}
    </div>

    {{-- ========================================== --}}
    {{-- MODAL FORM --}}
    {{-- ========================================== --}}
    <flux:modal wire:model="modalOpen" class="min-w-[20rem] max-w-lg">
        <form wire:submit="{{ $isEdit ? 'update' : 'store' }}" class="space-y-6">
            <div>
                <h2 class="text-lg font-bold text-zinc-900 dark:text-white mb-1">
                    {{ $isEdit ? 'Edit Agenda' : 'Buat Agenda Baru' }}
                </h2>
                <p class="text-sm text-zinc-500">Isi detail kegiatan atau pengumuman.</p>
            </div>

            <flux:input wire:model="title" label="Judul Kegiatan" placeholder="Contoh: Rapat Evaluasi Tahunan"
                required />

            <div class="grid grid-cols-2 gap-4">
                <flux:input wire:model="date" type="date" label="Tanggal" required />
                <flux:input wire:model="time" type="time" label="Waktu (Opsional)" />
            </div>

            <flux:select wire:model="type" label="Tipe Postingan" placeholder="Pilih Tipe...">
                <flux:select.option value="agenda">Agenda Kegiatan</flux:select.option>
                <flux:select.option value="pengumuman">Pengumuman Penting</flux:select.option>
            </flux:select>

            <flux:textarea wire:model="description" label="Deskripsi" placeholder="Detail kegiatan..."
                rows="3" required />

            <div class="flex justify-end gap-2 pt-4 border-t border-zinc-200 dark:border-zinc-700">
                <flux:button wire:click="cancel" variant="ghost">Batal</flux:button>
                <flux:button type="submit" variant="primary">Simpan</flux:button>
            </div>
        </form>
    </flux:modal>

</div>
