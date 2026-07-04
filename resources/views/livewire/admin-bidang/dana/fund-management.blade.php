<div class="flex flex-col gap-4 md:gap-6">

    {{-- HEADER PAGE & TOMBOL --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-zinc-900 dark:text-zinc-100">
                Pengelolaan Dana Infaq
            </h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">
                Pantau dan kelola dana infaq dari form Muslimun secara real-time
            </p>
        </div>
    </div>

    {{-- KARTU RINGKASAN --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 sm:gap-4">

        {{-- Total Infaq Semua Form --}}
        <div class="p-3 sm:p-4 bg-white dark:bg-zinc-900 border border-emerald-200 dark:border-emerald-900 rounded-xl shadow-sm">
            <p class="text-[10px] sm:text-xs text-emerald-600 dark:text-emerald-400 font-semibold uppercase tracking-wider truncate">
                Total Infaq (Semua)
            </p>
            <p class="text-xl sm:text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-2">
                Rp {{ number_format($totalAllForms, 0, ',', '.') }}
            </p>
            <flux:icon icon="banknotes" class="size-5 sm:size-6 text-emerald-600 dark:text-emerald-400 opacity-20 mt-2" />
        </div>

        {{-- Total Response --}}
        <div class="p-3 sm:p-4 bg-white dark:bg-zinc-900 border border-blue-200 dark:border-blue-900 rounded-xl shadow-sm">
            <p class="text-[10px] sm:text-xs text-blue-600 dark:text-blue-400 font-semibold uppercase tracking-wider truncate">
                Total Response
            </p>
            <p class="text-xl sm:text-2xl font-bold text-blue-600 dark:text-blue-400 mt-2">
                {{ $totalResponses }}
            </p>
            <p class="text-[10px] text-zinc-500 dark:text-zinc-400 mt-1">dari semua form</p>
        </div>

        {{-- Form yang Aktif --}}
        <div class="p-3 sm:p-4 bg-white dark:bg-zinc-900 border border-purple-200 dark:border-purple-900 rounded-xl shadow-sm">
            <p class="text-[10px] sm:text-xs text-purple-600 dark:text-purple-400 font-semibold uppercase tracking-wider truncate">
                Form Aktif
            </p>
            <p class="text-xl sm:text-2xl font-bold text-purple-600 dark:text-purple-400 mt-2">
                {{ $forms->count() }}
            </p>
            <p class="text-[10px] text-zinc-500 dark:text-zinc-400 mt-1">dengan infaq</p>
        </div>
    </div>

    {{-- FILTER & PENCARIAN --}}
    <div class="flex flex-col sm:flex-row gap-3 sm:gap-4
        bg-white dark:bg-zinc-900 p-4 md:p-6 rounded-xl
        border border-zinc-200 dark:border-zinc-700 shadow-sm">

        {{-- Dropdown Pilih Form --}}
        <div class="flex-1">
            <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300 mb-2">Pilih Form</label>
            <flux:select wire:model.live="formId" class="w-full">
                <option value="all">📊 All (Semua Form)</option>
                @foreach ($forms as $form)
                    <option value="{{ $form->id }}">
                        {{ $form->title }} ({{ $form->muslimunResponses->count() }} response)
                    </option>
                @endforeach
            </flux:select>
        </div>

        {{-- Search by Name --}}
        <div class="flex-1">
            <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300 mb-2">Cari Anggota</label>
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass"
                placeholder="Nama anggota..." />
        </div>

        {{-- Export Button --}}
        <div class="flex items-end justify-center sm:justify-start">
            @if ($selectedForm)
                <flux:button wire:click="exportForm({{ $selectedForm->id }})" variant="ghost" icon="arrow-down-tray"
                    class="w-full sm:w-auto justify-center">
                    <span class="hidden sm:inline">Export Excel</span>
                    <span class="sm:hidden">Export</span>
                </flux:button>
            @elseif ($formId === 'all')
                <flux:button wire:click="exportAllForms()" variant="ghost" icon="arrow-down-tray"
                    class="w-full sm:w-auto justify-center">
                    <span class="hidden sm:inline">Export Excel</span>
                    <span class="sm:hidden">Export</span>
                </flux:button>
            @endif
        </div>
    </div>

    {{-- DATA INFAQ FORM YANG DIPILIH ATAU SEMUA FORM --}}
    @if ($selectedForm || $formId === 'all')
        <div class="bg-white dark:bg-zinc-900 p-4 sm:p-6 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">

            {{-- Header dengan Judul Form & Total --}}
            <div class="mb-4 sm:mb-6 pb-4 sm:pb-6 border-b border-zinc-200 dark:border-zinc-700">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
                    <div class="min-w-0">
                        @if ($selectedForm)
                            <h2 class="text-base sm:text-lg font-bold text-zinc-900 dark:text-zinc-100 truncate">
                                {{ $selectedForm->title }}
                            </h2>
                            @if ($selectedForm->description)
                                <p class="text-sm text-zinc-600 dark:text-zinc-400 mt-1 line-clamp-2">
                                    {{ $selectedForm->description }}
                                </p>
                            @endif
                        @else
                            <h2 class="text-base sm:text-lg font-bold text-zinc-900 dark:text-zinc-100">
                                📊 Semua Laporan Infaq
                            </h2>
                            <p class="text-sm text-zinc-600 dark:text-zinc-400 mt-1">
                                Menampilkan data infaq dari semua form aktif
                            </p>
                        @endif
                    </div>
                    <div class="text-right shrink-0">
                        <p class="text-[10px] sm:text-xs text-zinc-500 dark:text-zinc-400 font-medium">
                            @if ($selectedForm)
                                Total Infaq Form Ini
                            @else
                                Total Semua Infaq
                            @endif
                        </p>
                        <p class="text-2xl sm:text-3xl font-bold text-emerald-600 dark:text-emerald-400 mt-1">
                            Rp {{ number_format($totalInfaq, 0, ',', '.') }}
                        </p>
                    </div>
                </div>
            </div>

            {{-- Tabel Desktop --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full table-fixed text-sm">
                    <colgroup>
                        <col class="w-14">
                        @if ($formId === 'all')
                            <col class="w-32">
                        @endif
                        <col>
                        <col class="w-52">
                        <col class="w-40">
                        <col class="w-36">
                        <col class="w-36">
                    </colgroup>
                    <thead class="bg-zinc-50 dark:bg-zinc-800 border-b border-zinc-200 dark:border-zinc-700">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold text-xs uppercase tracking-wider text-zinc-600 dark:text-zinc-400">No</th>
                            @if ($formId === 'all')
                                <th class="px-4 py-3 text-left font-semibold text-xs uppercase tracking-wider text-zinc-600 dark:text-zinc-400">Form</th>
                            @endif
                            <th class="px-4 py-3 text-left font-semibold text-xs uppercase tracking-wider text-zinc-600 dark:text-zinc-400">Nama Anggota</th>
                            <th class="px-4 py-3 text-left font-semibold text-xs uppercase tracking-wider text-zinc-600 dark:text-zinc-400">Email</th>
                            <th class="px-4 py-3 text-right font-semibold text-xs uppercase tracking-wider text-zinc-600 dark:text-zinc-400">Nominal Infaq</th>
                            <th class="px-4 py-3 text-left font-semibold text-xs uppercase tracking-wider text-zinc-600 dark:text-zinc-400">Tanggal Input</th>
                            <th class="px-4 py-3 text-left font-semibold text-xs uppercase tracking-wider text-zinc-600 dark:text-zinc-400">Update Terakhir</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                        @forelse ($infaqData as $index => $response)
                            <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                                <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">
                                    {{ ($infaqData->currentPage() - 1) * 15 + $index + 1 }}
                                </td>
                                @if ($formId === 'all')
                                    <td class="px-4 py-3 font-medium text-xs text-purple-600 dark:text-purple-400 truncate">
                                        {{ $response->form->title ?? '-' }}
                                    </td>
                                @endif
                                <td class="px-4 py-3 font-medium text-zinc-900 dark:text-zinc-100 truncate">
                                    {{ $response->user->name ?? '-' }}
                                </td>
                                <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400 truncate">
                                    {{ $response->user->email ?? '-' }}
                                </td>
                                <td class="px-4 py-3 text-right font-semibold text-emerald-600 dark:text-emerald-400 whitespace-nowrap">
                                    @php
                                        $infaqAmount = 0;
                                        foreach ($response->answers as $answer) {
                                            $infaqAmount = (int) $answer->answer_value;
                                            break;
                                        }
                                    @endphp
                                    Rp {{ number_format($infaqAmount, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400 whitespace-nowrap">
                                    {{ $response->created_at->format('d-m-Y H:i') }}
                                </td>
                                <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400 whitespace-nowrap">
                                    {{ $response->updated_at->format('d-m-Y H:i') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $formId === 'all' ? 7 : 6 }}" class="px-4 py-8 text-center text-zinc-500 dark:text-zinc-400">
                                    Belum ada data infaq
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Card Mobile --}}
            <div class="md:hidden space-y-3">
                @forelse ($infaqData as $index => $response)
                    <div class="p-4 bg-zinc-50 dark:bg-zinc-800/50 rounded-lg border border-zinc-200 dark:border-zinc-700">
                        <div class="flex justify-between items-start mb-3 gap-2">
                            <div class="min-w-0 flex-1">
                                @if ($formId === 'all')
                                    <p class="text-xs font-medium text-purple-600 dark:text-purple-400 mb-1 truncate">
                                        {{ $response->form->title ?? '-' }}
                                    </p>
                                @endif
                                <p class="font-semibold text-sm text-zinc-900 dark:text-zinc-100 truncate">
                                    {{ $response->user->name ?? '-' }}
                                </p>
                                <p class="text-xs text-zinc-500 dark:text-zinc-400 truncate">
                                    {{ $response->user->email ?? '-' }}
                                </p>
                            </div>
                            @php
                                $infaqAmount = 0;
                                foreach ($response->answers as $answer) {
                                    $infaqAmount = (int) $answer->answer_value;
                                    break;
                                }
                            @endphp
                            <p class="text-base sm:text-lg font-bold text-emerald-600 dark:text-emerald-400 shrink-0">
                                Rp {{ number_format($infaqAmount, 0, ',', '.') }}
                            </p>
                        </div>
                        <div class="grid grid-cols-2 gap-2 text-[10px] text-zinc-600 dark:text-zinc-400">
                            <div>
                                <span class="block font-medium text-zinc-700 dark:text-zinc-300">Input</span>
                                {{ $response->created_at->format('d-m-Y H:i') }}
                            </div>
                            <div>
                                <span class="block font-medium text-zinc-700 dark:text-zinc-300">Update</span>
                                {{ $response->updated_at->format('d-m-Y H:i') }}
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center rounded-lg border border-dashed border-zinc-300 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-800/50">
                        <flux:icon.inbox class="size-8 mx-auto mb-2 text-zinc-400 dark:text-zinc-600" />
                        <p class="text-sm text-zinc-500 dark:text-zinc-400">Belum ada data infaq</p>
                    </div>
                @endforelse
            </div>

            {{-- Pagination --}}
            @if ($infaqData->hasPages())
                <div class="mt-6 pt-4 border-t border-zinc-200 dark:border-zinc-700">
                    {{ $infaqData->links() }}
                </div>
            @endif
        </div>
    @else
        {{-- Empty State --}}
        <div class="flex flex-col items-center justify-center gap-3 py-12 sm:py-16 rounded-xl
            border border-dashed border-zinc-300 dark:border-zinc-700
            bg-zinc-50 dark:bg-zinc-800/50 text-zinc-400 dark:text-zinc-600 px-4">
            <flux:icon.document-text class="size-10 sm:size-12 opacity-40" />
            <div class="text-center">
                <h3 class="text-sm sm:text-base font-semibold text-zinc-500 dark:text-zinc-400 mb-1">
                    Tidak Ada Form Infaq
                </h3>
                <p class="text-xs sm:text-sm text-zinc-400 dark:text-zinc-600 leading-relaxed">
                    Silakan buat form dengan pertanyaan infaq terlebih dahulu dari halaman Form Management.
                </p>
            </div>
        </div>
    @endif
</div>
