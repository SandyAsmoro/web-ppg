<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

// Pastikan menggunakan ShouldBroadcastNow agar langsung dikirim via WebSocket
class FormAssigned implements ShouldBroadcastNow 
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $userId;
    public $formTitle;

    public function __construct($userId, $formTitle)
    {
        $this->userId = $userId;
        $this->formTitle = $formTitle;
    }

    // Tentukan channel mana yang akan menerima sinyal ini
    public function broadcastOn(): array
    {
        // Kita gunakan PrivateChannel agar hanya user yang ditugaskan yang menerima notifnya
        return [
            new PrivateChannel('App.Models.User.' . $this->userId),
        ];
    }

    // Memberi nama khusus pada event agar mudah ditangkap di frontend
    public function broadcastAs()
    {
        return 'FormAssigned';
    }
}