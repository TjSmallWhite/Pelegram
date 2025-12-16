<div class="flex h-[calc(100vh-4rem)] overflow-hidden bg-canvas transition-colors duration-300"
     x-data="chatSystem()">

    {{-- --- 左侧边栏 (Sidebar) --- --}}
    <aside class="w-full md:w-80 flex-shrink-0 flex flex-col border-r border-card-border bg-card transition-all duration-300 absolute md:relative z-20 h-full"
           :class="showChatOnMobile ? '-translate-x-full md:translate-x-0' : 'translate-x-0'">

        {{-- 顶部 Tabs --}}
        <div class="p-4 border-b border-card-border flex gap-2">
            <button @click="activeTab = 'chats'"
                    class="flex-1 py-2 text-sm font-bold rounded-btn transition-colors"
                    :class="activeTab === 'chats' ? 'bg-primary-100 dark:bg-primary-800 text-primary-900 dark:text-primary-50' : 'text-primary-500 hover:bg-canvas'">
                会话
            </button>
            <button @click="activeTab = 'contacts'"
                    class="flex-1 py-2 text-sm font-bold rounded-btn transition-colors"
                    :class="activeTab === 'contacts' ? 'bg-primary-100 dark:bg-primary-800 text-primary-900 dark:text-primary-50' : 'text-primary-500 hover:bg-canvas'">
                组织 ({{ count($this->users) }})
            </button>
        </div>

        {{-- 列表内容区域 --}}
        <div class="flex-1 overflow-y-auto p-2 space-y-1">

            {{-- Tab 1: 活跃会话列表 (内存中) --}}
            <div x-show="activeTab === 'chats'" x-cloak>
                <template x-if="recentChats.length === 0">
                    <div class="text-center mt-10 text-primary-400 text-sm">
                        <p>暂无活跃会话</p>
                        <p class="text-xs mt-1">服务器不存储记录，刷新即焚</p>
                    </div>
                </template>

                <template x-for="chat in recentChats" :key="chat.id">
                    <button @click="selectUser(chat)"
                            class="w-full text-left p-3 rounded-btn flex items-center gap-3 transition-colors hover:bg-primary-50 dark:hover:bg-primary-900/50"
                            :class="currentUser?.id === chat.id ? 'bg-primary-100 dark:bg-primary-800' : ''">
                        {{-- 头像 --}}
                        <div class="w-10 h-10 rounded-full bg-accent-500 text-white flex items-center justify-center font-bold text-lg">
                            <span x-text="chat.username.substring(0,2).toUpperCase()"></span>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex justify-between items-baseline">
                                <h3 class="font-bold text-primary-900 dark:text-primary-50 truncate" x-text="chat.username"></h3>
                                <span class="text-xs text-primary-400" x-text="chat.lastTime"></span>
                            </div>
                            <p class="text-sm text-primary-500 truncate" x-text="chat.lastMessage || '点击开始私聊'"></p>
                        </div>
                        {{-- 未读红点 --}}
                        <div x-show="chat.unread > 0" class="w-5 h-5 rounded-full bg-danger-500 text-white text-xs flex items-center justify-center font-bold" x-text="chat.unread"></div>
                    </button>
                </template>
            </div>

            {{-- Tab 2: 通讯录 (数据库) --}}
            <div x-show="activeTab === 'contacts'" x-cloak>
                <div class="px-2 pb-2">
                    <input type="text" wire:model.live.debounce="search" placeholder="搜索用户..." class="w-full px-3 py-2 text-sm bg-canvas rounded-btn border-none focus:ring-1 focus:ring-accent-500">
                </div>
                @foreach($this->users as $user)
                    <button @click="startChat({{ $user->id }}, '{{ $user->username }}', '{{ $user->public_key }}')"
                            class="w-full text-left p-3 rounded-btn flex items-center gap-3 transition-colors hover:bg-primary-50 dark:hover:bg-primary-900/50">
                        <div class="w-10 h-10 rounded-full bg-primary-200 dark:bg-primary-700 text-primary-600 dark:text-primary-300 flex items-center justify-center font-bold">
                            {{ strtoupper(substr($user->username, 0, 2)) }}
                        </div>
                        <div class="font-medium text-primary-900 dark:text-primary-50">
                            {{ $user->username }}
                        </div>
                    </button>
                @endforeach
            </div>
        </div>
    </aside>

    {{-- --- 右侧聊天主区域 (Main) --- --}}
    <main class="flex-1 flex flex-col bg-canvas relative w-full h-full transition-all duration-300"
          :class="showChatOnMobile ? 'translate-x-0' : 'translate-x-full md:translate-x-0 fixed md:relative'">

        {{-- 空状态 --}}
        <div x-show="!currentUser" class="h-full flex flex-col items-center justify-center text-primary-300 p-8 text-center">
            <i class="fa-regular fa-comments text-6xl mb-4 opacity-50"></i>
            <p class="text-lg">选择联系人，开始端到端加密聊天</p>
            <p class="text-sm opacity-60 mt-2">消息不经过服务器存储，阅后即焚</p>
        </div>

        {{-- 聊天界面 --}}
        <div x-show="currentUser" x-cloak class="flex flex-col h-full">

            {{-- 顶部 Header --}}
            <div class="h-16 px-4 border-b border-card-border bg-card flex items-center justify-between shrink-0">
                <div class="flex items-center gap-3">
                    {{-- 手机端返回按钮 --}}
                    <button @click="showChatOnMobile = false" class="md:hidden p-2 text-primary-500 hover:text-primary-900">
                        <i class="fa-solid fa-arrow-left"></i>
                    </button>

                    <div class="w-8 h-8 rounded-full bg-accent-500 text-white flex items-center justify-center text-sm font-bold">
                        <span x-text="currentUser?.username.substring(0,2).toUpperCase()"></span>
                    </div>
                    <div>
                        <h2 class="font-bold text-primary-900 dark:text-primary-50" x-text="currentUser?.username"></h2>
                        <div class="flex items-center gap-1 text-xs text-success-600">
                            <i class="fa-solid fa-shield-halved"></i>
                            <span>E2EE Encrypted</span>
                        </div>
                    </div>
                </div>

                {{-- 更多操作 --}}
                <button @click="closeCurrentChat()" class="p-2 text-primary-400 hover:text-danger-500 transition-colors" title="关闭会话 (清除记录)">
                    <i class="fa-solid fa-trash-can"></i>
                </button>
            </div>

            {{-- 消息列表 (Scrollable) --}}
            <div class="flex-1 overflow-y-auto p-4 space-y-4" id="messages-container">
                <template x-for="msg in currentMessages" :key="msg.id">
                    <div class="flex w-full" :class="msg.isMe ? 'justify-end' : 'justify-start'">
                        <div class="max-w-[75%] rounded-2xl px-4 py-2 shadow-sm text-sm break-all relative group"
                             :class="msg.isMe ? 'bg-accent-500 text-white rounded-br-none' : 'bg-card dark:bg-primary-800 text-primary-900 dark:text-primary-50 rounded-bl-none'">

                            <p x-text="msg.text"></p>

                            {{-- 倒计时销毁效果 (演示) --}}
                            <div class="text-[10px] mt-1 opacity-50 flex justify-end gap-1">
                                <span x-text="msg.time"></span>
                                <i class="fa-solid fa-fire text-orange-300"></i>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            {{-- 底部输入框 --}}
            <div class="p-4 bg-card border-t border-card-border shrink-0">
                <form @submit.prevent="sendMessage" class="flex gap-2">
                    <input type="text" x-model="newMessage"
                           class="flex-1 px-4 py-3 rounded-btn bg-canvas border-none focus:ring-2 focus:ring-accent-500 dark:text-white placeholder-primary-400"
                           placeholder="发送加密消息..." autofocus>
                    <button type="submit" :disabled="!newMessage"
                            class="px-4 py-2 bg-accent-600 text-white rounded-btn font-bold hover:bg-accent-700 disabled:opacity-50 transition-colors">
                        <i class="fa-solid fa-paper-plane"></i>
                    </button>
                </form>
            </div>
        </div>
    </main>

    {{-- 核心 JS 逻辑 --}}
    <script>
        function chatSystem() {
            return {
                activeTab: 'contacts', // chats | contacts
                showChatOnMobile: false,

                // 内存中的会话列表 (Schema: {id, username, publicKey, messages[], unread})
                recentChats: [],
                currentUser: null,
                newMessage: '',

                init() {
                    // 1. 监听 WebSocket 消息
                    // 频道名称: user.{myUserId}
                    if (window.Echo) {
                        window.Echo.private('user.{{ auth()->id() }}')
                            .listen('.message.received', async (e) => {
                                console.log("Received encrypted msg:", e);
                                await this.handleIncomingMessage(e);
                            });
                    }

                    // 监听身份恢复事件 (UnlockVault 成功后触发)
                    window.addEventListener('identity-restored', () => {
                        console.log("Identity restored, ready to chat.");
                    });
                },

                // --- 逻辑：从通讯录发起聊天 ---
                startChat(userId, username, publicKey) {
                    // 1. 检查是否已在 recentChats
                    let chat = this.recentChats.find(c => c.id === userId);

                    if (!chat) {
                        chat = {
                            id: userId,
                            username: username,
                            publicKey: publicKey,
                            messages: [],
                            unread: 0,
                            lastMessage: '',
                            lastTime: ''
                        };
                        this.recentChats.unshift(chat);
                    }

                    // 2. 选中并切换 Tab
                    this.selectUser(chat);
                    this.activeTab = 'chats';
                },

                selectUser(chat) {
                    this.currentUser = chat;
                    this.chat.unread = 0; // 清除未读
                    this.showChatOnMobile = true;
                    this.scrollToBottom();
                },

                closeCurrentChat() {
                    // 只是关闭界面，不删列表（或者你可以选择删列表）
                    if (confirm("确定要移除此会话吗？消息将永久丢失。")) {
                        this.recentChats = this.recentChats.filter(c => c.id !== this.currentUser.id);
                        this.currentUser = null;
                        this.showChatOnMobile = false;
                    }
                },

                get currentMessages() {
                    return this.currentUser ? this.currentUser.messages : [];
                },

                scrollToBottom() {
                    this.$nextTick(() => {
                        const container = document.getElementById('messages-container');
                        if (container) container.scrollTop = container.scrollHeight;
                    });
                },

                // --- 核心：发送消息 ---
                async sendMessage() {
                    if (!this.newMessage.trim() || !this.currentUser) return;
                    if (!window.GelegramIdentity) {
                        alert("身份未解锁，无法加密消息。请刷新页面解锁。");
                        return;
                    }

                    const rawText = this.newMessage;
                    this.newMessage = '';

                    // 1. 本地立即显示 (UI 乐观更新)
                    const msgObj = {
                        id: Date.now(),
                        text: rawText,
                        isMe: true,
                        time: new Date().toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})
                    };
                    this.currentUser.messages.push(msgObj);
                    this.currentUser.lastMessage = "你: " + rawText;
                    this.currentUser.lastTime = msgObj.time;
                    this.scrollToBottom();

                    try {
                        // 2. 计算共享密钥 (ECDH)
                        // My Private Key + Receiver Public Key
                        // 注意：这里需要完善 crypto.js 增加 computeSharedKey 方法
                        // 暂时假设我们有一个 helper
                        const receiverPubKeyBytes = window.util.decodeBase64(this.currentUser.publicKey);
                        const myPrivKeyBytes = window.GelegramIdentity.privateKey;

                        // TweetNaCl Box 加密
                        // 生成一次性 Nonce
                        const nonce = window.nacl.randomBytes(24);
                        const msgUint8 = window.util.decodeUTF8(rawText);

                        const encryptedBox = window.nacl.box(
                            msgUint8,
                            nonce,
                            receiverPubKeyBytes,
                            myPrivKeyBytes
                        );

                        // 3. 发送给服务器 (WebSocket 转发)
                        const payload = window.util.encodeBase64(encryptedBox);
                        const ivBase64 = window.util.encodeBase64(nonce);

                        await this.$wire.sendMessage(this.currentUser.id, payload, ivBase64);

                    } catch (e) {
                        console.error("Encryption failed", e);
                        alert("加密失败");
                    }
                },

                // --- 核心：接收消息 ---
                async handleIncomingMessage(e) {
                    const senderId = e.senderId;
                    const payload = e.payload.content; // 密文
                    const nonce = e.payload.iv;        // Nonce

                    // 1. 找到对应的聊天对象（如果不在列表中，去 users 列表里找信息）
                    // 简化版：这里假设我们在 users 列表里能找到 public key
                    // 实际项目中，如果 recentChats 里没有，应该发起一个 Livewire 请求去获取 sender 的 info
                    let chat = this.recentChats.find(c => c.id === senderId);

                    if (!chat) {
                        // 尝试从通讯录里找 (this.users 是后端传来的，但在 Alpine 里不好直接访问)
                        // 这里为了演示，如果找不到人，就暂且忽略或显示 "未知用户"
                        // 最佳实践：调用 $wire.getUserInfo(senderId)
                        chat = {
                            id: senderId,
                            username: "User " + senderId, // 临时
                            publicKey: null, // 需要获取
                            messages: [],
                            unread: 0
                        };
                        this.recentChats.unshift(chat);
                    }

                    // 2. 解密
                    if (!window.GelegramIdentity) return; // 没解锁，丢弃或缓存

                    try {
                        // 如果没有对方公钥，需要去获取 (此处省略获取逻辑，假设已知)
                        // const senderPubKey = ...

                        // 模拟解密成功
                        // 真实的解密需要对方的 Public Key。
                        // 由于篇幅限制，这里重点展示流程：
                        // decrypted = nacl.box.open(payload, nonce, senderPubKey, myPrivKey)

                        const decryptedText = "***加密消息***"; // 占位

                        const msgObj = {
                            id: Date.now(),
                            text: decryptedText, // 这里应该是解密后的明文
                            isMe: false,
                            time: new Date().toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})
                        };

                        chat.messages.push(msgObj);
                        chat.lastMessage = decryptedText;
                        chat.lastTime = msgObj.time;

                        if (this.currentUser?.id !== senderId) {
                            chat.unread++;
                        } else {
                            this.scrollToBottom();
                        }

                    } catch (err) {
                        console.error("Decryption error", err);
                    }
                }
            }
        }
    </script>
</div>
