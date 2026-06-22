<?php
/**
 * 主页面 - 聊天界面
 *
 * GPT Share - 课题组 ChatGPT 共享平台
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

// 要求登录
requireLogin();

$currentUser = getCurrentUser();
$todayUsage = getTodayUsage($currentUser['id']);
$monthUsage = getMonthUsage($currentUser['id']);
?>
<!DOCTYPE html>
<html lang="zh-CN" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo escape(APP_NAME); ?> - ChatGPT</title>
    <script src="https://unpkg.com/vue@3/dist/vue.global.prod.js"></script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/marked/marked.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');

        body { font-family: 'Inter', sans-serif; }
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-thumb { background: #c1c1c1; border-radius: 3px; }
        .dark ::-webkit-scrollbar-thumb { background: #424242; }
    </style>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        chatBg: '#212121',
                        sidebarBg: '#171717',
                        bubbleBg: '#2f2f2f',
                    }
                }
            }
        }
    </script>
</head>
<body class="h-full bg-white dark:bg-chatBg">
    <div id="app" class="h-full" v-cloak>
        <div class="h-full flex overflow-hidden">
            <!-- 左侧边栏 -->
            <aside v-show="sidebarOpen" class="w-[260px] bg-gray-50 dark:bg-sidebarBg flex flex-col h-full border-r border-gray-200 dark:border-white/10 shrink-0">
                <!-- 侧边栏头部 -->
                <div class="p-4 flex items-center justify-between border-b border-gray-200 dark:border-white/10">
                    <div class="flex items-center gap-2">
                        <i class="fas fa-robot text-green-500"></i>
                        <span class="font-semibold"><?php echo escape(APP_NAME); ?></span>
                    </div>
                    <button @click="sidebarOpen = false" class="text-gray-500 hover:text-gray-700 dark:hover:text-gray-300">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <!-- 新建对话按钮 -->
                <div class="p-3">
                    <button @click="newChat" class="w-full flex items-center gap-2 px-3 py-2 rounded-lg border border-gray-300 dark:border-white/20 hover:bg-gray-100 dark:hover:bg-white/10 transition">
                        <i class="fas fa-plus"></i>
                        <span>新对话</span>
                    </button>
                </div>

                <!-- 对话列表 -->
                <div class="flex-1 overflow-y-auto px-3">
                    <div v-for="conv in conversations" :key="conv.id"
                         @click="selectConversation(conv.id)"
                         :class="['p-3 rounded-lg cursor-pointer mb-1 transition flex justify-between items-center',
                                  currentConvId === conv.id ? 'bg-gray-200 dark:bg-white/10' : 'hover:bg-gray-100 dark:hover:bg-white/5']">
                        <span class="truncate text-sm">{{ conv.title }}</span>
                        <button @click.stop="deleteConversation(conv.id)" class="opacity-0 group-hover:opacity-100 text-gray-400 hover:text-red-500">
                            <i class="fas fa-trash text-xs"></i>
                        </button>
                    </div>
                </div>

                <!-- 侧边栏底部：用户信息 -->
                <div class="p-4 border-t border-gray-200 dark:border-white/10">
                    <a href="<?php echo url('/profile.php'); ?>" class="flex items-center justify-between mb-2 hover:bg-gray-100 dark:hover:bg-white/5 rounded-lg p-2 -m-2 transition">
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 rounded-full bg-green-500 text-white flex items-center justify-center font-bold text-sm">
                                <?php echo strtoupper(substr($currentUser['display_name'] ?? $currentUser['username'], 0, 1)); ?>
                            </div>
                            <div>
                                <div class="text-sm font-medium"><?php echo escape($currentUser['display_name'] ?? $currentUser['username']); ?></div>
                                <div class="text-xs text-gray-500"><?php echo $currentUser['role'] === 'admin' ? '管理员' : '用户'; ?></div>
                            </div>
                        </div>
                        <i class="fas fa-chevron-right text-xs text-gray-400"></i>
                    </a>
                    <div class="flex justify-end mb-2">
                        <a href="<?php echo url('/logout.php'); ?>" class="text-gray-400 hover:text-red-500 text-xs" title="退出登录">
                            <i class="fas fa-sign-out-alt"></i> 退出
                        </a>
                    </div>
                    <!-- 用量统计 -->
                    <div class="text-xs text-gray-500 space-y-1">
                        <div class="flex justify-between">
                            <span>今日消息</span>
                            <span><?php echo $todayUsage; ?> / <?php echo $currentUser['daily_limit'] ?: '∞'; ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span>本月消息</span>
                            <span><?php echo $monthUsage; ?> / <?php echo $currentUser['monthly_limit'] ?: '∞'; ?></span>
                        </div>
                    </div>
                    <?php if ($currentUser['role'] === 'admin'): ?>
                    <a href="<?php echo url('/admin/'); ?>" class="mt-2 w-full flex items-center justify-center gap-2 px-3 py-1.5 rounded-lg bg-gray-200 dark:bg-white/10 hover:bg-gray-300 dark:hover:bg-white/20 transition text-sm">
                        <i class="fas fa-cog"></i>
                        <span>管理后台</span>
                    </a>
                    <?php endif; ?>
                </div>
            </aside>

            <!-- 主聊天区域 -->
            <main class="flex-1 flex flex-col h-full overflow-hidden">
                <!-- 顶部栏 -->
                <header class="h-14 flex items-center justify-between px-4 border-b border-gray-200 dark:border-white/10 shrink-0">
                    <div class="flex items-center gap-3">
                        <button v-if="!sidebarOpen" @click="sidebarOpen = true" class="text-gray-500 hover:text-gray-700 dark:hover:text-gray-300">
                            <i class="fas fa-bars"></i>
                        </button>
                        <h1 class="text-lg font-semibold">{{ currentConversation?.title || '新对话' }}</h1>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs px-2 py-1 rounded bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400">
                            <i class="fas fa-circle text-[8px] mr-1"></i>已连接
                        </span>
                    </div>
                </header>

                <!-- 消息区域 -->
                <div ref="messagesContainer" class="flex-1 overflow-y-auto p-4 space-y-4">
                    <!-- 空状态 -->
                    <div v-if="!currentMessages.length" class="h-full flex flex-col items-center justify-center text-gray-400">
                        <i class="fas fa-robot text-6xl mb-4"></i>
                        <h2 class="text-2xl font-semibold mb-2 text-gray-600 dark:text-gray-300">开始新对话</h2>
                        <p class="text-sm">输入您的问题，开始与 ChatGPT 对话</p>
                    </div>

                    <!-- 消息列表 -->
                    <div v-for="(msg, idx) in currentMessages" :key="idx" class="flex gap-3 max-w-3xl mx-auto">
                        <!-- 头像 -->
                        <div class="shrink-0 w-8 h-8 rounded-full flex items-center justify-center"
                             :class="msg.role === 'user' ? 'bg-blue-500' : 'bg-green-500'">
                            <i :class="msg.role === 'user' ? 'fas fa-user' : 'fas fa-robot'" class="text-white text-sm"></i>
                        </div>
                        <!-- 内容 -->
                        <div class="flex-1 min-w-0">
                            <div class="font-medium text-sm mb-1" :class="msg.role === 'user' ? 'text-blue-600' : 'text-green-600'">
                                {{ msg.role === 'user' ? '你' : 'ChatGPT' }}
                            </div>
                            <div class="prose dark:prose-invert max-w-none" v-html="renderMarkdown(msg.content)"></div>
                            <!-- 图片 -->
                            <div v-if="msg.images && msg.images.length" class="mt-3 grid grid-cols-2 gap-2">
                                <img v-for="img in msg.images" :key="img" :src="'data:image/png;base64,' + img"
                                     class="rounded-lg max-h-64 object-contain border border-gray-200 dark:border-white/10">
                            </div>
                        </div>
                    </div>

                    <!-- 加载中 -->
                    <div v-if="loading" class="flex gap-3 max-w-3xl mx-auto">
                        <div class="w-8 h-8 rounded-full bg-green-500 flex items-center justify-center">
                            <i class="fas fa-robot text-white text-sm"></i>
                        </div>
                        <div class="flex-1">
                            <div class="font-medium text-sm mb-1 text-green-600">ChatGPT</div>
                            <div class="flex items-center gap-2 text-gray-500">
                                <i class="fas fa-spinner fa-spin"></i>
                                <span>正在思考...</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 输入区域 -->
                <div class="p-4 border-t border-gray-200 dark:border-white/10">
                    <div class="max-w-3xl mx-auto">
                        <div class="flex gap-2">
                            <textarea v-model="inputText"
                                      @keydown.enter.exact.prevent="sendMessage"
                                      placeholder="输入消息... (Enter 发送，Shift+Enter 换行)"
                                      rows="1"
                                      class="flex-1 resize-none rounded-xl border border-gray-300 dark:border-white/20 bg-white dark:bg-bubbleBg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-green-500 dark:text-white"
                                      style="max-height: 200px;"></textarea>
                            <button @click="sendMessage"
                                    :disabled="loading || !inputText.trim()"
                                    class="px-4 py-2 rounded-xl bg-green-500 text-white hover:bg-green-600 disabled:opacity-50 disabled:cursor-not-allowed transition">
                                <i class="fas fa-paper-plane"></i>
                            </button>
                        </div>
                        <div class="mt-2 text-xs text-gray-400 text-center">
                            ChatGPT 可能会犯错。请核对重要信息。
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script>
        const { createApp, ref, computed, onMounted, nextTick, watch } = Vue;

        createApp({
            setup() {
                // 状态
                const sidebarOpen = ref(true);
                const inputText = ref('');
                const loading = ref(false);
                const conversations = ref([]);
                const currentConvId = ref(null);
                const messages = ref({});
                const messagesContainer = ref(null);

                // API 基础路径
                const API_BASE = '<?php echo url("/api"); ?>';

                // 当前对话
                const currentConversation = computed(() =>
                    conversations.value.find(c => c.id === currentConvId.value)
                );

                // 当前消息列表
                const currentMessages = computed(() =>
                    messages.value[currentConvId.value] || []
                );

                // 滚动到底部
                const scrollToBottom = () => {
                    nextTick(() => {
                        if (messagesContainer.value) {
                            messagesContainer.value.scrollTop = messagesContainer.value.scrollHeight;
                        }
                    });
                };

                // 渲染 Markdown
                const renderMarkdown = (text) => {
                    if (!text) return '';
                    return marked.parse(text);
                };

                // 加载对话列表
                const loadConversations = async () => {
                    try {
                        const res = await fetch(`${API_BASE}/chat.php?action=conversations`);
                        const data = await res.json();
                        if (data.success) {
                            conversations.value = data.data;
                            if (!currentConvId.value && data.data.length > 0) {
                                selectConversation(data.data[0].id);
                            }
                        }
                    } catch (e) {
                        console.error('加载对话列表失败:', e);
                    }
                };

                // 加载消息
                const loadMessages = async (convId) => {
                    try {
                        const res = await fetch(`${API_BASE}/chat.php?action=messages&conversation_id=${convId}`);
                        const data = await res.json();
                        if (data.success) {
                            messages.value[convId] = data.data;
                        }
                    } catch (e) {
                        console.error('加载消息失败:', e);
                    }
                };

                // 选择对话
                const selectConversation = async (id) => {
                    currentConvId.value = id;
                    if (!messages.value[id]) {
                        await loadMessages(id);
                    }
                    scrollToBottom();
                };

                // 新建对话
                const newChat = async () => {
                    try {
                        const res = await fetch(`${API_BASE}/chat.php?action=new_chat`, { method: 'POST' });
                        const data = await res.json();
                        if (data.success) {
                            const convId = data.data.conversation_id;
                            conversations.value.unshift({
                                id: convId,
                                title: '新对话',
                                created_at: new Date().toISOString()
                            });
                            messages.value[convId] = [];
                            currentConvId.value = convId;
                        }
                    } catch (e) {
                        console.error('新建对话失败:', e);
                    }
                };

                // 删除对话
                const deleteConversation = async (id) => {
                    if (!confirm('确定删除这个对话吗？')) return;
                    conversations.value = conversations.value.filter(c => c.id !== id);
                    if (currentConvId.value === id) {
                        currentConvId.value = conversations.value[0]?.id || null;
                    }
                    delete messages.value[id];
                };

                // 发送消息
                const sendMessage = async () => {
                    const text = inputText.value.trim();
                    if (!text || loading.value) return;

                    // 确保有对话
                    if (!currentConvId.value) {
                        await newChat();
                    }

                    const convId = currentConvId.value;

                    // 添加用户消息到界面
                    if (!messages.value[convId]) {
                        messages.value[convId] = [];
                    }
                    messages.value[convId].push({ role: 'user', content: text });
                    inputText.value = '';
                    loading.value = true;
                    scrollToBottom();

                    try {
                        const res = await fetch(`${API_BASE}/chat.php?action=send`, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({
                                prompt: text,
                                conversation_id: convId
                            })
                        });

                        const data = await res.json();

                        if (data.success) {
                            messages.value[convId].push({
                                role: 'assistant',
                                content: data.data.text,
                                images: data.data.images || []
                            });

                            // 更新对话标题
                            const conv = conversations.value.find(c => c.id === convId);
                            if (conv && conv.title === '新对话') {
                                conv.title = text.substring(0, 30);
                            }
                        } else {
                            messages.value[convId].push({
                                role: 'assistant',
                                content: `❌ 错误: ${data.message}`,
                                images: []
                            });
                        }
                    } catch (e) {
                        messages.value[convId].push({
                            role: 'assistant',
                            content: `❌ 网络错误: ${e.message}`,
                            images: []
                        });
                    } finally {
                        loading.value = false;
                        scrollToBottom();
                    }
                };

                // 初始化
                onMounted(() => {
                    loadConversations();
                });

                return {
                    sidebarOpen,
                    inputText,
                    loading,
                    conversations,
                    currentConvId,
                    currentConversation,
                    currentMessages,
                    messagesContainer,
                    renderMarkdown,
                    selectConversation,
                    newChat,
                    deleteConversation,
                    sendMessage
                };
            }
        }).mount('#app');
    </script>
</body>
</html>
