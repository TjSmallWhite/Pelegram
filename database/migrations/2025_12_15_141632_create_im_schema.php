<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 2. 消息表 (盲盒)
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sender_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('receiver_id')->nullable()->constrained('users')->onDelete('cascade');
            // 如果做群聊，后续加 group_id

            $table->longText('payload'); // {nonce, ciphertext, type}

            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable(); // 用于定时任务物理删除

            $table->timestamps();
            $table->index(['receiver_id', 'is_read']);
        });

        // 3. 文件焚烧索引
        Schema::create('file_burns', function (Blueprint $table) {
            $table->id();
            $table->string('file_path');
            $table->timestamp('expires_at');
            $table->timestamps();
        });


    }

    public function down(): void
    {
        Schema::dropIfExists('file_burns');
        Schema::dropIfExists('messages');
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
    }
};
