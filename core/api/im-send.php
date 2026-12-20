<?php

require dirname(dirname(__DIR__)) . '/config/config.php';
require ND_APP . '/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(array('ok' => false, 'error' => 'Method Not Allowed'), 405);
}
$me = current_user();
if (!$me) {
    json_out(array('ok' => false, 'error' => '请先登录'), 401);
}
csrf_check();
$to = (int) post('to', 0);
$body = (string) post('body', '');
$attachment = (int) post('attachment', 0);
$row = im_send((int) $me['id'], $to, $body, client_ip(), $attachment);
if (!$row) {
    json_out(array('ok' => false, 'error' => '消息为空、联系人不存在或已被拉黑'), 422);
}
json_out(array(
    'ok' => true,
    'message' => im_message_public($row, (int) $me['id']),
    'unread' => im_unread_total((int) $me['id']),
));
