<?php

namespace App\Livewire;

use App\Events\PrivateMessageSent;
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

    // --- 发送消息 (纯转发) ---
    public function sendMessage($toUserId, $encryptedContent, $iv)
    {
        broadcast(new PrivateMessageSent(
            Auth::id(),
            $toUserId,
            $encryptedContent,
            $iv
        ))->toOthers();
    }

    public function render()
    {
        return view('livewire.home');
    }
}
