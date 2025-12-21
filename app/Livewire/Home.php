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

    // 🗑️ 已删除 public $tempUpload; (不需要了)

    // ✅ 只保留这一个
    public $tempEncryptedFile;

    public $startChatId = null;

    public function mount()
    {
        $this->startChatId = request()->query('chat_with');
    }

    // ... checkPendingMessages 方法保持不变 ...
    public function checkPendingMessages()
    {
        $messages = PendingMessage::where('receiver_id', Auth::id())
            ->with('sender:id,nickname,public_key')
            ->oldest()
            ->take(50)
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
                    'id' => $msg->id,
                    'content' => $msg->content,
                    'iv' => $msg->iv,
                    'timestamp' => $msg->created_at->timestamp * 1000
                ]
            ];
        })->toArray();
        return $payload;
    }

    // 🗑️ 已删除 uploadEncryptedFile() 方法 (不需要了)

    // ✅ 核心上传保存方法
    public function saveEncryptedFile()
    {
        // 1. 判空检查
        if (!$this->tempEncryptedFile) {
            \Log::error("saveEncryptedFile: tempEncryptedFile is null");
            throw new \Exception("文件上传未完成(变量为空)，请重试");
        }

        // 2. 尝试获取路径，如果文件丢失，getRealPath() 可能会返回 false
        $realPath = $this->tempEncryptedFile->getRealPath();
        if (!$realPath || !file_exists($realPath)) {
            \Log::error("saveEncryptedFile: 临时文件不存在 -> " . ($realPath ?: 'null'));
            throw new \Exception("服务器临时文件丢失，可能因文件过大或权限不足");
        }

        // 3. 验证
        $this->validate([
            'tempEncryptedFile' => 'required|file|max:51200', // 调整到 50MB
        ]);

        // 4. 保存
        $path = $this->tempEncryptedFile->store('encrypted-files', 'public');

        // 5. 清理变量 (防止下次请求复用)
        $this->tempEncryptedFile = null;

        return asset('storage/' . $path);
    }

    // ... markAsDelivered, keepAlive, sendMessage, getUserInfo, render 保持不变 ...
    public function markAsDelivered($messageIds)
    {
        if (empty($messageIds)) return;
        PendingMessage::whereIn('id', $messageIds)
            ->where('receiver_id', Auth::id())
            ->delete();
    }

    public function keepAlive() {}

    public function sendMessage($toUserId, $encryptedContent, $iv)
    {
        $msgId = null;
        if ($toUserId !== Auth::id()) {
            $msg = PendingMessage::create([
                'sender_id' => Auth::id(),
                'receiver_id' => $toUserId,
                'content' => $encryptedContent,
                'iv' => $iv,
            ]);
            $msgId = $msg->id;
            $receiver = User::find($toUserId);
            if ($receiver && !$receiver->isOnline()) {
                $receiver->notify(new NewEncryptedMessage(Auth::user()->nickname));
            }
        }
        broadcast(new PrivateMessageSent(Auth::id(), $toUserId, $encryptedContent, $iv, $msgId))->toOthers();
    }

    public function getUserInfo($userId)
    {
        $user = User::select('id', 'username', 'nickname', 'public_key')->find($userId);
        if (!$user) return null;
        return [
            'id' => $user->id,
            'nickname' => $user->nickname,
            'public_key' => $user->public_key,
        ];
    }

    public function render()
    {
        return view('livewire.home');
    }
}
