<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TrangThaiDonCapNhat implements ShouldBroadcastNow
{
    use Dispatchable,InteractsWithSockets,SerializesModels;

    public function __construct(public int $nguoiThueId, public int $chuXeId, public array $data) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('nguoi-dung.'.$this->nguoiThueId), new PrivateChannel('nguoi-dung.'.$this->chuXeId)];
    }

    public function broadcastAs(): string
    {
        return 'don.trang-thai';
    }

    public function broadcastWith(): array
    {
        return $this->data;
    }
}
