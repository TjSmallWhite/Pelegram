<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;

#[Layout('components.layouts.app')]
class Settings extends Component
{
    // 退出登录
    public function logout()
    {
        auth()->logout();
        return redirect()->route('login');
    }

    // 切换语言 (需要刷新页面生效)
    public function setLocale($locale)
    {
        if (in_array($locale, ['en', 'zh_CN'])) {
            Session::put('locale', $locale);
            App::setLocale($locale);
            // 强制刷新以更新界面文字
            return $this->redirect(route('settings'), navigate: false);
        }
    }

    public function render()
    {
        return view('livewire.settings');
    }
}
