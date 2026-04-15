<?php

use Livewire\Volt\Component;
use App\Models\Document;
use Livewire\Attributes\On;

new class extends Component {

    // Listener: Agar saat admin upload, angka langsung berubah detik itu juga
    #[On('document-created')]
    public function refresh() {}

    public function with(): array
    {
        return [
            'count' => Document::where('status', 'new')->count(),
        ];
    }
}; ?>

{{-- wire:poll.5s artinya komponen ini akan refresh otomatis setiap 5 detik --}}
<div wire:poll.60s class="flex items-center">
    @if ($count > 0)
        <flux:badge color="red" size="sm" class="ms-2 animate-pulse">
            {{ $count }}
        </flux:badge>
    @endif
</div>
