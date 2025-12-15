<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
      x-data="themeManager()"
      x-init="init()"
      class="h-full antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? config('app.name', 'Gelegram') }}</title>

    {{-- FontAwesome --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    {{-- 预加载主题脚本，防止闪烁 --}}
    <script>
        const theme = localStorage.getItem('theme') || 'system';
        if (theme === 'dark' || (theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        }
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        [x-cloak] { display: none !important; }
    </style>
</head>

<body class="bg-gray-50 dark:bg-gray-900 text-gray-900 dark:text-gray-100 transition-colors duration-300 min-h-screen flex flex-col">

{{-- 全局顶部导航栏 --}}
<header class="sticky top-0 z-50 w-full backdrop-blur-lg bg-white/70 dark:bg-gray-900/70 border-b border-gray-200 dark:border-gray-800">
    <div class="container mx-auto px-4 h-16 flex items-center justify-between">
        {{-- Brand / Logo --}}
        <a href="/" class="text-xl font-black tracking-tighter text-indigo-600 dark:text-indigo-400">
            Gelegram <span class="text-xs opacity-50 font-normal text-gray-500 dark:text-gray-400">Alpha</span>
        </a>

        <div class="flex items-center gap-4">
            {{-- 语言切换 (示例路由，需后端配合) --}}
            <div class="relative group" x-data="{ open: false }">
                <button @click="open = !open" @click.outside="open = false" class="text-sm font-medium text-gray-600 dark:text-gray-300 hover:text-indigo-600 dark:hover:text-indigo-400 flex items-center gap-1 transition-colors">
                    <i class="fa-solid fa-language text-lg"></i>
                    <span class="uppercase">{{ app()->getLocale() }}</span>
                </button>

                {{-- 语言下拉菜单 --}}
                <div x-show="open" x-cloak class="absolute right-0 mt-2 w-32 bg-white dark:bg-gray-800 rounded-lg shadow-xl border border-gray-100 dark:border-gray-700 py-1 overflow-hidden">
                    <a href="/lang/en" class="block px-4 py-2 text-sm hover:bg-gray-50 dark:hover:bg-gray-700">English</a>
                    <a href="/lang/zh_CN" class="block px-4 py-2 text-sm hover:bg-gray-50 dark:hover:bg-gray-700">中文</a>
                </div>
            </div>

            {{-- 主题切换 (三状态) --}}
            <div class="relative" x-data="{ open: false }">
                <button @click="open = !open" @click.outside="open = false" class="p-2 rounded-full hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors text-gray-600 dark:text-gray-300">
                    {{-- 根据当前模式显示不同图标 --}}
                    <template x-if="theme === 'light'"><i class="fa-solid fa-sun"></i></template>
                    <template x-if="theme === 'dark'"><i class="fa-solid fa-moon"></i></template>
                    <template x-if="theme === 'system'"><i class="fa-solid fa-desktop"></i></template>
                </button>

                {{-- 主题下拉菜单 --}}
                <div x-show="open" x-transition x-cloak class="absolute right-0 mt-2 w-36 bg-white dark:bg-gray-800 rounded-lg shadow-xl border border-gray-100 dark:border-gray-700 py-1 overflow-hidden z-50">
                    <button @click="setTheme('light')" class="w-full text-left px-4 py-2 text-sm flex items-center gap-3 hover:bg-gray-50 dark:hover:bg-gray-700" :class="{'text-indigo-600 dark:text-indigo-400': theme === 'light'}">
                        <i class="fa-solid fa-sun w-4"></i> Light
                    </button>
                    <button @click="setTheme('dark')" class="w-full text-left px-4 py-2 text-sm flex items-center gap-3 hover:bg-gray-50 dark:hover:bg-gray-700" :class="{'text-indigo-600 dark:text-indigo-400': theme === 'dark'}">
                        <i class="fa-solid fa-moon w-4"></i> Dark
                    </button>
                    <button @click="setTheme('system')" class="w-full text-left px-4 py-2 text-sm flex items-center gap-3 hover:bg-gray-50 dark:hover:bg-gray-700" :class="{'text-indigo-600 dark:text-indigo-400': theme === 'system'}">
                        <i class="fa-solid fa-desktop w-4"></i> System
                    </button>
                </div>
            </div>
        </div>
    </div>
</header>

{{-- 主体内容 --}}
<main class="flex-grow flex flex-col justify-center items-center p-4 animate-in fade-in duration-300 slide-in-from-bottom-4">
    {{ $slot }}
</main>

{{-- Alpine.js Logic --}}
<script>
    function themeManager() {
        return {
            theme: localStorage.getItem('theme') || 'system',

            init() {
                this.applyTheme();
                // 监听系统颜色变化
                window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', e => {
                    if (this.theme === 'system') this.applyTheme();
                });
            },

            setTheme(val) {
                this.theme = val;
                localStorage.setItem('theme', val);
                this.applyTheme();
            },

            applyTheme() {
                let isDark = false;
                if (this.theme === 'dark') isDark = true;
                else if (this.theme === 'light') isDark = false;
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
