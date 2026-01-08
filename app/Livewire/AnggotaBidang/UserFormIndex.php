<?php

namespace App\Livewire\AnggotaBidang;

use App\Models\MuslimunForm;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
#[Title('Form Saya')]
class UserFormIndex extends Component
{
    use WithPagination;

    public function render()
    {
        $userId = auth()->id();

        // Ambil form yang:
        // 1. Statusnya published
        // 2. Ditugaskan ke user yang sedang login
        // 3. Cek apakah user sudah pernah merespon form tersebut
        $forms = MuslimunForm::where('status', 'published')
            ->whereHas('assignedUsers', function ($q) use ($userId) {
                $q->where('users.id', $userId);
            })
            ->with(['assignedUsers', 'questions'])
            // Eager load respon milik user ini saja untuk pengecekan status
            ->with(['muslimunResponses' => function($q) use ($userId) {
                $q->where('user_id', $userId);
            }])
            ->latest()
            ->paginate(9);

        return view('livewire.anggota-bidang.user-form-index', [
            'forms' => $forms
        ]);
    }
}
