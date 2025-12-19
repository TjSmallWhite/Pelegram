<div
    class="flex h-[calc(100vh-4rem)] md:h-[calc(100vh-5rem)] overflow-hidden bg-canvas transition-colors duration-300 relative"
    x-data="chatSystem()"
    x-init="initSystem()">

    {{-- ========================================== --}}
    {{--  左侧：聊天列表 (Mobile: 全屏 / PC: 侧边栏) --}}
    {{-- ========================================== --}}
    <aside class="flex flex-col border-r border-card-border bg-card transition-all duration-300 z-20 h-full"
           :class="isMobileChatActive ? 'hidden md:flex md:w-80' : 'w-full md:w-80'">

        {{-- 顶部标题 --}}
        <div class="p-4 border-b border-card-border flex justify-between items-center shrink-0 h-16">
            <h1 class="text-xl font-black text-primary-900 dark:text-primary-50">
                Messages
            </h1>
            {{-- 新建聊天按钮 (跳转到通讯录) --}}
            <a href="{{ route('contacts') }}" wire:navigate
               class="w-8 h-8 rounded-full bg-primary-100 dark:bg-primary-800 text-accent-600 flex items-center justify-center hover:bg-accent-500 hover:text-white transition-colors">
                <i class="fa-solid fa-pen-to-square"></i>
            </a>
        </div>

        {{-- 列表区域 --}}
        <div class="flex-1 overflow-y-auto p-2 space-y-1 custom-scrollbar">

            {{-- 空状态 --}}
            <template x-if="sortedChats.length === 0">
                <div class="flex flex-col items-center justify-center h-64 text-primary-400 text-sm animate-in fade-in">
                    <div
                        class="w-16 h-16 bg-primary-100 dark:bg-primary-800/50 rounded-full flex items-center justify-center mb-3">
                        <i class="fa-regular fa-paper-plane text-2xl opacity-50"></i>
                    </div>
                    <p>暂无活跃会话</p>
                    <a href="{{ route('contacts') }}" wire:navigate
                       class="mt-2 text-accent-600 hover:underline">发起新聊天</a>
                </div>
            </template>

            {{-- 聊天列表循环 --}}
            <template x-for="chat in sortedChats" :key="chat.id">
                <button @click="selectUser(chat)"
                        class="w-full text-left p-3 rounded-btn flex items-center gap-3 transition-colors hover:bg-primary-50 dark:hover:bg-primary-900/50 relative group"
                        :class="currentUser?.id === chat.id ? 'bg-primary-100 dark:bg-primary-800' : ''">

                    {{-- 头像 --}}
                    <div
                        class="w-12 h-12 shrink-0 rounded-full bg-gradient-to-br from-accent-400 to-accent-600 text-white flex items-center justify-center font-bold text-lg shadow-sm">
                        <span x-text="getAvatarStr(chat.nickname)"></span>
                    </div>

                    {{-- 信息 --}}
                    <div class="flex-1 min-w-0">
                        <div class="flex justify-between items-center mb-0.5">
                            {{-- 显示 Nickname --}}
                            <h3 class="font-bold text-primary-900 dark:text-primary-50 truncate text-base"
                                x-text="chat.nickname"></h3>
                            <span class="text-xs text-primary-400 font-medium"
                                  x-text="formatTime(chat.lastTimestamp)"></span>
                        </div>
                        <p class="text-sm text-primary-500 truncate"
                           :class="chat.unread > 0 ? 'font-semibold text-primary-800 dark:text-primary-200' : ''"
                           x-text="chat.lastMessage || '已加密消息'"></p>
                    </div>

                    {{-- 未读红点 --}}
                    <div x-show="chat.unread > 0"
                         class="absolute right-3 bottom-3 min-w-[1.25rem] h-5 px-1 rounded-full bg-accent-500 text-white text-[10px] flex items-center justify-center font-bold shadow-sm border border-card"
                         x-text="chat.unread">
                    </div>
                </button>
            </template>
        </div>
    </aside>

    {{-- ========================================== --}}
    {{--  右侧：聊天主界面 (Mobile: 覆盖 / PC: 占满) --}}
    {{-- ========================================== --}}
    <main
        class="flex-1 flex flex-col bg-canvas h-full transition-all duration-300 absolute md:relative z-30 w-full md:w-auto"
        :class="isMobileChatActive ? 'translate-x-0' : 'translate-x-full md:translate-x-0'">

        {{-- 空状态 (PC端未选中时) --}}
        <div x-show="!currentUser" class="hidden md:flex h-full flex-col items-center justify-center text-primary-300">
            <div
                class="w-24 h-24 bg-primary-100 dark:bg-primary-900 rounded-full flex items-center justify-center mb-6 animate-pulse">
                <i class="fa-solid fa-shield-halved text-4xl text-accent-500"></i>
            </div>
            <p class="text-xl font-bold text-primary-700 dark:text-primary-200">Pelegram E2EE</p>
            <p class="text-sm mt-2">选择一个联系人开始加密聊天</p>
        </div>

        {{-- 聊天窗口 --}}
        <div x-show="currentUser" class="flex flex-col h-full w-full">

            {{-- Header --}}
            <header
                class="h-16 px-4 bg-card/80 backdrop-blur-md border-b border-card-border flex items-center justify-between shrink-0 sticky top-0 z-40">
                <div class="flex items-center gap-3">
                    {{-- Mobile Back Button --}}
                    <button @click="closeMobileChat()"
                            class="md:hidden p-2 -ml-2 text-primary-500 hover:text-primary-900">
                        <i class="fa-solid fa-chevron-left text-lg"></i>
                    </button>

                    <div
                        class="w-9 h-9 rounded-full bg-accent-500 text-white flex items-center justify-center font-bold shadow-sm">
                        <span x-text="getAvatarStr(currentUser?.nickname)"></span>
                    </div>
                    <div>
                        <h2 class="font-bold text-primary-900 dark:text-primary-50 leading-tight"
                            x-text="currentUser?.nickname"></h2>
                        <div class="flex items-center gap-1.5 text-xs text-success-600 font-medium">
                            <span class="relative flex h-2 w-2">
                              <span
                                  class="animate-ping absolute inline-flex h-full w-full rounded-full bg-success-400 opacity-75"></span>
                              <span class="relative inline-flex rounded-full h-2 w-2 bg-success-500"></span>
                            </span>
                            Encrypted
                        </div>
                    </div>
                </div>

                {{-- Close / Delete --}}
                <button @click="deleteConversation()"
                        class="w-8 h-8 rounded-full hover:bg-danger-50 hover:text-danger-500 text-primary-400 transition-colors flex items-center justify-center">
                    <i class="fa-regular fa-trash-can"></i>
                </button>
            </header>

            {{-- Messages Area --}}
            <div class="flex-1 overflow-y-auto p-4 space-y-3 custom-scrollbar" id="messages-container">
                <template x-for="msg in currentMessages" :key="msg.id">
                    <div class="flex w-full animate-in slide-in-from-bottom-2 duration-200"
                         :class="msg.isMe ? 'justify-end' : 'justify-start'">

                        <div
                            class="max-w-[80%] md:max-w-[65%] rounded-2xl px-4 py-2.5 shadow-sm text-[15px] break-words relative group leading-relaxed"
                            :class="msg.isMe ? 'bg-accent-600 text-white rounded-br-sm' : 'bg-white dark:bg-primary-800 text-primary-900 dark:text-primary-50 rounded-bl-sm border border-card-border'">

                            <p x-text="msg.text"></p>

                            <div class="text-[10px] mt-1 flex justify-end gap-1 select-none"
                                 :class="msg.isMe ? 'text-white/70' : 'text-primary-400'">
                                <span x-text="formatTime(msg.timestamp)"></span>
                                <i x-show="msg.isMe" class="fa-solid fa-check-double"></i>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Input Area --}}
            <div class="p-3 md:p-4 bg-card border-t border-card-border shrink-0">
                <form @submit.prevent="sendMessage"
                      class="flex items-end gap-2 bg-canvas p-1.5 rounded-[1.25rem] border border-card-border focus-within:border-accent-500 focus-within:ring-1 focus-within:ring-accent-500 transition-all">
                    <input type="text" x-model="newMessage"
                           class="flex-1 px-4 py-2.5 bg-transparent border-none focus:ring-0 text-primary-900 dark:text-white placeholder-primary-400 max-h-32"
                           placeholder="Message..." autocomplete="off">

                    <button type="submit" :disabled="!newMessage.trim()"
                            class="w-10 h-10 rounded-full bg-accent-600 text-white flex items-center justify-center shrink-0 hover:bg-accent-700 disabled:opacity-50 disabled:bg-primary-300 transition-all shadow-md transform active:scale-95">
                        <i class="fa-solid fa-paper-plane text-sm"></i>
                    </button>
                </form>
            </div>
        </div>
    </main>

    {{-- Logic --}}
    <script>
        function chatSystem() {
            return {
                chats: [], // [{id, nickname, publicKey, messages:[], unread:0, lastTimestamp:0, lastMessage:''}]
                ackQueue: [], // 待确认的消息ID队列
                ackTimer: null, // 定时器
                currentUser: null,
                isOfflineLoaded: false,
                newMessage: '',
                isMobileChatActive: false, // 控制手机端视图切换

                // Computed: 排序后的列表
                get sortedChats() {
                    return this.chats.sort((a, b) => b.lastTimestamp - a.lastTimestamp);
                },

                pushToAckQueue(msgId) {
                    if (!msgId) return;
                    if (!this.ackQueue.includes(msgId)) {
                        this.ackQueue.push(msgId);
                    }

                    // 防抖：如果已经有定时器在跑，就不管；否则开启一个2秒后的定时器
                    if (!this.ackTimer) {
                        this.ackTimer = setTimeout(() => {
                            this.flushAckQueue();
                        }, 2000); // 2秒后批量提交
                    }
                },

                async flushAckQueue() {
                    if (this.ackQueue.length === 0) return;

                    // 1. 取出当前队列所有 ID
                    const idsToDelete = [...this.ackQueue];
                    this.ackQueue = []; // 清空队列
                    this.ackTimer = null; // 重置定时器

                    // 2. 发送给后端
                    console.log("📤 Acking messages:", idsToDelete);
                    try {
                        await this.$wire.markAsDelivered(idsToDelete);
                    } catch (e) {
                        console.error("Ack failed, putting back to queue", e);
                        // 如果失败，把 ID 放回去下次再试（保证可靠性）
                        this.ackQueue.push(...idsToDelete);
                    }
                },

                get currentMessages() {
                    return this.currentUser ? this.currentUser.messages : [];
                },

                urlBase64ToUint8Array(base64String) {
                    const padding = '='.repeat((4 - base64String.length % 4) % 4);
                    const base64 = (base64String + padding)
                        .replace(/\-/g, '+')
                        .replace(/_/g, '/');
                    const rawData = window.atob(base64);
                    const outputArray = new Uint8Array(rawData.length);
                    for (let i = 0; i < rawData.length; ++i) {
                        outputArray[i] = rawData.charCodeAt(i);
                    }
                    return outputArray;
                },

                async enablePushNotifications() {
                    console.log("🔔 [Step 0] 开始注册推送...");
                    try {
                        if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
                            console.warn("🚫 浏览器不支持 Service Worker 或 Push API");
                            return;
                        }

                        // 1. 注册 SW
                        // 确保 public 目录下有 sw.js 文件
                        const registration = await navigator.serviceWorker.register('/sw.js');
                        console.log("✅ [Step 1] SW 注册成功", registration);

                        // 2. 询问权限
                        const permission = await Notification.requestPermission();
                        if (permission !== 'granted') {
                            console.warn("🚫 用户拒绝了通知权限");
                            return;
                        }
                        console.log("✅ [Step 2] 权限已获取");

                        // 3. 获取并转换 VAPID Key
                        const vapidPublicKey = "{{ env('VAPID_PUBLIC_KEY') }}";
                        console.log("🔑 [Step 3] VAPID Key:", vapidPublicKey);

                        if (!vapidPublicKey) {
                            throw new Error("VAPID_PUBLIC_KEY 为空，请检查 .env 文件");
                        }

                        const convertedVapidKey = this.urlBase64ToUint8Array(vapidPublicKey);

                        // 4. 发起订阅
                        // 注意：如果之前已经订阅过，subscribe 会直接返回现有的订阅对象
                        const subscription = await registration.pushManager.subscribe({
                            userVisibleOnly: true,
                            applicationServerKey: convertedVapidKey
                        });
                        console.log("✅ [Step 4] 获取订阅对象成功", subscription);

                        // 5. 发送给后端保存
                        const response = await fetch('/push/subscribe', {
                            method: 'POST',
                            body: JSON.stringify(subscription),
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                            }
                        });

                        if (!response.ok) {
                            throw new Error(`后端返回错误: ${response.status}`);
                        }

                        console.log("✅ [Step 5] 推送订阅已保存到服务器!");

                    } catch (err) {
                        // 🔴 这里能把 Alpine 吞掉的错误抓出来！
                        console.error("❌ 推送注册失败:", err);
                        alert("推送注册出错: " + err.message);
                    }
                },

                async initSystem() {
                    console.log("🚀 System Init");

                    // --- A. 尝试加载 (针对 SPA 跳转回来，内存里已有私钥的情况) ---
                    if (window.PelegramIdentity) {
                        await this.loadChatsFromStorage();
                        await this.fetchOfflineMessages();
                    }

                    // --- B. 关键修复：监听身份恢复事件 (针对 F5 刷新，刚解锁的情况) ---
                    window.addEventListener('identity-restored', async () => {
                        console.log("🔓 身份已恢复，正在加载聊天记录...");
                        // 1. 重新加载本地存储
                        await this.loadChatsFromStorage();

                        // 2. 重新拉取离线消息
                        await this.fetchOfflineMessages();

                        // 3. 如果 URL 有参数，尝试发起聊天 (延迟一点确保数据已加载)
                        const startId = @json($startChatId);
                        if (startId) {
                            await this.initiateChat(parseInt(startId));
                        }
                    });

                    // --- C. URL 跳转处理 (SPA跳转情况) ---
                    const startId = @json($startChatId);
                    if (startId && window.PelegramIdentity) {
                        await this.initiateChat(parseInt(startId));
                    }

                    // --- D. 申请通知权限 ---
                    if (Notification.permission === 'default') {
                        Notification.requestPermission();
                    }

                    // --- E. 监听 Echo ---
                    if (window.Echo) {
                        window.Echo.private('user.{{ auth()->id() }}')
                            .listen('.message.received', async (e) => {
                                await this.handleIncoming(e);
                            });
                    }

                    // 自动保存
                    this.$watch('chats', () => {
                        this.saveChatsToStorage();
                    });

                    // 注册推送
                    this.enablePushNotifications();
                    setInterval(() => {
                        // Livewire 的 call 方法会自动触发 UpdateUserActivity 中间件
                        this.$wire.keepAlive();
                        // 或者专门写一个空方法: this.$wire.keepAlive();
                    }, 60 * 1000);
                },

                async fetchOfflineMessages() {
                    if (this.isOfflineLoaded) return;

                    // 调用后端
                    const pendings = await this.$wire.checkPendingMessages();

                    if (pendings && pendings.length > 0) {
                        console.log(`📥 Received ${pendings.length} offline messages`);
                        for (let msg of pendings) {
                            // 构造一个类似 WebSocket 事件的对象
                            const mockEvent = {
                                senderId: msg.senderId,
                                payload: msg.payload,
                                _injectedUserInfo: msg.senderInfo // 这是一个小技巧，把用户信息透传过去
                            };
                            await this.handleIncoming(mockEvent);
                        }
                    }
                    this.isOfflineLoaded = true;
                },


                async saveChatsToStorage() {
                    if (!window.PelegramIdentity || !window.PelegramIdentity.derivedKey) return;

                    const encrypted = await window.PelegramCrypto.encryptData(this.chats, window.PelegramIdentity.derivedKey);
                    localStorage.setItem('pelegram_secure_chats_' + '{{ auth()->id() }}', encrypted);
                },

                async loadChatsFromStorage() {
                    if (!window.PelegramIdentity || !window.PelegramIdentity.derivedKey) return;

                    const encrypted = localStorage.getItem('pelegram_secure_chats_' + '{{ auth()->id() }}');
                    if (encrypted) {
                        try {
                            const decrypted = await window.PelegramCrypto.decryptData(encrypted, window.PelegramIdentity.derivedKey);
                            this.chats = decrypted || [];
                            console.log(`🔓 Loaded ${this.chats.length} chats from storage`);
                        } catch (e) {
                            console.error("Failed to decrypt chats from storage:", e);
                        }
                    }
                },
                // --- 动作：选中/开始聊天 ---
                async selectUser(chat) {
                    this.currentUser = chat;
                    this.currentUser.unread = 0;
                    this.isMobileChatActive = true;
                    this.scrollToBottom();
                },

                // --- 动作：从 ID 初始化 (可能不在列表中) ---
                async initiateChat(userId) {
                    // 查内存
                    let chat = this.chats.find(c => c.id === userId);
                    if (chat) {
                        this.selectUser(chat);
                        return;
                    }

                    // 查服务器
                    const userInfo = await this.$wire.getUserInfo(userId);
                    if (userInfo) {
                        chat = {
                            id: userInfo.id,
                            nickname: userInfo.nickname, // 使用后端返回的 Nickname
                            publicKey: userInfo.public_key,
                            messages: [],
                            unread: 0,
                            lastTimestamp: Date.now(),
                            lastMessage: ''
                        };
                        this.chats.push(chat);
                        this.selectUser(chat);
                    }
                },

                // --- 动作：发送 ---
                async sendMessage() {
                    // 1. 基础检查
                    if (!this.newMessage.trim() || !this.currentUser) return;
                    const rawText = this.newMessage.trim();
                    this.newMessage = ''; // 清空输入框

                    // 4. UI 乐观更新 (先上屏)
                    const msgObj = {
                        id: Date.now(),
                        text: rawText,
                        isMe: true,
                        timestamp: Date.now()
                    };
                    this.currentUser.messages.push(msgObj);
                    this.currentUser.lastMessage = "你: " + rawText;
                    this.currentUser.lastTimestamp = Date.now();
                    this.scrollToBottom();

                    try {
                        console.log("🚀 Starting Encryption...");

                        // 准备密钥
                        const receiverPubKeyBytes = window.util.decodeBase64(this.currentUser.publicKey);
                        const myPrivKeyBytes = window.PelegramIdentity.privateKey;

                        console.log("Keys ready:", {
                            recvLen: receiverPubKeyBytes.length,
                            myPrivLen: myPrivKeyBytes.length
                        });

                        // 准备 Nonce (24 bytes for NaCl Box)
                        const nonce = window.nacl.randomBytes(24);

                        // 编码消息
                        const msgUint8 = window.util.decodeUTF8(rawText);

                        // 执行加密 (ECDH + XSalsa20 + Poly1305)
                        const encryptedBox = window.nacl.box(
                            msgUint8,
                            nonce,
                            receiverPubKeyBytes,
                            myPrivKeyBytes
                        );

                        console.log("Encrypted successfully, sending to backend...");

                        // 发送给后端
                        await this.$wire.sendMessage(
                            this.currentUser.id,
                            window.util.encodeBase64(encryptedBox),
                            window.util.encodeBase64(nonce)
                        );

                        console.log("✅ Message Sent!");

                    } catch (e) {
                        console.error("❌ Send Failed Exception:", e);
                        // 在界面上标记这条消息失败
                        msgObj.text = "⚠️ 发送失败 (看控制台)";
                        // 如果是 Livewire 报错，通常在 e.response 里面
                        if (e.response) console.error("Server Error:", e.response);
                    }
                },

                // --- 动作：接收 ---
                async handleIncoming(e) {
                    // 1. 查找或创建会话
                    let chat = this.chats.find(c => c.id === e.senderId);
                    if (!chat) {
                        // 优先使用透传过来的信息 (离线消息)，否则去后端查
                        const userInfo = e._injectedUserInfo || await this.$wire.getUserInfo(e.senderId);
                        if (!userInfo) return;

                        chat = {
                            id: userInfo.id,
                            nickname: userInfo.nickname,
                            publicKey: userInfo.public_key,
                            messages: [],
                            unread: 0,
                            lastTimestamp: Date.now(),
                            lastMessage: ''
                        };
                        this.chats.push(chat);
                    }

                    // 去重 (防止 WebSocket 和 离线消息 重复推送同一条)
                    // 我们用 timestamp + content length 做简易指纹，或者后端给 message id
                    // 这里简单判断：如果最后一条消息时间戳完全一致，可能就是重复的
                    const msgTime = e.payload.timestamp || Date.now();
                    const isDuplicate = chat.messages.some(m => Math.abs(m.timestamp - msgTime) < 500);
                    if (isDuplicate) return;

                    // 2. 解密 (保持原有逻辑)
                    if (!window.PelegramIdentity) return;

                    try {
                        if (e.payload && e.payload.id) {
                            this.pushToAckQueue(e.payload.id);
                        }
                        const cipherText = window.util.decodeBase64(e.payload.content);
                        const nonce = window.util.decodeBase64(e.payload.iv);
                        const senderPubKey = window.util.decodeBase64(chat.publicKey);
                        const myPrivKey = window.PelegramIdentity.privateKey;

                        const decrypted = window.nacl.box.open(cipherText, nonce, senderPubKey, myPrivKey);
                        if (!decrypted) throw new Error("Decrypt fail");

                        const decryptedText = window.util.encodeUTF8(decrypted);

                        chat.messages.push({
                            id: Date.now() + Math.random(), // 唯一ID
                            text: decryptedText,
                            isMe: false,
                            timestamp: msgTime
                        });

                        chat.lastMessage = decryptedText;
                        chat.lastTimestamp = msgTime;

                        if (this.currentUser?.id !== chat.id) {
                            chat.unread++;
                            this.playDingSound();
                            this.sendBrowserNotification(chat.nickname, decryptedText); // 🔔 触发系统通知
                        } else {
                            this.scrollToBottom();
                            this.playDingSound();
                        }
                    } catch (err) {
                        console.error(err);
                    }
                },

                sendBrowserNotification(senderName, text) {
                    if (document.visibilityState === 'visible') return; // 如果页面在前台，就不弹系统通知了

                    if (Notification.permission === "granted") {
                        const notif = new Notification(`来自 ${senderName} new Msg`, {
                            body: "🔒 New Msg: " + text, // 这里的 text 是解密后的
                            // icon: '/favicon.ico' // 你可以换成 app logo
                        });

                        notif.onclick = () => {
                            window.focus();
                            notif.close();
                        };
                    }
                },

                // --- 🔊 飞剑破空音效 (Web Audio API) ---
                playDingSound() {
                    try {
                        const AudioContext = window.AudioContext || window.webkitAudioContext;
                        if (!AudioContext) return;

                        // 避免重复创建 context 导致内存泄漏，实际生产中最好把 ctx 放在 init 里复用
                        // 但为了代码独立性，这里还是用完即关
                        const ctx = new AudioContext();
                        const t = ctx.currentTime;

                        // 定义一个生成音调的辅助函数
                        // freq: 频率, decay: 衰减时间, vol: 音量
                        const playTone = (freq, decay, vol) => {
                            const osc = ctx.createOscillator();
                            const gain = ctx.createGain();

                            osc.type = 'sine'; // 正弦波最像“叮”
                            osc.frequency.setValueAtTime(freq, t);

                            // 包络 (Envelope)：瞬间达到最大音量，然后指数衰减
                            gain.gain.setValueAtTime(0, t);
                            gain.gain.linearRampToValueAtTime(vol, t + 0.01); // 0.01秒起音
                            gain.gain.exponentialRampToValueAtTime(0.001, t + decay); // 慢慢消失

                            osc.connect(gain);
                            gain.connect(ctx.destination);

                            osc.start(t);
                            osc.stop(t + decay);
                        };

                        // 🎵 组合声音：
                        // 1. 基础音 (1200Hz) - 明亮的主调
                        playTone(1200, 1.2, 0.1);

                        // 2. 泛音 (2400Hz) - 增加金属/玻璃质感
                        playTone(2400, 0.8, 0.05);

                        // 3. 极高频 (4500Hz) - 增加一点点“晶莹剔透”的打击感
                        playTone(4500, 0.3, 0.02);

                        // 1.5秒后清理上下文
                        setTimeout(() => ctx.close(), 1500);

                    } catch (e) {
                        console.error("Audio error", e);
                    }
                },

                // --- 辅助 ---
                closeMobileChat() {
                    this.isMobileChatActive = false;
                    this.currentUser = null; // 可选：如果不清空，PC端会保持选中
                },

                deleteConversation() {
                    if (!confirm('Delete chat?')) return;
                    this.chats = this.chats.filter(c => c.id !== this.currentUser.id);
                    this.closeMobileChat();
                },

                scrollToBottom() {
                    this.$nextTick(() => {
                        const el = document.getElementById('messages-container');
                        if (el) el.scrollTop = el.scrollHeight;
                    });
                },

                formatTime(ts) {
                    if (!ts) return '';
                    const date = new Date(ts);
                    return date.getHours().toString().padStart(2, '0') + ':' + date.getMinutes().toString().padStart(2, '0');
                },

                getAvatarStr(name) {
                    return name ? name.substring(0, 2).toUpperCase() : '?';
                }
            }
        }
    </script>
</div>
