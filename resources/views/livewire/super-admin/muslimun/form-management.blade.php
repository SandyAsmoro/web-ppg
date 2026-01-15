<div class="flex flex-col gap-6">

    {{-- HEADER --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-zinc-800 dark:text-zinc-100">Manajemen Form Muslimun</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">Buat form dinamis dan tugaskan kepada Anggota Bidang.</p>
        </div>
        <flux:button wire:click="create" variant="primary" icon="plus" class="w-full md:w-auto">
            Buat Form Baru
        </flux:button>
    </div>

    {{-- FILTER & SEARCH (Visual Consistency) --}}
    <div
        class="flex flex-col md:flex-row gap-4 bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        {{-- Asumsi ada properti $search di Component, jika belum ada bisa ditambahkan nanti --}}
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari judul form..."
            class="w-full md:w-80" />
    </div>

    {{-- VIEW 1: TABLE (DESKTOP) --}}
    <div class="hidden md:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
                <thead class="bg-zinc-50 dark:bg-zinc-900/50">
                    <tr>
                        {{-- [ADD] Header No --}}
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider w-16">
                            No</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">Judul
                            Form</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">
                            Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">
                            Ditugaskan Ke</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-zinc-500 uppercase tracking-wider">Aksi
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">
                    @forelse ($forms as $form)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                            <td class="px-6 py-4 font-medium text-zinc-500">
                                {{ $loop->iteration }}
                            </td>

                            <td class="px-6 py-4">
                                <div class="flex flex-col">
                                    <span
                                        class="text-sm font-bold text-zinc-900 dark:text-zinc-100">{{ $form->title }}</span>
                                    <span
                                        class="text-xs text-zinc-500 truncate max-w-xs">{{ $form->description }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <flux:badge size="sm"
                                    color="{{ $form->status === 'published' ? 'green' : 'zinc' }}">
                                    {{ ucfirst($form->status) }}
                                </flux:badge>
                            </td>
                            <td class="px-6 py-4">
                                @if ($form->assignedUsers->count() > 0)
                                    <div class="flex -space-x-2 overflow-hidden">
                                        @foreach ($form->assignedUsers->take(3) as $user)
                                            <div class="inline-flex size-7 shrink-0 items-center justify-center rounded-full bg-zinc-200 ring-2 ring-white dark:bg-zinc-700 dark:ring-zinc-800 text-[10px] font-bold text-zinc-600 dark:text-zinc-300"
                                                title="{{ $user->name }}">
                                                {{ substr($user->name, 0, 1) }}
                                            </div>
                                        @endforeach
                                        @if ($form->assignedUsers->count() > 3)
                                            <div
                                                class="inline-flex size-7 shrink-0 items-center justify-center rounded-full bg-zinc-100 ring-2 ring-white dark:bg-zinc-800 dark:ring-zinc-800 text-[9px] text-zinc-500 border border-zinc-200 dark:border-zinc-600">
                                                +{{ $form->assignedUsers->count() - 3 }}
                                            </div>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-xs text-zinc-400 italic">Belum ada</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                <div class="flex justify-end gap-2">
                                    <flux:button wire:click="openAssignment({{ $form->id }})" size="sm"
                                        icon="users" variant="ghost" title="Tugaskan User" />
                                    <flux:button wire:click="edit({{ $form->id }})" size="sm"
                                        icon="pencil-square" variant="ghost" />
                                    <flux:button wire:click="delete({{ $form->id }})" size="sm" icon="trash"
                                        variant="ghost" class="text-red-500 hover:text-red-600" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-12 text-zinc-500">
                                <div class="flex flex-col items-center justify-center gap-2">
                                    <flux:icon.document-text class="size-8 text-zinc-300" />
                                    <p>Belum ada form yang dibuat.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- VIEW 2: CARD LIST (MOBILE) --}}
    <div class="md:hidden grid grid-cols-1 gap-4">
        @foreach ($forms as $form)
            <div
                class="relative bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm flex flex-col gap-3">

                <span class="absolute top-4 right-4 text-xs font-bold text-zinc-300 dark:text-zinc-600">
                    #{{ $loop->iteration }}
                </span>

                <div class="flex justify-between items-start pr-6">
                    <flux:badge size="sm" color="{{ $form->status === 'published' ? 'green' : 'zinc' }}">
                        {{ ucfirst($form->status) }}
                    </flux:badge>

                    {{-- Avatar Stack Mobile --}}
                    @if ($form->assignedUsers->count() > 0)
                        <div class="flex -space-x-2">
                            @foreach ($form->assignedUsers->take(3) as $user)
                                <div
                                    class="inline-flex size-6 shrink-0 items-center justify-center rounded-full bg-zinc-200 ring-2 ring-white dark:bg-zinc-700 dark:ring-zinc-800 text-[9px] font-bold">
                                    {{ substr($user->name, 0, 1) }}
                                </div>
                            @endforeach
                            @if ($form->assignedUsers->count() > 3)
                                <div
                                    class="inline-flex size-6 shrink-0 items-center justify-center rounded-full bg-zinc-100 ring-2 ring-white text-[8px] text-zinc-500 border">
                                    +{{ $form->assignedUsers->count() - 3 }}
                                </div>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- Content Card --}}
                <div>
                    <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">{{ $form->title }}</h3>
                    <p class="text-sm text-zinc-500 line-clamp-2 mt-1">
                        {{ $form->description ?? 'Tidak ada deskripsi.' }}</p>
                </div>

                {{-- Action Card --}}
                <div class="flex gap-2 mt-auto pt-3 border-t border-zinc-100 dark:border-zinc-800">
                    <button wire:click="openAssignment({{ $form->id }})"
                        class="flex-1 py-2 bg-zinc-50 dark:bg-zinc-800 text-zinc-600 dark:text-zinc-300 rounded-lg text-xs font-bold border border-zinc-200 dark:border-zinc-700">
                        Assign
                    </button>
                    <button wire:click="edit({{ $form->id }})"
                        class="flex-1 py-2 bg-zinc-100 dark:bg-zinc-700 text-zinc-700 dark:text-zinc-200 rounded-lg text-xs font-bold">
                        Edit
                    </button>
                    <button wire:click="delete({{ $form->id }})"
                        class="flex-1 py-2 bg-red-50 dark:bg-red-900/20 text-red-600 dark:text-red-400 rounded-lg text-xs font-bold">
                        Hapus
                    </button>
                </div>
            </div>
        @endforeach

        {{-- Empty State Mobile --}}
        @if ($forms->isEmpty())
            <div
                class="rounded-xl border border-dashed border-zinc-300 dark:border-zinc-700 p-8 text-center bg-zinc-50 dark:bg-zinc-800/50">
                <flux:icon.document-text class="size-8 text-zinc-400 mx-auto mb-3" />
                <h3 class="text-lg font-medium text-zinc-900 dark:text-zinc-100">Data Kosong</h3>
                <p class="text-zinc-500 text-sm">Belum ada form yang dibuat.</p>
            </div>
        @endif
    </div>

    {{-- MODAL BUILDER FORM --}}
    <x-modal-form show="modalOpen" :title="$isEdit ? 'Edit Form Muslimun' : 'Buat Form Baru'" action="{{ $isEdit ? 'update' : 'store' }}"
        class="!min-w-[600px] lg:!min-w-[800px]">

        {{-- 1. INFORMASI DASAR --}}
        <div class="space-y-4 border-b border-zinc-100 dark:border-zinc-700 pb-6 mb-6">
            <flux:heading size="md">Informasi Form</flux:heading>
            <flux:input wire:model="title" label="Judul Form" placeholder="Contoh: Laporan Bulanan Muslimun" />
            <flux:textarea wire:model="description" label="Deskripsi (Opsional)"
                placeholder="Jelaskan tujuan form ini..." />
        </div>

        {{-- 2. BUILDER PERTANYAAN --}}
        <div class="space-y-4">
            <div class="flex items-center justify-between">
                <flux:heading size="md">Daftar Pertanyaan</flux:heading>
                <flux:button wire:click="addQuestion" size="sm" icon="plus" variant="filled">Tambah Pertanyaan
                </flux:button>
            </div>

            <div class="space-y-4 max-h-[400px] overflow-y-auto pr-2 custom-scrollbar">
                @foreach ($questions as $index => $question)
                    <div
                        class="p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-800/50 relative group">

                        {{-- Header Item --}}
                        <div class="flex justify-between items-start mb-3">
                            <span class="text-xs font-bold text-zinc-400 uppercase">Pertanyaan
                                #{{ $index + 1 }}</span>
                            <button type="button" wire:click="removeQuestion({{ $index }})"
                                class="text-red-400 hover:text-red-600 transition">
                                <flux:icon icon="trash" class="size-4" />
                            </button>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                            {{-- Input Pertanyaan --}}
                            <div class="md:col-span-8">
                                <flux:input wire:model="questions.{{ $index }}.text"
                                    placeholder="Tulis pertanyaan disini..." />
                            </div>

                            {{-- Tipe Pertanyaan --}}
                            <div class="md:col-span-4">
                                <flux:select wire:model.live="questions.{{ $index }}.type">
                                    <flux:select.option value="text">Jawaban Singkat</flux:select.option>
                                    <flux:select.option value="textarea">Paragraf</flux:select.option>
                                    <flux:select.option value="radio">Pilihan Ganda (Radio)</flux:select.option>
                                    <flux:select.option value="checkbox">Kotak Centang (Checkbox)</flux:select.option>
                                </flux:select>
                            </div>
                        </div>

                        {{-- Logic Opsi (Muncul jika tipe Radio/Checkbox) --}}
                        @if (in_array($questions[$index]['type'], ['radio', 'checkbox']))
                            <div class="mt-3 ml-2 pl-3 border-l-2 border-blue-200 dark:border-blue-900">
                                <flux:input wire:model="questions.{{ $index }}.options" label="Opsi Jawaban"
                                    description="Pisahkan dengan koma (Contoh: Setuju, Tidak Setuju, Ragu-ragu)"
                                    placeholder="Opsi A, Opsi B, Opsi C" size="sm" />
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            @if (empty($questions))
                <div
                    class="text-center py-4 text-zinc-400 italic text-sm border border-dashed border-zinc-300 rounded-lg">
                    Belum ada pertanyaan. Klik "Tambah Pertanyaan" untuk memulai.
                </div>
            @endif
        </div>
    </x-modal-form>

    {{-- MODAL ASSIGNMENT --}}
    <x-modal-form show="assignModalOpen" title="Tugaskan Form" action="saveAssignment">
        <div class="space-y-4">
            {{-- Info Form --}}
            <div class="p-3 bg-zinc-50 dark:bg-zinc-800/50 rounded-lg border border-zinc-200 dark:border-zinc-700">
                <span class="text-xs text-zinc-500 uppercase tracking-wider font-bold">Form Terpilih</span>
                <div class="text-sm font-medium text-zinc-900 dark:text-white mt-1">
                    {{ $this->assignFormTitle }}
                </div>
            </div>

            {{-- Area Pilih User dengan Search (Alpine.js) --}}
            <div class="space-y-3" x-data="{ search: '' }">
                <div class="flex flex-col gap-2">
                    <flux:heading size="sm">Pilih Anggota Bidang</flux:heading>

                    {{-- Input Search --}}
                    <flux:input x-model="search" icon="magnifying-glass" placeholder="Cari nama atau email..."
                        size="sm" />
                </div>

                @if (count($availableUsers) > 0)
                    <div
                        class="max-h-[300px] overflow-y-auto border border-zinc-200 dark:border-zinc-700 rounded-lg divide-y divide-zinc-100 dark:divide-zinc-700 custom-scrollbar">
                        @foreach ($availableUsers as $user)
                            <label
                                class="flex items-center justify-between p-3 hover:bg-zinc-50 dark:hover:bg-zinc-800 cursor-pointer transition"
                                {{-- Logika Filter Tampilan --}}
                                x-show="search === '' ||
                                        '{{ strtolower($user->name) }}'.includes(search.toLowerCase()) ||
                                        '{{ strtolower($user->email) }}'.includes(search.toLowerCase())">
                                <div class="flex items-center gap-3">
                                    <div
                                        class="size-8 rounded-full bg-zinc-200 dark:bg-zinc-700 flex items-center justify-center text-xs font-bold">
                                        {{ substr($user->name, 0, 2) }}
                                    </div>
                                    <div class="flex flex-col">
                                        <span
                                            class="text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $user->name }}</span>
                                        <span class="text-xs text-zinc-500">{{ $user->email }}</span>
                                    </div>
                                </div>

                                <input type="checkbox" wire:model="selectedUserIds" value="{{ $user->id }}"
                                    class="rounded border-zinc-300 text-primary-600 shadow-sm focus:ring-primary-500 dark:border-zinc-700 dark:bg-zinc-900 dark:focus:ring-primary-600 size-4">
                            </label>
                        @endforeach

                        {{-- Pesan jika tidak ada hasil pencarian --}}
                        <div x-show="search !== '' && $el.parentElement.querySelectorAll('label[style*=\'display: none\']').length === {{ count($availableUsers) }}"
                            class="p-4 text-center text-sm text-zinc-500 italic" style="display: none;">
                            User tidak ditemukan.
                        </div>
                    </div>

                    <div class="text-xs text-zinc-400 text-right mt-1">
                        Terpilih: {{ count($selectedUserIds) }} orang
                    </div>
                @else
                    <div
                        class="text-center py-6 text-zinc-500 bg-zinc-50 rounded-lg border border-dashed border-zinc-300">
                        Tidak ada user dengan role 'admin-bidang'.
                    </div>
                @endif
            </div>
        </div>
    </x-modal-form>

</div>
