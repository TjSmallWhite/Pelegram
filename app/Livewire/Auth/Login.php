<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\Attributes\Layout;

#[Layout('components.layouts.app')]
class Login extends Component
{
    // 表单字段
    public $username;
    public $captcha;

    // E2EE 数据交互
    public $auth_hash;

    // 验证码图片地址 (用于刷新)
    public $captchaSrc;

    protected $rules = [
        'username' => 'required',
        'captcha' => 'required|captcha', // 使用 mews/captcha 的验证规则
    ];

    protected $messages = [
        'captcha.captcha' => '人机验证失败，请重试。',
    ];

    public function mount()
    {
        $this->refreshCaptcha();
    }

    public function refreshCaptcha()
    {
        // 生成新的验证码 URL
        $this->captchaSrc = captcha_src('flat') . '?' . time();
    }

    // Step 1: 前端调用此方法获取用户的盐和加密私钥
    public function getUserData()
    {
        $this->validate(['username' => 'required']);

        $user = User::where('username', $this->username)->first();

        if (!$user) {
            $this->addError('username', '用户不存在');
            return null;
        }

        return [
            'salt' => $user->salt,
            'encrypted_private_key' => $user->encrypted_private_key,
            'public_key' => $user->public_key
        ];
    }

    // Step 2: 最终登录
    public function doLogin()
    {
        // 1. 先验验证码，防止 HTTP 暴力破解
        $this->validate([
            'captcha' => 'required|captcha'
        ]);

        // 2. 验证 Hash
        $user = User::where('username', $this->username)->first();

        if (!$user || $user->password !== $this->auth_hash) {
            // 注意：其实这一步理论上前端已经验证过了（因为解密私钥成功了）
            // 这里是服务器做二次兜底
            $this->addError('username', '认证失败');
            $this->refreshCaptcha(); // 失败一次就刷新验证码
            return;
        }

        // 3. 登录
        Auth::login($user, true); // true = 记住我

        return redirect()->route('dashboard');
    }

    public function render()
    {
        return view('livewire.auth.login');
    }
}
