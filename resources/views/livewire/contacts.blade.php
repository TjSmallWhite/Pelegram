<div class="h-full flex flex-col bg-canvas">

    {{-- 顶部标题 & 搜索栏 --}}
    <div class="p-4 md:p-6 space-y-4 shrink-0">
        <h1 class="text-2xl font-black text-primary-900 dark:text-primary-50 px-2">
            {{ __('app.contacts') }}
            <span class="text-sm font-normal text-primary-400 ml-2">({{ count($this->users) }})</span>
        </h1>

        {{-- 搜索框 --}}
        <div class="relative group">
            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                <i class="fa-solid fa-magnifying-glass text-primary-400 group-focus-within:text-accent-500 transition-colors"></i>
            </div>
            <input type="text" wire:model.live.debounce.250ms="search"
                   class="w-full pl-11 pr-4 py-3 rounded-card bg-card border border-transparent focus:border-accent-500 focus:ring-2 focus:ring-accent-500/20 text-primary-900 dark:text-white placeholder-primary-400 transition-all shadow-sm"
                   placeholder="搜索用户名或昵称...">
        </div>
    </div>

    {{-- 联系人列表 (自适应滚动) --}}
    <div class="flex-1 overflow-y-auto px-4 md:px-6 pb-20 md:pb-6 space-y-2 custom-scrollbar">

        @forelse($this->users as $user)
            {{--
                关键跳转：
                点击整个卡片，带参数 chat_with 跳转到 Home
                Home 的 JS 会捕获这个参数并自动发起聊天
            --}}
            <a href="{{ route('home', ['chat_with' => $user->id]) }}" wire:navigate
               class="block bg-card hover:bg-white dark:hover:bg-primary-800 border border-transparent hover:border-accent-500/30 p-4 rounded-card transition-all group shadow-sm hover:shadow-md hover:-translate-y-0.5">

                <div class="flex items-center gap-4">
                    {{-- 头像 (生成随机渐变色或固定色) --}}
                    <div class="w-12 h-12 rounded-full bg-primary-100 dark:bg-primary-700 text-accent-600 dark:text-accent-300 flex items-center justify-center font-bold text-lg shrink-0 group-hover:bg-accent-500 group-hover:text-white transition-colors">
                        {{ strtoupper(substr($user->nickname ?? $user->username, 0, 2)) }}
                    </div>

                    {{-- 信息 --}}
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between">
                            <h3 class="font-bold text-primary-900 dark:text-primary-50 text-base truncate group-hover:text-accent-600 transition-colors">
                                {{ $user->nickname ?? $user->username }}
                            </h3>

                            {{-- PC端显示的箭头 --}}
                            <i class="fa-solid fa-chevron-right text-primary-300 group-hover:text-accent-500 opacity-0 group-hover:opacity-100 transition-all -translate-x-2 group-hover:translate-x-0"></i>
                        </div>

                        <p class="text-sm text-primary-400 font-mono truncate">
                            {{ '@' . $user->username }}
                        </p>
                    </div>
                </div>
            </a>
        @empty
            {{-- 空状态 --}}
            <div class="text-center py-12">
                <div class="w-16 h-16 bg-primary-100 dark:bg-primary-800 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fa-solid fa-user-slash text-primary-400 text-2xl"></i>
                </div>
                <h3 class="text-lg font-medium text-primary-900 dark:text-primary-50">未找到用户</h3>
                <p class="text-primary-500 text-sm mt-1">尝试搜索其他关键词</p>
            </div>
        @endforelse

    </div>
</div>
