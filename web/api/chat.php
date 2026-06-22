<?php
/**
 * 聊天 API（代理层）
 *
 * GPT Share - 课题组 ChatGPT 共享平台
 *
 * 此文件负责：
 * 1. 验证用户登录状态
 * 2. 检查用户额度限制
 * 3. 代理请求到 Python 后端
 * 4. 记录使用量
 */

// 加载依赖
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// 检查登录状态
if (!isLoggedIn()) {
    jsonError('请先登录', 401);
}

// 获取操作类型
$action = query('action', '');
$userId = getCurrentUserId();

// 根据操作类型处理请求
switch ($action) {
    case 'new_chat':
        handleNewChat($userId);
        break;

    case 'send':
        handleSend($userId);
        break;

    case 'status':
        handleStatus();
        break;

    case 'conversations':
        handleConversations($userId);
        break;

    case 'messages':
        handleMessages($userId);
        break;

    default:
        jsonError('未知操作', 404);
}

/**
 * 处理新建对话请求
 */
function handleNewChat(int $userId): void
{
    if (!isPost()) {
        jsonError('请求方法不正确');
    }

    // 代理到 Python 后端
    $result = proxyToPython('/api/new_chat', 'POST');

    if ($result['success']) {
        // 在本地记录对话
        $conversationId = Database::insert('conversations', [
            'user_id' => $userId,
            'title'   => '新对话 ' . date('H:i'),
        ]);

        jsonSuccess([
            'conversation_id' => $conversationId,
            'python_result'   => $result['data'],
        ], '新对话已创建');
    } else {
        jsonError($result['message'] ?? '创建对话失败');
    }
}

/**
 * 处理发送消息请求
 */
function handleSend(int $userId): void
{
    if (!isPost()) {
        jsonError('请求方法不正确');
    }

    // 检查额度限制
    $usageCheck = checkUsageLimit($userId);
    if (!$usageCheck['can_send']) {
        jsonError($usageCheck['reason']);
    }

    // 获取请求数据
    $inputJson = file_get_contents('php://input');
    $requestData = json_decode($inputJson, true);

    if (!$requestData) {
        jsonError('请求数据格式错误');
    }

    $prompt = $requestData['prompt'] ?? '';
    $files = $requestData['files'] ?? [];
    $features = $requestData['features'] ?? [];
    $conversationId = $requestData['conversation_id'] ?? null;

    if (empty($prompt) && empty($files)) {
        jsonError('消息内容不能为空');
    }

    // 代理到 Python 后端
    $result = proxyToPython('/api/chat', 'POST', $requestData);

    if ($result['success']) {
        // 记录使用量
        recordUsage($userId, $conversationId);

        // 保存消息到数据库
        if ($conversationId) {
            // 保存用户消息
            Database::insert('messages', [
                'conversation_id' => $conversationId,
                'role'            => 'user',
                'content'         => $prompt,
                'has_images'      => !empty($files),
            ]);

            // 保存助手回复
            $responseText = $result['data']['text'] ?? '';
            $responseImages = $result['data']['images'] ?? [];

            Database::insert('messages', [
                'conversation_id' => $conversationId,
                'role'            => 'assistant',
                'content'         => $responseText,
                'has_images'      => !empty($responseImages),
                'image_data'      => !empty($responseImages) ? json_encode($responseImages) : null,
            ]);

            // 更新对话标题
            if (!empty($prompt)) {
                $title = mb_substr($prompt, 0, 30);
                Database::update('conversations', ['title' => $title], 'id = ?', [$conversationId]);
            }
        }

        // 获取更新后的使用量
        $todayUsage = getTodayUsage($userId);
        $monthUsage = getMonthUsage($userId);
        $user = Database::fetchOne("SELECT daily_limit, monthly_limit FROM users WHERE id = ?", [$userId]);

        jsonSuccess([
            'text'    => $result['data']['text'] ?? '',
            'images'  => $result['data']['images'] ?? [],
            'usage'   => [
                'today'        => $todayUsage,
                'daily_limit'  => $user['daily_limit'],
                'month'        => $monthUsage,
                'monthly_limit' => $user['monthly_limit'],
            ],
        ]);
    } else {
        jsonError($result['message'] ?? '发送消息失败');
    }
}

/**
 * 处理状态查询
 */
function handleStatus(): void
{
    $result = proxyToPython('/api/status', 'GET');

    if ($result['success']) {
        jsonSuccess($result['data']);
    } else {
        jsonError($result['message'] ?? '获取状态失败');
    }
}

/**
 * 处理获取对话列表
 */
function handleConversations(int $userId): void
{
    $conversations = Database::fetchAll(
        "SELECT id, title, created_at, updated_at FROM conversations WHERE user_id = ? AND is_active = TRUE ORDER BY updated_at DESC LIMIT 50",
        [$userId]
    );

    jsonSuccess($conversations);
}

/**
 * 处理获取消息列表
 */
function handleMessages(int $userId): void
{
    $conversationId = query('conversation_id');

    if (!$conversationId) {
        jsonError('缺少对话 ID');
    }

    // 验证对话归属
    $conversation = Database::fetchOne(
        "SELECT id FROM conversations WHERE id = ? AND user_id = ?",
        [$conversationId, $userId]
    );

    if (!$conversation) {
        jsonError('对话不存在或无权限访问', 403);
    }

    $messages = Database::fetchAll(
        "SELECT id, role, content, has_images, image_data, created_at FROM messages WHERE conversation_id = ? ORDER BY created_at ASC",
        [$conversationId]
    );

    // 解析图片数据
    foreach ($messages as &$message) {
        if ($message['image_data']) {
            $message['images'] = json_decode($message['image_data'], true);
            unset($message['image_data']);
        } else {
            $message['images'] = [];
        }
    }

    jsonSuccess($messages);
}

/**
 * 代理请求到 Python 后端
 *
 * @param string $endpoint API 端点
 * @param string $method 请求方法
 * @param array|null $data 请求数据
 * @return array ['success' => bool, 'data' => mixed, 'message' => string]
 */
function proxyToPython(string $endpoint, string $method = 'GET', ?array $data = null): array
{
    $url = PYTHON_BACKEND_URL . $endpoint;

    $ch = curl_init();

    curl_setopt_array($ch, [
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => API_TIMEOUT,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Accept: application/json',
        ],
    ]);

    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        if ($data !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
    }

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);

    curl_close($ch);

    if ($error) {
        logMessage('ERROR', "Python 后端请求失败: {$error}", ['url' => $url]);
        return ['success' => false, 'data' => null, 'message' => '无法连接到后端服务'];
    }

    $responseData = json_decode($response, true);

    if ($httpCode >= 200 && $httpCode < 300) {
        // HTTP success — also check the JSON-level status field from Python backend
        if (isset($responseData['status']) && $responseData['status'] === 'error') {
            $errorMessage = $responseData['message'] ?? '后端处理失败';
            return ['success' => false, 'data' => null, 'message' => $errorMessage];
        }
        return ['success' => true, 'data' => $responseData, 'message' => ''];
    } else {
        $errorMessage = $responseData['message'] ?? '请求失败 (HTTP ' . $httpCode . ')';
        return ['success' => false, 'data' => null, 'message' => $errorMessage];
    }
}
