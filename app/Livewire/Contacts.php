<?php

namespace App\Livewire;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\Attributes\Layout;

#[Layout('components.layouts.app')]
class Contacts extends Component
{
    public $search = '';

    // 使用 Computed Property 获取用户列表，自带缓存优化
    public function getUsersProperty()
    {
        return User::where('id', '!=', Auth::id())
            ->where(function ($query) {
                $query->where('username', 'like', '%' . $this->search . '%');

            })
            // 优先按昵称排序，没有昵称按用户名
            ->orderByRaw('nickname ASC')
            ->get();
    }

    public function render()
    {
        return view('livewire.contacts');
    }
}
