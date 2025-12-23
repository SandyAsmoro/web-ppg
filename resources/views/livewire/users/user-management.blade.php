<div class="flex h-full w-full flex-1 flex-col gap-4 lg:gap-8"> {{-- Ubah gap-8 jadi responsive --}}

    <div class="flex items-center justify-between">
        <div>
            {{-- Heading responsif (lebih kecil di mobile) --}}
            <flux:heading size="lg" class="lg:text-xl">Manajemen User</flux:heading>
            <flux:subheading>Daftar seluruh pengguna aplikasi.</flux:subheading>
        </div>

        {{-- Tombol Tambah User --}}
        <flux:button wire:click="create" variant="primary" icon="plus" class="max-sm:!px-3 max-sm:!w-10 max-sm:[&_span]:hidden">
            <span class="hidden sm:inline">Tambah User</span>
        </flux:button>
    </div>

    {{-- ========================================== --}}
    {{-- TAMPILAN DESKTOP (TABLE) - Hide on Mobile/Tablet --}}
    {{-- ========================================== --}}
    <div class="hidden lg:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-left text-sm text-zinc-600 dark:text-zinc-400">
            <thead class="bg-zinc-50 text-xs uppercase text-zinc-500 dark:bg-zinc-900 dark:text-zinc-400">
                <tr>
                    <th class="px-6 py-4 font-medium">User Info</th>
                    <th class="px-6 py-4 font-medium">Role</th>
                    <th class="px-6 py-4 font-medium text-end">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">
                @forelse($users as $user)
                    <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-10 items-center justify-center rounded-full bg-zinc-100 dark:bg-zinc-800 font-bold text-zinc-600 dark:text-zinc-300">
                                    {{ substr($user->name, 0, 1) }}
                                </div>
                                <div>
                                    <div class="font-medium text-zinc-900 dark:text-white">{{ $user->name }}</div>
                                    <div class="text-xs">{{ $user->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <span class="inline-flex items-center rounded-md bg-blue-50 px-2 py-1 text-xs font-medium text-blue-700 ring-1 ring-inset ring-blue-700/10 dark:bg-blue-900/30 dark:text-blue-400 dark:ring-blue-400/30">
                                {{ $user->getRoleNames()->first() ?? 'No Role' }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-end">
                            <div class="flex justify-end gap-2">
                                <flux:tooltip content="Edit User">
                                    <flux:button wire:click="edit({{ $user->id }})" size="sm" icon="pencil-square" variant="ghost" class="text-zinc-500 hover:text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-900/20" />
                                </flux:tooltip>
                                <flux:tooltip content="Reset Password">
                                    <flux:button wire:confirm="Password user ini akan direset. Lanjutkan?" wire:click="resetPassword({{ $user->id }})" size="sm" icon="key" variant="ghost" class="text-amber-500 hover:text-amber-600 hover:bg-amber-50 dark:hover:bg-amber-900/20" />
                                </flux:tooltip>
                                <flux:tooltip content="Hapus User">
                                    <flux:button wire:confirm="Yakin ingin menghapus user ini?" wire:click="delete({{ $user->id }})" size="sm" icon="trash" variant="ghost" class="text-red-500 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20" />
                                </flux:tooltip>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="px-6 py-8 text-center text-zinc-500">Belum ada data user.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- ========================================== --}}
    {{-- TAMPILAN MOBILE & TABLET (CARDS) - Hide on Desktop --}}
    {{-- ========================================== --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 lg:hidden">
        @forelse($users as $user)
            <div class="flex flex-col rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">

                {{-- Card Body --}}
                <div class="p-5">
                    <div class="flex items-start justify-between mb-4">
                        <div class="flex items-center gap-3">
                            <div class="flex h-12 w-12 items-center justify-center rounded-full bg-zinc-100 dark:bg-zinc-800 font-bold text-lg text-zinc-600 dark:text-zinc-300">
                                {{ substr($user->name, 0, 1) }}
                            </div>
                            <div>
                                <div class="font-bold text-zinc-900 dark:text-white line-clamp-1">{{ $user->name }}</div>
                                <div class="text-xs text-zinc-500 line-clamp-1">{{ $user->email }}</div>
                            </div>
                        </div>

                        {{-- Role Badge --}}
                        <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-1 text-xs font-medium text-blue-700 ring-1 ring-inset ring-blue-700/10 dark:bg-blue-900/30 dark:text-blue-400 dark:ring-blue-400/30">
                            {{ $user->getRoleNames()->first() ?? 'No Role' }}
                        </span>
                    </div>
                </div>

                {{-- Card Footer (Actions) --}}
                <div class="mt-auto flex items-center justify-between border-t border-zinc-100 bg-zinc-50/50 px-4 py-3 dark:border-zinc-700/50 dark:bg-zinc-800/50 rounded-b-xl">
                    <span class="text-[10px] text-zinc-400 uppercase font-semibold tracking-wider">Aksi</span>

                    <div class="flex gap-3">
                        {{-- Edit --}}
                        <button wire:click="edit({{ $user->id }})" class="text-zinc-500 hover:text-blue-600 transition-colors p-1">
                            <flux:icon icon="pencil-square" class="size-5" />
                        </button>

                        {{-- Reset Pass --}}
                        <button wire:confirm="Password user ini akan direset. Lanjutkan?" wire:click="resetPassword({{ $user->id }})" class="text-amber-500 hover:text-amber-600 transition-colors p-1">
                            <flux:icon icon="key" class="size-5" />
                        </button>

                        {{-- Delete --}}
                        <button wire:confirm="Yakin ingin menghapus user ini?" wire:click="delete({{ $user->id }})" class="text-red-500 hover:text-red-600 transition-colors p-1">
                            <flux:icon icon="trash" class="size-5" />
                        </button>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full py-12 text-center text-zinc-500 bg-white rounded-xl border border-dashed border-zinc-300 dark:bg-zinc-900 dark:border-zinc-700">
                Belum ada data user.
            </div>
        @endforelse
    </div>

    {{-- INTEGRASI COMPONENT MODAL --}}
    <x-modal-form show="modalOpen" :title="$isEdit ? 'Edit User' : 'Tambah User Baru'" :subtitle="$isEdit ? 'Perbarui data pengguna aplikasi.' : 'Tambahkan pengguna baru ke sistem.'" :action="$isEdit ? 'update' : 'store'" cancelAction="cancel"
        :submitText="$isEdit ? 'Simpan Perubahan' : 'Buat User'">

        {{-- INPUT FIELDS --}}
        <flux:input wire:model="name" label="Nama Lengkap" placeholder="Contoh: John Doe" />

        <flux:input wire:model="email" type="email" label="Email Address" placeholder="email@contoh.com" />

        <flux:select wire:model="role" label="Role / Jabatan" placeholder="Pilih Role...">
            @foreach ($roles as $r)
                <flux:select.option value="{{ $r->name }}">{{ ucfirst($r->name) }}</flux:select.option>
            @endforeach
        </flux:select>

        <div class="space-y-4 pt-2 border-t border-zinc-100 dark:border-zinc-800 mt-2">
            <flux:input wire:model="password" type="password" label="Password" viewable
                description="{{ $isEdit ? 'Biarkan kosong jika tidak ingin mengubah password.' : 'Wajib diisi minimal 8 karakter.' }}" />

            <flux:input wire:model="password_confirmation" type="password" label="Konfirmasi Password" viewable />
        </div>
    </x-modal-form>

</div>
