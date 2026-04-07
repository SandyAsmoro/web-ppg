<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\On;
use Livewire\WithPagination;
use App\Models\Transaction;
use App\Models\Location;
use Carbon\Carbon;

new #[Layout('components.layouts.app')] #[Title('Pengelolaan Dana')] class extends Component {
    use WithPagination;

    public $search = '';

    // Property untuk Form Modal
    public $modalOpen = false;
    public $editId = null; // Menyimpan ID jika sedang mengedit
    public $type = 'Pemasukan';
    public $category = '';
    public $amount = '';
    public $date = '';
    public $location_id = '';
    public $description = '';

    public function mount()
    {
        $this->date = date('Y-m-d');
    }

    public function updatedSearch()
    {
        $this->resetPage();
    }

    // 🔄 Mendengarkan WebSocket broadcast dari Pusher (Private Channel)
    #[On('echo-private:fund-management,.FundUpdated')]
    public function refreshData()
    {
        // 1. Tampilkan notifikasi
        $this->dispatch('notify', type: 'success', title: 'Dana Terkini!', message: 'Ada laporan infaq baru yang masuk atau diubah.');
        
        // 2. Reset halaman & reload data tabel
        $this->resetPage();
    }

    // --- FUNGSI BUKA MODAL TAMBAH BARU ---
    public function openCreateModal()
    {
        // Reset form ke kosong
        $this->reset(['editId', 'category', 'amount', 'location_id', 'description']);
        $this->type = 'Pemasukan';
        $this->date = date('Y-m-d');

        $this->modalOpen = true;
    }

    // --- FUNGSI BUKA MODAL EDIT ---
    public function editTransaction($id)
    {
        $trx = Transaction::findOrFail($id);

        $this->editId = $trx->id;
        $this->type = $trx->type;
        $this->category = $trx->category;
        $this->amount = $trx->amount;
        $this->date = Carbon::parse($trx->date)->format('Y-m-d');
        $this->location_id = $trx->location_id ?? '';
        $this->description = $trx->description;

        $this->modalOpen = true;
    }

    // --- FUNGSI SIMPAN (CREATE / UPDATE) ---
    public function saveTransaction()
    {
        $this->validate([
            'type' => 'required|in:Pemasukan,Pengeluaran',
            'category' => 'required|string|max:255',
            'amount' => 'required|numeric|min:1',
            'date' => 'required|date',
            'location_id' => 'nullable|exists:locations,id',
            'description' => 'nullable|string',
        ]);

        if ($this->editId) {
            // MODE EDIT
            $trx = Transaction::findOrFail($this->editId);
            $trx->update([
                'type' => $this->type,
                'category' => $this->category,
                'amount' => $this->amount,
                'date' => $this->date,
                'location_id' => $this->location_id ?: null,
                'description' => $this->description,
            ]);
            $message = 'Transaksi berhasil diperbarui!';
        } else {
            // MODE TAMBAH BARU
            Transaction::create([
                'type' => $this->type,
                'category' => $this->category,
                'amount' => $this->amount,
                'date' => $this->date,
                'location_id' => $this->location_id ?: null,
                'description' => $this->description,
                'user_id' => auth()->id(),
            ]);
            $message = 'Transaksi manual berhasil dicatat!';
        }

        $this->modalOpen = false;
        broadcast(new \App\Events\FundUpdated());
        $this->dispatch('notify', type: 'success', title: 'Berhasil', message: $message);
    }

    public function with(): array
    {
        $totalPemasukan = Transaction::where('type', 'Pemasukan')->sum('amount') ?? 0;
        $totalPengeluaran = Transaction::where('type', 'Pengeluaran')->sum('amount') ?? 0;
        $saldoAkhir = $totalPemasukan - $totalPengeluaran;

        $transactions = Transaction::with(['location', 'user'])
            ->where(function ($query) {
                $query->where('category', 'like', '%' . $this->search . '%')
                      ->orWhereHas('location', function ($q) {
                          $q->where('name', 'like', '%' . $this->search . '%');
                      });
            })
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        $locations = Location::orderBy('village')->orderBy('name')->get();

        return [
            'totalPemasukan' => $totalPemasukan,
            'totalPengeluaran' => $totalPengeluaran,
            'saldoAkhir' => $saldoAkhir,
            'transactions' => $transactions,
            'locations' => $locations,
        ];
    }
}; ?>

