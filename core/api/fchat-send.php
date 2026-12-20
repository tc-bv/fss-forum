<?php

require __DIR__ . '/fchat-common.php';

if (fchat_api_method() !== 'POST') {
    json_out(array('ok' => false, 'error' => '只接受 POST'), 405);
}

$input = fchat_api_input();
$guest = fchat_api_require_csrf($input);
$channel = fchat_api_channel($input);
$ip = client_ip();

if (!fchat_rate_send($ip, $channel)) {
    json_out(array('ok' => false, 'error' => '发得太快了，歇一会儿再发'), 429);
}

$body = isset($input['body']) ? (string) $input['body'] : '';
$attachment = isset($input['attachment']) ? (int) $input['attachment'] : 0;
$replyTo = isset($input['reply_to']) ? (int) $input['reply_to'] : 0;

$error = '';
$id = fchat_send($body, $ip, user_agent(), $attachment, $guest, $replyTo, $error, (int) $channel['id']);
if ($id <= 0) {
    json_out(array('ok' => false, 'error' => $error !== '' ? $error : '发送失败，请重试'), 422);
}

$row = fchat_row($id);
json_out(array(
    'ok' => true,
    'message' => fchat_message_payload($row),
    'channel' => fchat_channel_public($channel),
    'count' => fchat_count((int) $channel['id']),
    'today' => fchat_today_count((int) $channel['id']),
));
