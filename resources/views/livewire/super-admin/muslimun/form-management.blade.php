<div class="flex h-full w-full flex-1 flex-col gap-4 md:gap-6">

    {{-- HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-zinc-700 dark:text-zinc-100">Manajemen Form Muslimun</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">Buat form dinamis dan tugaskan kepada Anggota Bidang.</p>
        </div>
        <flux:button wire:click="create" variant="primary" icon="plus"
            class="w-full sm:w-auto justify-center sm:justify-start">
            <span class="hidden sm:inline">Buat Form Baru</span>
            <span class="sm:hidden">Buat</span>
        </flux:button>
    </div>

    {{-- FILTER & SEARCH --}}
    <div
        class="flex flex-col sm:flex-row gap-3 sm:gap-4 bg-white dark:bg-zinc-900 p-4 md:p-6 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari judul form..."
            class="w-full sm:flex-1" />
    </div>

    {{-- VIEW 1: TABLE (DESKTOP, >= lg) --}}
    <div class="hidden lg:block overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <table class="w-full table-fixed text-left text-sm text-zinc-600 dark:text-zinc-400">
            <colgroup>
                <col style="width: 6%">
                <col style="width: 30%">
                <col style="width: 12%">
                <col style="width: 12%">
                <col style="width: 20%">
                <col style="width: 20%">
            </colgroup>
            <thead class="bg-zinc-50 text-xs uppercase text-zinc-500 dark:bg-zinc-900 dark:text-zinc-400">
                <tr>
                    <th class="px-6 py-4 font-medium">No</th>
                    <th class="px-6 py-4 font-medium">Judul & Deskripsi</th>
                    <th class="px-6 py-4 font-medium text-center">Pertanyaan</th>
                    <th class="px-6 py-4 font-medium text-center">Status</th>
                    <th class="px-6 py-4 font-medium">Ditugaskan Ke</th>
                    <th class="px-6 py-4 font-medium text-end">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 bg-white dark:divide-zinc-700 dark:bg-zinc-900">
                @forelse ($forms as $form)
                    <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                        <td class="px-6 py-4 font-medium text-zinc-500">
                            {{ $forms->firstItem() + $loop->index }}
                        </td>
                        <td class="px-6 py-4">
                            <div class="text-sm font-medium text-zinc-900 dark:text-white truncate">{{ $form->title }}
                            </div>
                            <div class="text-xs text-zinc-500 line-clamp-1">{{ $form->description ?? '-' }}</div>
                        </td>
                        <td class="px-6 py-4 text-center whitespace-nowrap">
                            <flux:badge size="sm" color="zinc">{{ $form->questions->count() }} Item
                            </flux:badge>
                        </td>
                        <td class="px-6 py-4 text-center whitespace-nowrap">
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
                                    <div class="relative z-10 inline-flex items-center justify-center h-10 w-10 rounded-full ring-2 ring-white dark:ring-zinc-900 bg-zinc-100 dark:bg-zinc-800 text-zinc-600 dark:text-zinc-300 text-[10px] font-bold uppercase shadow-sm cursor-help"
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
                                        class="relative z-0 inline-flex items-center justify-center h-10 w-10 rounded-full ring-2 ring-white dark:ring-zinc-900 bg-zinc-50 dark:bg-zinc-800/50 text-zinc-500 text-[10px] font-bold">
                                        +{{ $form->assignedUsers->count() - 4 }}
                                    </div>
                                @endif
                            </div>
                        </td>

                        <td class="px-6 py-4 text-end whitespace-nowrap">
                            <div class="flex justify-end gap-2">
                                <flux:button wire:click="export({{ $form->id }})" size="sm"
                                    icon="arrow-down-tray" variant="ghost" title="Download Excel"
                                    class="text-zinc-500 hover:text-blue-600" />

                                <flux:button wire:click="openAssignment({{ $form->id }})" size="sm"
                                    icon="user-plus" variant="ghost" title="Tugaskan User"
                                    class="text-zinc-500 hover:text-blue-600" />

                                <flux:button wire:click="edit({{ $form->id }})" size="sm"
                                    icon="pencil-square" variant="ghost"
                                    class="text-zinc-500 hover:text-blue-600" />

                                <flux:button wire:click="confirmDelete({{ $form->id }})" size="sm"
                                    icon="trash" variant="ghost" class="text-red-500 hover:text-red-600" />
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

    {{-- VIEW 2: CARD (MOBILE + TABLET, < lg) --}}
    <div class="lg:hidden grid grid-cols-1 md:grid-cols-2 gap-4">
        @foreach ($forms as $form)
            <div
                class="relative flex flex-col rounded-lg border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-800 p-4">

                {{-- Header Content: judul + status sejajar, judul boleh wrap (bukan absolute lagi) --}}
                <div class="flex items-start justify-between gap-2 mb-3">
                    <h3 class="min-w-0 flex-1 font-bold text-zinc-900 dark:text-white text-sm break-words">
                        {{ $form->title }}
                    </h3>
                    <div class="shrink-0">
                        @if ($form->status === 'published')
                            <flux:badge size="xs" color="green">Published</flux:badge>
                        @else
                            <flux:badge size="xs" color="zinc">Draft</flux:badge>
                        @endif
                    </div>
                </div>
                <p class="text-xs text-zinc-500 line-clamp-2 mb-4">
                    {{ $form->description ?? 'Tidak ada deskripsi' }}
                </p>

                {{-- Stats Bar --}}
                <div
                    class="flex justify-between items-center text-xs text-zinc-500 border-t border-b border-zinc-100 dark:border-zinc-800 py-3 mb-0">
                    <div class="flex items-center gap-1.5">
                        <flux:icon.document-text class="size-4" />
                        <span>{{ $form->questions->count() }} Pertanyaan</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <flux:icon.users class="size-4" />
                        <span>{{ $form->assignedUsers->count() }} User</span>
                    </div>
                </div>

                {{-- Footer Aksi Bar (pola standar §7.2.1) --}}
                <div
                    class="mt-auto flex items-center justify-between border-t border-zinc-100 dark:border-zinc-700/50 bg-zinc-50/50 dark:bg-zinc-800/50 px-4 py-3 -mx-4 -mb-4 rounded-b-lg">
                    <span class="text-xs text-zinc-400 uppercase font-semibold tracking-wider">Aksi</span>
                    <div class="flex items-center gap-1">
                        <flux:button wire:click="export({{ $form->id }})" size="sm" icon="arrow-down-tray"
                            variant="ghost" title="Export Excel" />
                        <flux:button wire:click="openAssignment({{ $form->id }})" size="sm" icon="user-plus"
                            variant="ghost" title="Assign User" />
                        <flux:button wire:click="edit({{ $form->id }})" size="sm" icon="pencil-square"
                            variant="ghost" title="Edit" />
                        <flux:button wire:click="confirmDelete({{ $form->id }})" size="sm" icon="trash"
                            variant="danger" title="Hapus" />
                    </div>
                </div>
            </div>
        @endforeach

        @if ($forms->isEmpty())
            <div class="text-center py-10 text-zinc-500 rounded-lg border border-dashed border-zinc-300 dark:border-zinc-700">
                Belum ada form yang dibuat.
            </div>
        @endif
    </div>

    {{-- PAGINATION --}}
    <div class="mt-2">
        {{ $forms->links() }}
    </div>

    {{-- MODAL BUILDER FORM (Tidak diubah Logicnya) --}}
    <flux:modal wire:model="modalOpen" class="min-w-80 max-w-2xl">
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
                            class="p-4 rounded-lg border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-800/50 relative group">

                            {{-- Item Header --}}
                            <div class="flex justify-between items-start mb-3">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-bold text-zinc-400 uppercase">
                                        Pertanyaan #{{ $index + 1 }}
                                    </span>
                                    @if (isset($question['is_fixed']) && $question['is_fixed'])
                                        <span
                                            class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-700 text-[10px] font-bold border border-amber-200 dark:bg-amber-900/30 dark:text-amber-400 dark:border-amber-800">
                                            Wajib
                                        </span>
                                    @endif
                                </div>

                                {{-- PERUBAHAN 1: Sembunyikan tombol hapus untuk Index 0 dan 1 --}}
                                @if ($index > 1)
                                    <flux:button type="button" wire:click="removeQuestion({{ $index }})"
                                        size="sm" icon="trash" variant="ghost" title="Hapus pertanyaan"
                                        class="text-red-400 hover:text-red-600" />
                                @endif
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                                {{-- Input Pertanyaan --}}
                                <div class="md:col-span-8">
                                    {{-- PERUBAHAN 2: Kunci input teks untuk Index 0 dan 1 --}}
                                    <flux:input wire:model="questions.{{ $index }}.text"
                                        label="Teks Pertanyaan" placeholder="Tulis pertanyaan disini..."
                                        :disabled="$index <= 1"
                                        class="{{ $index <= 1 ? 'bg-zinc-100 dark:bg-zinc-800 cursor-not-allowed' : '' }}" />
                                </div>

                                {{-- Tipe Pertanyaan --}}
                                <div class="md:col-span-4">
                                    {{-- PERUBAHAN 3: Kunci dropdown tipe untuk Index 0 dan 1 --}}
                                    <flux:select wire:model.live="questions.{{ $index }}.type"
                                        label="Tipe Jawaban" :disabled="$index <= 1">
                                        <flux:select.option value="text">Jawaban Singkat</flux:select.option>
                                        <flux:select.option value="textarea">Paragraf</flux:select.option>
                                        <flux:select.option value="number">Angka (Number)</flux:select.option>
                                        <flux:select.option value="date">Tanggal (Date)</flux:select.option>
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
                                        <div class="text-xs text-zinc-500 mb-1 font-medium">Opsi Jawaban (Wajib):</div>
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
            <div class="flex flex-col-reverse sm:flex-row justify-end gap-2 pt-4 border-t border-zinc-200 dark:border-zinc-700">
                <flux:button wire:click="$set('modalOpen', false)" variant="ghost" class="w-full sm:w-auto justify-center">Batal</flux:button>
                <flux:button type="submit" variant="primary" class="w-full sm:w-auto justify-center">
                    {{ $isEdit ? 'Perbarui' : 'Simpan' }}
                </flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- MODAL ASSIGNMENT --}}
    <flux:modal wire:model="assignModalOpen" class="min-w-80 max-w-2xl">
        <form wire:submit="saveAssignment" class="flex flex-col h-full max-h-[90vh]">

            {{-- HEADER (Fixed) --}}
            <div class="space-y-3 pb-3 border-b border-zinc-100 dark:border-zinc-800 flex-shrink-0">
                <div>
                    <h3 class="font-bold text-lg text-zinc-900 dark:text-zinc-100">Tugaskan Form</h3>
                    <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">Pilih user yang berhak mengisi form ini.</p>
                </div>

                {{-- Info Selected Form --}}
                <div class="p-3 bg-zinc-50 dark:bg-zinc-800 rounded-lg border border-zinc-200 dark:border-zinc-700">
                    <span class="block text-xs font-bold text-zinc-400 dark:text-zinc-500 uppercase tracking-wide">Form yang dipilih</span>
                    <span class="block text-sm font-semibold text-zinc-900 dark:text-zinc-100 truncate">{{ $assignFormTitle }}</span>
                </div>
            </div>

            {{-- SEARCH (Fixed) --}}
            <div class="py-3 border-b border-zinc-100 dark:border-zinc-800 flex-shrink-0" x-data="{ search: '' }">
                <div class="relative">
                    {{-- Ikon Search --}}
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <flux:icon.magnifying-glass class="size-4 text-zinc-400 dark:text-zinc-500" />
                    </div>

                    {{-- Input Field --}}
                    <input type="text" x-model="search" placeholder="Cari nama user..."
                        class="block w-full rounded-lg border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 py-2 pl-10 pr-3 text-base text-zinc-800 dark:text-zinc-200 placeholder-zinc-400 dark:placeholder-zinc-500 focus:border-primary dark:focus:border-zinc-500 focus:outline-none focus:ring-1 focus:ring-primary dark:focus:ring-zinc-500 transition-colors"
                        @input="$el.closest('form').querySelector('.user-list-container').querySelectorAll('label').forEach(el => {
                            el.style.display = el.innerText.toLowerCase().includes(search.toLowerCase()) ? 'flex' : 'none';
                        })">
                </div>
            </div>

            {{-- CONTENT (Scrollable) --}}
            <div class="flex-1 overflow-y-auto pr-2 custom-scrollbar py-3">
                @if (count($availableUsers) > 0)
                    <div class="user-list-container border border-zinc-200 dark:border-zinc-700 rounded-lg p-2 space-y-1 bg-white dark:bg-zinc-900">
                        @foreach ($availableUsers as $user)
                            <label
                                class="flex items-center justify-between p-2 rounded hover:bg-zinc-50 dark:hover:bg-zinc-800/50 cursor-pointer transition select-none">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div
                                        class="h-10 w-10 shrink-0 rounded-full bg-zinc-100 dark:bg-zinc-800 text-zinc-600 dark:text-zinc-300 border border-zinc-200 dark:border-zinc-700 flex items-center justify-center text-xs font-bold">
                                        {{ substr($user->name, 0, 1) }}
                                    </div>
                                    <div class="flex flex-col min-w-0">
                                        <span class="text-sm font-medium text-zinc-900 dark:text-zinc-100 truncate">{{ $user->name }}</span>
                                        <span class="text-xs text-zinc-500 dark:text-zinc-400 truncate">{{ $user->email }}</span>
                                    </div>
                                </div>
                                <input type="checkbox" wire:model="selectedUserIds" value="{{ $user->id }}"
                                    class="shrink-0 rounded border-zinc-300 dark:border-zinc-600 text-primary shadow-sm focus:ring-primary dark:bg-zinc-800 size-4">
                            </label>
                        @endforeach

                        {{-- Pesan jika tidak ada hasil pencarian --}}
                        <div x-show="search !== '' && $el.closest('.user-list-container').parentElement.querySelector('.user-list-container').querySelectorAll('label[style*=\'display: none\']').length === {{ count($availableUsers) }}"
                            class="p-4 text-center text-sm text-zinc-500 dark:text-zinc-400 italic" style="display: none;">
                            User tidak ditemukan.
                        </div>
                    </div>
                    <div class="text-xs text-zinc-400 dark:text-zinc-500 text-right mt-2 px-2">
                        Terpilih: <span class="font-semibold">{{ count($selectedUserIds) }}</span> orang
                    </div>
                @else
                    <div
                        class="text-center py-8 text-zinc-500 dark:text-zinc-400 bg-zinc-50 dark:bg-zinc-800/50 rounded-lg border border-dashed border-zinc-300 dark:border-zinc-700">
                        <flux:icon.users class="size-6 mx-auto mb-2 text-zinc-300 dark:text-zinc-600" />
                        <p>Tidak ada user dengan role 'admin-bidang'.</p>
                    </div>
                @endif
            </div>

            {{-- FOOTER (Fixed) --}}
            <div class="flex flex-col-reverse sm:flex-row justify-end gap-2 pt-3 border-t border-zinc-100 dark:border-zinc-800 flex-shrink-0">
                <flux:button wire:click="$set('assignModalOpen', false)" variant="ghost" size="sm" class="w-full sm:w-auto justify-center">Batal</flux:button>
                <flux:button type="submit" variant="primary" size="sm" class="w-full sm:w-auto justify-center">Simpan</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- MODAL DELETE CONFIRMATION (ADDED) --}}
    <flux:modal wire:model="deleteModalOpen" class="min-w-80 max-w-sm">
        <div class="space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-red-100 dark:bg-red-900/30 text-red-600 dark:text-red-400 flex items-center justify-center shrink-0">
                    <flux:icon.exclamation-triangle class="size-5" />
                </div>
                <div>
                    <h3 class="font-bold text-zinc-900 dark:text-white">Hapus Form?</h3>
                    <p class="text-sm text-zinc-500 dark:text-zinc-400">Form beserta seluruh data yang terkait akan dihapus secara
                        permanen.</p>
                </div>
            </div>
            <div class="flex justify-end gap-2 mt-6">
                <flux:button wire:click="$set('deleteModalOpen', false)" variant="ghost">Batal</flux:button>
                <flux:button wire:click="destroy" variant="danger">
                    Hapus</flux:button>
            </div>
        </div>
    </flux:modal>

</div>
