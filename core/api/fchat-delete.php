<?php

require __DIR__ . '/fchat-common.php';

if (fchat_api_method() !== 'POST') {
    json_out(array('ok' => false, 'error' => '只接受 POST'), 405);
}

$input = fchat_api_input();
$guest = fchat_api_require_csrf($input);
$channel = fchat_api_channel($input);
$id = isset($input['id']) ? (int) $input['id'] : 0;
if ($id <= 0 || !fchat_delete($id, $guest, (int) $channel['id'])) {
    json_out(array('ok' => false, 'error' => '只能删除自己发的消息'), 403);
}

json_out(array('ok' => true, 'id' => $id));
