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

    {{-- FILTER & SEARCH --}}
    <div
        class="flex flex-col md:flex-row gap-4 bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari judul form..."
            class="w-full md:w-80" />
    </div>

    {{-- VIEW 1: TABLE (DESKTOP) --}}
    <div class="hidden md:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
                <thead class="bg-zinc-50 dark:bg-zinc-900/50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider w-16">
                            No</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">
                            Judul & Deskripsi</th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-zinc-500 uppercase tracking-wider">
                            Pertanyaan</th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-zinc-500 uppercase tracking-wider">
                            Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">
                            Ditugaskan Ke</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-zinc-500 uppercase tracking-wider">
                            Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">
                    @forelse ($forms as $form)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-zinc-500">
                                {{ $forms->firstItem() + $loop->index }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm font-bold text-zinc-900 dark:text-zinc-100">{{ $form->title }}
                                </div>
                                <div class="text-xs text-zinc-500 line-clamp-1">{{ $form->description ?? '-' }}</div>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <flux:badge size="sm" color="zinc">{{ $form->questions->count() }} Item
                                </flux:badge>
                            </td>
                            <td class="px-6 py-4 text-center">
                                @if ($form->status === 'published')
                                    <flux:badge size="sm" color="green" icon="check-circle">Published</flux:badge>
                                @else
                                    <flux:badge size="sm" color="zinc" icon="document">Draft</flux:badge>
                                @endif
                            </td>

                            {{-- Avatar Kolom Ditugaskan --}}
                            <td class="px-6 py-4">
                                <div class="flex items-center -space-x-2">
                                    @forelse ($form->assignedUsers->take(4) as $user)
                                        <div class="relative z-10 inline-flex items-center justify-center size-8 rounded-full ring-2 ring-white dark:ring-zinc-900 bg-zinc-100 dark:bg-zinc-800 text-zinc-600 dark:text-zinc-300 text-[10px] font-bold uppercase shadow-sm cursor-help"
                                            title="{{ $user->name }}">
                                            {{ substr($user->name, 0, 2) }}
                                        </div>
                                    @empty
                                        <span class="text-xs text-zinc-400 italic flex items-center gap-1">
                                            <flux:icon.user class="size-3" />
                                            Belum ada
                                        </span>
                                    @endforelse

                                    @if ($form->assignedUsers->count() > 4)
                                        <div
                                            class="relative z-0 inline-flex items-center justify-center size-8 rounded-full ring-2 ring-white dark:ring-zinc-900 bg-zinc-50 dark:bg-zinc-800/50 text-zinc-500 text-[10px] font-bold">
                                            +{{ $form->assignedUsers->count() - 4 }}
                                        </div>
                                    @endif
                                </div>
                            </td>

                            <td class="px-6 py-4 text-right">
                                <div class="flex justify-end gap-2">
                                    <flux:button wire:click="export({{ $form->id }})" size="sm"
                                        icon="arrow-down-tray" variant="ghost" title="Download Excel" />

                                    <flux:button wire:click="openAssignment({{ $form->id }})" size="sm"
                                        icon="user-plus" variant="ghost" title="Tugaskan User" />
                                    <flux:button wire:click="edit({{ $form->id }})" size="sm"
                                        icon="pencil-square" variant="ghost" />

                                    {{-- UPDATED: Menggunakan confirmDelete --}}
                                    <flux:button wire:click="confirmDelete({{ $form->id }})" size="sm" icon="trash"
                                        variant="ghost" class="text-red-500 hover:text-red-600" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-zinc-500">
                                Belum ada form yang dibuat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- VIEW 2: CARD (MOBILE / TABLET) --}}
    <div class="md:hidden grid grid-cols-1 gap-4">
        @foreach ($forms as $form)
            <div
                class="bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm flex flex-col gap-4">
                <div class="flex justify-between items-start">
                    <div>
                        <h3 class="font-bold text-zinc-900 dark:text-zinc-100">{{ $form->title }}</h3>
                        <p class="text-xs text-zinc-500 line-clamp-2 mt-1">
                            {{ $form->description ?? 'Tidak ada deskripsi' }}
                        </p>
                    </div>
                    @if ($form->status === 'published')
                        <flux:badge size="sm" color="green">Published</flux:badge>
                    @else
                        <flux:badge size="sm" color="zinc">Draft</flux:badge>
                    @endif
                </div>

                <div
                    class="flex justify-between items-center text-xs text-zinc-500 border-t border-zinc-100 dark:border-zinc-800 pt-3">
                    <div class="flex items-center gap-1">
                        <flux:icon.document-text class="size-4" />
                        <span>{{ $form->questions->count() }} Pertanyaan</span>
                    </div>
                    <div class="flex items-center gap-1">
                        <flux:icon.users class="size-4" />
                        <span>{{ $form->assignedUsers->count() }} Ditugaskan</span>
                    </div>
                </div>

                <div class="grid grid-cols-4 gap-2">
                    <button type="button" wire:click="export({{ $form->id }})"
                        class="flex flex-col items-center justify-center p-2 bg-zinc-50 hover:bg-zinc-100 rounded-lg text-xs font-medium text-zinc-600 border border-zinc-200 transition">
                        <flux:icon.arrow-down-tray class="size-4 mb-1" />
                        Excel
                    </button>

                    <button type="button" wire:click="openAssignment({{ $form->id }})"
                        class="flex flex-col items-center justify-center p-2 bg-zinc-50 hover:bg-zinc-100 rounded-lg text-xs font-medium text-zinc-600 border border-zinc-200 transition">
                        <flux:icon.user-plus class="size-4 mb-1" />
                        Assign
                    </button>
                    <button type="button" wire:click="edit({{ $form->id }})"
                        class="flex flex-col items-center justify-center p-2 bg-zinc-50 hover:bg-zinc-100 rounded-lg text-xs font-medium text-zinc-600 border border-zinc-200 transition">
                        <flux:icon.pencil-square class="size-4 mb-1" />
                        Edit
                    </button>

                    {{-- UPDATED: Menggunakan confirmDelete --}}
                    <button type="button" wire:click="confirmDelete({{ $form->id }})"
                        class="flex flex-col items-center justify-center p-2 bg-red-50 hover:bg-red-100 rounded-lg text-xs font-medium text-red-600 border border-red-200 transition">
                        <flux:icon.trash class="size-4 mb-1" />
                        Hapus
                    </button>
                </div>
            </div>
        @endforeach

        @if ($forms->isEmpty())
            <div class="text-center py-10 text-zinc-500">
                Belum ada form yang dibuat.
            </div>
        @endif
    </div>

    {{-- PAGINATION --}}
    <div class="mt-2">
        {{ $forms->links() }}
    </div>

    {{-- MODAL BUILDER FORM --}}
    <flux:modal wire:model="modalOpen" class="min-w-[20rem] max-w-4xl">
        <form wire:submit="{{ $isEdit ? 'update' : 'store' }}" class="space-y-6">
            {{-- Modal Header --}}
            <div>
                <h3 class="font-bold text-lg text-zinc-900 dark:text-zinc-100">
                    {{ $isEdit ? 'Edit Form Muslimun' : 'Buat Form Baru' }}
                </h3>
                <p class="text-sm text-zinc-500">Konfigurasi judul dan daftar pertanyaan form.</p>
            </div>

            {{-- 1. INFORMASI DASAR --}}
            <div class="space-y-4 border-b border-zinc-100 dark:border-zinc-700 pb-6">
                <flux:heading size="md">Informasi Form</flux:heading>
                <div class="grid grid-cols-1 gap-4">
                    <flux:input wire:model="title" label="Judul Form" placeholder="Contoh: Laporan Bulanan Muslimun"
                        required />
                    <flux:textarea wire:model="description" label="Deskripsi (Opsional)"
                        placeholder="Jelaskan tujuan form ini..." />
                </div>
            </div>

            {{-- 2. BUILDER PERTANYAAN --}}
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <flux:heading size="md">Daftar Pertanyaan</flux:heading>
                    <flux:button wire:click="addQuestion" size="sm" icon="plus" variant="filled">
                        Tambah Pertanyaan
                    </flux:button>
                </div>

                {{-- Scrollable Container --}}
                <div class="space-y-4 max-h-[500px] overflow-y-auto pr-2 custom-scrollbar">
                    @foreach ($questions as $index => $question)
                        <div
                            class="p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-800/50 relative group">

                            {{-- Item Header --}}
                            <div class="flex justify-between items-start mb-3">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-bold text-zinc-400 uppercase">
                                        Pertanyaan #{{ $index + 1 }}
                                    </span>
                                    @if (isset($question['is_fixed']) && $question['is_fixed'])
                                        <span
                                            class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-700 text-[10px] font-bold border border-amber-200">
                                            Wajib
                                        </span>
                                    @endif
                                </div>
                                @if ($index !== 0)
                                    <button type="button" wire:click="removeQuestion({{ $index }})"
                                        class="text-red-400 hover:text-red-600 transition" title="Hapus pertanyaan">
                                        <flux:icon icon="trash" class="size-4" />
                                    </button>
                                @endif
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                                {{-- Input Pertanyaan --}}
                                <div class="md:col-span-8">
                                    <flux:input wire:model="questions.{{ $index }}.text"
                                        label="Teks Pertanyaan" placeholder="Tulis pertanyaan disini..."
                                        :disabled="$index === 0"
                                        class="{{ $index === 0 ? 'bg-zinc-100 dark:bg-zinc-800 cursor-not-allowed' : '' }}" />
                                </div>

                                {{-- Tipe Pertanyaan --}}
                                <div class="md:col-span-4">
                                    <flux:select wire:model.live="questions.{{ $index }}.type"
                                        label="Tipe Jawaban" :disabled="$index === 0">
                                        <flux:select.option value="text">Jawaban Singkat</flux:select.option>
                                        <flux:select.option value="textarea">Paragraf</flux:select.option>
                                        <flux:select.option value="radio">Pilihan Ganda (Radio)</flux:select.option>
                                        <flux:select.option value="checkbox">Kotak Centang (Checkbox)
                                        </flux:select.option>
                                        <flux:select.option value="select">Dropdown (Select)</flux:select.option>
                                    </flux:select>
                                </div>
                            </div>

                            {{-- Logic Opsi (Muncul jika tipe Radio/Checkbox/Select) --}}
                            @if (in_array($questions[$index]['type'], ['radio', 'checkbox', 'select']))
                                <div class="mt-3 ml-2 pl-3 border-l-2 border-blue-200 dark:border-blue-900">
                                    @if ($index === 0)
                                        <div class="text-xs text-zinc-500 mb-1 font-medium">Opsi Jawaban (Wajib):
                                        </div>
                                        <div
                                            class="p-2 bg-zinc-100 dark:bg-zinc-800 rounded border border-zinc-200 dark:border-zinc-700 text-xs text-zinc-600 dark:text-zinc-400 max-h-20 overflow-y-auto">
                                            {{ $questions[$index]['options'] }}
                                        </div>
                                    @else
                                        <flux:input wire:model="questions.{{ $index }}.options"
                                            label="Opsi Jawaban"
                                            description="Pisahkan dengan koma (Contoh: Opsi A, Opsi B)"
                                            placeholder="Opsi A, Opsi B, Opsi C" size="sm" />
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endforeach

                    @if (empty($questions))
                        <div
                            class="text-center py-6 text-zinc-400 italic text-sm border border-dashed border-zinc-300 rounded-lg">
                            Belum ada pertanyaan. Klik "Tambah Pertanyaan" untuk memulai.
                        </div>
                    @endif
                </div>
            </div>

            {{-- Modal Footer --}}
            <div class="flex justify-end gap-2 pt-4 border-t border-zinc-200 dark:border-zinc-700">
                <flux:button wire:click="$set('modalOpen', false)" variant="ghost">Batal</flux:button>
                <flux:button type="submit" variant="primary">
                    {{ $isEdit ? 'Perbarui' : 'Simpan' }}
                </flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- MODAL ASSIGNMENT --}}
    <flux:modal wire:model="assignModalOpen" class="min-w-[20rem] max-w-lg">
        <form wire:submit="saveAssignment" class="space-y-6">
            <div>
                <h3 class="font-bold text-lg text-zinc-900 dark:text-zinc-100">Tugaskan Form</h3>
                <p class="text-sm text-zinc-500">Pilih user yang berhak mengisi form ini.</p>
            </div>

            <div class="space-y-4">
                {{-- Info Selected Form --}}
                <div class="p-3 bg-zinc-50 dark:bg-zinc-800 rounded-lg border border-zinc-200 dark:border-zinc-700">
                    <span class="block text-xs font-bold text-zinc-400 uppercase tracking-wide">Form yang
                        dipilih</span>
                    <span
                        class="block text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $assignFormTitle }}</span>
                </div>

                {{-- User Selection --}}
                <div>
                    <flux:heading size="sm" class="mb-2">Pilih User (Admin Bidang)</flux:heading>

                    {{-- Search --}}
                    <div class="mb-3" x-data="{ search: '' }">
                        <div class="relative">
                            {{-- Ikon Search --}}
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <flux:icon.magnifying-glass class="size-4 text-zinc-400" />
                            </div>

                            {{-- Input Field --}}
                            <input type="text" x-model="search" placeholder="Cari nama user..."
                                class="block w-full rounded-lg border border-zinc-200 bg-white py-2 pl-10 pr-3 text-sm text-zinc-800 placeholder-zinc-400 focus:border-zinc-800 focus:outline-none focus:ring-1 focus:ring-zinc-800 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:placeholder-zinc-500 dark:focus:border-zinc-500 dark:focus:ring-zinc-500 transition-colors"
                                @input="$el.closest('.relative').parentElement.nextElementSibling.querySelectorAll('label').forEach(el => {
                                    el.style.display = el.innerText.toLowerCase().includes(search.toLowerCase()) ? 'flex' : 'none';
                                })">
                        </div>
                    </div>

                    @if (count($availableUsers) > 0)
                        <div
                            class="max-h-60 overflow-y-auto border border-zinc-200 dark:border-zinc-700 rounded-lg p-1 space-y-1 custom-scrollbar">
                            @foreach ($availableUsers as $user)
                                <label
                                    class="flex items-center justify-between p-2 rounded hover:bg-zinc-50 dark:hover:bg-zinc-800 cursor-pointer transition select-none">
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="h-8 w-8 rounded-full bg-zinc-100 text-zinc-600 border border-zinc-200 flex items-center justify-center text-xs font-bold">
                                            {{ substr($user->name, 0, 1) }}
                                        </div>
                                        <div class="flex flex-col">
                                            <span
                                                class="text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $user->name }}</span>
                                            <span class="text-xs text-zinc-500">{{ $user->email }}</span>
                                        </div>
                                    </div>
                                    <input type="checkbox" wire:model="selectedUserIds" value="{{ $user->id }}"
                                        class="rounded border-zinc-300 text-zinc-900 shadow-sm focus:ring-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:focus:ring-zinc-600 size-4">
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

            <div class="flex justify-end gap-2 pt-4 border-t border-zinc-200 dark:border-zinc-700">
                <flux:button wire:click="$set('assignModalOpen', false)" variant="ghost">Batal</flux:button>
                <flux:button type="submit" variant="primary">Simpan</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- MODAL DELETE CONFIRMATION (ADDED) --}}
    <flux:modal wire:model="deleteModalOpen" class="min-w-[20rem] max-w-sm">
        <div class="space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-red-100 text-red-600 flex items-center justify-center shrink-0">
                    <flux:icon.exclamation-triangle class="size-5" />
                </div>
                <div>
                    <h3 class="font-bold text-zinc-900 dark:text-white">Hapus Form?</h3>
                    <p class="text-sm text-zinc-500">Form beserta seluruh data yang terkait akan dihapus secara
                        permanen.</p>
                </div>
            </div>
            <div class="flex justify-end gap-2 mt-6">
                <flux:button wire:click="$set('deleteModalOpen', false)" variant="ghost">Batal</flux:button>
                <flux:button wire:click="destroy" variant="filled" class="bg-red-600 hover:bg-red-700 text-white">
                    Hapus</flux:button>
            </div>
        </div>
    </flux:modal>

</div>
