<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TinNhanMoi implements ShouldBroadcastNow
{
    use Dispatchable,InteractsWithSockets,SerializesModels;

    public function __construct(public int $donDatXeId, public array $data) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('don-dat-xe.'.$this->donDatXeId.'.tin-nhan')];
    }

    public function broadcastAs(): string
    {
        return 'tin-nhan.moi';
    }

    public function broadcastWith(): array
    {
        return $this->data;
    }
}
