<div class="flex h-full w-full flex-1 flex-col gap-8">

    <div class="flex items-center justify-between">
        <div>
            <flux:heading size="xl">Permission Management</flux:heading>
            <flux:subheading>Kelola daftar permission sistem.</flux:subheading>
        </div>

        <flux:button wire:click="create" variant="primary" icon="plus"
            class="max-sm:!px-3 max-sm:!w-10 max-sm:[&_span]:hidden">
            <span class="hidden sm:inline">Tambah Permission</span>
        </flux:button>
    </div>

    {{-- ========================================== --}}
    {{-- TAMPILAN DESKTOP (TABLE) - Hide on Mobile --}}
    {{-- ========================================== --}}
    <div class="hidden lg:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-left text-sm text-zinc-600 dark:text-zinc-400">
            <thead class="bg-zinc-50 text-xs uppercase text-zinc-500 dark:bg-zinc-900 dark:text-zinc-400">
                <tr>
                    {{-- 1. Tambah Header No --}}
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
                        {{-- 2. Tambah Kolom Loop Iteration --}}
                        <td class="px-6 py-4 font-medium text-zinc-500">
                            {{ $loop->iteration }}
                        </td>

                        <td class="px-6 py-4 font-medium text-zinc-900 dark:text-white">
                            {{ $perm->name }}
                        </td>
                        <td class="px-6 py-4">
                            <flux:badge size="sm">{{ $perm->guard_name }}</flux:badge>
                        </td>
                        <td class="px-6 py-4 text-xs">
                            {{ $perm->roles()->count() }} Role
                        </td>
                        <td class="px-6 py-4 text-end">
                            <div class="flex justify-end gap-2">
                                <flux:button wire:click="edit({{ $perm->id }})" size="sm" icon="pencil-square"
                                    variant="ghost" />
                                <flux:button
                                    wire:confirm="Yakin hapus? Ini dapat merusak fitur jika permission sedang dipakai di kodingan."
                                    wire:click="delete({{ $perm->id }})" size="sm" icon="trash"
                                    variant="ghost" class="text-red-500 hover:bg-red-50" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-6 py-8 text-center text-zinc-500">Belum ada permission.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- ========================================== --}}
    {{-- TAMPILAN MOBILE (CARDS) - Hide on Desktop --}}
    {{-- ========================================== --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 lg:hidden">
        @forelse($permissions as $perm)
            <div
                class="relative flex flex-col rounded-xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">

                <span class="absolute top-5 right-5 text-xs font-bold text-zinc-300 dark:text-zinc-600">
                    #{{ $loop->iteration }}
                </span>

                {{-- Header Card --}}
                <div class="flex justify-between items-start mb-4 pr-6">
                    <div>
                        <h3 class="font-bold text-zinc-900 dark:text-white text-lg break-all leading-tight">
                            {{ $perm->name }}
                        </h3>
                        <div class="mt-1 flex items-center gap-2">
                            <span class="text-xs text-zinc-500">Guard:</span>
                            <flux:badge size="sm" color="zinc">{{ $perm->guard_name }}</flux:badge>
                        </div>
                    </div>
                </div>

                {{-- Footer Card --}}
                <div
                    class="mt-auto pt-4 border-t border-zinc-100 dark:border-zinc-800 flex justify-between items-center">
                    <span
                        class="text-xs font-medium bg-blue-50 text-blue-700 px-2 py-1 rounded dark:bg-blue-900/30 dark:text-blue-400">
                        {{ $perm->roles()->count() }} Roles Attached
                    </span>

                    <div class="flex gap-2">
                        <flux:button wire:click="edit({{ $perm->id }})" size="sm" icon="pencil-square"
                            variant="ghost" />
                        <flux:button
                            wire:confirm="Yakin hapus? Ini dapat merusak fitur jika permission sedang dipakai di kodingan."
                            wire:click="delete({{ $perm->id }})" size="sm" icon="trash" variant="ghost"
                            class="text-red-500 hover:bg-red-50" />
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

</div>
