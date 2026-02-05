{{-- <div class="flex h-full w-full flex-1 flex-col gap-4 lg:gap-8"> --}}
<div class="flex flex-col gap-6">
    {{-- HEADER --}}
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

    {{-- SEARCH --}}
    <div
        class="flex flex-col md:flex-row gap-4 bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass"
            placeholder="Cari nama atau email..." class="w-full md:w-80" />
    </div>

    @php
        // LOGIC GROUPING
        $groupedUsers = $users->groupBy(function ($item) {
            return $item->getRoleNames()->first() ?? 'No Role';
        });
        $nomor = $users->firstItem() ?? 1;
    @endphp

    {{-- TABLE DESKTOP --}}
    <div class="hidden lg:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-left text-sm text-zinc-600 dark:text-zinc-400">
            <thead class="bg-zinc-50 text-xs uppercase text-zinc-500 dark:bg-zinc-900 dark:text-zinc-400">
                <tr>
                    <th class="px-6 py-4 font-medium w-16">No</th>
                    <th class="px-6 py-4 font-medium">User Info</th>
                    <th class="px-6 py-4 font-medium">Role & Scope</th>
                    <th class="px-6 py-4 font-medium text-end">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">
                @forelse($groupedUsers as $roleName => $usersInRole)
                    <tr class="bg-zinc-100/80 dark:bg-zinc-800/80">
                        <td colspan="4"
                            class="px-6 py-2 text-xs font-bold uppercase tracking-wider text-zinc-600 dark:text-zinc-300 border-y border-zinc-200 dark:border-zinc-700">
                            Role: {{ str_replace(['-', '_'], ' ', $roleName) }}
                        </td>
                    </tr>

                    @php
                        $subGrouped = $usersInRole->groupBy(function ($item) use ($roleName) {
                            if (in_array($roleName, ['admin-bidang'])) {
                                return $item->scope_bidang ?? 'Tanpa Bidang';
                            } elseif ($roleName === 'pjp-wilayah') {
                                if ($item->pjp_level === 'desa') {
                                    return $item->scope_bidang ?? 'Tanpa Desa';
                                }
                                return $item->location->name ?? 'Tanpa Kelompok';
                            }
                            return '';
                        });
                    @endphp

                    @foreach ($subGrouped as $subKey => $finalUsers)
                        @foreach ($finalUsers as $user)
                            <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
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
                                                <flux:icon
                                                    icon="{{ $user->pjp_level === 'desa' ? 'map' : 'briefcase' }}"
                                                    class="size-3" />
                                                {{ $user->scope_bidang }}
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

                                        {{-- MODAL TRIGGER: RESET --}}
                                        <flux:button wire:click="confirmResetPassword({{ $user->id }})"
                                            size="sm" icon="key" variant="ghost"
                                            class="text-amber-500 hover:text-amber-600" />

                                        @if ($user->id !== 1)
                                            {{-- MODAL TRIGGER: DELETE --}}
                                            <flux:button wire:click="confirmDelete({{ $user->id }})" size="sm"
                                                icon="trash" variant="ghost"
                                                class="text-red-500 hover:text-red-600" />
                                        @else
                                            <div class="w-8"></div>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    @endforeach
                @empty
                    <tr>
                        <td colspan="4" class="px-6 py-8 text-center text-zinc-500">Belum ada data user.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- TAMPILAN MOBILE --}}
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
                                        <flux:icon icon="{{ $user->pjp_level === 'desa' ? 'map' : 'briefcase' }}"
                                            class="size-3" />
                                        {{ $user->scope_bidang }}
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

                                    {{-- MODAL TRIGGER: RESET (MOBILE) --}}
                                    <button wire:click="confirmResetPassword({{ $user->id }})"
                                        class="text-amber-500 hover:text-amber-600">
                                        <flux:icon icon="key" class="size-5" />
                                    </button>

                                    @if ($user->id !== 1)
                                        {{-- MODAL TRIGGER: DELETE (MOBILE) --}}
                                        <button wire:click="confirmDelete({{ $user->id }})"
                                            class="text-red-500 hover:text-red-600">
                                            <flux:icon icon="trash" class="size-5" />
                                        </button>
                                    @endif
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

    @if (method_exists($users, 'links'))
        <div class="mt-4">
            {{ $users->links() }}
        </div>
    @endif

    {{-- MODAL FORM (CREATE/EDIT) --}}
    <x-modal-form show="modalOpen" :title="$isEdit ? 'Edit User' : 'Tambah User Baru'" :subtitle="$isEdit ? 'Perbarui data pengguna.' : 'Tambahkan pengguna baru.'" :action="$isEdit ? 'update' : 'store'" cancelAction="cancel"
        :submitText="$isEdit ? 'Simpan Perubahan' : 'Buat User'">
        <flux:input wire:model="name" label="Nama Lengkap" placeholder="Contoh: John Doe" />
        <flux:input wire:model="email" type="email" label="Email Address" placeholder="email@contoh.com" />

        <flux:select wire:model.live="role" label="Role / Jabatan" placeholder="Pilih Role...">
            <flux:select.option value="pembina">Pembina</flux:select.option>
            <flux:select.option value="admin-bidang">Admin Bidang</flux:select.option>
            <flux:select.option value="pjp-wilayah">PJP Wilayah (Desa/Kelompok)</flux:select.option>
            <flux:select.option value="guest">Tamu</flux:select.option>
        </flux:select>

        @if (in_array($role, ['admin-bidang']))
            <div class="p-3 bg-blue-50/50 rounded-lg border border-blue-100 dark:bg-blue-900/10 dark:border-blue-800">
                <flux:select wire:model="scope_bidang" label="Pilih Bidang Tugas" placeholder="Pilih Bidang...">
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

                @if ($pjp_level === 'kelompok')
                    <flux:select wire:model="location_id" label="Lokasi Bertugas" placeholder="Pilih Lokasi..."
                        searchable>
                        @if (isset($locations))
                            @foreach ($locations as $loc)
                                <flux:select.option value="{{ $loc->id }}">{{ $loc->name }}
                                    ({{ $loc->village }})
                                </flux:select.option>
                            @endforeach
                        @endif
                    </flux:select>
                @elseif ($pjp_level === 'desa')
                    <flux:select wire:model="scope_bidang" label="Lokasi Bertugas (Desa)"
                        placeholder="Pilih Desa...">
                        @foreach ($desaOptions as $desa)
                            <flux:select.option value="{{ $desa }}">{{ $desa }}</flux:select.option>
                        @endforeach
                    </flux:select>
                @endif
            </div>
        @endif
        <div class="space-y-4 pt-4 border-t border-zinc-100 dark:border-zinc-800 mt-2">
            <flux:input wire:model="password" type="password" label="Password" viewable
                description="{{ $isEdit ? 'Biarkan kosong jika tetap.' : 'Min 8 karakter.' }}" />
            <flux:input wire:model="password_confirmation" type="password" label="Konfirmasi Password" viewable />
        </div>
    </x-modal-form>

    {{-- MODAL 1: KONFIRMASI DELETE --}}
    <flux:modal wire:model="deleteModalOpen" class="min-w-[20rem] max-w-sm">
        <div class="space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-red-100 text-red-600 flex items-center justify-center shrink-0">
                    <flux:icon.exclamation-triangle class="size-5" />
                </div>
                <div>
                    <h3 class="font-bold text-zinc-900 dark:text-white">Hapus User?</h3>
                    <p class="text-sm text-zinc-500">Data user akan dihapus permanen.</p>
                </div>
            </div>
            <div class="flex justify-end gap-2 mt-6">
                <flux:button wire:click="$set('deleteModalOpen', false)" variant="ghost">Batal</flux:button>
                <flux:button wire:click="destroy" variant="filled" class="bg-red-600 hover:bg-red-700 text-white">
                    Hapus
                </flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- MODAL 2: KONFIRMASI RESET PASSWORD --}}
    <flux:modal wire:model="resetConfirmModalOpen" class="min-w-[20rem] max-w-sm">
        <div class="space-y-4">
            <div class="flex items-center gap-3">
                <div
                    class="w-10 h-10 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center shrink-0">
                    <flux:icon.key class="size-5" />
                </div>
                <div>
                    <h3 class="font-bold text-zinc-900 dark:text-white">Reset Password?</h3>
                    <p class="text-sm text-zinc-500">
                        Password untuk <b>{{ $resetName }}</b> akan diubah menjadi password acak baru.
                    </p>
                </div>
            </div>
            <div class="flex justify-end gap-2 mt-6">
                <flux:button wire:click="$set('resetConfirmModalOpen', false)" variant="ghost">Batal</flux:button>
                <flux:button wire:click="processResetPassword" variant="filled"
                    class="bg-amber-500 hover:bg-amber-600 text-white border-transparent">
                    Reset Sekarang
                </flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- MODAL 3: HASIL RESET PASSWORD (DENGAN COPY) --}}
    <flux:modal wire:model="resetResultModalOpen" class="min-w-[22rem] max-w-md">
        <div class="space-y-4">
            <div class="flex flex-col items-center justify-center text-center">
                <div class="w-12 h-12 rounded-full bg-green-100 text-green-600 flex items-center justify-center mb-3">
                    <flux:icon.check-circle class="size-6" />
                </div>
                <h3 class="text-lg font-bold text-zinc-900 dark:text-white">Reset Berhasil</h3>
                <p class="text-sm text-zinc-500">
                    Password baru untuk <b>{{ $resetName }}</b> berhasil dibuat.
                </p>
            </div>

            {{-- Box Password & Copy --}}
            <div class="mt-4 flex items-center justify-between gap-3 p-3 bg-zinc-50 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 rounded-lg"
                x-data="{ copied: false }">
                <code
                    class="font-mono text-lg font-bold text-zinc-800 dark:text-zinc-200 select-all tracking-wider flex-1 text-center">
                    {{ $newGeneratedPassword }}
                </code>

                <button
                    @click="
                        navigator.clipboard.writeText('{{ $newGeneratedPassword }}');
                        copied = true;
                        setTimeout(() => copied = false, 2000);
                    "
                    class="shrink-0 flex items-center justify-center p-2 rounded-md transition-all duration-200 focus:outline-none"
                    :class="copied
                        ?
                        'text-green-600 bg-green-100 dark:bg-green-900/30 dark:text-green-400' :
                        'text-zinc-400 hover:text-zinc-600 hover:bg-zinc-200 dark:hover:bg-zinc-700 dark:hover:text-zinc-200'"
                    title="Salin Password">
                    <template x-if="!copied">
                        <flux:icon.clipboard class="size-5" />
                    </template>
                    <template x-if="copied">
                        <flux:icon.check class="size-5" />
                    </template>
                </button>
            </div>

            <div class="flex justify-center mt-6">
                <flux:button wire:click="$set('resetResultModalOpen', false)" class="w-full">
                    Tutup
                </flux:button>
            </div>
        </div>
    </flux:modal>

    <x-toast />
</div>
