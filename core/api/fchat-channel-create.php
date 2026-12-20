<?php

require __DIR__ . '/fchat-common.php';

if (fchat_api_method() !== 'POST') {
    json_out(array('ok' => false, 'error' => '只接受 POST'), 405);
}

$input = fchat_api_input();
$guest = fchat_api_require_csrf($input);
$ip = client_ip();
if (!fchat_rate('channel-create:' . $ip, 3, 300)) {
    json_out(array('ok' => false, 'error' => '创建得太频繁了，稍后再试'), 429);
}

$name = isset($input['name']) ? (string) $input['name'] : '';
$password = isset($input['password']) ? (string) $input['password'] : '';
$secure = !empty($input['secure']);
$error = '';
$channel = fchat_channel_create($name, $password, $error, $secure);
if (!$channel) {
    json_out(array('ok' => false, 'error' => $error !== '' ? $error : '创建失败，请重试'), 422);
}
fchat_channel_token_set($channel);

json_out(array(
    'ok' => true,
    'channel' => fchat_channel_public($channel),
    'token' => fchat_channel_token($channel),
    'url' => (int) $channel['id'] === 1 ? url('home') : url('fchat/channel', array('slug' => (string) $channel['slug'])),
), 201);
