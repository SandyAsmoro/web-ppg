<?php

use Livewire\Volt\Component;
use App\Models\MuslimunForm;
use Illuminate\Support\Facades\Auth;

new class extends Component {
    public function with()
    {
        $userId = Auth::id();

        // Hitung form yang:
        // 1. Statusnya Published (Aktif)
        // 2. Ditugaskan spesifik ke User yang sedang login
        // 3. Belum memiliki Response dari User tersebut
        $pendingCount = MuslimunForm::query()
            ->where('status', 'published')
            ->whereHas('assignedUsers', function ($q) use ($userId) {
                $q->where('users.id', $userId);
            })
            ->whereDoesntHave('muslimunResponses', function ($q) use ($userId) {
                $q->where('user_id', $userId);
            })
            ->count();

        return [
            'count' => $pendingCount,
        ];
    }
}; ?>

<div>
    @if ($count > 0)
        <flux:badge color="amber" size="sm" inset="top bottom">{{ $count }}</flux:badge>
    @endif
</div>