<div class="flex flex-col gap-6">
    {{-- HEADER PAGE & TOMBOL --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <flux:heading size="lg" class="lg:text-xl">Pengelolaan Dana</flux:heading>
            <flux:subheading>Pantau arus kas pemasukan infaq kelompok dan pengeluaran operasional.</flux:subheading>
        </div>

        {{-- TOMBOL BARU DIPERBARUI --}}
        <flux:button wire:click="openCreateModal" variant="primary" icon="plus" class="shrink-0">
            Catat Transaksi
        </flux:button>
    </div>

    {{-- KARTU RINGKASAN --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="p-5 bg-white dark:bg-zinc-900 border border-emerald-200 dark:border-emerald-900 rounded-xl shadow-sm">
            <div class="text-sm font-medium text-zinc-500 mb-2">Total Pemasukan</div>
            <div class="text-2xl font-bold text-emerald-600">Rp {{ number_format($totalPemasukan, 0, ',', '.') }}</div>
        </div>
        <div class="p-5 bg-white dark:bg-zinc-900 border border-red-200 dark:border-red-900 rounded-xl shadow-sm">
            <div class="text-sm font-medium text-zinc-500 mb-2">Total Pengeluaran</div>
            <div class="text-2xl font-bold text-red-600">Rp {{ number_format($totalPengeluaran, 0, ',', '.') }}</div>
        </div>
        <div class="p-5 bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-xl shadow-sm">
            <div class="text-sm font-medium text-blue-600 dark:text-blue-400 mb-2">Saldo Akhir</div>
            <div class="text-2xl font-bold text-blue-700 dark:text-blue-300">Rp {{ number_format($saldoAkhir, 0, ',', '.') }}</div>
        </div>
    </div>

    {{-- PENCARIAN & TABEL TRANSAKSI --}}
    <div class="bg-white dark:bg-zinc-900 p-4 rounded-xl border border-zinc-200 dark:border-zinc-700 shadow-sm">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari kelompok atau kategori..." class="w-full md:w-80 mb-4" />

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-zinc-600 dark:text-zinc-400">
                <thead class="bg-zinc-50 dark:bg-zinc-800 text-xs uppercase text-zinc-500">
                    <tr>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Kategori / Keterangan</th>
                        <th class="px-4 py-3">Terkait Kelompok</th>
                        <th class="px-4 py-3">Jenis</th>
                        <th class="px-4 py-3 text-right">Nominal</th>
                        <th class="px-4 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse($transactions as $trx)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50">
                            <td class="px-4 py-3 whitespace-nowrap">{{ \Carbon\Carbon::parse($trx->date)->format('d M Y') }}</td>
                            <td class="px-4 py-3">
                                <div class="font-bold text-zinc-900 dark:text-white">{{ $trx->category }}</div>
                                @if($trx->description)
                                    <div class="text-xs text-zinc-500 mt-0.5 truncate max-w-xs" title="{{ $trx->description }}">{{ $trx->description }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="text-xs text-zinc-500 flex items-center gap-1">
                                    <flux:icon.map-pin class="size-3" /> {{ $trx->location->name ?? 'Umum (Tidak Terkait)' }}
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                @if ($trx->type === 'Pemasukan')
                                    <flux:badge color="green" size="sm">Pemasukan</flux:badge>
                                @else
                                    <flux:badge color="red" size="sm">Pengeluaran</flux:badge>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right font-bold {{ $trx->type === 'Pemasukan' ? 'text-emerald-600' : 'text-red-600' }}">
                                {{ $trx->type === 'Pemasukan' ? '+' : '-' }} Rp {{ number_format($trx->amount, 0, ',', '.') }}
                            </td>

                            {{-- KOLOM AKSI (EDIT) --}}
                            <td class="px-4 py-3 text-center">
                                {{-- Jika deskripsi kosong ATAU tidak mengandung kata "Infaq otomatis", maka BOLEH DIEDIT --}}
                                @if(empty($trx->description) || !str_contains($trx->description, 'Infaq otomatis'))
                                    <button wire:click="editTransaction({{ $trx->id }})" class="p-1.5 text-zinc-400 hover:text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-900/30 rounded transition" title="Edit Transaksi">
                                        <flux:icon.pencil-square class="size-4" />
                                    </button>
                                @else
                                    <span class="text-[10px] font-bold text-zinc-400 uppercase tracking-wider cursor-help" title="Diedit melalui form Muslimun">Sistem</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-zinc-500">Belum ada data transaksi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $transactions->links() }}</div>
    </div>

    {{-- ========================================== --}}
    {{-- MODAL TAMBAH / EDIT TRANSAKSI MANUAL --}}
    {{-- ========================================== --}}
    <flux:modal wire:model="modalOpen" class="md:w-[32rem]">
        <form wire:submit="saveTransaction" class="space-y-5">
            <div>
                <flux:heading size="lg">{{ $editId ? 'Edit Transaksi' : 'Catat Transaksi Manual' }}</flux:heading>
                <flux:subheading>{{ $editId ? 'Ubah detail data transaksi.' : 'Catat pemasukan tambahan atau pengeluaran dana.' }}</flux:subheading>
            </div>

            <flux:radio.group wire:model="type" label="Jenis Transaksi">
                <div class="flex gap-6 mt-1">
                    <flux:radio value="Pemasukan" label="Pemasukan Dana" />
                    <flux:radio value="Pengeluaran" label="Pengeluaran Dana" />
                </div>
            </flux:radio.group>

            <flux:input wire:model="category" label="Kategori" placeholder="Contoh: Donasi Umum, Listrik, Konsumsi Rapat..." required />

            <div class="grid grid-cols-2 gap-4">
                <flux:input wire:model="date" type="date" label="Tanggal" required />
                <flux:input wire:model="amount" type="number" label="Nominal (Rp)" placeholder="Contoh: 150000" min="1" required />
            </div>

            <flux:select wire:model="location_id" label="Terkait Kelompok (Opsional)" placeholder="Pilih Kelompok (Opsional)">
                <flux:select.option value="">-- Umum / Tidak Terkait --</flux:select.option>
                @foreach($locations as $loc)
                    <flux:select.option value="{{ $loc->id }}">{{ $loc->name }} ({{ $loc->village }})</flux:select.option>
                @endforeach
            </flux:select>

            <flux:textarea wire:model="description" label="Keterangan (Opsional)" placeholder="Tambahkan catatan khusus jika diperlukan..." rows="3" />

            <div class="flex justify-end gap-2 pt-4 border-t border-zinc-200 dark:border-zinc-700">
                <flux:button wire:click="$set('modalOpen', false)" variant="ghost">Batal</flux:button>
                <flux:button type="submit" variant="primary">Simpan Transaksi</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
