<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
// use Illuminate\Contracts\Broadcasting\ShouldBroadcast; // Tambahkan ini
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

// Pastikan class ini mengimplementasikan "ShouldBroadcast"
// class GenerusCreated implements ShouldBroadcast
class GenerusCreated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct()
    {
        // Jika kamu ingin mengirim data spesifik, bisa lewat sini.
        // Untuk sekarang dibiarkan kosong karena kita hanya butuh sinyal refresh.
    }

    /**
     * Tentukan di "saluran" (channel) mana event ini disiarkan.
     */
    public function broadcastOn(): array
    {
        // Kita gunakan Public Channel bernama 'generus-channel'
        return [
            new Channel('generus-channel'),
        ];
    }

    /**
     * Nama event yang akan didengarkan oleh frontend.
     */
    public function broadcastAs(): string
    {
        return 'generus.created';
    }
}
