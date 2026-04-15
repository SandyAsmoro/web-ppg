<?php

namespace App\Livewire\AdminBidang;

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Transaction;
use App\Exports\TransactionExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Auth;

#[Layout('components.layouts.app')]
#[Title('Pengelolaan Dana Pemasukan & Pengeluaran')]
class TransactionManagement extends Component
{
    use WithPagination;

    public $search = '';
    public $type = ''; // 'Pemasukan' atau 'Pengeluaran' atau kosong (semua)
    public $dateFrom = '';
    public $dateTo = '';

    // Modal properties
    public $modalOpen = false;
    public $transactionId = null;
    public $formDescription = '';
    public $formAmount = '';
    public $formType = 'Pemasukan';
    public $formDate = '';
    public $formCategory = '';
    public $deleteConfirmOpen = false;
    public $deleteConfirmId = null;

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function updatedType()
    {
        $this->resetPage();
    }

    public function openModal($transactionId = null)
    {
        if ($transactionId) {
            $transaction = Transaction::findOrFail($transactionId);
            $this->transactionId = $transaction->id;
            $this->formDescription = $transaction->description;
            $this->formAmount = $transaction->amount;
            $this->formType = $transaction->type;
            $this->formDate = $transaction->date->format('Y-m-d');
            $this->formCategory = $transaction->category;
        } else {
            $this->transactionId = null;
            $this->formDescription = '';
            $this->formAmount = '';
            $this->formType = 'Pemasukan';
            $this->formDate = now()->format('Y-m-d');
            $this->formCategory = '';
        }
        $this->modalOpen = true;
    }

    public function closeModal()
    {
        $this->modalOpen = false;
    }

    public function save()
    {
        $this->validate([
            'formDescription' => 'required|string|max:255',
            'formAmount' => 'required|numeric|min:1',
            'formType' => 'required|in:Pemasukan,Pengeluaran',
            'formDate' => 'required|date',
            'formCategory' => 'required|string|max:100',
        ], [
            'formDescription.required' => 'Deskripsi harus diisi.',
            'formAmount.required' => 'Nominal harus diisi.',
            'formAmount.numeric' => 'Nominal harus berupa angka.',
            'formAmount.min' => 'Nominal minimal 1.',
            'formType.required' => 'Tipe dana harus dipilih.',
            'formDate.required' => 'Tanggal harus diisi.',
            'formCategory.required' => 'Kategori harus diisi.',
        ]);

        Transaction::updateOrCreate(
            ['id' => $this->transactionId],
            [
                'description' => $this->formDescription,
                'amount' => (float) $this->formAmount,
                'type' => $this->formType,
                'date' => $this->formDate,
                'category' => $this->formCategory,
                'created_by' => Auth::id(),
            ]
        );

        $this->dispatch('notify',
            type: 'success',
            title: 'Berhasil',
            message: $this->transactionId ? 'Data berhasil diperbarui.' : 'Data berhasil ditambahkan.'
        );

        $this->modalOpen = false;
        $this->resetPage();
    }

    public function confirmDelete($transactionId)
    {
        $this->deleteConfirmId = $transactionId;
        $this->deleteConfirmOpen = true;
    }

    public function cancelDelete()
    {
        $this->deleteConfirmOpen = false;
        $this->deleteConfirmId = null;
    }

    public function delete()
    {
        if ($this->deleteConfirmId) {
            Transaction::findOrFail($this->deleteConfirmId)->delete();

            $this->dispatch('notify',
                type: 'success',
                title: 'Berhasil',
                message: 'Data berhasil dihapus.'
            );

            $this->cancelDelete();
        }
    }

    public function exportTransactions()
    {
        $filename = 'Transaksi_Dana_' . now()->format('d-m-Y') . '.xlsx';
        return Excel::download(
            new TransactionExport($this->type, $this->dateFrom, $this->dateTo),
            $filename
        );
    }

    #[On('echo-private:transaction-management,.TransactionUpdated')]
    public function refreshData()
    {
        $this->dispatch('notify',
            type: 'success',
            title: 'Data Terbaru!',
            message: 'Ada perubahan data transaksi.'
        );
        $this->resetPage();
    }

    public function render()
    {
        $user = Auth::user();

        // Validasi akses
        $hasAccess = $user->hasRole('super-admin') ||
                    ($user->hasRole('admin-bidang') && in_array($user->scope_bidang, ['Penggalang Dana', 'Pengurus Harian']));

        if (!$hasAccess) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        // Query dengan filter
        $query = Transaction::query();

        // Filter tipe
        if ($this->type) {
            $query->where('type', $this->type);
        }

        // Filter date range
        if ($this->dateFrom) {
            $query->whereDate('date', '>=', $this->dateFrom);
        }
        if ($this->dateTo) {
            $query->whereDate('date', '<=', $this->dateTo);
        }

        // Filter search (description, category)
        if ($this->search) {
            $query->where(function ($q) {
                $q->where('description', 'like', '%' . $this->search . '%')
                  ->orWhere('category', 'like', '%' . $this->search . '%');
            });
        }

        $transactions = $query->latest('date')->paginate(15);

        // Hitung summary
        $totalPemasukan = Transaction::where('type', 'Pemasukan')
            ->when($this->dateFrom, fn($q) => $q->whereDate('date', '>=', $this->dateFrom))
            ->when($this->dateTo, fn($q) => $q->whereDate('date', '<=', $this->dateTo))
            ->sum('amount');

        $totalPengeluaran = Transaction::where('type', 'Pengeluaran')
            ->when($this->dateFrom, fn($q) => $q->whereDate('date', '>=', $this->dateFrom))
            ->when($this->dateTo, fn($q) => $q->whereDate('date', '<=', $this->dateTo))
            ->sum('amount');

        $saldoAkhir = $totalPemasukan - $totalPengeluaran;

        return view('livewire.admin-bidang.dana.transaction-management', [
            'transactions' => $transactions,
            'totalPemasukan' => $totalPemasukan,
            'totalPengeluaran' => $totalPengeluaran,
            'saldoAkhir' => $saldoAkhir,
        ]);
    }
}
