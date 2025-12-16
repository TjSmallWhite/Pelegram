<?php

namespace App\Livewire;

use App\Models\User;
use App\Events\PrivateMessageSent; // 我们等下创建这个事件
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\Attributes\Layout;

#[Layout('components.layouts.app')]
class Home extends Component
{
    // 用于通讯录搜索
    public $search = '';

    // 获取通讯录 (排除自己)
    public function getUsersProperty()
    {
        return User::where('id', '!=', Auth::id())
            ->where('username', 'like', '%' . $this->search . '%')
            ->orderBy('username')
            ->get(['id', 'username', 'public_key']); // 只取必要字段
    }

    // 发送消息 (纯转发，不存库)
    // 前端加密后的 payload 会传到这里
    public function sendMessage($toUserId, $encryptedContent, $iv)
    {
        // 1. 权限检查 (比如是否被拉黑，这里暂跳过)

        // 2. 触发广播
        // 这条消息会瞬间通过 WebSocket 发给目标用户，数据库不留痕迹
        broadcast(new PrivateMessageSent(
            Auth::id(),      // 发送者 ID
            $toUserId,       // 接收者 ID
            $encryptedContent, // 加密后的密文
            $iv              // 向量
        ))->toOthers();
    }

    public function render()
    {
        return view('livewire.home');
    }
}
