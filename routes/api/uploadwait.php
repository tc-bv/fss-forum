<?php

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(array('ok' => false), 405);
}
if (!current_user()) {
    json_out(array('ok' => false, 'error' => '请先登录'), 401);
}
csrf_check();

$size = max(0, (int) post('size', 0));
$mb = max(0, (int) cfg('bigfile_wait_mb', 100));
$sec = max(0, (int) cfg('bigfile_wait_sec', 4));

if ($sec === 0 || $mb === 0 || $size <= $mb * 1048576) {
    json_out(array('ok' => true, 'need' => false));
}

if (!isset($_SESSION['upwait']) || !is_array($_SESSION['upwait'])) {
    $_SESSION['upwait'] = array();
}
foreach ($_SESSION['upwait'] as $k => $v) {
    if (time() - (int) $v['at'] > 3600) {
        unset($_SESSION['upwait'][$k]);
    }
}

$token = token_hex(12);
$_SESSION['upwait'][$token] = array('at' => time(), 'size' => $size);

json_out(array('ok' => true, 'need' => true, 'sec' => $sec, 'token' => $token));
