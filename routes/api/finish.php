<?php

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(array('ok' => false, 'error' => '方法不允许'), 405);
}
if (!current_user()) {
    json_out(array('ok' => false, 'error' => '请先登录'), 401);
}
csrf_check();
$me = current_user();
$token = strtolower((string) post('uid', ''));

try {
    $result = nd_finish_chunks($me, $token);
} catch (Exception $ex) {
    @error_log('[ND merge] ' . $ex->getMessage() . ' @ ' . $ex->getFile() . ':' . $ex->getLine() . "\n", 3, ND_LOGS . '/upload-error.log');
    $result = array('ok' => false, 'error' => '合并失败：' . $ex->getMessage());
} catch (Error $ex) {
    @error_log('[ND merge] ' . $ex->getMessage() . ' @ ' . $ex->getFile() . ':' . $ex->getLine() . "\n", 3, ND_LOGS . '/upload-error.log');
    $result = array('ok' => false, 'error' => '合并失败：' . $ex->getMessage());
}

json_out($result);