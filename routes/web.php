<?php

use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Home;
use Illuminate\Support\Facades\Route;
use App\Livewire\Settings;
use Illuminate\Http\Request;

Route::middleware('auth')->group(function () {
    Route::get('/', Home::class)->name('home');         // 聊天列表
    Route::get('/contacts', \App\Livewire\Contacts::class)->name('contacts'); // 联系人 (暂时复用 Home，可以在 Home 里根据 Route 判断显示哪个 Tab)
    Route::get('/settings', Settings::class)->name('settings'); // 设置
});
Route::get('/register', Register::class)->middleware('guest')->name('register');
Route::get('/login', Login::class)->middleware('guest')->name('login');

Route::get('lang/{locale}', function ($locale) {
    if (in_array($locale, ['en', 'zh_CN'])) {
        session(['locale' => $locale]);
    }
    return redirect()->back();
});


Route::post('/push/subscribe', function (Request $request) {
    $request->user()->updatePushSubscription(
        $request->endpoint,
        $request->keys['p256dh'],
        $request->keys['auth']
    );
    return response()->json(['success' => true]);
})->middleware('auth');
