<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

// Pastikan menggunakan ShouldBroadcastNow agar langsung dikirim detik itu juga
class FundUpdated implements ShouldBroadcastNow 
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct()
    {
        // Kosongkan saja. Tujuannya hanya sebagai "lonceng" untuk me-refresh halaman.
    }

    public function broadcastOn(): array
    {
        // Kita gunakan PrivateChannel 'fund-management' agar aman
        return [
            new PrivateChannel('fund-management'),
        ];
    }

    public function broadcastAs()
    {
        return 'FundUpdated';
    }
}