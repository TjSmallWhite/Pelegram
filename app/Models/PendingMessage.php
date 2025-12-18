<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PendingMessage extends Model
{
    //
    public function sender(): BelongsTo
    {
        // 第二个参数是外键名，由于你的迁移里是 sender_id，Laravel 默认能自动对应
        return $this->belongsTo(User::class, 'sender_id');
    }

    /**
     * 定义接收者关系
     */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }

    public $timestamps = false;

    protected $fillable = [
        'sender_id',
        'receiver_id',
        'content',
        'iv',
        'create_at'
    ];

    public $casts = [
        'created_at' => 'datetime'
    ];


}
