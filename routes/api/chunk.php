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
if (!preg_match('/^[a-f0-9]{24,48}$/', $token)) {
    json_out(array('ok' => false, 'error' => '上传标识不合法'), 400);
}
$index = (int) post('index', -1);
$total = (int) post('total', 0);
$size = (int) post('size', 0);
if ($total < 1 || $total > 20000 || $index < 0 || $index >= $total) {
    json_out(array('ok' => false, 'error' => '分片参数不合法'), 400);
}
$maxTotal = nd_total_upload_bytes();
if ($size <= 0 || ($maxTotal > 0 && $size > $maxTotal)) {
    json_out(array('ok' => false, 'error' => '文件大小超出限制'), 400);
}

if (!isset($_FILES['chunk']) || !isset($_FILES['chunk']['error'])) {
    json_out(array('ok' => false, 'error' => '没有收到分片'), 400);
}
$err = (int) $_FILES['chunk']['error'];
if ($err !== UPLOAD_ERR_OK) {
    json_out(array('ok' => false, 'error' => nd_upload_error_text($err)), 400);
}
$chunkSize = (int) $_FILES['chunk']['size'];
$phpLimit = php_upload_limit();
if ($phpLimit > 0 && $chunkSize > $phpLimit) {
    json_out(array('ok' => false, 'error' => '分片超过服务器上限，请调小分片'), 400);
}
if ($chunkSize <= 0) {
    json_out(array('ok' => false, 'error' => '分片为空'), 400);
}

$dir = nd_chunk_dir((int) $me['id'], $token);
if ($dir === '') {
    json_out(array('ok' => false, 'error' => '上传标识不合法'), 400);
}
if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
    json_out(array('ok' => false, 'error' => '无法创建临时目录'), 500);
}

$metaFile = $dir . '/meta.json';
$meta = null;
if (is_file($metaFile)) {
    $raw = @file_get_contents($metaFile);
    $meta = $raw === false ? null : json_decode($raw, true);
}
if (!is_array($meta)) {
    if ($index !== 0) {
        json_out(array('ok' => false, 'error' => '上传会话已失效，请重新上传'), 409);
    }
    $meta = array(
        'owner' => (int) $me['id'],
        'name' => (string) post('name', ''),
        'path' => (string) post('path', ''),
        'scope' => in_array((string) post('scope', 'user'), array('public', 'group'), true) ? (string) post('scope', 'user') : 'user',
        'group' => (int) post('group', 0),
        'dir' => (int) post('dir', 0),
        'pw' => (string) post('pw', ''),
        'oi_kind' => (string) post('oi_kind', ''),
        'oi_lang' => (string) post('oi_lang', ''),
        'oi_platform' => (string) post('oi_platform', ''),
        'oi_version' => (string) post('oi_version', ''),
        'oi_build' => (string) post('oi_build', ''),
        'wait_token' => (string) post('wait_token', ''),
        'size' => $size,
        'total' => $total,
        'created_at' => time(),
    );
    @file_put_contents($metaFile, json_encode($meta));
} else {
    if ((int) $meta['owner'] !== (int) $me['id'] || (int) $meta['size'] !== $size || (int) $meta['total'] !== $total) {
        json_out(array('ok' => false, 'error' => '上传会话不匹配'), 409);
    }
}

$part = $dir . '/' . $index . '.part';
$tmp = (string) $_FILES['chunk']['tmp_name'];
$moved = is_uploaded_file($tmp) ? @move_uploaded_file($tmp, $part) : @rename($tmp, $part);
if (!$moved) {
    json_out(array('ok' => false, 'error' => '分片写入失败'), 500);
}

if (mt_rand(1, 100) === 1) {
    nd_chunk_cleanup();
}

json_out(array('ok' => true, 'index' => $index, 'received' => $chunkSize));