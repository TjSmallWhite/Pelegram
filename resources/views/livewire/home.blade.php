<div class="flex h-[calc(100vh-4rem)] md:h-[calc(100vh-5rem)] overflow-hidden bg-canvas transition-colors duration-300 relative"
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
            <a href="{{ route('contacts') }}" wire:navigate class="w-8 h-8 rounded-full bg-primary-100 dark:bg-primary-800 text-accent-600 flex items-center justify-center hover:bg-accent-500 hover:text-white transition-colors">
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
                    <a href="{{ route('contacts') }}" wire:navigate class="mt-2 text-accent-600 hover:underline">发起新聊天</a>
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
                            {{-- 显示 Nickname --}}
                            <h3 class="font-bold text-primary-900 dark:text-primary-50 truncate text-base" x-text="chat.nickname"></h3>
                            <span class="text-xs text-primary-400 font-medium" x-text="formatTime(chat.lastTimestamp)"></span>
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
    <main class="flex-1 flex flex-col bg-canvas h-full transition-all duration-300 absolute md:relative z-30 w-full md:w-auto"
          :class="isMobileChatActive ? 'translate-x-0' : 'translate-x-full md:translate-x-0'">

        {{-- 空状态 (PC端未选中时) --}}
        <div x-show="!currentUser" class="hidden md:flex h-full flex-col items-center justify-center text-primary-300">
            <div class="w-24 h-24 bg-primary-100 dark:bg-primary-900 rounded-full flex items-center justify-center mb-6 animate-pulse">
                <i class="fa-solid fa-shield-halved text-4xl text-accent-500"></i>
            </div>
            <p class="text-xl font-bold text-primary-700 dark:text-primary-200">Pelegram E2EE</p>
            <p class="text-sm mt-2">选择一个联系人开始加密聊天</p>
        </div>

        {{-- 聊天窗口 --}}
        <div x-show="currentUser" class="flex flex-col h-full w-full">

            {{-- Header --}}
            <header class="h-16 px-4 bg-card/80 backdrop-blur-md border-b border-card-border flex items-center justify-between shrink-0 sticky top-0 z-40">
                <div class="flex items-center gap-3">
                    {{-- Mobile Back Button --}}
                    <button @click="closeMobileChat()" class="md:hidden p-2 -ml-2 text-primary-500 hover:text-primary-900">
                        <i class="fa-solid fa-chevron-left text-lg"></i>
                    </button>

                    <div class="w-9 h-9 rounded-full bg-accent-500 text-white flex items-center justify-center font-bold shadow-sm">
                        <span x-text="getAvatarStr(currentUser?.nickname)"></span>
                    </div>
                    <div>
                        <h2 class="font-bold text-primary-900 dark:text-primary-50 leading-tight" x-text="currentUser?.nickname"></h2>
                        <div class="flex items-center gap-1.5 text-xs text-success-600 font-medium">
                            <span class="relative flex h-2 w-2">
                              <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-success-400 opacity-75"></span>
                              <span class="relative inline-flex rounded-full h-2 w-2 bg-success-500"></span>
                            </span>
                            Encrypted
                        </div>
                    </div>
                </div>

                {{-- Close / Delete --}}
                <button @click="deleteConversation()" class="w-8 h-8 rounded-full hover:bg-danger-50 hover:text-danger-500 text-primary-400 transition-colors flex items-center justify-center">
                    <i class="fa-regular fa-trash-can"></i>
                </button>
            </header>

            {{-- Messages Area --}}
            <div class="flex-1 overflow-y-auto p-4 space-y-3 custom-scrollbar" id="messages-container">
                <template x-for="msg in currentMessages" :key="msg.id">
                    <div class="flex w-full animate-in slide-in-from-bottom-2 duration-200"
                         :class="msg.isMe ? 'justify-end' : 'justify-start'">

                        <div class="max-w-[80%] md:max-w-[65%] rounded-2xl px-4 py-2.5 shadow-sm text-[15px] break-words relative group leading-relaxed"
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
                <form @submit.prevent="sendMessage" class="flex items-end gap-2 bg-canvas p-1.5 rounded-[1.25rem] border border-card-border focus-within:border-accent-500 focus-within:ring-1 focus-within:ring-accent-500 transition-all">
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
                chats: [], // [{id, username, nickname, publicKey, messages:[], unread:0, lastTimestamp:0, lastMessage:''}]
                currentUser: null,
                newMessage: '',
                isMobileChatActive: false, // 控制手机端视图切换

                // Computed: 排序后的列表
                get sortedChats() {
                    return this.chats.sort((a, b) => b.lastTimestamp - a.lastTimestamp);
                },

                get currentMessages() {
                    return this.currentUser ? this.currentUser.messages : [];
                },

                async initSystem() {
                    // 1. 检查 URL 是否有 ?chat_with=123 (从通讯录跳转过来)
                    const startId = @json($startChatId);
                    if (startId) {
                        await this.initiateChat(parseInt(startId));
                    }

                    // 2. 监听 WebSocket
                    if (window.Echo) {
                        window.Echo.private('user.{{ auth()->id() }}')
                            .listen('.message.received', async (e) => {
                                await this.handleIncoming(e);
                            });
                    }

                    // 3. PC端自动选择第一个 (如果列表不为空)
                    this.$watch('chats', (val) => {
                        if (val.length > 0 && !this.currentUser && window.innerWidth >= 768) {
                            this.selectUser(val[0]);
                        }
                    });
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
                            username: userInfo.username,
                            nickname: userInfo.nickname, // 使用后端返回的 Nickname
                            publicKey: userInfo.publicKey,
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
                    if (!this.newMessage.trim() || !this.currentUser) return;
                    if (!window.PelegramIdentity) return alert("Keys locked. Refresh.");

                    const text = this.newMessage.trim();
                    this.newMessage = '';

                    // Optimistic UI
                    const msg = {
                        id: Date.now(),
                        text: text,
                        isMe: true,
                        timestamp: Date.now()
                    };
                    this.currentUser.messages.push(msg);
                    this.currentUser.lastMessage = "你: " + text;
                    this.currentUser.lastTimestamp = Date.now();
                    this.scrollToBottom();

                    // Encrypt & Send
                    try {
                        // [加密逻辑与之前相同，省略重复代码以节省空间]
                        // 需要引用 PelegramCrypto.encrypt...
                        const receiverPubKey = window.util.decodeBase64(this.currentUser.publicKey);
                        const myPrivKey = window.PelegramIdentity.privateKey;
                        const nonce = window.nacl.randomBytes(24);
                        const msgUint8 = window.util.decodeUTF8(text);
                        const encryptedBox = window.nacl.box(msgUint8, nonce, receiverPubKey, myPrivKey);

                        await this.$wire.sendMessage(
                            this.currentUser.id,
                            window.util.encodeBase64(encryptedBox),
                            window.util.encodeBase64(nonce)
                        );
                    } catch (e) {
                        console.error(e);
                        msg.text = "⚠️ 发送失败";
                    }
                },

                // --- 动作：接收 ---
                async handleIncoming(e) {
                    // 1. 查找或创建会话
                    let chat = this.chats.find(c => c.id === e.senderId);
                    if (!chat) {
                        // 陌生人：拉取信息
                        const userInfo = await this.$wire.getUserInfo(e.senderId);
                        if (!userInfo) return; // 用户不存在

                        chat = {
                            id: userInfo.id,
                            username: userInfo.username,
                            nickname: userInfo.nickname,
                            publicKey: userInfo.publicKey,
                            messages: [],
                            unread: 0,
                            lastTimestamp: Date.now(),
                            lastMessage: ''
                        };
                        this.chats.push(chat);
                    }

                    // 2. 解密
                    if (!window.PelegramIdentity) return; // 没私钥，忽略

                    try {
                        // [解密逻辑]
                        // const decrypted = ...
                        // 这里只是模拟解密成功
                        const decryptedText = "收到一条加密消息 (待完善解密JS)";

                        chat.messages.push({
                            id: Date.now(),
                            text: decryptedText,
                            isMe: false,
                            timestamp: Date.now() // 使用当前时间或 e.payload.timestamp
                        });

                        chat.lastMessage = decryptedText;
                        chat.lastTimestamp = Date.now();

                        if (this.currentUser?.id !== chat.id) {
                            chat.unread++;
                        } else {
                            this.scrollToBottom();
                        }
                    } catch (err) {
                        console.error(err);
                    }
                },

                // --- 辅助 ---
                closeMobileChat() {
                    this.isMobileChatActive = false;
                    this.currentUser = null; // 可选：如果不清空，PC端会保持选中
                },

                deleteConversation() {
                    if(!confirm('Delete chat?')) return;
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
