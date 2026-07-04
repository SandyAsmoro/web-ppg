<div class="flex flex-col gap-4 md:gap-6">

    {{-- HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-zinc-900 dark:text-zinc-100">
                Pengelolaan Dana Pemasukan & Pengeluaran
            </h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">
                Kelola dana pemasukan dan pengeluaran organisasi
            </p>
        </div>
        <flux:button wire:click="openModal()" variant="primary" icon="plus"
            class="w-full sm:w-auto justify-center sm:justify-start">
            Tambah Transaksi
        </flux:button>
    </div>

    {{-- SUMMARY CARDS --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 sm:gap-4">

        {{-- Total Pemasukan --}}
        <div class="p-3 sm:p-4 bg-white dark:bg-zinc-900 border border-emerald-200 dark:border-emerald-900 rounded-xl shadow-sm">
            <p class="text-[10px] sm:text-xs text-emerald-600 dark:text-emerald-400 font-semibold uppercase tracking-wider truncate">
                Pemasukan
            </p>
            <p class="text-xl sm:text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-2">
                Rp {{ number_format($totalPemasukan, 0, ',', '.') }}
            </p>
            <flux:icon icon="arrow-trending-up" class="size-5 sm:size-6 text-emerald-600 dark:text-emerald-400 opacity-20 mt-2" />
        </div>

        {{-- Total Pengeluaran --}}
        <div class="p-3 sm:p-4 bg-white dark:bg-zinc-900 border border-danger-200 dark:border-danger-900 rounded-xl shadow-sm">
            <p class="text-[10px] sm:text-xs text-danger-600 dark:text-danger-400 font-semibold uppercase tracking-wider truncate">
                Pengeluaran
            </p>
            <p class="text-xl sm:text-2xl font-bold text-danger-600 dark:text-danger-400 mt-2">
                Rp {{ number_format($totalPengeluaran, 0, ',', '.') }}
            </p>
            <flux:icon icon="arrow-trending-down" class="size-5 sm:size-6 text-danger-600 dark:text-danger-400 opacity-20 mt-2" />
        </div>

        {{-- Saldo Akhir --}}
        <div class="p-3 sm:p-4 bg-white dark:bg-zinc-900 border {{ $saldoAkhir >= 0 ? 'border-blue-200 dark:border-blue-900' : 'border-orange-200 dark:border-orange-900' }} rounded-xl shadow-sm">
            <p class="text-[10px] sm:text-xs {{ $saldoAkhir >= 0 ? 'text-blue-600 dark:text-blue-400' : 'text-orange-600 dark:text-orange-400' }} font-semibold uppercase tracking-wider truncate">
                Saldo Akhir
            </p>
            <p class="text-xl sm:text-2xl font-bold {{ $saldoAkhir >= 0 ? 'text-blue-600 dark:text-blue-400' : 'text-orange-600 dark:text-orange-400' }} mt-2">
                Rp {{ number_format($saldoAkhir, 0, ',', '.') }}
            </p>
            <flux:icon icon="wallet" class="{{ $saldoAkhir >= 0 ? 'text-blue-600 dark:text-blue-400' : 'text-orange-600 dark:text-orange-400' }} size-5 sm:size-6 opacity-20 mt-2" />
        </div>
    </div>

    {{-- FILTER & SEARCH --}}
    <div class="bg-white dark:bg-zinc-900 p-4 md:p-6 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">

            {{-- Filter Tipe --}}
            <div>
                <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300 mb-2">Tipe Dana</label>
                <flux:select wire:model.live="type" class="w-full">
                    <option value="">Semua Tipe</option>
                    <option value="Pemasukan">Pemasukan</option>
                    <option value="Pengeluaran">Pengeluaran</option>
                </flux:select>
            </div>

            {{-- Filter Tanggal Dari --}}
            <div>
                <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300 mb-2">Dari Tanggal</label>
                <flux:input type="date" wire:model.live="dateFrom" class="w-full" />
            </div>

            {{-- Filter Tanggal Sampai --}}
            <div>
                <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300 mb-2">Sampai Tanggal</label>
                <flux:input type="date" wire:model.live="dateTo" class="w-full" />
            </div>

            {{-- Search --}}
            <div>
                <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300 mb-2">Cari</label>
                <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass"
                    placeholder="Deskripsi..." />
            </div>
        </div>

        {{-- Export Button --}}
        <div class="flex gap-2 mt-4 flex-col sm:flex-row">
            <flux:button wire:click="exportTransactions()" variant="ghost" icon="arrow-down-tray" class="w-full sm:w-auto justify-center">
                <span class="hidden sm:inline">Export Excel</span>
                <span class="sm:hidden">Export</span>
            </flux:button>
        </div>
    </div>

    {{-- TABLE/CARD VIEW --}}
    <div class="bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm overflow-hidden">

        {{-- DESKTOP VIEW --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full table-fixed divide-y divide-zinc-200 dark:divide-zinc-700">
                <colgroup>
                    <col class="w-32">
                    <col>
                    <col class="w-36">
                    <col class="w-40">
                    <col class="w-28">
                </colgroup>
                <thead class="bg-zinc-50 dark:bg-zinc-800">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-zinc-600 dark:text-zinc-400 uppercase tracking-wider">Tanggal</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-zinc-600 dark:text-zinc-400 uppercase tracking-wider">Deskripsi</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-zinc-600 dark:text-zinc-400 uppercase tracking-wider">Kategori</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-zinc-600 dark:text-zinc-400 uppercase tracking-wider">Nominal</th>
                        <th class="px-4 py-3 text-center text-xs font-semibold text-zinc-600 dark:text-zinc-400 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($transactions as $transaction)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                            <td class="px-4 py-3 text-sm text-zinc-900 dark:text-zinc-100 whitespace-nowrap">
                                {{ $transaction->date->format('d M Y') }}
                            </td>
                            <td class="px-4 py-3 text-sm text-zinc-900 dark:text-zinc-100 truncate">
                                {{ $transaction->description }}
                            </td>
                            <td class="px-4 py-3 text-sm whitespace-nowrap">
                                <flux:badge color="zinc" inset="top bottom" size="sm">{{ $transaction->category }}</flux:badge>
                            </td>
                            <td class="px-4 py-3 text-sm text-right font-semibold whitespace-nowrap">
                                <span class="{{ $transaction->type === 'Pemasukan' ? 'text-emerald-600 dark:text-emerald-400' : 'text-danger-600 dark:text-danger-400' }}">
                                    {{ $transaction->type === 'Pemasukan' ? '+' : '-' }} Rp {{ number_format($transaction->amount, 0, ',', '.') }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                <div class="flex justify-center gap-2">
                                    <flux:button wire:click="openModal({{ $transaction->id }})" size="sm" variant="ghost" icon="pencil-square"
                                        class="text-zinc-500 hover:text-primary dark:hover:text-primary" title="Edit" />
                                    <flux:button wire:click="confirmDelete({{ $transaction->id }})" size="sm" variant="ghost" icon="trash"
                                        class="text-danger-600 dark:text-danger-400 hover:text-danger-700 dark:hover:text-danger-300" title="Hapus" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-zinc-500 dark:text-zinc-400">
                                <p>Tidak ada data transaksi</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- MOBILE VIEW --}}
        <div class="md:hidden">
            @forelse ($transactions as $transaction)
                <div class="p-4 border-b border-zinc-200 dark:border-zinc-700 last:border-b-0">
                    <div class="flex justify-between items-start mb-3 gap-2">
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-sm text-zinc-900 dark:text-zinc-100 truncate">
                                {{ $transaction->description }}
                            </p>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1">
                                {{ $transaction->date->format('d M Y') }}
                            </p>
                        </div>
                        <span class="{{ $transaction->type === 'Pemasukan' ? 'text-emerald-600 dark:text-emerald-400' : 'text-danger-600 dark:text-danger-400' }} font-semibold text-sm shrink-0">
                            {{ $transaction->type === 'Pemasukan' ? '+' : '-' }} Rp {{ number_format($transaction->amount, 0, ',', '.') }}
                        </span>
                    </div>
                    <div class="flex gap-2 mb-3 flex-wrap">
                        <flux:badge color="zinc" inset="top bottom" size="sm">{{ $transaction->category }}</flux:badge>
                    </div>
                    <div class="flex gap-2">
                        <button wire:click="openModal({{ $transaction->id }})"
                            class="flex-1 min-h-11 rounded-lg text-xs font-semibold
                            flex items-center justify-center gap-1.5
                            bg-primary/10 hover:bg-primary/20 active:bg-primary/30
                            text-primary dark:bg-primary/20 dark:hover:bg-primary/30
                            transition-colors duration-150">
                            <flux:icon.pencil-square class="size-3.5 shrink-0" />
                            <span>Edit</span>
                        </button>
                        <button wire:click="confirmDelete({{ $transaction->id }})"
                            class="flex-1 min-h-11 rounded-lg text-xs font-semibold
                            flex items-center justify-center gap-1.5
                            bg-danger-50 hover:bg-danger-100 active:bg-danger-200
                            text-danger-600 dark:bg-danger-900/20 dark:hover:bg-danger-900/40 dark:text-danger-400
                            transition-colors duration-150">
                            <flux:icon.trash class="size-3.5 shrink-0" />
                            <span>Hapus</span>
                        </button>
                    </div>
                </div>
            @empty
                <div class="p-12 text-center text-zinc-500 dark:text-zinc-400">
                    <flux:icon.inbox class="size-10 mx-auto mb-2 opacity-40" />
                    <p>Tidak ada data transaksi</p>
                </div>
            @endforelse
        </div>
    </div>

    {{-- PAGINATION --}}
    <div class="mt-2">
        {{ $transactions->links() }}
    </div>

    {{-- MODAL FORM --}}
    @if ($modalOpen)
        <div class="fixed inset-0 bg-black/50 z-40" wire:click="closeModal()"></div>
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="bg-white dark:bg-zinc-900 rounded-lg shadow-lg w-full max-w-md max-h-[90vh] overflow-y-auto">
                <div class="sticky top-0 bg-white dark:bg-zinc-900 p-4 sm:p-6 border-b border-zinc-200 dark:border-zinc-700">
                    <h2 class="text-lg font-bold text-zinc-900 dark:text-zinc-100">
                        {{ $transactionId ? 'Edit Transaksi' : 'Tambah Transaksi Baru' }}
                    </h2>
                </div>

                <form wire:submit="save" class="space-y-4 p-4 sm:p-6">

                    {{-- Deskripsi --}}
                    <flux:field>
                        <flux:label>Deskripsi</flux:label>
                        <flux:input wire:model="formDescription" placeholder="Masukkan deskripsi transaksi..." />
                        <flux:error name="formDescription" />
                    </flux:field>

                    {{-- Nominal --}}
                    <flux:field>
                        <flux:label>Nominal (Rp)</flux:label>
                        <flux:input wire:model="formAmount" type="number" placeholder="0" />
                        <flux:error name="formAmount" />
                    </flux:field>

                    {{-- Tipe Dana --}}
                    <flux:field>
                        <flux:label>Tipe Dana</flux:label>
                        <flux:select wire:model="formType">
                            <option value="Pemasukan">Pemasukan</option>
                            <option value="Pengeluaran">Pengeluaran</option>
                        </flux:select>
                        <flux:error name="formType" />
                    </flux:field>

                    {{-- Kategori --}}
                    <flux:field>
                        <flux:label>Kategori</flux:label>
                        <flux:input wire:model="formCategory" placeholder="Contoh: Dana Operasional, Hadiah, dll" />
                        <flux:error name="formCategory" />
                    </flux:field>

                    {{-- Tanggal --}}
                    <flux:field>
                        <flux:label>Tanggal</flux:label>
                        <flux:input wire:model="formDate" type="date" />
                        <flux:error name="formDate" />
                    </flux:field>

                    {{-- Buttons --}}
                    <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3 pt-4 border-t border-zinc-200 dark:border-zinc-700">
                        <flux:button type="button" wire:click="closeModal()" variant="ghost" class="w-full sm:w-auto justify-center">
                            Batal
                        </flux:button>
                        <flux:button type="submit" variant="primary" class="w-full sm:w-auto justify-center" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="save">{{ $transactionId ? 'Perbarui' : 'Simpan' }}</span>
                            <span wire:loading wire:target="save">Menyimpan...</span>
                        </flux:button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- DELETE CONFIRMATION MODAL --}}
    @if ($deleteConfirmOpen)
        <div class="fixed inset-0 bg-black/50 z-40" wire:click="cancelDelete()"></div>
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="bg-white dark:bg-zinc-900 rounded-lg shadow-lg w-full max-w-sm">

                {{-- Header --}}
                <div class="p-4 sm:p-6 border-b border-zinc-200 dark:border-zinc-700">
                    <div class="flex items-center justify-center size-10 mx-auto bg-danger-100 dark:bg-danger-900/30 rounded-full mb-3">
                        <flux:icon.trash class="w-5 h-5 text-danger-600 dark:text-danger-400" />
                    </div>
                    <h3 class="text-base font-semibold text-zinc-900 dark:text-zinc-100 text-center">
                        Hapus Data Transaksi?
                    </h3>
                </div>

                {{-- Body --}}
                <div class="px-4 sm:px-6 py-3 sm:py-4">
                    <p class="text-sm text-zinc-600 dark:text-zinc-400 text-center">
                        Data transaksi ini akan dihapus secara permanen. Tindakan ini tidak dapat dibatalkan.
                    </p>
                </div>

                {{-- Footer --}}
                <div class="flex flex-col-reverse sm:flex-row sm:justify-center gap-3 px-4 sm:px-6 py-4 border-t border-zinc-200 dark:border-zinc-700">
                    <flux:button wire:click="cancelDelete()" variant="ghost" class="w-full sm:w-auto justify-center">
                        Batal
                    </flux:button>
                    <flux:button wire:click="delete()" variant="danger" class="w-full sm:w-auto justify-center" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="delete">Hapus</span>
                        <span wire:loading wire:target="delete">Menghapus...</span>
                    </flux:button>
                </div>
            </div>
        </div>
    @endif
</div>
