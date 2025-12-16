<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
      x-data="themeManager()"
      x-init="init()"
      class="h-full antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>{{ $title ?? 'Pelegram' }}</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    {{-- 预加载主题配置 --}}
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
<body class="bg-canvas text-primary-900 dark:text-primary-50 min-h-screen flex flex-col justify-center items-center transition-colors duration-300">

{{-- 游客顶部工具栏 --}}
<div class="absolute top-0 w-full p-6 flex justify-between items-center max-w-6xl">
    <a href="/" wire:navigate class="text-2xl font-black tracking-tighter text-primary-600 dark:text-primary-400">
        Pelegram
    </a>

    {{-- 简单的语言和主题切换 --}}
    <div class="flex gap-4">
        <button @click="toggleDark()" class="text-primary-500 hover:text-primary-900 dark:hover:text-white">
            <i class="fa-solid" :class="mode === 'dark' ? 'fa-sun' : 'fa-moon'"></i>
        </button>
    </div>
</div>

{{-- 主内容 --}}
<div class="w-full max-w-md px-4 animate-in fade-in zoom-in-95 duration-300">
    {{ $slot }}
</div>

{{-- 复用之前的 themeManager 逻辑 --}}
<script>
    function themeManager() {
        return {
            mode: localStorage.getItem('theme_mode') || 'system',
            init() { /* ...同之前... */ },
            toggleDark() {
                this.mode = this.mode === 'dark' ? 'light' : 'dark';
                localStorage.setItem('theme_mode', this.mode);
                if (this.mode === 'dark') document.documentElement.classList.add('dark');
                else document.documentElement.classList.remove('dark');
            }
        }
    }
</script>
</body>
</html>
