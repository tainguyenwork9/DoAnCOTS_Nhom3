<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Vị trí GPS mới của một xe đang chạy. Chỉ Admin (kênh điều phối) và chủ xe nhận được,
 * vì vị trí xe đang thuê là dữ liệu riêng của chuyến đi.
 */
class ViTriXeCapNhat implements ShouldBroadcastNow
{
    use Dispatchable,InteractsWithSockets,SerializesModels;

    public function __construct(public int $chuXeId, public array $data) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('dieu-phoi'),
            new PrivateChannel('nguoi-dung.'.$this->chuXeId),
        ];
    }

    public function broadcastAs(): string
    {
        return 'xe.vi-tri';
    }

    public function broadcastWith(): array
    {
        return $this->data;
    }
}
