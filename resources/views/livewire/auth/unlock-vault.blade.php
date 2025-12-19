<div x-data="vaultUnlocker()"
     x-show="needsUnlock"
     x-cloak
     class="fixed inset-0 z-[999] flex items-center justify-center bg-primary-950/80 backdrop-blur-sm transition-opacity">

    <div class="w-full max-w-md bg-card p-8 rounded-card shadow-2xl border border-card-border animate-in zoom-in-95 duration-300">
        <div class="text-center mb-6">
            <div class="mx-auto w-12 h-12 bg-primary-100 dark:bg-primary-900 rounded-full flex items-center justify-center mb-4">
                <i class="fa-solid fa-lock text-accent-600 text-xl"></i>
            </div>
            <h2 class="text-2xl font-bold text-primary-900 dark:text-primary-50">{{ __('app.welcome_back') }}</h2>
            <p class="text-sm text-primary-500 mt-2">{{ __('app.decrypt_identity') }}</p>
        </div>

        <form @submit.prevent="unlock" class="space-y-5">
            <div>
                <input type="password" x-model="password"
                       class="w-full px-4 py-3 rounded-btn bg-canvas border border-primary-200 dark:border-primary-700 focus:border-accent-500 focus:ring-2 focus:ring-accent-500/30 text-primary-900 dark:text-primary-50 text-center text-lg tracking-widest placeholder-primary-400"
                       placeholder="••••••••" autofocus>
                <p x-show="error" x-text="error" class="text-danger-500 text-xs mt-2 text-center"></p>
            </div>

            <button type="submit"
                    :disabled="!password || isProcessing"
                    class="w-full py-3 rounded-btn bg-accent-600 text-white font-bold shadow-lg hover:bg-accent-700 hover:-translate-y-0.5 transition-all disabled:opacity-50 disabled:translate-y-0">
                <span x-show="!isProcessing">解锁身份</span>
                <span x-show="isProcessing"><i class="fa-solid fa-circle-notch animate-spin"></i></span>
            </button>
        </form>

        <div class="mt-6 text-center">
            {{-- 如果不想输入密码，只能退出 --}}
            <button wire:click="$parent.logout" @click="window.location.href='/login'" class="text-sm text-primary-400 hover:text-danger-500 underline">
                @lang('app.login_out')
            </button>
        </div>
    </div>

    <script>
        function vaultUnlocker() {
            return {
                needsUnlock: false, // 默认不显示，init检查后决定
                password: '',
                isProcessing: false,
                error: '',

                init() {
                    // 核心逻辑：已登录(页面有auth状态) 且 内存无私钥
                    // 我们通过一个 meta 标签或 body class 来判断 Laravel 是否已登录
                    const isLaravelLoggedIn = document.querySelector('meta[name="user-logged-in"]')?.content === 'true';

                    if (isLaravelLoggedIn && !window.PelegramIdentity) {
                        this.needsUnlock = true;
                    }

                    // 监听事件：如果其他地方退出了，隐藏这个框
                    window.addEventListener('user-logged-out', () => this.needsUnlock = false);
                },

                async unlock() {
                    this.isProcessing = true;
                    this.error = '';

                    try {
                        // 1. 找后端要加密数据
                        const data = await this.$wire.getEncryptedData();
                        if (!data) throw new Error("Session expired");

                        // 2. 尝试解密
                        const derivedKey = await window.PelegramCrypto.deriveKey(this.password, data.salt);
                        const privateKey = await window.PelegramCrypto.decryptPrivateKey(data.encrypted_private_key, derivedKey);

                        // 3. 成功！存入内存
                        window.PelegramIdentity = {
                            privateKey: privateKey,
                            publicKey: window.util.decodeBase64(data.public_key),
                            derivedKey: derivedKey // <--- 别忘了把 derivedKey 也存进去，保存聊天记录加密要用！
                        };

                        // 4. 隐藏弹窗
                        this.needsUnlock = false;

                        // 5. 触发一个全局事件，通知聊天组件 "私钥有了，可以收信了"
                        window.dispatchEvent(new CustomEvent('identity-restored'));

                    } catch (e) {
                        console.error(e);
                        this.error = "密码错误，解密失败";
                    } finally {
                        this.isProcessing = false;
                    }
                }
            }
        }
    </script>
</div>
