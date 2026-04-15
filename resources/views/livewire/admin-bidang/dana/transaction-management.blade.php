<div class="flex flex-col gap-6">
    {{-- HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-zinc-900 dark:text-zinc-100">Pengelolaan Dana Pemasukan & Pengeluaran</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">Kelola dana pemasukan dan pengeluaran organisasi</p>
        </div>
        <flux:button wire:click="openModal()" variant="primary" icon="plus">
            Tambah Transaksi
        </flux:button>
    </div>

    {{-- SUMMARY CARDS --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        {{-- Total Pemasukan --}}
        <div class="p-5 bg-white dark:bg-zinc-900 border border-emerald-200 dark:border-emerald-900 rounded-xl shadow-sm">
            <div class="flex justify-between items-start">
                <div>
                    <p class="text-sm text-zinc-600 dark:text-zinc-400 font-medium">Total Pemasukan</p>
                    <p class="text-3xl font-bold text-emerald-600 dark:text-emerald-400 mt-2">
                        Rp {{ number_format($totalPemasukan, 0, ',', '.') }}
                    </p>
                </div>
                <flux:icon icon="arrow-trending-up" class="size-6 text-emerald-600 dark:text-emerald-400 opacity-20" />
            </div>
        </div>

        {{-- Total Pengeluaran --}}
        <div class="p-5 bg-white dark:bg-zinc-900 border border-red-200 dark:border-red-900 rounded-xl shadow-sm">
            <div class="flex justify-between items-start">
                <div>
                    <p class="text-sm text-zinc-600 dark:text-zinc-400 font-medium">Total Pengeluaran</p>
                    <p class="text-3xl font-bold text-red-600 dark:text-red-400 mt-2">
                        Rp {{ number_format($totalPengeluaran, 0, ',', '.') }}
                    </p>
                </div>
                <flux:icon icon="arrow-trending-down" class="size-6 text-red-600 dark:text-red-400 opacity-20" />
            </div>
        </div>

        {{-- Saldo Akhir --}}
        <div class="p-5 bg-white dark:bg-zinc-900 border {{ $saldoAkhir >= 0 ? 'border-blue-200 dark:border-blue-900' : 'border-orange-200 dark:border-orange-900' }} rounded-xl shadow-sm">
            <div class="flex justify-between items-start">
                <div>
                    <p class="text-sm text-zinc-600 dark:text-zinc-400 font-medium">Saldo Akhir</p>
                    <p class="text-3xl font-bold {{ $saldoAkhir >= 0 ? 'text-blue-600 dark:text-blue-400' : 'text-orange-600 dark:text-orange-400' }} mt-2">
                        Rp {{ number_format($saldoAkhir, 0, ',', '.') }}
                    </p>
                </div>
                <flux:icon icon="wallet" class="{{ $saldoAkhir >= 0 ? 'text-blue-600 dark:text-blue-400' : 'text-orange-600 dark:text-orange-400' }} size-6 opacity-20" />
            </div>
        </div>
    </div>

    {{-- FILTER & SEARCH --}}
    <div class="bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            {{-- Filter Tipe --}}
            <div>
                <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-2">Tipe Dana</label>
                <flux:select wire:model.live="type" class="w-full">
                    <option value="">Semua Tipe</option>
                    <option value="Pemasukan">Pemasukan</option>
                    <option value="Pengeluaran">Pengeluaran</option>
                </flux:select>
            </div>

            {{-- Filter Tanggal Dari --}}
            <div>
                <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-2">Dari Tanggal</label>
                <flux:input type="date" wire:model.live="dateFrom" class="w-full" />
            </div>

            {{-- Filter Tanggal Sampai --}}
            <div>
                <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-2">Sampai Tanggal</label>
                <flux:input type="date" wire:model.live="dateTo" class="w-full" />
            </div>

            {{-- Search --}}
            <div>
                <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-2">Cari</label>
                <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass"
                    placeholder="Deskripsi/kategori..." />
            </div>
        </div>

        {{-- Export Button --}}
        <div class="flex gap-2 mt-4">
            <flux:button wire:click="exportTransactions()" variant="ghost" icon="arrow-down-tray" class="shrink-0">
                Export Excel
            </flux:button>
        </div>
    </div>

    {{-- TABLE/CARD VIEW --}}
    <div class="bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm overflow-hidden">
        {{-- DESKTOP VIEW --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
                <thead class="bg-zinc-50 dark:bg-zinc-900/50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-zinc-600 dark:text-zinc-400 uppercase tracking-wider">Tanggal</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-zinc-600 dark:text-zinc-400 uppercase tracking-wider">Deskripsi</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-zinc-600 dark:text-zinc-400 uppercase tracking-wider">Kategori</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold text-zinc-600 dark:text-zinc-400 uppercase tracking-wider">Nominal</th>
                        <th class="px-6 py-3 text-center text-xs font-semibold text-zinc-600 dark:text-zinc-400 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($transactions as $transaction)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                            <td class="px-6 py-4 text-sm text-zinc-900 dark:text-zinc-100">{{ $transaction->date->format('d M Y') }}</td>
                            <td class="px-6 py-4 text-sm text-zinc-900 dark:text-zinc-100">{{ $transaction->description }}</td>
                            <td class="px-6 py-4 text-sm">
                                <flux:badge color="zinc" inset="top bottom">{{ $transaction->category }}</flux:badge>
                            </td>
                            <td class="px-6 py-4 text-sm text-right font-semibold">
                                <span class="{{ $transaction->type === 'Pemasukan' ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}">
                                    {{ $transaction->type === 'Pemasukan' ? '+' : '-' }} Rp {{ number_format($transaction->amount, 0, ',', '.') }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <div class="flex justify-center gap-2">
                                    <flux:button wire:click="openModal({{ $transaction->id }})" size="sm" variant="ghost" icon="pencil" title="Edit" />
                                    <flux:button wire:click="confirmDelete({{ $transaction->id }})" size="sm" variant="ghost" icon="trash" class="text-red-600 hover:text-red-700" title="Hapus" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-zinc-500 dark:text-zinc-400">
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
                    <div class="flex justify-between items-start mb-3">
                        <div>
                            <p class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $transaction->description }}</p>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1">{{ $transaction->date->format('d M Y') }}</p>
                        </div>
                        <span class="{{ $transaction->type === 'Pemasukan' ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }} font-semibold">
                            {{ $transaction->type === 'Pemasukan' ? '+' : '-' }} Rp {{ number_format($transaction->amount, 0, ',', '.') }}
                        </span>
                    </div>
                    <div class="flex gap-2 mb-3 flex-wrap">
                        <flux:badge color="zinc" inset="top bottom" size="sm">{{ $transaction->category }}</flux:badge>
                    </div>
                    <div class="flex gap-2">
                        <flux:button wire:click="openModal({{ $transaction->id }})" size="sm" variant="ghost" icon="pencil" class="flex-1" title="Edit" />
                        <flux:button wire:click="confirmDelete({{ $transaction->id }})" size="sm" variant="ghost" icon="trash" class="flex-1 text-red-600 hover:text-red-700" title="Hapus" />
                    </div>
                </div>
            @empty
                <div class="p-12 text-center text-zinc-500 dark:text-zinc-400">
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
            <div class="bg-white dark:bg-zinc-900 rounded-lg shadow-lg max-w-md w-full max-h-[90vh] overflow-y-auto">
                <div class="sticky top-0 bg-white dark:bg-zinc-900 p-6 border-b border-zinc-200 dark:border-zinc-700">
                    <h2 class="text-xl font-bold text-zinc-900 dark:text-zinc-100">
                        {{ $transactionId ? 'Edit Transaksi' : 'Tambah Transaksi Baru' }}
                    </h2>
                </div>

                <form wire:submit="save" class="space-y-4 p-6">
                    {{-- Deskripsi --}}
                    <div>
                        <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-2">Deskripsi</label>
                        <flux:input wire:model="formDescription" placeholder="Masukkan deskripsi transaksi..." />
                        @error('formDescription') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                    </div>

                    {{-- Nominal --}}
                    <div>
                        <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-2">Nominal (Rp)</label>
                        <flux:input wire:model="formAmount" type="number" placeholder="0" />
                        @error('formAmount') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                    </div>

                    {{-- Tipe Dana --}}
                    <div>
                        <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-2">Tipe Dana</label>
                        <flux:select wire:model="formType">
                            <option value="Pemasukan">Pemasukan</option>
                            <option value="Pengeluaran">Pengeluaran</option>
                        </flux:select>
                        @error('formType') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                    </div>

                    {{-- Kategori --}}
                    <div>
                        <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-2">Kategori</label>
                        <flux:input wire:model="formCategory" placeholder="Contoh: Dana Operasional, Hadiah, dll" />
                        @error('formCategory') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                    </div>

                    {{-- Tanggal --}}
                    <div>
                        <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-2">Tanggal</label>
                        <flux:input wire:model="formDate" type="date" />
                        @error('formDate') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
                    </div>

                    {{-- Buttons --}}
                    <div class="flex gap-3 justify-end mt-6 pt-4 border-t border-zinc-200 dark:border-zinc-700">
                        <flux:button type="button" wire:click="closeModal()" variant="ghost">Batal</flux:button>
                        <flux:button type="submit" variant="primary">{{ $transactionId ? 'Perbarui' : 'Simpan' }}</flux:button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- DELETE CONFIRMATION MODAL --}}
    @if ($deleteConfirmOpen)
        <div class="fixed inset-0 bg-black/50 z-40" wire:click="cancelDelete()"></div>
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="bg-white dark:bg-zinc-900 rounded-lg shadow-lg max-w-sm w-full">
                {{-- Header --}}
                <div class="p-6 border-b border-zinc-200 dark:border-zinc-700">
                    <div class="flex items-center justify-center w-12 h-12 mx-auto bg-red-100 dark:bg-red-900/20 rounded-full">
                        <flux:icon icon="trash" class="w-6 h-6 text-red-600 dark:text-red-400" />
                    </div>
                    <h3 class="mt-4 text-lg font-semibold text-zinc-900 dark:text-zinc-100 text-center">Hapus Data Transaksi?</h3>
                </div>

                {{-- Body --}}
                <div class="px-6 py-4">
                    <p class="text-sm text-zinc-600 dark:text-zinc-400 text-center">
                        Data transaksi ini akan dihapus secara permanen. Tindakan ini tidak dapat dibatalkan.
                    </p>
                </div>

                {{-- Footer --}}
                <div class="flex gap-3 justify-center px-6 py-4 border-t border-zinc-200 dark:border-zinc-700">
                    <flux:button wire:click="cancelDelete()" variant="ghost" class="flex-1">Batal</flux:button>
                    <flux:button wire:click="delete()" variant="primary" class="flex-1 bg-red-600 hover:bg-red-700">Hapus</flux:button>
                </div>
            </div>
        </div>
    @endif
</div>
