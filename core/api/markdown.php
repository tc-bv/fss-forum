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
$content = (string) post('content', '');
if (mb_strlen($content, 'UTF-8') > 100000) {
    json_out(array('ok' => false, 'error' => '正文不能超过 100000 个字'), 422);
}
json_out(array('ok' => true, 'html' => md_render($content)));
