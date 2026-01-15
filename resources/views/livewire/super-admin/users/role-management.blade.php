<div class="flex h-full w-full flex-1 flex-col gap-8">

    <div class="flex items-center justify-between">
        <div>
            <flux:heading size="xl">Role & Permission</flux:heading>
            <flux:subheading>Atur hak akses untuk setiap jabatan.</flux:subheading>
        </div>

        <flux:button wire:click="create" variant="primary" icon="plus"
            class="max-sm:!px-3 max-sm:!w-10 max-sm:[&_span]:hidden">
            <span class="hidden sm:inline">Tambah Role</span>
        </flux:button>
    </div>

    {{-- DESKTOP VIEW (TABLE) --}}
    <div class="hidden lg:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-left text-sm text-zinc-600 dark:text-zinc-400">
            <thead class="bg-zinc-50 text-xs uppercase text-zinc-500 dark:bg-zinc-900 dark:text-zinc-400">
                <tr>
                    {{-- 1. Tambah Header No --}}
                    <th class="px-6 py-4 font-medium w-16">No</th>
                    <th class="px-6 py-4 font-medium">Nama Role</th>
                    <th class="px-6 py-4 font-medium">Jumlah Permission</th>
                    <th class="px-6 py-4 font-medium">Pengguna</th>
                    <th class="px-6 py-4 font-medium text-end">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">
                @forelse($roles as $role)
                    <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                        {{-- 2. Tambah Kolom Loop Iteration --}}
                        <td class="px-6 py-4 font-medium text-zinc-500">
                            {{ $loop->iteration }}
                        </td>

                        <td class="px-6 py-4 font-medium text-zinc-900 dark:text-white">
                            {{ ucfirst($role->name) }}
                            @if ($role->name === 'super-admin')
                                <flux:badge size="sm" color="zinc" class="ml-2">System</flux:badge>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            <span
                                class="inline-flex items-center rounded-md bg-zinc-100 px-2 py-1 text-xs font-medium text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400">
                                {{ $role->permissions->count() }} Akses
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            {{ $role->users()->count() }} User
                        </td>
                        <td class="px-6 py-4 text-end">
                            <div class="flex justify-end gap-2">
                                <flux:button wire:click="edit({{ $role->id }})" size="sm" icon="pencil-square"
                                    variant="ghost" />

                                @if ($role->name !== 'super-admin')
                                    <flux:button wire:confirm="Hapus role ini?" wire:click="delete({{ $role->id }})"
                                        size="sm" icon="trash" variant="ghost"
                                        class="text-red-500 hover:bg-red-50" />
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-6 py-8 text-center text-zinc-500">Belum ada role.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- MOBILE VIEW (CARDS) --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 lg:hidden">
        @foreach ($roles as $role)
            <div
                class="relative flex flex-col rounded-xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">

                <span class="absolute top-5 right-5 text-xs font-bold text-zinc-300 dark:text-zinc-600">
                    #{{ $loop->iteration }}
                </span>

                <div class="flex justify-between items-start mb-4">
                    <div>
                        <h3 class="font-bold text-zinc-900 dark:text-white text-lg">{{ ucfirst($role->name) }}</h3>
                        <span class="text-xs text-zinc-500">{{ $role->users()->count() }} User Terdaftar</span>
                    </div>
                    @if ($role->name === 'super-admin')
                        <flux:icon icon="lock-closed" class="text-zinc-400 size-5" />
                    @endif
                </div>

                <div
                    class="mt-auto pt-4 border-t border-zinc-100 dark:border-zinc-800 flex justify-between items-center">
                    <span class="text-xs font-semibold bg-zinc-100 dark:bg-zinc-800 px-2 py-1 rounded">
                        {{ $role->permissions->count() }} Permission
                    </span>
                    <div class="flex gap-2">
                        <flux:button wire:click="edit({{ $role->id }})" size="sm" icon="pencil-square"
                            variant="ghost" />
                        @if ($role->name !== 'super-admin')
                            <flux:button wire:confirm="Hapus?" wire:click="delete({{ $role->id }})" size="sm"
                                icon="trash" variant="ghost" class="text-red-500" />
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- MODAL FORM --}}
    <x-modal-form show="modalOpen" :title="$isEdit ? 'Edit Role' : 'Buat Role Baru'" action="{{ $isEdit ? 'update' : 'store' }}" cancelAction="cancel"
        submitText="Simpan Role">

        {{-- Nama Role --}}
        <flux:input wire:model="name" label="Nama Role" placeholder="Contoh: admin-bidang" />

        {{-- Permission Selector --}}
        <div class="space-y-3 pt-2">
            <div class="flex items-center justify-between">
                <flux:label>Hak Akses (Permissions)</flux:label>
                <span class="text-xs text-zinc-400">Centang akses yang diizinkan</span>
            </div>

            <div
                class="h-64 overflow-y-auto rounded-lg border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-900/50">
                {{-- Grouping Permission agar rapi --}}
                @php
                    // Group permission berdasarkan kata depan (misal: user.create -> Group User)
                    $groupedPermissions = $allPermissions->groupBy(function ($item) {
                        return explode('.', $item->name)[0];
                    });
                @endphp

                <div class="space-y-6">
                    @foreach ($groupedPermissions as $groupName => $permissions)
                        <div>
                            <h4 class="mb-2 text-xs font-bold uppercase tracking-wider text-primary">
                                {{ ucfirst($groupName) }}</h4>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                @foreach ($permissions as $perm)
                                    <div class="flex items-start gap-2">
                                        <input type="checkbox" wire:model="selectedPermissions"
                                            value="{{ $perm->name }}" id="perm_{{ $perm->id }}"
                                            class="mt-1 size-4 rounded border-zinc-300 text-primary focus:ring-primary dark:border-zinc-600 dark:bg-zinc-800">
                                        <label for="perm_{{ $perm->id }}"
                                            class="text-sm text-zinc-600 dark:text-zinc-300 select-none cursor-pointer leading-tight">
                                            {{-- Ubah 'user.create' jadi 'Create' agar bersih --}}
                                            {{ str_replace($groupName . '.', '', $perm->name) }}
                                            <span
                                                class="block text-[10px] text-zinc-400 font-normal">{{ $perm->name }}</span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </x-modal-form>

</div>
