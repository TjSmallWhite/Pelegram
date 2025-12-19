<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

// 注意：用 ShouldBroadcastNow 确保不进队列，瞬间发送

class PrivateMessageSent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $id;

    public $senderId;
    public $payload; // 包含密文和IV
    private $receiverId;

    public function __construct($senderId, $receiverId, $content, $iv, $id = null) // 接收 ID
    {
        $this->senderId = $senderId;
        $this->receiverId = $receiverId;
        $this->id = $id; // 赋值

        $this->payload = [
            'id' => $id, // 放入 payload 方便前端读取
            'content' => $content,
            'iv' => $iv,
            'timestamp' => now()->toIso8601String()
        ];
    }

    public function broadcastOn(): array
    {
        // 广播到接收者的私有频道
        return [
            new PrivateChannel('user.' . $this->receiverId),
        ];
    }

    public function broadcastAs()
    {
        return 'message.received';
    }
}
