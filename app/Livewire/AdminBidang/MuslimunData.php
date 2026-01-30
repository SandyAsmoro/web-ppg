<?php

namespace App\Livewire\AdminBidang;

use App\Models\MuslimunResponse;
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
    public $selectedResponse = null;

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function openDetail($responseId)
    {
        $this->selectedResponse = MuslimunResponse::with(['user', 'form', 'answers.question'])
            ->findOrFail($responseId);

        $this->detailModalOpen = true;
    }

    public function render()
    {
        // Query Global (Melihat semua respons dari semua bidang)
        $responses = MuslimunResponse::with(['user', 'form'])
            ->when($this->search, function ($query) {
                $query->whereHas('user', function ($q) {
                    $q->where('name', 'like', '%' . $this->search . '%')
                      ->orWhere('email', 'like', '%' . $this->search . '%');
                })
                ->orWhereHas('form', function ($q) {
                    $q->where('title', 'like', '%' . $this->search . '%');
                });
            })
            ->latest()
            ->paginate(10);

        return view('livewire.admin-bidang.muslimun.muslimun-data', [
            'responses' => $responses
        ]);
    }
}
