<?php

namespace App\Livewire\SuperAdmin\Muslimun;

use App\Models\User;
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
    public $selectedUser = null;
    public $userResponses = [];

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function openDetail($userId)
    {
        $this->selectedUser = User::findOrFail($userId);

        // Ambil semua respon form milik user ini, beserta detail jawaban dan pertanyaannya
        $this->userResponses = MuslimunResponse::with(['form', 'answers.question'])
            ->where('user_id', $userId)
            ->latest()
            ->get();

        $this->detailModalOpen = true;
    }

    public function render()
    {
        // Ambil User yang HANYA sudah pernah mengisi form (punya data di muslimun_responses)
        $users = User::query()
            ->whereHas('muslimunResponses') // Filter hanya yg sudah mengisi
            ->when($this->search, function ($query) {
                $query->where('name', 'like', '%' . $this->search . '%')
                      ->orWhere('email', 'like', '%' . $this->search . '%');
            })
            ->withCount('muslimunResponses') // Hitung berapa form yang sudah diisi
            ->latest()
            ->paginate(10);

        return view('livewire.super_admin.muslimun.muslimun-data', [
            'users' => $users
        ]);
    }
}
