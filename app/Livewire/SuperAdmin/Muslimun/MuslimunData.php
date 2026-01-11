<?php

namespace App\Livewire\SuperAdmin\Muslimun;

use App\Models\MuslimunResponse; // Import Model Response
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
#[Title('Data Muslimun')]
class MuslimunData extends Component
{
    use WithPagination;

    public $search = '';

    // Properties untuk Modal Detail
    public $detailModalOpen = false;
    public $selectedResponse = null; // Menyimpan satu objek respon spesifik

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function openDetail($responseId)
    {
        // Ambil respon spesifik beserta relasi user, form, dan jawaban detail
        $this->selectedResponse = MuslimunResponse::with(['user', 'form', 'answers.question'])
            ->findOrFail($responseId);

        $this->detailModalOpen = true;
    }

    public function render()
    {
        // Query langsung ke tabel responses (Flatten Data)
        $responses = MuslimunResponse::with(['user', 'form'])
            ->when($this->search, function ($query) {
                // Cari berdasarkan Nama User, Email, atau Judul Form
                $query->whereHas('user', function ($q) {
                    $q->where('name', 'like', '%' . $this->search . '%')
                      ->orWhere('email', 'like', '%' . $this->search . '%');
                })
                ->orWhereHas('form', function ($q) {
                    $q->where('title', 'like', '%' . $this->search . '%');
                });
            })
            ->latest() // Urutkan dari yang terbaru
            ->paginate(10);

        return view('livewire.super_admin.muslimun.muslimun-data', [
            'responses' => $responses
        ]);
    }
}
