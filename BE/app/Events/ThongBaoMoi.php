<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ThongBaoMoi implements ShouldBroadcastNow
{
    use Dispatchable,InteractsWithSockets,SerializesModels;

    public function __construct(public int $nguoiDungId, public array $data) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('nguoi-dung.'.$this->nguoiDungId)];
    }

    public function broadcastAs(): string
    {
        return 'thong-bao.moi';
    }

    public function broadcastWith(): array
    {
        return $this->data;
    }
}
