<?php

use Livewire\Volt\Component;
use Livewire\WithPagination;
use App\Models\Transaction;

new class extends Component {
    use WithPagination;

    public $search = '';

    public function updatedSearch()
    {
        $this->resetPage();
    }

    // --- [1. DAFTARKAN LISTENER WEBSOCKET] ---
    public function getListeners()
    {
        return [
            "echo-private:fund-management,.FundUpdated" => 'refreshData',
        ];
    }

    // --- [2. AKSI SAAT SINYAL DITERIMA] ---
    public function refreshData()
    {
        // Livewire secara otomatis akan me-render ulang fungsi with() di bawah
        // sehingga nominal SALDO akan langsung terupdate tanpa perlu refresh page.
        
        // Memunculkan pop-up pemberitahuan
        $this->dispatch('notify', type: 'success', title: 'Dana Terkini!', message: 'Ada laporan infaq baru yang masuk atau diubah.');
    }

    // Method with() di Volt berfungsi sama seperti mengirim array di return view()
    public function with(): array
    {
        $totalPemasukan = Transaction::where('type', 'Pemasukan')->sum('amount') ?? 0;
        $totalPengeluaran = Transaction::where('type', 'Pengeluaran')->sum('amount') ?? 0;
        $saldoAkhir = $totalPemasukan - $totalPengeluaran;

        $transactions = Transaction::with(['location', 'user'])
            ->where(function ($query) {
                $query->where('category', 'like', '%' . $this->search . '%')->orWhereHas('location', function ($q) {
                    $q->where('name', 'like', '%' . $this->search . '%');
                });
            })
            ->orderBy('date', 'desc')
            ->paginate(15);

        return [
            'totalPemasukan' => $totalPemasukan,
            'totalPengeluaran' => $totalPengeluaran,
            'saldoAkhir' => $saldoAkhir,
            'transactions' => $transactions,
        ];
    }
}; ?>

<div class="flex flex-col gap-6">
    <div class="flex items-center justify-between">
        <div>
            <flux:heading size="lg" class="lg:text-xl">Pengelolaan Dana</flux:heading>
            <flux:subheading>Pantau arus kas pemasukan infaq kelompok dan pengeluaran.</flux:subheading>
        </div>
    </div>

    {{-- KARTU RINGKASAN --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div
            class="p-5 bg-white dark:bg-zinc-900 border border-emerald-200 dark:border-emerald-900 rounded-xl shadow-sm">
            <div class="text-sm font-medium text-zinc-500 mb-2">Total Pemasukan Infaq</div>
            <div class="text-2xl font-bold text-emerald-600">Rp {{ number_format($totalPemasukan, 0, ',', '.') }}</div>
        </div>
        <div class="p-5 bg-white dark:bg-zinc-900 border border-red-200 dark:border-red-900 rounded-xl shadow-sm">
            <div class="text-sm font-medium text-zinc-500 mb-2">Total Pengeluaran</div>
            <div class="text-2xl font-bold text-red-600">Rp {{ number_format($totalPengeluaran, 0, ',', '.') }}</div>
        </div>
        <div
            class="p-5 bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-xl shadow-sm">
            <div class="text-sm font-medium text-blue-600 dark:text-blue-400 mb-2">Saldo Akhir</div>
            <div class="text-2xl font-bold text-blue-700 dark:text-blue-300">Rp
                {{ number_format($saldoAkhir, 0, ',', '.') }}</div>
        </div>
    </div>

    {{-- PENCARIAN & TABEL --}}
    <div class="bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass"
            placeholder="Cari kelompok atau kategori..." class="w-full md:w-80 mb-4" />

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-zinc-600 dark:text-zinc-400">
                <thead class="bg-zinc-50 dark:bg-zinc-800 text-xs uppercase text-zinc-500">
                    <tr>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Kategori & Kelompok</th>
                        <th class="px-4 py-3">Jenis</th>
                        <th class="px-4 py-3 text-right">Nominal</th>
                        <th class="px-4 py-3">Diinput Oleh</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse($transactions as $trx)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50">
                            <td class="px-4 py-3 whitespace-nowrap">
                                {{ \Carbon\Carbon::parse($trx->date)->format('d M Y') }}</td>
                            <td class="px-4 py-3">
                                <div class="font-bold text-zinc-900 dark:text-white">{{ $trx->category }}</div>
                                <div class="text-xs text-zinc-500 flex items-center gap-1 mt-1">
                                    <flux:icon.map-pin class="size-3" /> {{ $trx->location->name ?? 'Umum' }}
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                @if ($trx->type === 'Pemasukan')
                                    <flux:badge color="green" size="sm">Pemasukan</flux:badge>
                                @else
                                    <flux:badge color="red" size="sm">Pengeluaran</flux:badge>
                                @endif
                            </td>
                            <td
                                class="px-4 py-3 text-right font-bold {{ $trx->type === 'Pemasukan' ? 'text-emerald-600' : 'text-red-600' }}">
                                {{ $trx->type === 'Pemasukan' ? '+' : '-' }} Rp
                                {{ number_format($trx->amount, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3 text-xs">{{ $trx->user->name ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-zinc-500">Belum ada data transaksi
                                infaq.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $transactions->links() }}</div>
    </div>
</div>
