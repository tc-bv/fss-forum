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
$attachment = (int) post('attachment', 0);
im_attachment_remove((int) $me['id'], $attachment);
json_out(array('ok' => true));
