<div class="flex h-full w-full flex-1 flex-col gap-4 lg:gap-8">

    <div class="flex items-center justify-between">
        <div>
            <flux:heading size="lg" class="lg:text-xl">Manajemen User</flux:heading>
            <flux:subheading>Daftar seluruh pengguna aplikasi.</flux:subheading>
        </div>

        <flux:button wire:click="create" variant="primary" icon="plus"
            class="max-sm:!px-3 max-sm:!w-10 max-sm:[&_span]:hidden">
            <span class="hidden sm:inline">Tambah User</span>
        </flux:button>
    </div>

    @php
        // LOGIC GROUPING
        $groupedUsers = $users->groupBy(function ($item) {
            return $item->getRoleNames()->first() ?? 'No Role';
        });

        // 1. Inisialisasi Nomor Urut berdasarkan halaman pagination
        $nomor = $users->firstItem() ?? 1;
    @endphp

    {{-- ========================================== --}}
    {{-- TAMPILAN DESKTOP (TABLE) --}}
    {{-- ========================================== --}}
    <div class="hidden lg:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-left text-sm text-zinc-600 dark:text-zinc-400">
            <thead class="bg-zinc-50 text-xs uppercase text-zinc-500 dark:bg-zinc-900 dark:text-zinc-400">
                <tr>
                    {{-- 2. Tambahkan Header No --}}
                    <th class="px-6 py-4 font-medium w-16">No</th>
                    <th class="px-6 py-4 font-medium">User Info</th>
                    <th class="px-6 py-4 font-medium">Role & Scope</th>
                    <th class="px-6 py-4 font-medium text-end">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">
                @forelse($groupedUsers as $roleName => $usersInRole)
                    {{-- HEADER ROLE --}}
                    <tr class="bg-zinc-100/80 dark:bg-zinc-800/80">
                        {{-- Ubah colspan jadi 4 --}}
                        <td colspan="4"
                            class="px-6 py-2 text-xs font-bold uppercase tracking-wider text-zinc-600 dark:text-zinc-300 border-y border-zinc-200 dark:border-zinc-700">
                            Role: {{ str_replace(['-', '_'], ' ', $roleName) }}
                        </td>
                    </tr>

                    @php
                        $subGrouped = $usersInRole->groupBy(function ($item) use ($roleName) {
                            if (in_array($roleName, ['admin-bidang', 'anggota-bidang'])) {
                                return $item->scope_bidang ?? 'Tanpa Bidang';
                            } elseif ($roleName === 'pjp-wilayah') {
                                return $item->location->name ?? 'Tanpa Lokasi';
                            }
                            return '';
                        });
                    @endphp

                    @foreach ($subGrouped as $subKey => $finalUsers)
                        @foreach ($finalUsers as $user)
                            <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                                {{-- 3. Tambahkan Kolom Nomor (Increment Manual) --}}
                                <td class="px-6 py-4 font-medium text-zinc-500">
                                    {{ $nomor++ }}
                                </td>

                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="flex h-10 w-10 items-center justify-center rounded-full bg-zinc-100 dark:bg-zinc-800 font-bold text-zinc-600 dark:text-zinc-300">
                                            {{ substr($user->name, 0, 1) }}
                                        </div>
                                        <div>
                                            <div class="font-medium text-zinc-900 dark:text-white">{{ $user->name }}
                                            </div>
                                            <div class="text-xs">{{ $user->email }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex flex-col items-start gap-1">
                                        <span
                                            class="inline-flex items-center rounded-md bg-blue-50 px-2 py-1 text-xs font-medium text-blue-700 ring-1 ring-inset ring-blue-700/10 dark:bg-blue-900/30 dark:text-blue-400 dark:ring-blue-400/30">
                                            {{ $user->getRoleNames()->first() ?? 'No Role' }}
                                        </span>
                                        @if ($user->scope_bidang)
                                            <span class="text-[11px] text-zinc-500 flex items-center gap-1">
                                                <flux:icon icon="briefcase" class="size-3" /> {{ $user->scope_bidang }}
                                            </span>
                                        @elseif($user->location)
                                            <span class="text-[11px] text-zinc-500 flex items-center gap-1">
                                                <flux:icon icon="map-pin" class="size-3" /> {{ $user->location->name }}
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-end">
                                    <div class="flex justify-end gap-2">
                                        <flux:button wire:click="edit({{ $user->id }})" size="sm"
                                            icon="pencil-square" variant="ghost"
                                            class="text-zinc-500 hover:text-blue-600" />
                                        <flux:button wire:confirm="Reset?"
                                            wire:click="resetPassword({{ $user->id }})" size="sm"
                                            icon="key" variant="ghost"
                                            class="text-amber-500 hover:text-amber-600" />
                                        <flux:button wire:confirm="Hapus?" wire:click="delete({{ $user->id }})"
                                            size="sm" icon="trash" variant="ghost"
                                            class="text-red-500 hover:text-red-600" />
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    @endforeach
                @empty
                    <tr>
                        <td colspan="3" class="px-6 py-8 text-center text-zinc-500">Belum ada data user.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- ========================================== --}}
    {{-- TAMPILAN MOBILE --}}
    {{-- ========================================== --}}
    <div class="flex flex-col gap-6 lg:hidden">
        @php
            $nomorMobile = $users->firstItem() ?? 1;
        @endphp

        @forelse($groupedUsers as $roleName => $usersInRole)
            <div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach ($usersInRole as $user)
                        <div
                            class="relative flex flex-col rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900 p-5">

                            <span class="absolute top-4 right-4 text-xs font-bold text-zinc-300 dark:text-zinc-600">
                                #{{ $nomorMobile++ }}
                            </span>

                            <div class="flex items-start justify-between mb-4">
                                <div class="flex items-center gap-3">
                                    <div
                                        class="flex h-12 w-12 items-center justify-center rounded-full bg-zinc-100 dark:bg-zinc-800 font-bold text-lg text-zinc-600 dark:text-zinc-300">
                                        {{ substr($user->name, 0, 1) }}
                                    </div>
                                    <div>
                                        <div class="font-bold text-zinc-900 dark:text-white line-clamp-1">
                                            {{ $user->name }}</div>
                                        <div class="text-xs text-zinc-500 line-clamp-1">{{ $user->email }}</div>
                                    </div>
                                </div>
                            </div>
                            <div class="flex flex-wrap gap-2 mb-2">
                                <span
                                    class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-1 text-xs font-medium text-blue-700 dark:bg-blue-900/30 dark:text-blue-400">
                                    {{ $user->getRoleNames()->first() ?? 'No Role' }}
                                </span>
                                @if ($user->scope_bidang)
                                    <span
                                        class="inline-flex items-center gap-1 rounded-full bg-zinc-100 px-2.5 py-1 text-xs text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400">
                                        <flux:icon icon="briefcase" class="size-3" /> {{ $user->scope_bidang }}
                                    </span>
                                @elseif($user->location)
                                    <span
                                        class="inline-flex items-center gap-1 rounded-full bg-zinc-100 px-2.5 py-1 text-xs text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400">
                                        <flux:icon icon="map-pin" class="size-3" /> {{ $user->location->name }}
                                    </span>
                                @endif
                            </div>
                            <div
                                class="mt-auto flex items-center justify-between border-t border-zinc-100 bg-zinc-50/50 px-4 py-3 dark:border-zinc-700/50 dark:bg-zinc-800/50 -mx-5 -mb-5 rounded-b-xl">
                                <span
                                    class="text-[10px] text-zinc-400 uppercase font-semibold tracking-wider">Aksi</span>
                                <div class="flex gap-3">
                                    <button wire:click="edit({{ $user->id }})"
                                        class="text-zinc-500 hover:text-blue-600">
                                        <flux:icon icon="pencil-square" class="size-5" />
                                    </button>
                                    <button wire:click="resetPassword({{ $user->id }})"
                                        class="text-amber-500 hover:text-amber-600">
                                        <flux:icon icon="key" class="size-5" />
                                    </button>
                                    <button wire:click="delete({{ $user->id }})"
                                        class="text-red-500 hover:text-red-600">
                                        <flux:icon icon="trash" class="size-5" />
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="col-span-full py-12 text-center text-zinc-500">Belum ada data user.</div>
        @endforelse
    </div>

    {{-- Pagination Links (Penting jika menggunakan ->paginate()) --}}
    @if (method_exists($users, 'links'))
        <div class="mt-4">
            {{ $users->links() }}
        </div>
    @endif

    {{-- MODAL FORM (Tetap sama seperti sebelumnya) --}}
    <x-modal-form show="modalOpen" :title="$isEdit ? 'Edit User' : 'Tambah User Baru'" :subtitle="$isEdit ? 'Perbarui data pengguna.' : 'Tambahkan pengguna baru.'" :action="$isEdit ? 'update' : 'store'" cancelAction="cancel"
        :submitText="$isEdit ? 'Simpan Perubahan' : 'Buat User'">
        <flux:input wire:model="name" label="Nama Lengkap" placeholder="Contoh: John Doe" />
        <flux:input wire:model="email" type="email" label="Email Address" placeholder="email@contoh.com" />
        <flux:select wire:model.live="role" label="Role / Jabatan" placeholder="Pilih Role...">
            <flux:select.option value="super-admin">Super Admin</flux:select.option>
            <flux:select.option value="pembina">Pembina</flux:select.option>
            <flux:select.option value="admin-bidang">Admin Bidang</flux:select.option>
            <flux:select.option value="anggota-bidang">Anggota Bidang</flux:select.option>
            <flux:select.option value="pjp-wilayah">PJP Wilayah (Desa/Kelompok)</flux:select.option>
        </flux:select>
        @if (in_array($role, ['admin-bidang', 'anggota-bidang']))
            <div class="p-3 bg-blue-50/50 rounded-lg border border-blue-100 dark:bg-blue-900/10 dark:border-blue-800">
                <flux:select wire:model="scope_bidang" label="Pilih Bidang Tugas">
                    <flux:select.option value="Pengurus Harian">Pengurus Harian</flux:select.option>
                    <flux:select.option value="Kurikulum">Kurikulum</flux:select.option>
                    <flux:select.option value="Tenaga Pendidik">Tenaga Pendidik</flux:select.option>
                    <flux:select.option value="Penggalang Dana">Penggalang Dana</flux:select.option>
                    <flux:select.option value="Sarana Prasarana">Sarana Prasarana</flux:select.option>
                    <flux:select.option value="KMM">KMM</flux:select.option>
                    <flux:select.option value="Olahraga dan Seni">Olahraga dan Seni</flux:select.option>
                    <flux:select.option value="Kemandirian">Kemandirian</flux:select.option>
                    <flux:select.option value="Keputrian">Keputrian</flux:select.option>
                    <flux:select.option value="Bimbingan Konseling">Bimbingan Konseling</flux:select.option>
                    <flux:select.option value="Tahfidz">Tahfidz</flux:select.option>
                </flux:select>
            </div>
        @endif
        @if ($role === 'pjp-wilayah')
            <div
                class="p-3 bg-emerald-50/50 rounded-lg border border-emerald-100 dark:bg-emerald-900/10 dark:border-emerald-800 space-y-4">
                <flux:radio.group wire:model.live="pjp_level" label="Tingkatan PJP">
                    <flux:radio value="desa" label="PJP Desa" />
                    <flux:radio value="kelompok" label="PJP Kelompok" />
                </flux:radio.group>
                <flux:select wire:model="location_id" label="Lokasi Bertugas" searchable>
                    @if (isset($locations))
                        @foreach ($locations as $loc)
                            <flux:select.option value="{{ $loc->id }}">{{ $loc->name }}
                                ({{ $loc->village }})
                            </flux:select.option>
                        @endforeach
                    @endif
                </flux:select>
            </div>
        @endif
        <div class="space-y-4 pt-4 border-t border-zinc-100 dark:border-zinc-800 mt-2">
            <flux:input wire:model="password" type="password" label="Password" viewable
                description="{{ $isEdit ? 'Biarkan kosong jika tetap.' : 'Min 8 karakter.' }}" />
            <flux:input wire:model="password_confirmation" type="password" label="Konfirmasi Password" viewable />
        </div>
    </x-modal-form>

    <x-toast />
</div>
