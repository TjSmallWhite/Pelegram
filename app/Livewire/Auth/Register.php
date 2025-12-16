<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\Attributes\Layout;

#[Layout('components.layouts.app')]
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
        'captcha.captcha' => '验证码错误，请重试。',
        'invite_code.required' => '请输入邀请码。',
        'username.unique' => '该用户名已被占用。',
    ];

    public function mount() {
        $this->refreshCaptcha();
    }

    public function refreshCaptcha() {
        // 生成不缓存的 URL
        $this->captchaSrc = captcha_src('flat') . '?' . time();
    }

    public function doRegister()
    {
        // 1. 基础验证 (含验证码)
        $this->validate();

        // 2. 验证邀请码 (指定 disk('local') 确保路径正确)
        $invitesPath = 'invites.json';

        // 你的截图显示文件在 storage/app 下，所以必须用 disk('local')
        if (!Storage::disk('local')->exists($invitesPath)) {
            $this->addError('invite_code', '系统未初始化邀请码文件。');
            return;
        }

        $invites = json_decode(Storage::disk('local')->get($invitesPath), true);
        $code = strtoupper($this->invite_code);

        if (!isset($invites[$code])) {
            $this->addError('invite_code', '无效的邀请码。');
            return;
        }

        if ($invites[$code]['used'] >= $invites[$code]['total']) {
            $this->addError('invite_code', '该邀请码已被用光。');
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
        return redirect()->route('dashboard'); // 或者 '/'
    }

    public function render()
    {
        return view('livewire.auth.register');
    }
}
