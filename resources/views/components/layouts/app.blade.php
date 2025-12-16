<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
      x-data="themeManager()"
      x-init="init()"
      class="h-full antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="user-logged-in" content="{{ auth()->check() ? 'true' : 'false' }}">
    <title>{{ $title ?? config('app.name', 'Gelegram') }}</title>

    {{-- FontAwesome --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    {{-- 预加载脚本：防止FOUC（无样式内容闪烁） --}}
    <script>
        // 1. 恢复暗黑模式
        const mode = localStorage.getItem('theme_mode') || 'system';
        if (mode === 'dark' || (mode === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        }
        // 2. 恢复主题色 (关键！让全站颜色保持一致)
        const color = localStorage.getItem('theme_color');
        if (color) {
            document.documentElement.style.setProperty('--theme-primary', color);
        }
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        [x-cloak] {
            display: none !important;
        }
    </style>
</head>

{{--
    关键修改：
    1. bg-gray-50 -> bg-canvas (自动适配 Telegram 灰 / 午夜蓝)
    2. text-gray-900 -> text-gray-900 (正文颜色通常保持中性，不随主题变色，除非你想让正文也变蓝)
--}}
<body class="bg-canvas text-gray-900 dark:text-gray-100 transition-colors duration-300 min-h-screen flex flex-col">

{{--
    头部导航：
    1. bg-white -> bg-card (适配卡片背景)
    2. border-indigo-xxx -> border-primary
--}}
<header
    class="sticky top-0 z-50 w-full backdrop-blur-lg bg-card/80 border-b border-gray-200 dark:border-gray-800 transition-colors duration-300">
    <div class="container mx-auto px-4 h-16 flex items-center justify-between">
        {{-- Brand / Logo --}}
        <a href="/" wire:navigate class="text-xl font-black tracking-tighter text-primary transition-colors">
            Gelegram <span class="text-xs opacity-50 font-normal  dark:text-gray-400">Alpha</span>
        </a>

        <div class="flex items-center gap-4">
            {{-- 语言切换 --}}
            <div class="relative group" x-data="{ open: false }">
                {{-- hover:text-primary --}}
                <button @click="open = !open" @click.outside="open = false"
                        class="text-sm font-medium text-gray-600 dark:text-gray-300 hover:text-primary flex items-center gap-1 transition-colors">
                    <i class="fa-solid fa-language text-lg"></i>
                    <span class="uppercase">{{ app()->getLocale() }}</span>
                </button>

                {{-- bg-card --}}
                <div x-show="open" x-cloak
                     class="absolute right-0 mt-2 w-32 bg-card rounded-lg shadow-xl border border-gray-100 dark:border-gray-700 py-1 overflow-hidden">
                    <a href="/lang/en" class="block px-4 py-2 text-sm hover:bg-canvas">English</a>
                    <a href="/lang/zh_CN" class="block px-4 py-2 text-sm hover:bg-canvas">中文</a>
                </div>
            </div>

            {{-- 模式切换 (黑/白/系统) --}}
            <div class="relative" x-data="{ open: false }">
                <button @click="open = !open" @click.outside="open = false"
                        class="p-2 rounded-full hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors text-gray-600 dark:text-gray-300">
                    <template x-if="mode === 'light'"><i class="fa-solid fa-sun"></i></template>
                    <template x-if="mode === 'dark'"><i class="fa-solid fa-moon"></i></template>
                    <template x-if="mode === 'system'"><i class="fa-solid fa-desktop"></i></template>
                </button>

                {{-- bg-card --}}
                <div x-show="open" x-transition x-cloak
                     class="absolute right-0 mt-2 w-36 bg-card rounded-lg shadow-xl border border-gray-100 dark:border-gray-700 py-1 overflow-hidden z-50">
                    {{-- 选中状态用 text-primary --}}
                    <button @click="setMode('light')"
                            class="w-full text-left px-4 py-2 text-sm flex items-center gap-3 hover:bg-canvas"
                            :class="{'text-primary font-bold': mode === 'light'}">
                        <i class="fa-solid fa-sun w-4"></i> Light
                    </button>
                    <button @click="setMode('dark')"
                            class="w-full text-left px-4 py-2 text-sm flex items-center gap-3 hover:bg-canvas"
                            :class="{'text-primary font-bold': mode === 'dark'}">
                        <i class="fa-solid fa-moon w-4"></i> Dark
                    </button>
                    <button @click="setMode('system')"
                            class="w-full text-left px-4 py-2 text-sm flex items-center gap-3 hover:bg-canvas"
                            :class="{'text-primary font-bold': mode === 'system'}">
                        <i class="fa-solid fa-desktop w-4"></i> System
                    </button>
                </div>
            </div>
        </div>
    </div>
</header>

{{-- 主体内容 --}}
<main
    class="flex-grow flex flex-col justify-center items-center p-4 animate-in fade-in duration-300 slide-in-from-bottom-4">
    {{ $slot }}
</main>
@auth
    <livewire:auth.unlock-vault />
@endauth
{{-- 全局主题管理器 --}}
<script>
    function themeManager() {
        return {
            mode: localStorage.getItem('theme_mode') || 'system',

            init() {
                // 初始化时应用模式
                this.applyMode();

                // 监听系统颜色变化
                window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', e => {
                    if (this.mode === 'system') this.applyMode();
                });

                // 监听兄弟组件（如注册页）发出的颜色变更事件 (可选，进阶功能)
                window.addEventListener('storage', (e) => {
                    if (e.key === 'theme_color') {
                        document.documentElement.style.setProperty('--theme-primary', e.newValue);
                    }
                });
            },

            setMode(val) {
                this.mode = val;
                localStorage.setItem('theme_mode', val);
                this.applyMode();
            },

            applyMode() {
                let isDark = false;
                if (this.mode === 'dark') isDark = true;
                else if (this.mode === 'light') isDark = false;
                else isDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                if (isDark) {
                    document.documentElement.classList.add('dark');
                } else {
                    document.documentElement.classList.remove('dark');
                }
            }
        }
    }
</script>
</body>
</html>
