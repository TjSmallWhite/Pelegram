<?php

use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Home;
use Illuminate\Support\Facades\Route;

Route::get('/', Home::class)->middleware('auth')
    ->name('home');

Route::get('/register', Register::class)->middleware('guest')->name('register');
Route::get('/login', Login::class)->middleware('guest')->name('login');

Route::get('lang/{locale}', function ($locale) {
    if (in_array($locale, ['en', 'zh_CN'])) {
        session(['locale' => $locale]);
    }
    return redirect()->back();
});
