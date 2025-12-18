<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash; // <--- 必须引入这个
use Livewire\Component;
use Livewire\Attributes\Layout;

#[Layout('components.layouts.guest')]
class Login extends Component
{
    public $username;
    public $captcha;

    // 接收前端计算的 SHA-256 Hash
    public $auth_hash;

    public $captchaSrc;

    protected $rules = [
        'username' => 'required',
        'captcha' => 'required|captcha',
    ];

    // 自定义验证码错误消息
    protected $messages = [
        'captcha.captcha' => '验证码错误或已过期',
    ];

    public function mount()
    {
        $this->refreshCaptcha();
    }

    public function refreshCaptcha()
    {
        // 加上 time() 防止浏览器缓存图片
        $this->captchaSrc = captcha_src('flat') . '?' . time();
        // 清空输入框，防止用户误提交旧码
        $this->captcha = '';
    }

    public function getUserData()
    {
        $this->validate(['username' => 'required']);

        $user = User::where('username', $this->username)->first();

        if (!$user) {
            $this->addError('username', __('app.user_not_found') ?? '用户不存在');
            return null;
        }

        return [
            'salt' => $user->salt,
            'encrypted_private_key' => $user->encrypted_private_key,
            'public_key' => $user->public_key
        ];
    }

    public function doLogin()
    {
        // 1. 先验证验证码
        $this->validate(['captcha' => 'required|captcha']);

        $user = User::where('username', $this->username)->first();

        // 2. 核心修正：使用 Hash::check 进行比对
        // 原理：客户端发来 SHA-256，服务器数据库存的是 Bcrypt(SHA-256)
        // 所以必须用 Hash::check(明文, 密文) 来判断
        if (!$user || !Hash::check($this->auth_hash, $user->password)) {
            $this->addError('username', __('app.auth_failed') ?? '认证失败');
            $this->refreshCaptcha(); // 失败后必须刷新验证码
            return;
        }

        // 3. 登录成功
        Auth::login($user, true);

        return $this->redirect(route('home'), navigate: false);
    }

    public function render()
    {
        return view('livewire.auth.login');
    }
}
