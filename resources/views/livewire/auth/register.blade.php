<div class="w-full max-w-md bg-white dark:bg-gray-800 p-8 rounded-2xl shadow-xl border border-gray-100 dark:border-gray-700 transition-colors duration-300"
     x-data="registerFlow()">

    <div class="text-center mb-8">
        <h2 class="text-3xl font-bold mb-2 text-gray-900 dark:text-white">{{ __('app.join_org') }}</h2>
        <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('app.create_identity') }}</p>
    </div>

    <form @submit.prevent="generateAndSubmit" class="space-y-5">

        <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">{{ __('app.invite_code') }}</label>
            <input type="text" wire:model="invite_code"
                   class="w-full px-4 py-3 rounded-xl bg-gray-50 dark:bg-gray-900 border-transparent focus:border-indigo-500 focus:bg-white dark:focus:bg-gray-800 focus:ring-2 focus:ring-indigo-500/50 dark:text-white transition-all uppercase placeholder-gray-400 outline-none"
                   placeholder="{{ __('app.enter_invite_code') }}">
            @error('invite_code') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">{{ __('app.username') }}</label>
            <input type="text" wire:model="username"
                   class="w-full px-4 py-3 rounded-xl bg-gray-50 dark:bg-gray-900 border-transparent focus:border-indigo-500 focus:bg-white dark:focus:bg-gray-800 focus:ring-2 focus:ring-indigo-500/50 dark:text-white transition-all outline-none"
                   placeholder="GeekUser">
            @error('username') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">{{ __('app.master_password') }}</label>
            <input type="password" x-model="password"
                   class="w-full px-4 py-3 rounded-xl bg-gray-50 dark:bg-gray-900 border-transparent focus:border-indigo-500 focus:bg-white dark:focus:bg-gray-800 focus:ring-2 focus:ring-indigo-500/50 dark:text-white transition-all outline-none"
                   placeholder="{{ __('app.master_password_hint') }}">
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">{{ __('app.confirm_password') }}</label>
            <input type="password" x-model="confirmPassword"
                   class="w-full px-4 py-3 rounded-xl bg-gray-50 dark:bg-gray-900 border-transparent focus:border-indigo-500 focus:bg-white dark:focus:bg-gray-800 focus:ring-2 focus:ring-indigo-500/50 dark:text-white transition-all outline-none">
            <span x-show="password && confirmPassword && password !== confirmPassword" class="text-red-500 text-xs mt-1 block">{{ __('app.password_mismatch') }}</span>
        </div>

        <button type="submit"
                :disabled="isProcessing || !password || password !== confirmPassword"
                class="w-full py-4 rounded-xl bg-indigo-600 text-white font-bold text-lg shadow-lg hover:bg-indigo-700 hover:-translate-y-1 transition-all disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:translate-y-0 cursor-pointer">

            <span x-show="!isProcessing">{{ __('app.register_now') }}</span>
            <span x-show="isProcessing" style="display: none;" class="flex items-center justify-center gap-2">
                <i class="fa-solid fa-circle-notch animate-spin"></i>
                {{ __('app.generating_keys') }}
            </span>
        </button>
    </form>

    <p class="text-center mt-6 text-sm text-gray-500">
        {{ __('app.have_account') }} <a href="/login" class="text-indigo-600 hover:underline font-bold">{{ __('app.login') }}</a>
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
                        console.log("Generating keys...");
                        // 1. 模拟生成 Salt
                        const salt = window.nacl.randomBytes(16);
                        const saltHex = window.util.encodeBase64(salt);

                        // 2. 模拟 Hash
                        const authHash = window.dcodeIO.bcrypt.hashSync(this.password, 10);

                        // 3. 模拟生成公私钥
                        const keyPair = window.nacl.box.keyPair();
                        const publicKeyBase64 = window.util.encodeBase64(keyPair.publicKey);

                        // 4. 模拟加密私钥 (占位)
                        const encryptedPrivateKey = "TEMP_ENC_" + window.util.encodeBase64(keyPair.secretKey);

                        // 5. 传输给 Livewire
                        await this.$wire.set('auth_hash', authHash);
                        await this.$wire.set('salt', saltHex);
                        await this.$wire.set('public_key', publicKeyBase64);
                        await this.$wire.set('encrypted_private_key', encryptedPrivateKey);

                        await this.$wire.doRegister();

                    } catch (e) {
                        console.error(e);
                        alert('Error: ' + e.message);
                    } finally {
                        this.isProcessing = false;
                    }
                }
            }
        }
    </script>
</div>
