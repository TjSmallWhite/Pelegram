<?php

use App\Livewire\Auth\Register;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/register', Register::class)->name('register');

Route::get('lang/{locale}', function ($locale) {
    if (in_array($locale, ['en', 'zh_CN'])) {
        session(['locale' => $locale]);
    }
    return redirect()->back();
});
