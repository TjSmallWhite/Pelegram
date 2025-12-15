<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\Attributes\Layout;

class Register extends Component
{
    // 前端绑定的普通字段
    public $username;
    public $invite_code;

    // E2EE 加密字段 (由前端 JS 生成)
    public $auth_hash;
    public $public_key;
    public $encrypted_private_key;
    public $salt;

    protected $rules = [
        'username' => 'required|min:3|unique:users,username',
        'invite_code' => 'required',
    ];

    public function doRegister()
    {
        $this->validate();

        // 1. 验证邀请码 (文件版)
        $invitesPath = 'invites.json';
        if (!Storage::exists($invitesPath)) {
            $this->addError('invite_code', '系统未初始化。');
            return;
        }

        $invites = json_decode(Storage::get($invitesPath), true);
        $code = strtoupper($this->invite_code);

        if (!isset($invites[$code]) || $invites[$code]['used'] >= $invites[$code]['total']) {
            $this->addError('invite_code', '无效或已耗尽的邀请码。');
            return;
        }

        // 2. 创建用户 (密码只存 Hash，私钥存密文)
        $user = User::create([
            'username' => $this->username,
            'password' => $this->auth_hash,
            'public_key' => $this->public_key,
            'encrypted_private_key' => $this->encrypted_private_key,
            'salt' => $this->salt,
        ]);

        // 3. 消耗邀请码
        $invites[$code]['used']++;
        Storage::put($invitesPath, json_encode($invites, JSON_PRETTY_PRINT));

        auth()->login($user);
        return redirect()->route('dashboard');
    }

    public function render()
    {
        return view('livewire.auth.register');
    }
}
