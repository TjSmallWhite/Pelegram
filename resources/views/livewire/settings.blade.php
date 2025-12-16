<div class="h-full overflow-y-auto p-4 md:p-8" x-data>

    <h1 class="text-2xl font-bold mb-6 px-2">{{ __('app.settings') }}</h1>

    <div class="space-y-6 max-w-2xl mx-auto">

        {{-- 个人信息卡片 --}}
        <div class="bg-card p-6 rounded-card shadow-sm border border-card-border flex items-center gap-4">
            <div class="w-16 h-16 rounded-full bg-accent-500 text-white flex items-center justify-center text-2xl font-bold">
                {{ strtoupper(substr(auth()->user()->username, 0, 2)) }}
            </div>
            <div>
                <h2 class="text-xl font-bold">{{ auth()->user()->username }}</h2>
                <p class="text-primary-500 text-sm">ID: {{ auth()->user()->id }}</p>
                <div class="mt-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-success-50 text-success-600 border border-success-500/20">
                    已连接 E2EE
                </div>
            </div>
        </div>

        {{-- 外观设置 --}}
        <section>
            <h3 class="text-sm font-bold text-primary-500 uppercase tracking-wider mb-3 px-2">外观</h3>
            <div class="bg-card rounded-card shadow-sm border border-card-border overflow-hidden">
                <div class="p-4 flex items-center justify-between border-b border-card-border last:border-0">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full bg-primary-100 dark:bg-primary-800 flex items-center justify-center text-primary-600">
                            <i class="fa-solid fa-moon"></i>
                        </div>
                        <span class="font-medium">夜间模式</span>
                    </div>

                    {{-- 使用 Alpine 调用 Layout 中的 appTheme --}}
                    <div class="flex bg-canvas p-1 rounded-lg">
                        <button @click="$dispatch('theme-change', 'light'); window.appTheme().updateTheme('light')"
                                :class="localStorage.getItem('theme_mode') === 'light' ? 'bg-white shadow text-primary-900' : 'text-primary-500'"
                                class="px-3 py-1 rounded text-sm transition-all">浅色</button>
                        <button @click="$dispatch('theme-change', 'dark'); window.appTheme().updateTheme('dark')"
                                :class="localStorage.getItem('theme_mode') === 'dark' ? 'bg-primary-700 shadow text-white' : 'text-primary-500'"
                                class="px-3 py-1 rounded text-sm transition-all">深色</button>
                        <button @click="$dispatch('theme-change', 'system'); window.appTheme().updateTheme('system')"
                                :class="localStorage.getItem('theme_mode') === 'system' ? 'bg-primary-700 shadow text-white' : 'text-primary-500'"
                                class="px-3 py-1 rounded text-sm transition-all">自动</button>
                    </div>
                </div>
            </div>
        </section>

        {{-- 语言设置 --}}
        <section>
            <h3 class="text-sm font-bold text-primary-500 uppercase tracking-wider mb-3 px-2">语言</h3>
            <div class="bg-card rounded-card shadow-sm border border-card-border overflow-hidden">
                <button wire:click="setLocale('zh_CN')" class="w-full text-left p-4 flex items-center justify-between hover:bg-canvas transition-colors border-b border-card-border">
                    <span>简体中文</span>
                    @if(app()->getLocale() == 'zh_CN') <i class="fa-solid fa-check text-accent-600"></i> @endif
                </button>
                <button wire:click="setLocale('en')" class="w-full text-left p-4 flex items-center justify-between hover:bg-canvas transition-colors">
                    <span>English</span>
                    @if(app()->getLocale() == 'en') <i class="fa-solid fa-check text-accent-600"></i> @endif
                </button>
            </div>
        </section>

        {{-- 危险区域 --}}
        <section>
            <button wire:click="logout" class="w-full bg-card text-danger-500 font-bold p-4 rounded-card shadow-sm border border-card-border hover:bg-danger-50 transition-colors text-center">
                退出登录
            </button>
            <p class="text-center text-xs text-primary-400 mt-4">
                Pelegram Alpha v0.0.1 <br>
                退出登录将清除内存中的密钥，下次需重新输入密码。
            </p>
        </section>

    </div>
</div>
