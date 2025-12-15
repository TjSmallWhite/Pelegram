<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();

            // 登录信息
            $table->string('username')->unique(); // 登录名 (替代 email)
            $table->string('password');           // 登录验证 Hash (服务器看不懂原密码)

            // E2EE 核心字段 (用于端到端加密)
            $table->text('public_key');            // 公钥：别人发消息给你时用
            $table->text('encrypted_private_key'); // 私钥包裹：只有你能解开
            $table->string('salt');                // 盐：用于前端生成解密密钥

            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
