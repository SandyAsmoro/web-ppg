<div class="flex h-full w-full flex-1 flex-col gap-8">

    <div class="flex items-center justify-between">
        <div>
            <flux:heading size="xl">Manajemen User</flux:heading>
            <flux:subheading>Kelola pengguna dan hak akses aplikasi.</flux:subheading>
        </div>
    </div>

    <div class="grid lg:grid-cols-3 gap-8">

        <div class="lg:col-span-1">
            <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900 sticky top-4">
                <flux:heading size="lg" class="mb-4">{{ $isEdit ? 'Edit User' : 'Tambah User Baru' }}</flux:heading>

                <form wire:submit.prevent="{{ $isEdit ? 'update' : 'store' }}" class="flex flex-col gap-4">

                    <flux:input wire:model="name" label="Nama Lengkap" placeholder="Masukkan nama" required />

                    <flux:input wire:model="email" type="email" label="Alamat Email" placeholder="contoh@email.com" required />

                    <div>
                        <flux:label>Role Akses</flux:label>
                        <select wire:model="role" class="w-full rounded-lg border border-zinc-200 bg-zinc-50 px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white">
                            <option value="">-- Pilih Role --</option>
                            @foreach($roles as $r)
                                <option value="{{ $r->name }}">{{ $r->name }}</option>
                            @endforeach
                        </select>
                        @error('role') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>

                    <div class="border-t border-zinc-100 dark:border-zinc-800 my-2 pt-2 space-y-4">
                        @if($isEdit)
                            <div class="rounded-md bg-blue-50 p-3 text-xs text-blue-700 dark:bg-blue-900/30 dark:text-blue-300">
                                <strong>Catatan:</strong> Kosongkan kolom password di bawah jika tidak ingin mengubah password user.
                            </div>
                        @endif

                        <flux:input
                            wire:model="password"
                            type="password"
                            label="{{ $isEdit ? 'Password Baru' : 'Password' }}"
                            placeholder="Min. 8 karakter"
                            viewable
                        />

                        <flux:input
                            wire:model="password_confirmation"
                            type="password"
                            label="Konfirmasi Password"
                            placeholder="Ulangi password"
                            viewable
                        />
                    </div>

                    <div class="flex gap-2 pt-2">
                        @if($isEdit)
                            <flux:button wire:click="cancel" variant="ghost" class="w-full">
                                Batal
                            </flux:button>
                        @endif
                        <flux:button type="submit" variant="primary" class="w-full">
                            {{ $isEdit ? 'Simpan Perubahan' : 'Tambah User' }}
                        </flux:button>
                    </div>
                </form>
            </div>
        </div>

        <div class="lg:col-span-2">
            @if (session()->has('success'))
                <div class="mb-4 rounded-lg bg-green-50 p-4 text-sm text-green-800 dark:bg-green-900/30 dark:text-green-400 border border-green-200 dark:border-green-800">
                    {{ session('success') }}
                </div>
            @endif

            @if (session()->has('error'))
                <div class="mb-4 rounded-lg bg-red-50 p-4 text-sm text-red-800 dark:bg-red-900/30 dark:text-red-400 border border-red-200 dark:border-red-800">
                    {{ session('error') }}
                </div>
            @endif

            <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
                <table class="w-full text-left text-sm text-zinc-600 dark:text-zinc-400">
                    <thead class="bg-zinc-50 text-xs uppercase text-zinc-500 dark:bg-zinc-900 dark:text-zinc-400">
                        <tr>
                            <th class="px-6 py-4 font-medium">User Info</th>
                            <th class="px-6 py-4 font-medium">Role</th>
                            <th class="px-6 py-4 font-medium text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">
                        @foreach($users as $user)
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
                                        <flux:button wire:click="edit({{ $user->id }})" size="sm" icon="pencil-square" variant="ghost" />

                                        <flux:button
                                            wire:confirm="Yakin ingin menghapus user ini?"
                                            wire:click="delete({{ $user->id }})"
                                            size="sm"
                                            icon="trash"
                                            variant="ghost"
                                            class="text-red-500 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20"
                                        />
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
