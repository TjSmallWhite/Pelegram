<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushMessage;
use NotificationChannels\WebPush\WebPushChannel;

class NewEncryptedMessage extends Notification
{
    use Queueable;

    protected $senderName;

    public function __construct($senderName)
    {
        $this->senderName = $senderName;
    }

    public function via($notifiable)
    {
        return [WebPushChannel::class]; // 指定发送渠道
    }

    public function toWebPush($notifiable, $notification)
    {
        return (new WebPushMessage)
            ->title('Pelegram 新消息')
//            ->icon('/favicon.ico')
            ->body("来自 {$this->senderName} 的一条加密消息") // 只能发通用提示
            ->action('查看', 'view_app')
            ->data(['url' => route('home')]); // 点击跳转链接
    }
}
