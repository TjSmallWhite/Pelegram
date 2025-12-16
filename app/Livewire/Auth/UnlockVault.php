<?php

namespace App\Livewire\Auth;

use Livewire\Component;
use Illuminate\Support\Facades\Auth;

class UnlockVault extends Component
{
    // 获取当前用户的加密数据，供前端解密
    public function getEncryptedData()
    {
        if (!Auth::check()) return null;

        $user = Auth::user();
        return [
            'salt' => $user->salt,
            'encrypted_private_key' => $user->encrypted_private_key,
            'public_key' => $user->public_key,
        ];
    }

    public function render()
    {
        return view('livewire.auth.unlock-vault');
    }
}
