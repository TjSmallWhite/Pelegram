<?php

namespace App\Livewire;

use App\Events\PrivateMessageSent;
use App\Models\PendingMessage;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Home extends Component
{
    // 允许通过 URL 参数 ?chat_with=123 直接发起聊天
    public $startChatId = null;

    public function mount()
    {
        $this->startChatId = request()->query('chat_with');
    }

    public function checkPendingMessages()
    {
        // 获取发给我的所有暂存消息
        $messages = PendingMessage::where('receiver_id', Auth::id())
            ->with('sender:id,username,nickname,public_key') // 预加载发送者信息
            ->oldest()
            ->get();

        if ($messages->isEmpty()) return [];

        // 格式化返回给前端
        $payload = $messages->map(function ($msg) {
            return [
                'id' => $msg->id,
                'senderId' => $msg->sender_id,
                'senderInfo' => [ // 透传发送者信息，前端就不用再查 getUserInfo 了
                    'id' => $msg->sender->id,
                    'nickname' => $msg->sender->nickname ?? $msg->sender->username,
                    'public_key' => $msg->sender->public_key,
                ],
                'payload' => [
                    'content' => $msg->content,
                    'iv' => $msg->iv,
                    'timestamp' => $msg->created_at->timestamp * 1000
                ]
            ];
        })->toArray();

        // 🔥 阅后即焚：拉取后立刻从数据库物理删除
        PendingMessage::whereIn('id', $messages->pluck('id'))->delete();

        return $payload;
    }

    // 发送消息
    public function sendMessage($toUserId, $encryptedContent, $iv)
    {
        // A. 广播给在线用户
        broadcast(new PrivateMessageSent(
            Auth::id(),
            $toUserId,
            $encryptedContent,
            $iv
        ))->toOthers();

        // B. 存入离线暂存箱 (新增逻辑)
        // 只有当接收者不是自己时才存 (虽然前端逻辑应该已经避免了)
        if ($toUserId !== Auth::id()) {
            PendingMessage::create([
                'sender_id' => Auth::id(),
                'receiver_id' => $toUserId,
                'content' => $encryptedContent,
                'iv' => $iv,
            ]);
        }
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
