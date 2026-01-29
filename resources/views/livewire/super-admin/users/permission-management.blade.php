<div class="flex h-full w-full flex-1 flex-col gap-4 lg:gap-8">

    <div class="flex items-center justify-between">
        <div>
            <flux:heading size="lg" class="lg:text-xl">Permission Management</flux:heading>
            <flux:subheading>Kelola daftar permission sistem.</flux:subheading>
        </div>

        <flux:button wire:click="create" variant="primary" icon="plus"
            class="max-sm:!px-3 max-sm:!w-10 max-sm:[&_span]:hidden">
            <span class="hidden sm:inline">Tambah Permission</span>
        </flux:button>
    </div>

    {{-- DESKTOP VIEW (TABLE) --}}
    <div class="hidden lg:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-left text-sm text-zinc-600 dark:text-zinc-400">
            <thead class="bg-zinc-50 text-xs uppercase text-zinc-500 dark:bg-zinc-900 dark:text-zinc-400">
                <tr>
                    <th class="px-6 py-4 font-medium w-16">No</th>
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

                        <td class="px-6 py-4 font-medium text-zinc-900 dark:text-white">
                            {{ $perm->name }}
                        </td>
                        <td class="px-6 py-4">
                            <flux:badge size="sm" color="zinc">{{ $perm->guard_name }}</flux:badge>
                        </td>
                        <td class="px-6 py-4 text-xs">
                            {{ $perm->roles()->count() }} Role
                        </td>
                        <td class="px-6 py-4 text-end">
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
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 lg:hidden">
        @forelse($permissions as $perm)
            <div
                class="relative flex flex-col rounded-xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">

                <span class="absolute top-4 right-4 text-xs font-bold text-zinc-300 dark:text-zinc-600">
                    #{{ $loop->iteration }}
                </span>

                {{-- Header Card --}}
                <div class="flex justify-between items-start mb-4 pr-6">
                    <div>
                        <h3 class="font-bold text-zinc-900 dark:text-white text-lg break-all leading-tight">
                            {{ $perm->name }}
                        </h3>
                        <div class="mt-2 flex items-center gap-2">
                            <span class="text-xs text-zinc-500">Guard:</span>
                            <flux:badge size="sm" color="zinc">{{ $perm->guard_name }}</flux:badge>
                        </div>
                    </div>
                </div>

                {{-- Footer Card (Styled like User Management) --}}
                <div
                    class="mt-auto flex items-center justify-between border-t border-zinc-100 bg-zinc-50/50 px-4 py-3 dark:border-zinc-700/50 dark:bg-zinc-800/50 -mx-5 -mb-5 rounded-b-xl">
                    <span
                        class="text-xs font-medium bg-blue-50 text-blue-700 px-2 py-1 rounded dark:bg-blue-900/30 dark:text-blue-400">
                        {{ $perm->roles()->count() }} Roles Attached
                    </span>

                    <div class="flex gap-3">
                        <button wire:click="edit({{ $perm->id }})" class="text-zinc-500 hover:text-blue-600">
                            <flux:icon icon="pencil-square" class="size-5" />
                        </button>
                        <button
                            wire:click="confirmDelete({{ $perm->id }})" class="text-red-500 hover:text-red-600">
                            <flux:icon icon="trash" class="size-5" />
                        </button>
                    </div>
                </div>
            </div>
        @empty
            <div
                class="col-span-full py-12 text-center text-zinc-500 bg-white rounded-xl border border-dashed border-zinc-300 dark:bg-zinc-900 dark:border-zinc-700">
                Belum ada permission.
            </div>
        @endforelse
    </div>

    {{-- MODAL FORM --}}
    <x-modal-form show="modalOpen" :title="$isEdit ? 'Edit Permission' : 'Tambah Permission'" action="{{ $isEdit ? 'update' : 'store' }}" cancelAction="cancel"
        submitText="Simpan">

        {{-- ALERT BOX --}}
        <div class="rounded-md bg-amber-50 p-4 border border-amber-200 mb-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <flux:icon icon="exclamation-triangle" class="h-5 w-5 text-amber-400" />
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-amber-800">Perhatian Developer</h3>
                    <div class="mt-2 text-sm text-amber-700">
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
    <flux:modal wire:model="deleteModalOpen" class="min-w-[20rem] max-w-sm">
        <div class="space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-red-100 text-red-600 flex items-center justify-center shrink-0">
                    <flux:icon.exclamation-triangle class="size-5" />
                </div>
                <div>
                    <h3 class="font-bold text-zinc-900 dark:text-white">Hapus Permission?</h3>
                    <p class="text-sm text-zinc-500">Tindakan ini tidak dapat dibatalkan.</p>
                </div>
            </div>
            <div class="flex justify-end gap-2 mt-6">
                <flux:button wire:click="$set('deleteModalOpen', false)" variant="ghost">Batal</flux:button>
                <flux:button wire:click="destroy" variant="filled" class="bg-red-600 hover:bg-red-700 text-white border-0">
                    Hapus Permanen
                </flux:button>
            </div>
        </div>
    </flux:modal>

</div>
