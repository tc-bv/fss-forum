<?php

require __DIR__ . '/fchat-common.php';

if (fchat_api_method() !== 'POST') {
    json_out(array('ok' => false, 'error' => '只接受 POST'), 405);
}

$input = fchat_api_input();
$guest = fchat_api_require_csrf($input);
$ip = client_ip();
if (!fchat_rate('channel-unlock:' . $ip, 12, 60)) {
    json_out(array('ok' => false, 'error' => '尝试得太频繁了，稍后再试'), 429);
}

$slug = isset($input['slug']) ? strtolower(trim((string) $input['slug'])) : '';
$password = isset($input['password']) ? trim((string) $input['password']) : '';
$channel = fchat_channel_by_slug($slug);
if (!$channel) {
    json_out(array('ok' => false, 'error' => '频道不存在'), 404);
}
if ((string) $channel['password'] !== '' && !pw_verify($password, (string) $channel['password'])) {
    json_out(array('ok' => false, 'error' => '频道密码不对'), 403);
}
fchat_channel_token_set($channel);

json_out(array(
    'ok' => true,
    'channel' => fchat_channel_public($channel),
    'token' => fchat_channel_token($channel),
    'url' => (int) $channel['id'] === 1 ? url('home') : url('fchat/channel', array('slug' => (string) $channel['slug'])),
));
