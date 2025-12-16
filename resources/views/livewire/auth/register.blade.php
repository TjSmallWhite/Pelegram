<div class="w-full max-w-md bg-card p-8 rounded-card shadow-xl border border-card-border transition-colors duration-300"
     x-data="registerFlow()">

    <div class="text-center mb-8">
        {{-- 使用 Primary-900 (深岩灰) --}}
        <h2 class="text-3xl font-bold mb-2 text-primary-900 dark:text-primary-50">{{ __('app.join_org') }}</h2>
        {{-- 使用 Primary-500 (中岩灰) --}}
        <p class="text-sm text-primary-500 dark:text-primary-400">{{ __('app.create_identity') }}</p>
    </div>

    <form @submit.prevent="generateAndSubmit" class="space-y-5">

        {{-- Invite Code --}}
        <div>
            <label class="block text-sm font-medium text-primary-700 dark:text-primary-300 mb-1">{{ __('app.invite_code') }}</label>
            <input type="text" wire:model="invite_code"
                   class="w-full px-4 py-3 rounded-btn bg-primary-50 dark:bg-primary-950/50 border-transparent focus:border-accent-500 focus:bg-card focus:ring-2 focus:ring-accent-500/30 text-primary-900 dark:text-primary-50 transition-all uppercase placeholder-primary-400 outline-none"
                   placeholder="{{ __('app.enter_invite_code') }}">
            @error('invite_code') <span class="text-danger-500 text-xs mt-1 block">{{ $message }}</span> @enderror
        </div>

        {{-- Username --}}
        <div>
            <label class="block text-sm font-medium text-primary-700 dark:text-primary-300 mb-1">{{ __('app.username') }}</label>
            <input type="text" wire:model="username"
                   class="w-full px-4 py-3 rounded-btn bg-primary-50 dark:bg-primary-950/50 border-transparent focus:border-accent-500 focus:bg-card focus:ring-2 focus:ring-accent-500/30 text-primary-900 dark:text-primary-50 transition-all outline-none"
                   placeholder="GeekUser">
            @error('username') <span class="text-danger-500 text-xs mt-1 block">{{ $message }}</span> @enderror
        </div>

        {{-- Master Password --}}
        <div>
            <label class="block text-sm font-medium text-primary-700 dark:text-primary-300 mb-1">{{ __('app.master_password') }}</label>
            <input type="password" x-model="password"
                   class="w-full px-4 py-3 rounded-btn bg-primary-50 dark:bg-primary-950/50 border-transparent focus:border-accent-500 focus:bg-card focus:ring-2 focus:ring-accent-500/30 text-primary-900 dark:text-primary-50 transition-all outline-none"
                   placeholder="{{ __('app.master_password_hint') }}">
        </div>

        {{-- Confirm Password --}}
        <div>
            <label class="block text-sm font-medium text-primary-700 dark:text-primary-300 mb-1">{{ __('app.confirm_password') }}</label>
            <input type="password" x-model="confirmPassword"
                   class="w-full px-4 py-3 rounded-btn bg-primary-50 dark:bg-primary-950/50 border-transparent focus:border-accent-500 focus:bg-card focus:ring-2 focus:ring-accent-500/30 text-primary-900 dark:text-primary-50 transition-all outline-none">
            <span x-show="password && confirmPassword && password !== confirmPassword" class="text-danger-500 text-xs mt-1 block">{{ __('app.password_mismatch') }}</span>
        </div>

        <div>
            <label class="block text-sm font-medium text-primary-700 dark:text-primary-300 mb-1">{{ __('app.captcha') }}</label>
            <div class="flex gap-3">
                {{-- 输入框 --}}
                <input type="text" wire:model="captcha"
                       class="w-1/2 px-4 py-3 rounded-btn bg-primary-50 dark:bg-primary-950/50 border-transparent focus:border-accent-500 focus:bg-card focus:ring-2 focus:ring-accent-500/30 text-primary-900 dark:text-primary-50 transition-all outline-none  placeholder-primary-400"
                       placeholder="CODE">

                {{-- 验证码图片 --}}
                <div class="w-1/2 relative group cursor-pointer" wire:click="refreshCaptcha">
                    <img src="{{ $captchaSrc }}"
                         class="w-full h-full object-contain rounded-btn bg-primary-100 dark:bg-primary-900 border border-primary-200 dark:border-primary-700 transition-opacity hover:opacity-80">

                    {{-- 悬停显示刷新图标 --}}
                    <div class="absolute inset-0 flex items-center justify-center bg-primary-900/10 opacity-0 group-hover:opacity-100 transition-opacity rounded-btn">
                        <i class="fa-solid fa-rotate text-primary-900 dark:text-white drop-shadow-md"></i>
                    </div>
                </div>
            </div>
            @error('captcha') <span class="text-danger-500 text-xs mt-1 block">{{ $message }}</span> @enderror
        </div>

        {{-- Submit Button --}}
        <button type="submit"
                :disabled="isProcessing || !password || password !== confirmPassword"
                class="w-full py-4 rounded-btn bg-accent-600 text-white font-bold text-lg shadow-lg hover:bg-accent-700 hover:-translate-y-1 transition-all disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:translate-y-0 cursor-pointer">

            <span x-show="!isProcessing">{{ __('app.register_now') }}</span>
            <span x-show="isProcessing" style="display: none;" class="flex items-center justify-center gap-2">
                <i class="fa-solid fa-circle-notch animate-spin"></i>
                {{ __('app.generating_keys') }}
            </span>
        </button>
    </form>

    <p class="text-center mt-6 text-sm text-primary-500">
        {{ __('app.have_account') }} <a href="/login" wire:navigate class="text-accent-600 hover:text-accent-700 hover:underline font-bold">{{ __('app.login') }}</a>
    </p>

    <script>
        function registerFlow() {
            return {
                password: '',
                confirmPassword: '',
                isProcessing: false,

                async generateAndSubmit() {
                    if (this.password !== this.confirmPassword) return;
                    this.isProcessing = true;

                    try {
                        // 1. 生成 KeyPair
                        const saltHex = window.GelegramCrypto.generateSalt();
                        const authHash = await window.GelegramCrypto.computeAuthHash(this.password, saltHex);
                        const keyPair = window.nacl.box.keyPair();

                        // 2. 加密私钥
                        const derivedKey = await window.GelegramCrypto.deriveKey(this.password, saltHex);
                        const encryptedPriv = await window.GelegramCrypto.encryptPrivateKey(keyPair.secretKey, derivedKey);

                        // 3. 【关键优化】先把身份存入内存！
                        // 这样如果 wire:navigate 跳转成功，用户就不用在新页面再输一次密码了
                        window.GelegramIdentity = {
                            privateKey: keyPair.secretKey,
                            publicKey: keyPair.publicKey
                        };

                        // 4. 提交
                        await this.$wire.set('auth_hash', authHash);
                        await this.$wire.set('salt', saltHex);
                        await this.$wire.set('public_key', window.util.encodeBase64(keyPair.publicKey));
                        await this.$wire.set('encrypted_private_key', encryptedPriv);

                        await this.$wire.doRegister();

                    } catch (e) {
                        console.error(e);
                        alert(e.message);
                    } finally {
                        this.isProcessing = false;
                    }
                }
            }
        }
    </script>
</div>
