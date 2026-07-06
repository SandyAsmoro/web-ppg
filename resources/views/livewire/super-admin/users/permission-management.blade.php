<div class="flex h-full w-full flex-1 flex-col gap-4 md:gap-6 lg:gap-8">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-zinc-700 dark:text-zinc-100">Permission Management</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">Kelola daftar permission sistem.</p>
        </div>

        <flux:button wire:click="create" variant="primary" icon="plus"
            class="w-full sm:w-auto justify-center sm:justify-start">
            <span class="hidden sm:inline">Tambah Permission</span>
            <span class="sm:hidden">Tambah</span>
        </flux:button>
    </div>

    {{-- DESKTOP VIEW (TABLE) --}}
    <div class="hidden md:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="w-full table-fixed text-left text-sm text-zinc-600 dark:text-zinc-400">
            <colgroup>
                <col style="width: 8%">
                <col style="width: 37%">
                <col style="width: 15%">
                <col style="width: 20%">
                <col style="width: 20%">
            </colgroup>
            <thead class="bg-zinc-50 text-xs uppercase text-zinc-500 dark:bg-zinc-900 dark:text-zinc-400">
                <tr>
                    <th class="px-6 py-4 font-medium">No</th>
                    <th class="px-6 py-4 font-medium">Nama Permission</th>
                    <th class="px-6 py-4 font-medium">Guard</th>
                    <th class="px-6 py-4 font-medium">Digunakan Oleh</th>
                    <th class="px-6 py-4 font-medium text-end">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">
                @forelse($permissions as $perm)
                    <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                        <td class="px-6 py-4 font-medium text-zinc-500">
                            {{ $loop->iteration }}
                        </td>

                        <td class="px-6 py-4 font-medium text-zinc-900 dark:text-white truncate">
                            {{ $perm->name }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <flux:badge size="sm" color="zinc">{{ $perm->guard_name }}</flux:badge>
                        </td>
                        <td class="px-6 py-4 text-xs whitespace-nowrap">
                            {{ $perm->roles()->count() }} Role
                        </td>
                        <td class="px-6 py-4 text-end whitespace-nowrap">
                            <div class="flex justify-end gap-2">
                                <flux:button wire:click="edit({{ $perm->id }})" size="sm" icon="pencil-square"
                                    variant="ghost" class="text-zinc-500 hover:text-blue-600" />
                                <flux:button
                                    wire:click="confirmDelete({{ $perm->id }})" size="sm" icon="trash"
                                    variant="ghost" class="text-red-500 hover:text-red-600" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-8 text-center text-zinc-500">Belum ada permission.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- MOBILE VIEW (CARDS) --}}
    <div class="grid grid-cols-1 gap-4 md:hidden">
        @forelse($permissions as $perm)
            <div
                class="relative flex flex-col rounded-lg border border-zinc-200 bg-white p-4 shadow-sm dark:border-zinc-700 dark:bg-zinc-800">

                <span class="absolute top-4 right-4 text-xs font-bold text-zinc-300 dark:text-zinc-600">
                    #{{ $loop->iteration }}
                </span>

                {{-- Header Card --}}
                <div class="min-w-0 pr-8 mb-4">
                    <h3 class="font-bold text-zinc-900 dark:text-white text-sm truncate">
                        {{ $perm->name }}
                    </h3>
                    <div class="mt-2 flex items-center gap-2">
                        <span class="text-xs text-zinc-500 dark:text-zinc-400">Guard:</span>
                        <flux:badge size="sm" color="zinc">{{ $perm->guard_name }}</flux:badge>
                    </div>
                </div>

                {{-- Body: info --}}
                <div class="text-xs border-y border-zinc-100 dark:border-zinc-800 py-3 mb-0">
                    <span
                        class="inline-flex items-center text-xs font-medium bg-blue-50 text-blue-700 px-2 py-1 rounded dark:bg-blue-900/30 dark:text-blue-400">
                        {{ $perm->roles()->count() }} Roles Attached
                    </span>
                </div>

                {{-- Footer Aksi Bar (pola standar §7.2.1) --}}
                <div
                    class="mt-auto flex items-center justify-between border-t border-zinc-100 dark:border-zinc-700/50 bg-zinc-50/50 dark:bg-zinc-800/50 px-4 py-3 -mx-4 -mb-4 rounded-b-lg">
                    <span class="text-xs text-zinc-400 uppercase font-semibold tracking-wider">Aksi</span>
                    <div class="flex items-center gap-1">
                        <flux:button wire:click="edit({{ $perm->id }})" size="sm" icon="pencil-square"
                            variant="ghost" />
                        <flux:button wire:click="confirmDelete({{ $perm->id }})" size="sm" icon="trash"
                            variant="danger" />
                    </div>
                </div>
            </div>
        @empty
            <div
                class="col-span-full py-12 text-center text-zinc-500 bg-white rounded-lg border border-dashed border-zinc-300 dark:bg-zinc-800 dark:border-zinc-700">
                Belum ada permission.
            </div>
        @endforelse
    </div>

    {{-- MODAL FORM --}}
    <x-modal-form show="modalOpen" :title="$isEdit ? 'Edit Permission' : 'Tambah Permission'" action="{{ $isEdit ? 'update' : 'store' }}" cancelAction="cancel"
        submitText="Simpan">

        {{-- ALERT BOX --}}
        <div class="rounded-md bg-amber-50 dark:bg-amber-900/30 p-4 border border-amber-200 dark:border-amber-800 mb-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <flux:icon icon="exclamation-triangle" class="size-5 text-amber-400 dark:text-amber-500" />
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-amber-800 dark:text-amber-400">Perhatian Developer</h3>
                    <div class="mt-2 text-sm text-amber-700 dark:text-amber-400">
                        <p>Pastikan nama permission sesuai dengan yang tertulis di Controller/View
                            (<code>@@can('nama.permission')</code>). Mengubah nama sembarangan dapat
                            menyebabkan fitur tidak bisa diakses.</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- INPUT --}}
        <flux:input wire:model="name" label="Nama Permission" placeholder="Contoh: user.create"
            description="Gunakan format: module.action (huruf kecil)" />

    </x-modal-form>

    {{-- MODAL DELETE PERMISSION --}}
    <flux:modal wire:model="deleteModalOpen" class="min-w-80 max-w-sm">
        <div class="space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-red-100 dark:bg-red-900/30 text-red-600 dark:text-red-400 flex items-center justify-center shrink-0">
                    <flux:icon.exclamation-triangle class="size-5" />
                </div>
                <div>
                    <h3 class="font-bold text-zinc-900 dark:text-white">Hapus Permission?</h3>
                    <p class="text-sm text-zinc-500 dark:text-zinc-400">Tindakan ini tidak dapat dibatalkan.</p>
                </div>
            </div>
            <div class="flex justify-end gap-2 mt-6">
                <flux:button wire:click="$set('deleteModalOpen', false)" variant="ghost">Batal</flux:button>
                <flux:button wire:click="destroy" variant="danger">
                    Hapus Permanen
                </flux:button>
            </div>
        </div>
    </flux:modal>

</div>
