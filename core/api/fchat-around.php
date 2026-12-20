<?php

require __DIR__ . '/fchat-common.php';

if (fchat_api_method() !== 'GET') {
    json_out(array('ok' => false, 'error' => '只接受 GET'), 405);
}

$channel = fchat_api_channel();
$id = max(0, (int) query('id', 0));
if ($id <= 0) {
    json_out(array('ok' => false, 'error' => '缺少消息 ID'), 422);
}
$data = fchat_around($id, 20, 20, (int) $channel['id']);
if (!$data) {
    json_out(array('ok' => false, 'error' => '消息不存在或已删除'), 404);
}
json_out(array(
    'ok' => true,
    'items' => $data['items'],
    'has_older' => $data['has_older'],
    'has_newer' => $data['has_newer'],
    'channel' => fchat_channel_public($channel),
    'last' => $data['last'],
));
