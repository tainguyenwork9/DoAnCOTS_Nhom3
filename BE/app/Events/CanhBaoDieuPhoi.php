<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CanhBaoDieuPhoi implements ShouldBroadcastNow
{
    use Dispatchable,InteractsWithSockets,SerializesModels;

    public function __construct(public array $data) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('dieu-phoi')];
    }

    public function broadcastAs(): string
    {
        return 'dieu-phoi.canh-bao';
    }

    public function broadcastWith(): array
    {
        return $this->data;
    }
}
