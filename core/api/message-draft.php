<?php

require dirname(dirname(__DIR__)) . '/config/config.php';
require ND_APP . '/bootstrap.php';

header('Cache-Control: no-store');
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
if ($to <= 0 || $to === (int) $me['id'] || !im_user($to)) {
    json_out(array('ok' => false, 'error' => '联系人不存在'), 404);
}
if (mb_strlen($body, 'UTF-8') > 2000) {
    json_out(array('ok' => false, 'error' => '草稿不能超过 2000 字'), 422);
}
im_draft_save((int) $me['id'], $to, $body);
json_out(array('ok' => true, 'saved_at' => now()));
