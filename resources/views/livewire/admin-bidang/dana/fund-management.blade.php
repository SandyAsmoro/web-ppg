<div class="flex flex-col gap-6">
    {{-- HEADER PAGE & TOMBOL --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-zinc-900 dark:text-zinc-100">Pengelolaan Dana Infaq</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">Pantau dan kelola dana infaq dari form Muslimun secara real-time</p>
        </div>
    </div>

    {{-- KARTU RINGKASAN --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        {{-- Total Infaq Semua Form --}}
        <div class="p-5 bg-white dark:bg-zinc-900 border border-emerald-200 dark:border-emerald-900 rounded-xl shadow-sm">
            <div class="flex justify-between items-start">
                <div>
                    <p class="text-sm text-zinc-600 dark:text-zinc-400 font-medium">Total Infaq (Semua Form)</p>
                    <p class="text-3xl font-bold text-emerald-600 dark:text-emerald-400 mt-2">
                        Rp {{ number_format($totalAllForms, 0, ',', '.') }}
                    </p>
                </div>
                <flux:icon icon="banknotes" class="size-6 text-emerald-600 dark:text-emerald-400 opacity-20" />
            </div>
        </div>

        {{-- Total Response --}}
        <div class="p-5 bg-white dark:bg-zinc-900 border border-blue-200 dark:border-blue-900 rounded-xl shadow-sm">
            <div class="flex justify-between items-start">
                <div>
                    <p class="text-sm text-zinc-600 dark:text-zinc-400 font-medium">Total Response</p>
                    <p class="text-3xl font-bold text-blue-600 dark:text-blue-400 mt-2">{{ $totalResponses }}</p>
                    <p class="text-xs text-zinc-500 mt-1">dari semua form</p>
                </div>
                <flux:icon icon="users" class="size-6 text-blue-600 dark:text-blue-400 opacity-20" />
            </div>
        </div>

        {{-- Form yang Aktif --}}
        <div class="p-5 bg-white dark:bg-zinc-900 border border-purple-200 dark:border-purple-900 rounded-xl shadow-sm">
            <div class="flex justify-between items-start">
                <div>
                    <p class="text-sm text-zinc-600 dark:text-zinc-400 font-medium">Form Aktif</p>
                    <p class="text-3xl font-bold text-purple-600 dark:text-purple-400 mt-2">{{ $forms->count() }}</p>
                    <p class="text-xs text-zinc-500 mt-1">dengan pertanyaan infaq</p>
                </div>
                <flux:icon icon="document-text" class="size-6 text-purple-600 dark:text-purple-400 opacity-20" />
            </div>
        </div>
    </div>

    {{-- FILTER & PENCARIAN --}}
    <div class="bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <div class="flex flex-col md:flex-row gap-4">
            {{-- Dropdown Pilih Form --}}
            <div class="flex-1">
                <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-2">Pilih Form</label>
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
                <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-2">Cari Anggota</label>
                <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass"
                    placeholder="Nama anggota..." />
            </div>

            {{-- Export Button --}}
            @if ($selectedForm)
                <div class="flex items-end">
                    <flux:button wire:click="exportForm({{ $selectedForm->id }})" variant="ghost" icon="arrow-down-tray" class="shrink-0">
                        Export Excel
                    </flux:button>
                </div>
            @elseif ($formId === 'all')
                <div class="flex items-end">
                    <flux:button wire:click="exportAllForms()" variant="ghost" icon="arrow-down-tray" class="shrink-0">
                        Export Excel
                    </flux:button>
                </div>
            @endif
        </div>
    </div>

    {{-- DATA INFAQ FORM YANG DIPILIH ATAU SEMUA FORM --}}
    @if ($selectedForm || $formId === 'all')
        <div class="bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
            {{-- Header dengan Judul Form & Total --}}
            <div class="mb-6 pb-4 border-b border-zinc-200 dark:border-zinc-700">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        @if ($selectedForm)
                            <h2 class="text-lg font-bold text-zinc-900 dark:text-zinc-100">{{ $selectedForm->title }}</h2>
                            @if ($selectedForm->description)
                                <p class="text-sm text-zinc-600 dark:text-zinc-400 mt-1">{{ $selectedForm->description }}</p>
                            @endif
                        @else
                            <h2 class="text-lg font-bold text-zinc-900 dark:text-zinc-100">📊 Semua Laporan Infaq</h2>
                            <p class="text-sm text-zinc-600 dark:text-zinc-400 mt-1">Menampilkan data infaq dari semua form aktif</p>
                        @endif
                    </div>
                    <div class="text-right">
                        <p class="text-xs text-zinc-600 dark:text-zinc-400 font-medium">
                            @if ($selectedForm)
                                Total Infaq Form Ini
                            @else
                                Total Semua Infaq
                            @endif
                        </p>
                        <p class="text-2xl font-bold text-emerald-600 dark:text-emerald-400">
                            Rp {{ number_format($totalInfaq, 0, ',', '.') }}
                        </p>
                    </div>
                </div>
            </div>

            {{-- Tabel Desktop --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-zinc-50 dark:bg-zinc-800 border-b border-zinc-200 dark:border-zinc-700">
                        <tr>
                            <th class="px-6 py-3 text-left font-semibold text-zinc-900 dark:text-zinc-100">No</th>
                            @if ($formId === 'all')
                                <th class="px-6 py-3 text-left font-semibold text-zinc-900 dark:text-zinc-100">Form</th>
                            @endif
                            <th class="px-6 py-3 text-left font-semibold text-zinc-900 dark:text-zinc-100">Nama Anggota</th>
                            <th class="px-6 py-3 text-left font-semibold text-zinc-900 dark:text-zinc-100">Email</th>
                            <th class="px-6 py-3 text-right font-semibold text-zinc-900 dark:text-zinc-100">Nominal Infaq</th>
                            <th class="px-6 py-3 text-left font-semibold text-zinc-900 dark:text-zinc-100">Tanggal Input</th>
                            <th class="px-6 py-3 text-left font-semibold text-zinc-900 dark:text-zinc-100">Update Terakhir</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                        @forelse ($infaqData as $index => $response)
                            <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                                <td class="px-6 py-3 text-zinc-600 dark:text-zinc-400">
                                    {{ ($infaqData->currentPage() - 1) * 15 + $index + 1 }}
                                </td>
                                @if ($formId === 'all')
                                    <td class="px-6 py-3 font-medium text-purple-600 dark:text-purple-400 text-xs">
                                        {{ $response->form->title ?? '-' }}
                                    </td>
                                @endif
                                <td class="px-6 py-3 font-medium text-zinc-900 dark:text-zinc-100">
                                    {{ $response->user->name ?? '-' }}
                                </td>
                                <td class="px-6 py-3 text-zinc-600 dark:text-zinc-400">
                                    {{ $response->user->email ?? '-' }}
                                </td>
                                <td class="px-6 py-3 text-right font-semibold text-emerald-600 dark:text-emerald-400">
                                    @php
                                        $infaqAmount = 0;
                                        foreach ($response->answers as $answer) {
                                            $infaqAmount = (int) $answer->answer_value;
                                            break;
                                        }
                                    @endphp
                                    Rp {{ number_format($infaqAmount, 0, ',', '.') }}
                                </td>
                                <td class="px-6 py-3 text-zinc-600 dark:text-zinc-400">
                                    {{ $response->created_at->format('d-m-Y H:i') }}
                                </td>
                                <td class="px-6 py-3 text-zinc-600 dark:text-zinc-400">
                                    {{ $response->updated_at->format('d-m-Y H:i') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $formId === 'all' ? 7 : 6 }}" class="px-6 py-8 text-center text-zinc-500 dark:text-zinc-400">
                                    <flux:icon icon="inbox" class="size-8 mx-auto mb-2 opacity-30" />
                                    <p>Belum ada data infaq</p>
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
                        <div class="flex justify-between items-start mb-3">
                            <div>
                                @if ($formId === 'all')
                                    <p class="text-xs font-medium text-purple-600 dark:text-purple-400 mb-1">
                                        {{ $response->form->title ?? '-' }}
                                    </p>
                                @endif
                                <p class="font-semibold text-zinc-900 dark:text-zinc-100">
                                    {{ $response->user->name ?? '-' }}
                                </p>
                                <p class="text-xs text-zinc-500">{{ $response->user->email ?? '-' }}</p>
                            </div>
                            @php
                                $infaqAmount = 0;
                                foreach ($response->answers as $answer) {
                                    $infaqAmount = (int) $answer->answer_value;
                                    break;
                                }
                            @endphp
                            <p class="text-lg font-bold text-emerald-600 dark:text-emerald-400">
                                Rp {{ number_format($infaqAmount, 0, ',', '.') }}
                            </p>
                        </div>
                        <div class="grid grid-cols-2 gap-2 text-xs text-zinc-600 dark:text-zinc-400">
                            <div>
                                <span class="block font-medium">Input</span>
                                {{ $response->created_at->format('d-m-Y H:i') }}
                            </div>
                            <div>
                                <span class="block font-medium">Update</span>
                                {{ $response->updated_at->format('d-m-Y H:i') }}
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center rounded-lg border border-dashed border-zinc-300 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-800/50">
                        <flux:icon icon="inbox" class="size-8 mx-auto mb-2 text-zinc-400" />
                        <p class="text-zinc-500 dark:text-zinc-400">Belum ada data infaq</p>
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
        <div class="bg-white dark:bg-zinc-900 p-12 rounded-xl border border-dashed border-zinc-300 dark:border-zinc-700 text-center">
            <flux:icon icon="document-text" class="size-12 mx-auto text-zinc-400 dark:text-zinc-600 mb-4" />
            <h3 class="text-lg font-semibold text-zinc-900 dark:text-zinc-100 mb-2">Tidak Ada Form Infaq</h3>
            <p class="text-zinc-600 dark:text-zinc-400">Silakan buat form dengan pertanyaan infaq terlebih dahulu dari halaman Form Management.</p>
        </div>
    @endif
</div>
