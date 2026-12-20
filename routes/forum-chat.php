<?php

$GLOBALS['nd_page_key'] = 'forum_chat';
$guest = fchat_guest();
$csrf = fchat_csrf($guest);
$settings = fchat_settings();
$error = '';

$channelSlug = isset($_GET['slug']) ? strtolower(trim((string) $_GET['slug'])) : 'main';
if ($channelSlug === '') {
    $channelSlug = 'main';
}
$channel = fchat_channel_by_slug($channelSlug);
if (!$channel) {
    render_view('error', array(
        'code' => 404,
        'title' => '频道不存在',
        'message' => '这个频道可能已经被删除，回到大厅继续聊吧。',
    ), 'none');
    return;
}
$channelId = (int) $channel['id'];
$navToken = isset($_GET['fct']) ? trim((string) $_GET['fct']) : '';
if ($navToken === '' && !empty($_SERVER['HTTP_X_FCHANNEL_TOKEN'])) {
    $navToken = trim((string) $_SERVER['HTTP_X_FCHANNEL_TOKEN']);
}
$hasChannelPassword = (string) $channel['password'] !== '';
// 页面入口只按 fct / 请求头解锁，不信任长期 Cookie；刷新自然回到密码页。
$channelLocked = $hasChannelPassword && !fchat_channel_token_verify($channel, $navToken);
if (!$channelLocked && $hasChannelPassword && $navToken !== '') {
    // Cookie 只用于 <img>、文件下载等带不了请求头的资源；页面入口不读它。
    fchat_channel_token_set($channel);
}
$channelSettings = fchat_channel_settings($channel, $settings);
$channelUrl = $channelId === 1 ? url('home') : url('fchat/channel', array('slug' => (string) $channel['slug']));

if (isset($_SERVER['REQUEST_METHOD']) && strtoupper((string) $_SERVER['REQUEST_METHOD']) === 'POST') {
    $token = isset($_POST['_csrf']) ? (string) $_POST['_csrf'] : '';
    if ($channelLocked) {
        http_response_code(403);
        $error = '频道已锁定，请先输入频道密码。';
    } elseif (!fchat_verify_csrf($token, $guest)) {
        http_response_code(419);
        $error = '页面已过期，请刷新后重试。';
    } elseif (!fchat_rate_send(client_ip(), $channel)) {
        http_response_code(429);
        $error = '发得太快了，歇一会儿再发。';
    } else {
        $body = isset($_POST['body']) ? (string) $_POST['body'] : '';
        $attachment = isset($_POST['attachment']) ? (int) $_POST['attachment'] : 0;
        $replyTo = isset($_POST['reply_to']) ? (int) $_POST['reply_to'] : 0;
        $sendError = '';
        $id = fchat_send($body, client_ip(), user_agent(), $attachment, $guest, $replyTo, $sendError, $channelId);
        if ($id > 0) {
            redirect($channelUrl . '#m' . $id);
        }
        http_response_code(422);
        $error = $sendError !== '' ? $sendError : '写点什么，或者带一个文件。';
    }
}

fchat_chunk_cleanup(3600);
$channels = fchat_channels(500);
$messages = array();
$lastId = 0;
$count = fchat_count($channelId);
$today = fchat_today_count($channelId);
$lastEvent = 0;
$hasOlder = 0;
$sidebar = array(
    'images' => array(),
    'files' => array(),
    'stats' => fchat_channel_stats($channelId),
);
if (!$channelLocked) {
    if (!empty($channel['secure'])) {
        // 安全频道首屏不输出任何密文，浏览器拿到密钥后再通过轮询接口取消息并解密。
        $messages = array();
        $lastId = 0;
        $lastEvent = fchat_last_event_id($channelId);
        $hasOlder = 0;
        $sidebar = array(
            'images' => array(),
            'files' => array(),
            'stats' => fchat_channel_stats($channelId),
        );
    } else {
        $messages = fchat_latest(40, $channelId);
        foreach ($messages as $__i => $__m) {
            $messages[$__i] = fchat_payload_decorated($__m);
        }
        unset($__i, $__m);
        foreach ($messages as $m) {
            if ((int) $m['id'] > $lastId) {
                $lastId = (int) $m['id'];
            }
        }
        $count = fchat_count($channelId);
        $today = fchat_today_count($channelId);
        $lastEvent = fchat_last_event_id($channelId);
        $hasOlder = count($messages) >= 40;
        $sidebar = fchat_sidebar(18, $channelId);
    }
}
$sidebar['stats']['bytes_text'] = fmt_size((int) $sidebar['stats']['bytes']);
$profile = fchat_profile_payload(fchat_guest_hash($guest), client_ip());
$channelPublic = fchat_channel_public($channel);
$channelToken = $channelLocked ? '' : fchat_channel_token($channel);

render_view('forum_chat', array(
    'title' => '#' . $channel['name'] . ' · ' . ND_PRODUCT,
    'guest_code' => fchat_guest_code($guest),
    'guest_token' => $guest,
    'csrf' => $csrf,
    'profile' => $profile,
    'channel' => $channelPublic,
    'channel_token' => $channelToken,
    'channel_locked' => $channelLocked ? 1 : 0,
    'channels' => $channels,
    'messages' => $messages,
    'last_id' => $lastId,
    'last_event' => $lastEvent,
    'has_older' => $hasOlder,
    'message_count' => $count,
    'today_count' => $today,
    'error' => $error,
    'ws_url' => fchat_ws_url(),
    'file_max_mb' => (int) $channelSettings['max_file_mb'],
    'max_body' => (int) $channelSettings['max_body'],
    'sidebar' => $sidebar,
    'admin_url' => url('admin'),
    'channel_home_url' => $channelUrl,
    'channels_url' => url('api/fchat/channels'),
    'channel_create_url' => url('api/fchat/channel-create'),
    'channel_unlock_url' => url('api/fchat/channel-unlock'),
    'search_url' => url('api/fchat/search'),
    'sidebar_url' => url('api/fchat/sidebar'),
    'around_url' => url('api/fchat/around'),
    'profile_url' => url('api/fchat/profile'),
), 'none');
