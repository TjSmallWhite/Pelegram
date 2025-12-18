<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\Attributes\Layout;

#[Layout('components.layouts.guest')]
class Register extends Component
{
    public $username;
    public $invite_code;
    public $captcha; // 验证码字段
    public $captchaSrc; // 验证码图片路径

    // E2EE 字段
    public $auth_hash;
    public $public_key;
    public $encrypted_private_key;
    public $salt;

    protected $rules = [
        'username' => 'required|min:3|unique:users,username',
        'invite_code' => 'required',
        'captcha' => 'required|captcha', // 验证码规则
    ];

    // 自定义错误信息
    protected $messages = [
        'captcha.captcha' => 'Invalid captcha code.',
        'invite_code.required' => 'Please enter an invite code.',
        'username.unique' => 'The username has already been taken.',
    ];

    public function mount()
    {
        $this->refreshCaptcha();
    }

    public function refreshCaptcha()
    {
        // 生成不缓存的 URL
        $this->captchaSrc = captcha_src('flat') . '?' . time();
    }

    public function doRegister()
    {
        // 1. 基础验证
        // 注意：默认的 validation 错误信息 (如 required) Laravel 会自动处理多语言
        $this->validate();

        // 2. 验证邀请码
        $invitesPath = 'invites.json';

        if (!Storage::disk('local')->exists($invitesPath)) {
            // '系统未初始化邀请码文件。' -> 'app.system_not_init'
            $this->addError('invite_code', __('app.system_not_init'));
            $this->refreshCaptcha();
            return;
        }

        $invites = json_decode(Storage::disk('local')->get($invitesPath), true);
        $code = strtoupper($this->invite_code);

        if (!isset($invites[$code])) {
            // '无效的邀请码。' -> 'app.invite_code_invalid'
            $this->addError('invite_code', __('app.invite_code_invalid'));
            $this->refreshCaptcha();
            return;
        }

        if ($invites[$code]['used'] >= $invites[$code]['total']) {
            // '该邀请码已被用光。' -> 'app.invite_code_exhausted'
            $this->addError('invite_code', __('app.invite_code_exhausted'));
            $this->refreshCaptcha();
            return;
        }

        // 3. 创建用户
        $user = User::create([
            'username' => $this->username,
            'password' => $this->auth_hash,
            'public_key' => $this->public_key,
            'encrypted_private_key' => $this->encrypted_private_key,
            'salt' => $this->salt,
        ]);

        // 4. 消耗邀请码
        $invites[$code]['used']++;
        Storage::disk('local')->put($invitesPath, json_encode($invites, JSON_PRETTY_PRINT));

        auth()->login($user);
        return $this->redirect(route('home'), navigate: false);
    }

    public function render()
    {
        return view('livewire.auth.register');
    }
}
