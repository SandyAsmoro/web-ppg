<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use App\Models\Agenda; // Import Model Agenda

new
#[Layout('components.layouts.landing')]
#[Title('Home - Selamat Datang')]
class extends Component {

    // Method with() digunakan untuk mengirim data ke view (mirip compact di Controller)
    public function with(): array
    {
        return [
            'events' => Agenda::orderBy('date', 'asc')
                ->orderBy('time', 'asc') // TAMBAHKAN INI (Secondary Sort)
                ->whereDate('date', '>=', now()->subMonths(1))
                ->get()
                ->map(function($item) {
                    return [
                        'id' => $item->id,
                        'title' => $item->title,
                        'date' => $item->date->format('Y-m-d'),
                        'time' => $item->time,
                        'type' => $item->type,
                        'description' => $item->description
                    ];
                })
        ];
    }
}; ?>

<div>
    <x-landing.hero />

    <x-landing.visi />

    <x-landing.generus />

    <x-landing.news />

    {{-- Kirim data $events ke component agenda --}}
    <x-landing.agenda :events="$events" />

    <x-landing.contact />

</div>
