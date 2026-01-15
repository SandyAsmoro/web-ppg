<div class="flex h-full w-full flex-1 flex-col gap-8">

    <div class="flex items-center justify-between">
        <div>
            <flux:heading size="xl">Agenda & Pengumuman</flux:heading>
            <flux:subheading>Kelola jadwal kegiatan dan informasi penting.</flux:subheading>
        </div>

        <flux:button wire:click="create" variant="primary" icon="plus"
            class="max-sm:!px-3 max-sm:!w-10 max-sm:[&_span]:hidden">
            <span class="hidden sm:inline">Buat Baru</span>
        </flux:button>
    </div>

    {{-- ================= DESKTOP VIEW (TABLE) ================= --}}
    <div class="hidden lg:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-left text-sm text-zinc-600 dark:text-zinc-400">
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
                @forelse($agendas as $item)
                    <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                        <td class="px-6 py-4 font-medium text-zinc-500">
                            {{ $loop->iteration }}
                        </td>

                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="font-medium text-zinc-900 dark:text-white">
                                {{ $item->date->format('d M Y') }}
                            </div>
                            <div class="text-xs text-zinc-500">
                                {{ $item->time }}
                            </div>
                        </td>
                        <td class="px-6 py-4 font-medium text-zinc-900 dark:text-white">
                            {{ $item->title }}
                        </td>
                        <td class="px-6 py-4">
                            @if ($item->type === 'agenda')
                                <flux:badge size="sm" color="blue">Agenda</flux:badge>
                            @else
                                <flux:badge size="sm" color="orange">Pengumuman</flux:badge>
                            @endif
                        </td>
                        <td class="px-6 py-4 max-w-xs truncate" title="{{ $item->description }}">
                            {{ $item->description }}
                        </td>
                        <td class="px-6 py-4 text-end">
                            <div class="flex justify-end gap-2">
                                <flux:button wire:click="edit({{ $item->id }})" size="sm" icon="pencil-square"
                                    variant="ghost" />
                                <flux:button wire:confirm="Yakin ingin menghapus item ini?"
                                    wire:click="delete({{ $item->id }})" size="sm" icon="trash"
                                    variant="ghost" class="text-red-500 hover:bg-red-50" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-8 text-center text-zinc-500">Belum ada agenda atau pengumuman.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- MOBILE VIEW (CARDS) --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 lg:hidden">
        @forelse($agendas as $item)
            <div
                class="relative flex flex-col rounded-xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">

                <span class="absolute top-5 right-5 text-xs font-bold text-zinc-300 dark:text-zinc-600">
                    #{{ $loop->iteration }}
                </span>

                {{-- Header Card --}}
                <div class="flex justify-between items-start mb-3 pr-8">
                    <div class="flex flex-col">
                        <span class="text-2xl font-bold text-zinc-900 dark:text-white leading-none">
                            {{ $item->date->format('d') }}
                        </span>
                        <span class="text-xs font-semibold text-zinc-500 uppercase">
                            {{ $item->date->format('M Y') }}
                        </span>
                    </div>
                    @if ($item->type === 'agenda')
                        <flux:badge size="sm" color="blue">Agenda</flux:badge>
                    @else
                        <flux:badge size="sm" color="orange">Pengumuman</flux:badge>
                    @endif
                </div>

                <div class="mb-4">
                    <h3 class="font-bold text-zinc-900 dark:text-white text-lg line-clamp-2 leading-tight mb-1">
                        {{ $item->title }}
                    </h3>
                    <div class="flex items-center gap-1 text-xs text-zinc-500 mb-2">
                        <flux:icon icon="clock" class="size-3" />
                        {{ $item->time }}
                    </div>
                    <p class="text-sm text-zinc-600 dark:text-zinc-400 line-clamp-3">
                        {{ $item->description }}
                    </p>
                </div>

                {{-- Footer Card --}}
                <div
                    class="mt-auto pt-4 border-t border-zinc-100 dark:border-zinc-800 flex justify-end items-center gap-2">
                    <flux:button wire:click="edit({{ $item->id }})" size="sm" icon="pencil-square"
                        variant="ghost" />
                    <flux:button wire:confirm="Hapus item ini?" wire:click="delete({{ $item->id }})" size="sm"
                        icon="trash" variant="ghost" class="text-red-500" />
                </div>
            </div>
        @empty
            <div
                class="col-span-full py-12 text-center text-zinc-500 bg-white rounded-xl border border-dashed border-zinc-300 dark:bg-zinc-900 dark:border-zinc-700">
                Belum ada data.
            </div>
        @endforelse
    </div>

    {{-- ================= MODAL FORM ================= --}}
    <x-modal-form show="modalOpen" :title="$isEdit ? 'Edit Agenda' : 'Buat Agenda Baru'" action="{{ $isEdit ? 'update' : 'store' }}" cancelAction="cancel"
        submitText="Simpan">

        <flux:input wire:model="title" label="Judul Kegiatan" placeholder="Contoh: Rapat Evaluasi Tahunan" />

        <div class="grid grid-cols-2 gap-4">
            <flux:input wire:model="date" type="date" label="Tanggal" />
            <flux:input wire:model="time" label="Waktu" placeholder="09:00 WIB" />
        </div>

        <flux:select wire:model="type" label="Tipe Postingan" placeholder="Pilih Tipe...">
            <flux:select.option value="agenda">Agenda Kegiatan</flux:select.option>
            <flux:select.option value="pengumuman">Pengumuman Penting</flux:select.option>
        </flux:select>

        <flux:textarea wire:model="description" label="Deskripsi / Isi"
            placeholder="Jelaskan detail kegiatan atau pengumuman..." rows="4" />

    </x-modal-form>

</div>
