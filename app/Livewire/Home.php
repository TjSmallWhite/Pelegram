<?php

namespace App\Livewire;

use App\Events\PrivateMessageSent;
use App\Models\PendingMessage;
use App\Models\User;
use App\Notifications\NewEncryptedMessage;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\WithFileUploads;

#[Layout('components.layouts.app')]
class Home extends Component
{
    use WithFileUploads;

    public $tempUpload;

    // 允许通过 URL 参数 ?chat_with=123 直接发起聊天
    public $startChatId = null;

    public function mount()
    {
        $this->startChatId = request()->query('chat_with');
    }

    public function checkPendingMessages()
    {
        $messages = PendingMessage::where('receiver_id', Auth::id())
            ->with('sender:id,nickname,public_key')
            ->oldest()
            ->take(50) // 每次最多拉50条，防止卡死
            ->get();

        if ($messages->isEmpty()) return [];

        $payload = $messages->map(function ($msg) {
            return [
                'senderId' => $msg->sender_id,
                'senderInfo' => [
                    'id' => $msg->sender->id,
                    'nickname' => $msg->sender->nickname,
                    'public_key' => $msg->sender->public_key,
                ],
                'payload' => [
                    'id' => $msg->id, // 关键：必须把 ID 给前端
                    'content' => $msg->content,
                    'iv' => $msg->iv,
                    'timestamp' => $msg->created_at->timestamp * 1000
                ]
            ];
        })->toArray();

        // ⚠️ 注意：这里不再 delete 了！等待前端 ACK。

        return $payload;
    }

    public function uploadEncryptedFile()
    {
        // 验证（允许大一点，因为包含了加密开销）
        $this->validate([
            'tempUpload' => 'required|file|max:10240', // 10MB
        ]);

        // 存到 public 盘或者 s3，文件名随机
        $path = $this->tempUpload->store('encrypted-files', 'public');

        return asset('storage/' . $path);
    }

    public function markAsDelivered($messageIds)
    {
        if (empty($messageIds)) return;

        // 只能删除发给“我”的消息，防止删别人的
        PendingMessage::whereIn('id', $messageIds)
            ->where('receiver_id', Auth::id())
            ->delete();
    }

    // 发送消息
    public function keepAlive()
    {
        // 什么都不用做，中间件会自动更新在线时间
    }

    public function sendMessage($toUserId, $encryptedContent, $iv)
    {
        // A. 广播给在线用户
        $msgId = null;
        if ($toUserId !== Auth::id()) {
            $msg = PendingMessage::create([
                'sender_id' => Auth::id(),
                'receiver_id' => $toUserId,
                'content' => $encryptedContent,
                'iv' => $iv,
            ]);
            $msgId = $msg->id;

            // 判断在线状态，决定是否推系统通知
            $receiver = User::find($toUserId);
            // 如果不在线，或者你希望始终推送，就在这里推
            if ($receiver && !$receiver->isOnline()) {
                $receiver->notify(new NewEncryptedMessage(Auth::user()->nickname));
            }
        }

        // B. 广播 (带上 ID)
        broadcast(new PrivateMessageSent(
            Auth::id(),
            $toUserId,
            $encryptedContent,
            $iv,
            $msgId // 传进去
        ))->toOthers();
    }

    // --- 供前端 JS 调用：获取用户信息 ---
    // 当收到消息(只知道sender_id) 或 URL带参数时调用
    public function getUserInfo($userId)
    {
        $user = User::select('id', 'username', 'nickname', 'public_key')
            ->find($userId);

        if (!$user) return null;

        return [
            'id' => $user->id,
            'username' => $user->username,
            'nickname' => $user->nickname ?? $user->username, // 优先显示昵称
            'public_key' => $user->public_key,
        ];
    }


    public function render()
    {
        return view('livewire.home');
    }
}
