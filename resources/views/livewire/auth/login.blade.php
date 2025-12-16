<div class="w-full max-w-md bg-card p-8 rounded-card shadow-xl border border-card-border transition-colors duration-300"
     x-data="loginFlow()">

    <div class="text-center mb-8">
        <h2 class="text-3xl font-bold mb-2 text-primary-900 dark:text-primary-50">{{ __('app.welcome_back') }}</h2>
        <p class="text-sm text-primary-500 dark:text-primary-400">{{ __('app.decrypt_identity') }}</p>
    </div>

    <form @submit.prevent="performLogin" class="space-y-6">

        {{-- Username --}}
        <div>
            <label class="block text-sm font-medium text-primary-700 dark:text-primary-300 mb-1">{{ __('app.username') }}</label>
            <input type="text" wire:model="username"
                   class="w-full px-4 py-3 rounded-btn bg-primary-50 dark:bg-primary-950/50 border-transparent focus:border-accent-500 focus:bg-card focus:ring-2 focus:ring-accent-500/30 text-primary-900 dark:text-primary-50 transition-all outline-none"
                   placeholder="GeekUser">
            @error('username') <span class="text-danger-500 text-xs mt-1 block">{{ $message }}</span> @enderror
        </div>

        {{-- Password --}}
        <div>
            <label class="block text-sm font-medium text-primary-700 dark:text-primary-300 mb-1">{{ __('app.master_password') }}</label>
            <input type="password" x-model="rawPassword"
                   class="w-full px-4 py-3 rounded-btn bg-primary-50 dark:bg-primary-950/50 border-transparent focus:border-accent-500 focus:bg-card focus:ring-2 focus:ring-accent-500/30 text-primary-900 dark:text-primary-50 transition-all outline-none"
                   placeholder="{{ __('app.master_password_hint') }}">
        </div>

        {{-- Captcha --}}
        <div>
            <label class="block text-sm font-medium text-primary-700 dark:text-primary-300 mb-1">{{ __('app.captcha') }}</label>
            <div class="flex gap-3">
                <input type="text" wire:model="captcha"
                       class="w-1/2 px-4 py-3 rounded-btn bg-primary-50 dark:bg-primary-950/50 border-transparent focus:border-accent-500 focus:bg-card focus:ring-2 focus:ring-accent-500/30 text-primary-900 dark:text-primary-50 transition-all outline-none"
                       placeholder="Code">

                {{-- 验证码图片 --}}
                <div class="w-1/2 relative group cursor-pointer" wire:click="refreshCaptcha">
                    {{-- 边框使用 primary-200 --}}
                    <img src="{{ $captchaSrc }}"
                         class="w-full h-full object-contain rounded-btn bg-primary-100 dark:bg-primary-900 border border-primary-200 dark:border-primary-700 transition-opacity hover:opacity-80">
                    <div class="absolute inset-0 flex items-center justify-center bg-primary-900/20 opacity-0 group-hover:opacity-100 transition-opacity rounded-btn">
                        <i class="fa-solid fa-rotate text-white"></i>
                    </div>
                </div>
            </div>
            @error('captcha') <span class="text-danger-500 text-xs mt-1 block">{{ $message }}</span> @enderror
        </div>

        {{-- Login Button --}}
        <button type="submit"
                :disabled="isProcessing || !rawPassword"
                class="w-full py-4 rounded-btn bg-accent-600 text-white font-bold text-lg shadow-lg hover:bg-accent-700 hover:-translate-y-1 transition-all disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer">

            <span x-show="!isProcessing">{{ __('app.login') }}</span>
            <span x-show="isProcessing" style="display: none;" class="flex items-center justify-center gap-2">
                <i class="fa-solid fa-microchip animate-pulse"></i>
                {{ __('app.decrypting') }}
            </span>
        </button>
    </form>

    <p class="text-center mt-6 text-sm text-primary-500">
        {{ __('app.no_account') }} <a href="/register" wire:navigate class="text-accent-600 hover:text-accent-700 hover:underline font-bold">{{ __('app.register') }}</a>
    </p>

    {{-- JS 逻辑保持不变 --}}
    <script>
        function loginFlow() {
            return {
                rawPassword: '',
                isProcessing: false,

                async performLogin() {
                    this.isProcessing = true;
                    try {
                        // 1. 获取 Salt
                        const userData = await this.$wire.getUserData();
                        if (!userData) throw new Error("User not found");

                        // 2. 本地验证密码 (尝试解密)
                        const derivedKey = await window.GelegramCrypto.deriveKey(this.rawPassword, userData.salt);
                        // 如果这一步抛错，说明密码错，直接跳到 catch
                        const privateKey = await window.GelegramCrypto.decryptPrivateKey(userData.encrypted_private_key, derivedKey);

                        // 3. 密码正确！把私钥存入内存
                        // 这样跳转后，UnlockVault 就发现 "哎？有私钥了"，就不会弹窗了
                        window.GelegramIdentity = {
                            privateKey: privateKey,
                            publicKey: window.util.decodeBase64(userData.public_key)
                        };

                        // 4. 计算 Hash 发给服务器
                        const authHash = await window.GelegramCrypto.computeAuthHash(this.rawPassword, userData.salt);
                        await this.$wire.set('auth_hash', authHash);
                        await this.$wire.doLogin();

                    } catch (e) {
                        console.error(e);
                        alert("登录失败：密码错误");
                        this.$wire.refreshCaptcha();
                    } finally {
                        this.isProcessing = false;
                    }
                }
            }
        }
    </script>
</div>
