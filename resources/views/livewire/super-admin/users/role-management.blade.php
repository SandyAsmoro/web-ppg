<div class="flex flex-col gap-6">

    {{-- HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-zinc-900 dark:text-zinc-100">
                Role & Permission
            </h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">
                Atur hak akses untuk setiap jabatan.
            </p>
        </div>

        <flux:button wire:click="create" variant="primary" icon="plus"
            class="w-full sm:w-auto justify-center sm:justify-start">
            Tambah Role
        </flux:button>
    </div>

    {{-- DESKTOP VIEW (TABLE) --}}
    <div class="hidden lg:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <table class="w-full text-left text-sm text-zinc-600 dark:text-zinc-400">
            <thead class="bg-zinc-50 dark:bg-zinc-800 text-xs uppercase text-zinc-500 dark:text-zinc-400">
                <tr>
                    <th class="px-4 py-3 font-semibold w-16">No</th>
                    <th class="px-4 py-3 font-semibold">Nama Role</th>
                    <th class="px-4 py-3 font-semibold">Jumlah Permission</th>
                    <th class="px-4 py-3 font-semibold">Pengguna</th>
                    <th class="px-4 py-3 font-semibold text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700 bg-white dark:bg-zinc-900">
                @forelse($roles as $role)
                    <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors duration-150">
                        <td class="px-4 py-3 font-medium text-zinc-500 dark:text-zinc-400">
                            {{ $loop->iteration }}
                        </td>

                        <td class="px-4 py-3 font-medium text-zinc-900 dark:text-zinc-100">
                            <div class="flex items-center gap-2">
                                <span>{{ ucfirst(str_replace('-', ' ', $role->name)) }}</span>
                                @if ($role->name === 'super-admin')
                                    <flux:badge size="sm" color="zinc">System</flux:badge>
                                @endif
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <span
                                class="inline-flex items-center rounded-full bg-primary/10 px-3 py-1 text-xs font-semibold text-primary dark:bg-primary/20 dark:text-primary">
                                {{ $role->permissions->count() }} Permission
                            </span>
                        </td>
                        <td class="px-4 py-3 text-sm text-zinc-700 dark:text-zinc-300">
                            {{ $role->users()->count() }} User
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex justify-end gap-2">
                                <flux:button wire:click="edit({{ $role->id }})" size="sm" icon="pencil-square"
                                    variant="ghost" class="text-zinc-500 hover:text-primary dark:hover:text-primary" />

                                @if ($role->name !== 'super-admin')
                                    <flux:button wire:click="confirmDelete({{ $role->id }})"
                                        size="sm" icon="trash" variant="ghost"
                                        class="text-danger-600 dark:text-danger-400 hover:text-danger-700 dark:hover:text-danger-300" />
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-zinc-500 dark:text-zinc-400">
                            Belum ada role.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- MOBILE VIEW (CARDS) --}}
    <div class="lg:hidden grid grid-cols-1 sm:grid-cols-2 gap-4">
        @foreach ($roles as $role)
            <div
                class="relative flex flex-col p-4 sm:p-5
                rounded-xl border border-zinc-200 dark:border-zinc-700
                bg-white dark:bg-zinc-900 shadow-sm">

                <span class="absolute top-4 right-4 text-xs font-bold text-zinc-300 dark:text-zinc-600">
                    #{{ $loop->iteration }}
                </span>

                <div class="min-w-0 pr-8">
                    <h3 class="font-bold text-sm text-zinc-900 dark:text-zinc-100 truncate">
                        {{ ucfirst(str_replace('-', ' ', $role->name)) }}
                    </h3>
                    <div class="flex items-center gap-1 mt-1 flex-wrap">
                        @if ($role->name === 'super-admin')
                            <flux:badge size="sm" color="zinc">System</flux:badge>
                        @endif
                        <span class="text-[10px] text-zinc-500 dark:text-zinc-400">
                            {{ $role->users()->count() }} User Terdaftar
                        </span>
                    </div>
                </div>

                {{-- Data rows --}}
                <div class="space-y-2 text-xs border-y border-zinc-100 dark:border-zinc-800 py-3 my-3">
                    <div class="flex justify-between items-baseline gap-2">
                        <span class="text-zinc-500 dark:text-zinc-400 shrink-0">Permission:</span>
                        <span class="font-bold text-primary dark:text-primary text-right">{{ $role->permissions->count() }}</span>
                    </div>
                </div>

                {{-- Footer Card (Action Buttons) --}}
                <div class="flex gap-2 mt-3">
                    <button wire:click="edit({{ $role->id }})"
                        class="flex-1 min-h-11 rounded-lg text-xs font-semibold
                        flex items-center justify-center gap-1.5
                        bg-primary/10 hover:bg-primary/20 active:bg-primary/30
                        text-primary dark:bg-primary/20 dark:hover:bg-primary/30
                        transition-colors duration-150">
                        <flux:icon.pencil-square class="size-3.5 shrink-0" />
                        <span>Edit</span>
                    </button>
                    @if ($role->name !== 'super-admin')
                        <button wire:click="confirmDelete({{ $role->id }})"
                            class="flex-1 min-h-11 rounded-lg text-xs font-semibold
                            flex items-center justify-center gap-1.5
                            bg-danger-50 hover:bg-danger-100 active:bg-danger-200
                            text-danger-600 dark:bg-danger-900/20 dark:hover:bg-danger-900/40 dark:text-danger-400
                            transition-colors duration-150">
                            <flux:icon.trash class="size-3.5 shrink-0" />
                            <span>Hapus</span>
                        </button>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    {{-- MODAL FORM --}}
    <x-modal-form show="modalOpen" :title="$isEdit ? 'Edit Role' : 'Buat Role Baru'" action="{{ $isEdit ? 'update' : 'store' }}" cancelAction="cancel"
        submitText="Simpan Role">

        {{-- Nama Role --}}
        <flux:input wire:model="name" label="Nama Role" placeholder="Contoh: admin-bidang" 
            description="Gunakan format snake-case (huruf kecil dengan dash)" />

        {{-- Permission Selector --}}
        <div class="space-y-3 pt-2 mt-4">
            <div class="flex items-center justify-between">
                <flux:label class="text-sm font-semibold">Hak Akses (Permissions)</flux:label>
                <span class="text-xs text-zinc-400 dark:text-zinc-500">Centang akses yang diizinkan</span>
            </div>

            <div
                class="h-64 overflow-y-auto rounded-lg border border-zinc-200 dark:border-zinc-700
                bg-zinc-50 dark:bg-zinc-900/50 p-4 space-y-4">
                @php
                    $groupedPermissions = $allPermissions->groupBy(function ($item) {
                        return explode('.', $item->name)[0];
                    });
                @endphp

                @foreach ($groupedPermissions as $groupName => $permissions)
                    <div>
                        <h4 class="mb-2 text-xs font-bold uppercase tracking-wider text-primary dark:text-primary/80">
                            {{ ucfirst($groupName) }}
                        </h4>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pl-2">
                            @foreach ($permissions as $perm)
                                <label class="flex items-start gap-2 cursor-pointer group">
                                    <input type="checkbox" wire:model="selectedPermissions"
                                        value="{{ $perm->name }}"
                                        class="mt-1 size-4 rounded border-zinc-300 text-primary focus:ring-primary
                                               dark:border-zinc-600 dark:bg-zinc-800 accent-primary shrink-0">
                                    <div class="min-w-0">
                                        <span class="text-sm text-zinc-700 dark:text-zinc-300 leading-tight
                                                   group-hover:text-primary dark:group-hover:text-primary/80
                                                   transition-colors">
                                            {{ str_replace($groupName . '.', '', $perm->name) }}
                                        </span>
                                        <span class="block text-[10px] text-zinc-400 dark:text-zinc-500 font-normal">
                                            {{ $perm->name }}
                                        </span>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </x-modal-form>

    {{-- MODAL DELETE ROLE --}}
    <flux:modal wire:model="deleteModalOpen" class="w-full max-w-sm">
        <div class="space-y-4 p-5 sm:p-6">
            <div class="flex items-center gap-3">
                <div class="size-10 shrink-0 rounded-full bg-danger-100 dark:bg-danger-900/30 flex items-center justify-center">
                    <flux:icon.exclamation-triangle class="size-5 text-danger-600 dark:text-danger-400" />
                </div>
                <div>
                    <h3 class="font-semibold text-zinc-900 dark:text-zinc-100">Hapus Role?</h3>
                    <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-0.5">Role dan permission terkait akan dihapus permanen.</p>
                </div>
            </div>
            <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3 pt-4 border-t border-zinc-200 dark:border-zinc-700">
                <flux:button wire:click="$set('deleteModalOpen', false)" variant="ghost" class="w-full sm:w-auto justify-center">
                    Batal
                </flux:button>
                <flux:button wire:click="destroy" variant="danger" class="w-full sm:w-auto justify-center" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="destroy">Hapus Permanen</span>
                    <span wire:loading wire:target="destroy">Menghapus...</span>
                </flux:button>
            </div>
        </div>
    </flux:modal>

</div>