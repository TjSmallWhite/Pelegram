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
                Pelegram <span class="text-xs font-normal text-accent-500">E2EE</span>
            </h1>
            {{-- 新建聊天按钮 --}}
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
                    <div class="w-16 h-16 bg-primary-100 dark:bg-primary-800/50 rounded-full flex items-center justify-center mb-3">
                        <i class="fa-regular fa-paper-plane text-2xl opacity-50"></i>
                    </div>
                    <p>暂无活跃会话</p>
                </div>
            </template>

            {{-- 聊天列表循环 --}}
            <template x-for="chat in sortedChats" :key="chat.id">
                <button @click="selectUser(chat)"
                        class="w-full text-left p-3 rounded-btn flex items-center gap-3 transition-colors hover:bg-primary-50 dark:hover:bg-primary-900/50 relative group"
                        :class="currentUser?.id === chat.id ? 'bg-primary-100 dark:bg-primary-800' : ''">

                    {{-- 头像 --}}
                    <div class="w-12 h-12 shrink-0 rounded-full bg-gradient-to-br from-accent-400 to-accent-600 text-white flex items-center justify-center font-bold text-lg shadow-sm">
                        <span x-text="getAvatarStr(chat.nickname)"></span>
                    </div>

                    {{-- 信息 --}}
                    <div class="flex-1 min-w-0">
                        <div class="flex justify-between items-center mb-0.5">
                            <h3 class="font-bold text-primary-900 dark:text-primary-50 truncate text-base"
                                x-text="chat.nickname"></h3>
                            <span class="text-xs text-primary-400 font-medium"
                                  x-text="formatTime(chat.lastTimestamp)"></span>
                        </div>
                        <p class="text-sm text-primary-500 truncate"
                           :class="chat.unread > 0 ? 'font-semibold text-primary-800 dark:text-primary-200' : ''"
                           x-text="chat.lastMessage || '点击开始加密聊天'"></p>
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
    {{--  右侧：聊天主界面 --}}
    {{-- ========================================== --}}
    <main class="flex-1 flex flex-col bg-canvas h-full transition-all duration-300 absolute md:relative z-30 w-full md:w-auto"
          :class="isMobileChatActive ? 'translate-x-0' : 'translate-x-full md:translate-x-0'">

        {{-- 空状态 --}}
        <div x-show="!currentUser" class="hidden md:flex h-full flex-col items-center justify-center text-primary-300">
            <div class="w-24 h-24 bg-primary-100 dark:bg-primary-900 rounded-full flex items-center justify-center mb-6 animate-pulse">
                <i class="fa-solid fa-shield-halved text-4xl text-accent-500"></i>
            </div>
            <p class="text-xl font-bold text-primary-700 dark:text-primary-200">Pelegram E2EE</p>
            <p class="text-sm mt-2">安全、私密、端到端加密</p>
        </div>

        {{-- 聊天窗口 --}}
        <div x-show="currentUser" class="flex flex-col h-full w-full">

            {{-- Header --}}
            <header class="h-16 px-4 bg-card/80 backdrop-blur-md border-b border-card-border flex items-center justify-between shrink-0 sticky top-0 z-40">
                <div class="flex items-center gap-3">
                    <button @click="closeMobileChat()" class="md:hidden p-2 -ml-2 text-primary-500 hover:text-primary-900">
                        <i class="fa-solid fa-chevron-left text-lg"></i>
                    </button>

                    <div class="w-9 h-9 rounded-full bg-accent-500 text-white flex items-center justify-center font-bold shadow-sm">
                        <span x-text="getAvatarStr(currentUser?.nickname)"></span>
                    </div>
                    <div>
                        <h2 class="font-bold text-primary-900 dark:text-primary-50 leading-tight"
                            x-text="currentUser?.nickname"></h2>
                        <div class="flex items-center gap-1.5 text-xs text-success-600 font-medium">
                            <span class="relative flex h-2 w-2">
                              <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-success-400 opacity-75"></span>
                              <span class="relative inline-flex rounded-full h-2 w-2 bg-success-500"></span>
                            </span>
                            Encrypted
                        </div>
                    </div>
                </div>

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

                        <div class="max-w-[85%] md:max-w-[70%] rounded-2xl px-4 py-2.5 shadow-sm text-[15px] break-words relative group leading-relaxed"
                             :class="msg.isMe ? 'bg-accent-600 text-white rounded-br-sm' : 'bg-white dark:bg-primary-800 text-primary-900 dark:text-primary-50 rounded-bl-sm border border-card-border'">

                            {{-- 1. 文本消息 --}}
                            <template x-if="!msg.type || msg.type === 'text'">
                                <p x-text="msg.text"></p>
                            </template>

                            {{-- 2. 图片消息 --}}
                            <template x-if="msg.type === 'image'">
                                <div>
                                    <div x-show="!msg.blobUrl" class="flex items-center gap-2 text-sm opacity-70 py-2">
                                        <i class="fa-solid fa-circle-notch animate-spin"></i> 解密图片中...
                                    </div>
                                    <img x-show="msg.blobUrl" :src="msg.blobUrl" class="rounded-lg max-w-full max-h-64 object-cover cursor-pointer hover:opacity-90 transition-opacity" @click="window.open(msg.blobUrl)">
                                </div>
                            </template>

                            {{-- 3. 语音消息 --}}
                            <template x-if="msg.type === 'audio'">
                                <div class="flex items-center gap-2 min-w-[200px] py-1">
                                    <div x-show="!msg.blobUrl" class="text-xs opacity-70"><i class="fa-solid fa-lock"></i> 解密语音...</div>
                                    <audio x-show="msg.blobUrl" :src="msg.blobUrl" controls class="h-8 w-full rounded focus:outline-none"></audio>
                                </div>
                            </template>

                            {{-- 4. 普通文件 --}}
                            <template x-if="msg.type === 'file'">
                                <div class="flex items-center gap-3 p-1">
                                    <div class="w-10 h-10 bg-primary-200/20 rounded flex items-center justify-center shrink-0">
                                        <i class="fa-solid fa-file text-xl"></i>
                                    </div>
                                    <div class="flex flex-col overflow-hidden min-w-[120px]">
                                        <span class="truncate text-sm font-bold" x-text="msg.fileName || 'Encrypted File'"></span>
                                        <a x-show="msg.blobUrl" :href="msg.blobUrl" :download="msg.fileName || 'download'" class="text-xs underline opacity-80 hover:opacity-100 cursor-pointer mt-0.5">点击下载</a>
                                        <span x-show="!msg.blobUrl" class="text-xs opacity-60">解密中...</span>
                                    </div>
                                </div>
                            </template>

                            <div class="text-[10px] mt-1 flex justify-end gap-1 select-none opacity-70">
                                <span x-text="formatTime(msg.timestamp)"></span>
                                <i x-show="msg.isMe" class="fa-solid fa-check-double"></i>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Input Area --}}
            <div class="p-3 md:p-4 bg-card border-t border-card-border shrink-0">
                <div class="flex items-end gap-2 bg-canvas p-1.5 rounded-[1.25rem] border border-card-border focus-within:border-accent-500 transition-all">

                    {{-- 媒体按钮组 --}}
                    <div class="flex items-center gap-1 pl-1 pb-2 text-primary-400">
                        <button @click="$refs.imgInput.click()" type="button" class="hover:text-accent-500 p-1.5 transition-colors" title="发送图片">
                            <i class="fa-regular fa-image text-lg"></i>
                        </button>
                        <button @click="$refs.fileInput.click()" type="button" class="hover:text-accent-500 p-1.5 transition-colors" title="发送文件">
                            <i class="fa-solid fa-paperclip text-lg"></i>
                        </button>
                        <button @click="toggleRecording()" type="button"
                                :class="isRecording ? 'text-red-500 animate-pulse' : 'hover:text-accent-500'"
                                class="p-1.5 transition-colors relative" title="录音">
                            <i class="fa-solid fa-microphone text-lg"></i>
                        </button>
                    </div>

                    {{-- 隐藏文件 Inputs --}}
                    <input x-ref="imgInput" type="file" accept="image/*" class="hidden" @change="handleFileUpload($event, 'image')">
                    <input x-ref="fileInput" type="file" class="hidden" @change="handleFileUpload($event, 'file')">

                    {{-- 文本框 --}}
                    <textarea x-model="newMessage"
                              @keydown.enter.prevent="sendMessage()"
                              class="flex-1 px-2 py-2.5 bg-transparent border-none focus:ring-0 text-primary-900 dark:text-white placeholder-primary-400 max-h-32 resize-none custom-scrollbar"
                              placeholder="Message..." rows="1"></textarea>

                    {{-- 发送按钮 --}}
                    <button @click="sendMessage()" :disabled="!newMessage.trim()"
                            class="w-10 h-10 rounded-full bg-accent-600 text-white flex items-center justify-center shrink-0 hover:bg-accent-700 disabled:opacity-50 transition-all mb-1 shadow-md active:scale-95">
                        <i class="fa-solid fa-paper-plane text-sm"></i>
                    </button>
                </div>

                <div x-show="isRecording" class="text-xs text-red-500 font-bold text-center mt-1 animate-pulse">
                    正在录音... 再次点击麦克风发送
                </div>
            </div>
        </div>
    </main>

    {{-- Logic --}}
    <script>
        function chatSystem() {
            return {
                chats: [],
                ackQueue: [],
                ackTimer: null,
                currentUser: null,
                isOfflineLoaded: false,
                newMessage: '',
                isMobileChatActive: false,

                // 媒体相关状态
                isRecording: false,
                mediaRecorder: null,
                audioChunks: [],

                get sortedChats() {
                    return this.chats.sort((a, b) => b.lastTimestamp - a.lastTimestamp);
                },

                get currentMessages() {
                    return this.currentUser ? this.currentUser.messages : [];
                },

                // ============================
                // 1. 初始化与连接
                // ============================
                async initSystem() {
                    console.log("🚀 System Init");
                    try {
                        // 尝试从内存加载 (SPA跳转)
                        if (window.PelegramIdentity) {
                            await this.loadChatsFromStorage();
                            await this.fetchOfflineMessages();
                        }

                        // 监听解锁事件 (F5刷新)
                        window.addEventListener('identity-restored', async () => {
                            console.log("🔓 Identity Restored");
                            await this.loadChatsFromStorage();
                            await this.fetchOfflineMessages();
                            const startId = @json($startChatId);
                            if (startId) await this.initiateChat(parseInt(startId));
                        });

                        // URL 参数跳转
                        const startId = @json($startChatId);
                        if (startId && window.PelegramIdentity) {
                            await this.initiateChat(parseInt(startId));
                        }

                        // 通知权限
                        if (Notification.permission === 'default') Notification.requestPermission();

                        // WebSocket 监听
                        if (window.Echo) {
                            window.Echo.private('user.{{ auth()->id() }}')
                                .listen('.message.received', async (e) => {
                                    await this.handleIncoming(e);
                                });
                        }

                        // 自动保存监听
                        this.$watch('chats', () => this.saveChatsToStorage());

                        // 注册 Web Push
                        this.enablePushNotifications();

                        // 心跳保活 (防止 Redis 在线状态过期)
                        setInterval(() => this.$wire.keepAlive(), 60 * 1000);

                    } catch (e) {
                        console.error("Init Error:", e);
                    }
                },

                // ============================
                // 2. 消息发送逻辑 (Text + Media)
                // ============================

                // 动作：发送文本
                async sendMessage() {
                    if (!this.newMessage.trim() || !this.currentUser) return;
                    const text = this.newMessage.trim();
                    this.newMessage = '';
                    await this.encryptAndSendRaw(text, 'text');
                },

                // 动作：处理文件上传
                handleFileUpload(event, type) {
                    const file = event.target.files[0];
                    if (!file) return;
                    this.processAndSendFile(file, type, file.name);
                    event.target.value = ''; // Reset
                },

                // 动作：录音开关
                async toggleRecording() {
                    if (this.isRecording) {
                        this.mediaRecorder.stop();
                        this.isRecording = false;
                    } else {
                        try {
                            const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                            this.mediaRecorder = new MediaRecorder(stream);
                            this.audioChunks = [];

                            this.mediaRecorder.ondataavailable = e => this.audioChunks.push(e.data);
                            this.mediaRecorder.onstop = () => {
                                const audioBlob = new Blob(this.audioChunks, { type: 'audio/webm' });
                                this.processAndSendFile(audioBlob, 'audio', 'voice.webm');
                                stream.getTracks().forEach(t => t.stop());
                            };
                            this.mediaRecorder.start();
                            this.isRecording = true;
                        } catch (e) {
                            console.error("Mic Error:", e);
                            alert("无法访问麦克风，请检查权限");
                        }
                    }
                },

                // 核心：处理文件加密上传与发送
                async processAndSendFile(fileObj, type, originalName = 'unknown') {
                    if (!this.currentUser) return;
                    console.log(`🔒 Processing ${type}...`);

                    try {
                        const buffer = await fileObj.arrayBuffer();
                        const fileUint8 = new Uint8Array(buffer);

                        // 生成临时密钥加密文件本身
                        const fileKey = window.nacl.randomBytes(32);
                        const fileNonce = window.nacl.randomBytes(24);
                        const encryptedFile = window.nacl.secretbox(fileUint8, fileNonce, fileKey);

                        // 拼接 Nonce + Ciphertext
                        const finalBuffer = new Uint8Array(fileNonce.length + encryptedFile.length);
                        finalBuffer.set(fileNonce);
                        finalBuffer.set(encryptedFile, fileNonce.length);

                        const uploadBlob = new Blob([finalBuffer]);

                        console.log("📦 准备上传 Blob, 大小:", uploadBlob.size);
                        if (uploadBlob.size === 0) {
                            alert("❌ 错误：加密文件大小为 0，无法上传！");
                            return;
                        }
                        const url = await new Promise((resolve, reject) => {
                            this.$wire.upload('tempEncryptedFile', uploadBlob,
                                () => this.$wire.saveEncryptedFile().then(u => resolve(u)),
                                (err) => reject(err)
                            );
                        });

                        // 构造 Meta 消息
                        const metaContent = JSON.stringify({
                            type: type,
                            url: url,
                            key: window.util.encodeBase64(fileKey),
                            fileName: originalName,
                            mimeType: fileObj.type
                        });

                        // 通过 E2EE 通道发送 Meta 信息
                        await this.encryptAndSendRaw(metaContent, type);

                    } catch (e) {
                        console.error("Media Send Failed:", e);
                        alert("发送失败: " + (e.message || "上传错误"));
                    }
                },

                // 核心：通用加密发送层
                async encryptAndSendRaw(content, msgType = 'text') {
                    // 1. UI 乐观更新
                    const tempId = Date.now();
                    const msgObj = {
                        id: tempId,
                        text: msgType === 'text' ? content : (msgType === 'image' ? '[图片]' : '[文件]'),
                        type: msgType,
                        isMe: true,
                        timestamp: Date.now(),
                        blobUrl: null // 自己发的暂不显示本地预览，简化逻辑
                    };

                    // 如果是媒体，为了体验，自己也去下载解密一遍 (虽然有点浪费，但保证了一致性)
                    if (msgType !== 'text') {
                        // 可以在这里做一个 Promise, 等发送成功后自己处理自己
                        // 简单起见，我们先推上去，然后异步处理
                        this.processMediaMessage(msgObj, content);
                    }

                    this.currentUser.messages.push(msgObj);
                    this.currentUser.lastMessage = msgObj.text;
                    this.currentUser.lastTimestamp = Date.now();
                    this.scrollToBottom();

                    // 2. 加密
                    try {
                        const receiverPubKey = window.util.decodeBase64(this.currentUser.publicKey);
                        const myPrivKey = window.PelegramIdentity.privateKey;
                        const nonce = window.nacl.randomBytes(24);
                        const msgUint8 = window.util.decodeUTF8(content);
                        const encryptedBox = window.nacl.box(msgUint8, nonce, receiverPubKey, myPrivKey);

                        // 3. 发送
                        await this.$wire.sendMessage(
                            this.currentUser.id,
                            window.util.encodeBase64(encryptedBox),
                            window.util.encodeBase64(nonce)
                        );
                    } catch (e) {
                        console.error("Send Error:", e);
                        msgObj.text = "⚠️ 发送失败";
                    }
                },

                // ============================
                // 3. 消息接收与处理
                // ============================
                async handleIncoming(e) {
                    // A. 查找会话
                    let chat = this.chats.find(c => c.id === e.senderId);
                    if (!chat) {
                        const userInfo = e._injectedUserInfo || await this.$wire.getUserInfo(e.senderId);
                        if (!userInfo) return;
                        chat = {
                            id: userInfo.id, nickname: userInfo.nickname, publicKey: userInfo.public_key,
                            messages: [], unread: 0, lastTimestamp: Date.now(), lastMessage: ''
                        };
                        this.chats.push(chat);
                    }

                    // B. 去重
                    const msgTime = e.payload.timestamp || Date.now();
                    if (chat.messages.some(m => Math.abs(m.timestamp - msgTime) < 500)) return;

                    // C. ACK 队列
                    if (e.payload.id) this.pushToAckQueue(e.payload.id);

                    // D. 解密
                    if (!window.PelegramIdentity) return;
                    try {
                        const cipherText = window.util.decodeBase64(e.payload.content);
                        const nonce = window.util.decodeBase64(e.payload.iv);
                        const senderPubKey = window.util.decodeBase64(chat.publicKey);
                        const myPrivKey = window.PelegramIdentity.privateKey;

                        const decrypted = window.nacl.box.open(cipherText, nonce, senderPubKey, myPrivKey);
                        if (!decrypted) throw new Error("Decrypt fail");

                        const decryptedText = window.util.encodeUTF8(decrypted);

                        // E. 构造消息
                        const newMsg = {
                            id: Date.now() + Math.random(),
                            text: decryptedText,
                            isMe: false,
                            timestamp: msgTime,
                            type: 'text',
                            blobUrl: null
                        };

                        // F. 判断是否为媒体
                        if (decryptedText.startsWith('{') && decryptedText.includes('"type":')) {
                            try {
                                await this.processMediaMessage(newMsg, decryptedText);
                                if (newMsg.type === 'image') newMsg.text = '[图片]';
                                else if (newMsg.type === 'audio') newMsg.text = '[语音]';
                                else if (newMsg.type === 'file') newMsg.text = '[文件]';
                            } catch(jsonErr) { /* Not JSON */ }
                        }

                        chat.messages.push(newMsg);
                        chat.lastMessage = newMsg.text;
                        chat.lastTimestamp = msgTime;

                        if (this.currentUser?.id !== chat.id) {
                            chat.unread++;
                            this.playDingSound();
                            this.sendBrowserNotification(chat.nickname, newMsg.text);
                        } else {
                            this.scrollToBottom();
                            this.playDingSound();
                        }
                    } catch (err) {
                        console.error("Incoming Error:", err);
                    }
                },

                // 核心：下载并解密媒体
                async processMediaMessage(msgObj, jsonString) {
                    try {
                        const meta = JSON.parse(jsonString);
                        if (!['image', 'audio', 'file'].includes(meta.type)) return;

                        msgObj.type = meta.type;
                        msgObj.fileName = meta.fileName;

                        const resp = await fetch(meta.url);
                        const buf = await resp.arrayBuffer();
                        const fullData = new Uint8Array(buf);

                        const nonce = fullData.slice(0, 24);
                        const cipher = fullData.slice(24);
                        const key = window.util.decodeBase64(meta.key);

                        const decrypted = window.nacl.secretbox.open(cipher, nonce, key);
                        if (!decrypted) throw new Error("Media Decrypt Failed");

                        const blob = new Blob([decrypted], { type: meta.mimeType || 'application/octet-stream' });
                        msgObj.blobUrl = URL.createObjectURL(blob);

                        // 强制刷新数组以触发 Alpine 响应
                        if (this.currentUser) {
                            const idx = this.currentUser.messages.findIndex(m => m.id === msgObj.id);
                            if (idx !== -1) this.currentUser.messages[idx] = { ...msgObj };
                            this.scrollToBottom();
                        }
                    } catch (e) {
                        console.error("Media Process Error:", e);
                    }
                },

                // ============================
                // 4. 辅助功能 (ACK, Notify, Audio, Push)
                // ============================
                pushToAckQueue(msgId) {
                    if (!msgId || this.ackQueue.includes(msgId)) return;
                    this.ackQueue.push(msgId);
                    if (!this.ackTimer) this.ackTimer = setTimeout(() => this.flushAckQueue(), 2000);
                },

                async flushAckQueue() {
                    if (this.ackQueue.length === 0) return;
                    const ids = [...this.ackQueue];
                    this.ackQueue = [];
                    this.ackTimer = null;
                    try {
                        await this.$wire.markAsDelivered(ids);
                    } catch (e) {
                        this.ackQueue.push(...ids); // Retry
                    }
                },

                async fetchOfflineMessages() {
                    if (this.isOfflineLoaded) return;
                    const pendings = await this.$wire.checkPendingMessages();
                    if (pendings?.length) {
                        console.log(`📥 Loaded ${pendings.length} offline msgs`);
                        for (let msg of pendings) {
                            await this.handleIncoming({
                                senderId: msg.senderId, payload: msg.payload, _injectedUserInfo: msg.senderInfo
                            });
                        }
                    }
                    this.isOfflineLoaded = true;
                },

                // Web Push 注册
                async enablePushNotifications() {
                    try {
                        if (!('serviceWorker' in navigator)) return;
                        const reg = await navigator.serviceWorker.register('/sw.js');
                        const perm = await Notification.requestPermission();
                        if (perm !== 'granted') return;

                        const vapidKey = "{{ env('VAPID_PUBLIC_KEY') }}";
                        if(!vapidKey) return console.warn("Missing VAPID Key");

                        const sub = await reg.pushManager.subscribe({
                            userVisibleOnly: true,
                            applicationServerKey: this.urlBase64ToUint8Array(vapidKey)
                        });

                        await fetch('/push/subscribe', {
                            method: 'POST',
                            body: JSON.stringify(sub),
                            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }
                        });
                        console.log("✅ Push Subscribed");
                    } catch (e) { console.error("Push Error:", e); }
                },

                playDingSound() {
                    try {
                        const AudioContext = window.AudioContext || window.webkitAudioContext;
                        if (!AudioContext) return;
                        const ctx = new AudioContext();
                        const playTone = (freq, decay, vol) => {
                            const osc = ctx.createOscillator();
                            const gain = ctx.createGain();
                            osc.type = 'sine';
                            osc.frequency.setValueAtTime(freq, ctx.currentTime);
                            gain.gain.setValueAtTime(0, ctx.currentTime);
                            gain.gain.linearRampToValueAtTime(vol, ctx.currentTime + 0.01);
                            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + decay);
                            osc.connect(gain);
                            gain.connect(ctx.destination);
                            osc.start();
                            osc.stop(ctx.currentTime + decay);
                        };
                        playTone(1200, 1.2, 0.1);
                        playTone(2400, 0.8, 0.05);
                        setTimeout(() => ctx.close(), 1500);
                    } catch (e) {}
                },

                sendBrowserNotification(sender, text) {
                    if (document.visibilityState === 'visible' || Notification.permission !== "granted") return;
                    const n = new Notification(`来自 ${sender}`, { body: text.startsWith('{') ? '[媒体消息]' : text });
                    n.onclick = () => { window.focus(); n.close(); };
                },

                // 存储相关
                saveChatsToStorage() {
                    if (!window.PelegramIdentity?.derivedKey) return;
                    // 这里简化为存明文到 localStorage，实际生产建议 encryptData
                    localStorage.setItem('pelegram_chats_' + '{{ auth()->id() }}', JSON.stringify(this.chats));
                },

                async loadChatsFromStorage() {
                    const raw = localStorage.getItem('pelegram_chats_' + '{{ auth()->id() }}');
                    if (raw) try { this.chats = JSON.parse(raw); } catch(e){}
                },

                // 工具类
                selectUser(chat) {
                    this.currentUser = chat;
                    this.currentUser.unread = 0;
                    this.isMobileChatActive = true;
                    this.scrollToBottom();
                },
                async initiateChat(userId) {
                    let chat = this.chats.find(c => c.id === userId);
                    if (chat) return this.selectUser(chat);
                    const info = await this.$wire.getUserInfo(userId);
                    if (info) {
                        chat = { id: info.id, nickname: info.nickname, publicKey: info.public_key, messages: [], unread: 0, lastTimestamp: Date.now(), lastMessage: '' };
                        this.chats.push(chat);
                        this.selectUser(chat);
                    }
                },
                closeMobileChat() { this.isMobileChatActive = false; },
                deleteConversation() {
                    if(confirm('Delete?')) {
                        this.chats = this.chats.filter(c => c.id !== this.currentUser.id);
                        this.closeMobileChat();
                    }
                },
                scrollToBottom() {
                    this.$nextTick(() => { const el = document.getElementById('messages-container'); if(el) el.scrollTop = el.scrollHeight; });
                },
                formatTime(ts) {
                    if (!ts) return '';
                    const d = new Date(ts);
                    return d.getHours().toString().padStart(2,'0') + ':' + d.getMinutes().toString().padStart(2,'0');
                },
                getAvatarStr(name) { return name ? name.substring(0, 2).toUpperCase() : '?'; },
                urlBase64ToUint8Array(base64String) {
                    const padding = '='.repeat((4 - base64String.length % 4) % 4);
                    const base64 = (base64String + padding).replace(/\-/g, '+').replace(/_/g, '/');
                    const rawData = window.atob(base64);
                    const outputArray = new Uint8Array(rawData.length);
                    for (let i = 0; i < rawData.length; ++i) outputArray[i] = rawData.charCodeAt(i);
                    return outputArray;
                }
            }
        }
    </script>
</div>
