<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
// use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

// class FundUpdated implements ShouldBroadcast
class FundUpdated implements ShouldBroadcastNow
{
    use Dispatchable, SerializesModels;

    public function broadcastOn(): array
    {
        return [new PrivateChannel('fund-management')];
    }

    public function broadcastAs(): string
    {
        return 'FundUpdated'; // Tanpa titik di sini — titik ditambah di listener
    }
}