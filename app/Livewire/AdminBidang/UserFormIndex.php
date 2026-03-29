<?php

namespace App\Livewire\AdminBidang;

use App\Models\MuslimunForm;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Auth;

#[Layout('components.layouts.app')]
#[Title('Form Saya')]
class UserFormIndex extends Component
{
    use WithPagination;

    public $userId;

    // Menyimpan ID user saat halaman pertama kali dimuat
    public function mount()
    {
        $this->userId = Auth::id();
    }

    // Mendengarkan siaran WebSocket dari Reverb
    public function getListeners()
    {
        return [
            // Gunakan tanda titik '.' di depan nama event karena kita menggunakan broadcastAs()
            "echo-private:App.Models.User.{$this->userId},.FormAssigned" => 'refreshForms',
        ];
    }

    // Fungsi yang akan dijalankan saat sinyal Reverb ditangkap
    public function refreshForms($data)
    {
        // 1. Munculkan notifikasi pop-up otomatis
        $this->dispatch('notify', type: 'info', title: 'Tugas Baru!', message: 'Anda mendapat form baru: ' . ($data['formTitle'] ?? ''));
        
        // 2. Reset halaman agar data form yang baru muncul di urutan teratas tabel
        $this->resetPage(); 
    }

    public function render()
    {
        $userId = Auth::id();

        $forms = MuslimunForm::where('status', 'published')
            ->whereHas('assignedUsers', function ($q) use ($userId) {
                $q->where('users.id', $userId);
            })
            ->with(['assignedUsers', 'questions'])
            ->with(['muslimunResponses' => function($q) use ($userId) {
                $q->where('user_id', $userId);
            }])
            ->latest()
            ->paginate(9);

        return view('livewire.admin-bidang.muslimun.user-form-index', [
            'forms' => $forms
        ]);
    }
}