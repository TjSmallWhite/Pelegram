<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
      x-data="appTheme()"
      x-init="init()"
      class="h-full antialiased overflow-hidden"> {{-- overflow-hidden 防止双滚动条 --}}
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    {{-- 用于判断 Session 状态 --}}
    <meta name="user-logged-in" content="{{ auth()->check() ? 'true' : 'false' }}">

    <title>{{ $title ?? 'Pelegram' }}</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    {{-- 样式防闪烁脚本 --}}
    <script>
        const mode = localStorage.getItem('theme_mode') || 'system';
        if (mode === 'dark' || (mode === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        }
        const color = localStorage.getItem('theme_color');
        if (color) document.documentElement.style.setProperty('--theme-primary', color);
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-canvas text-primary-900 dark:text-primary-50 h-full flex flex-col transition-colors duration-300">

{{-- PC 端 Header (手机端隐藏) --}}
<header class="hidden md:flex h-16 bg-card border-b border-card-border items-center justify-between px-6 shrink-0 z-30">
    <div class="flex items-center gap-8">
        <a href="/" wire:navigate class="text-xl font-black tracking-tighter text-accent-600">
            Pelegram
        </a>

        {{-- PC 导航菜单 --}}
        <nav class="flex gap-1">
            <x-nav-link route="home" icon="fa-comment" label="{{ __('app.chats') }}" />
            <x-nav-link route="contacts" icon="fa-address-book" label="{{ __('app.contacts') }}" />
            <x-nav-link route="settings" icon="fa-gear" label="{{ __('app.settings') }}" />
        </nav>
    </div>

    {{-- PC 右侧用户区 --}}
    <div class="flex items-center gap-4">
        <div class="text-sm font-bold text-primary-700 dark:text-primary-300">
            {{ auth()->user()->username }}
        </div>
        <div class="w-8 h-8 rounded-full bg-accent-500 text-white flex items-center justify-center font-bold">
            {{ strtoupper(substr(auth()->user()->username, 0, 2)) }}
        </div>
    </div>
</header>

{{-- 主内容区域 (自适应高度) --}}
<main class="flex-1 overflow-hidden relative w-full max-w-7xl mx-auto md:px-4 md:py-4">
    {{ $slot }}
</main>

{{-- 手机端 Footer (PC 端隐藏) --}}
<footer class="md:hidden h-16 bg-card border-t border-card-border flex justify-around items-center shrink-0 z-50 pb-safe">
    <x-mobile-nav-link route="home" icon="fa-comment" label="{{ __('app.chats') }}" />
    <x-mobile-nav-link route="contacts" icon="fa-address-book" label="{{ __('app.contacts') }}" />
    <x-mobile-nav-link route="settings" icon="fa-gear" label="{{ __('app.settings') }}" />
</footer>

{{-- 全局组件 --}}
@auth
    <livewire:auth.unlock-vault />
@endauth

<script>
    function appTheme() {
        return {
            mode: localStorage.getItem('theme_mode') || 'system',
            init() {
                // 监听系统变化
                window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
                    if (this.mode === 'system') this.apply();
                });
            },
            // 供 Settings 页面调用
            updateTheme(newMode) {
                this.mode = newMode;
                localStorage.setItem('theme_mode', newMode);
                this.apply();
            },
            apply() {
                let isDark = this.mode === 'dark' || (this.mode === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
                document.documentElement.classList.toggle('dark', isDark);
            }
        }
    }
</script>
</body>
</html>
