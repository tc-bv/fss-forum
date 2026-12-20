<?php

require __DIR__ . '/fchat-common.php';

if (fchat_api_method() !== 'POST') {
    json_out(array('ok' => false, 'error' => '只接受 POST'), 405);
}

$postMax = function_exists('fchat_ini_bytes') ? fchat_ini_bytes(ini_get('post_max_size')) : 0;
$contentLength = isset($_SERVER['CONTENT_LENGTH']) ? (int) $_SERVER['CONTENT_LENGTH'] : 0;
if ($postMax > 0 && $contentLength > $postMax) {
    json_out(array('ok' => false, 'error' => '单个分片超过服务器 POST 限制，请刷新页面后重试'), 413);
}
$input = fchat_api_input();
$guest = fchat_api_require_csrf($input);
$channel = fchat_api_channel($input);
$channelSettings = fchat_channel_settings($channel);
$ip = client_ip();
// 每次上传都顺手清理超过 1 小时的半截分片，取消/超时/关闭标签页都不会留下永久垃圾。
fchat_chunk_cleanup(3600);
$uploadId = isset($input['upload_id']) ? strtolower(trim((string) $input['upload_id'])) : '';
$action = isset($input['action']) ? (string) $input['action'] : '';
$encrypted = !empty($input['encrypted']) ? 1 : 0;
$fileMime = isset($input['file_mime']) ? strtolower(trim((string) $input['file_mime'])) : '';
$plainSize = isset($input['plain_size']) ? (int) $input['plain_size'] : 0;
if ($uploadId !== '' && $action === 'cancel') {
    $dir = fchat_chunk_dir($uploadId);
    $meta = $dir !== '' ? fchat_chunk_meta_read($dir) : null;
    if ($meta && hash_equals((string) $meta['guest'], (string) $guest)) {
        fchat_rmtree($dir);
    }
    json_out(array('ok' => true));
}

if (!empty($channelSettings['block_uploads'])) {
    json_out(array('ok' => false, 'error' => '管理员已关闭上传'), 403);
}

if ($uploadId !== '') {
    if (!preg_match('/^[a-f0-9]{32}$/', $uploadId)) {
        json_out(array('ok' => false, 'error' => '上传会话无效'), 400);
    }
    $chunkIndex = isset($input['chunk_index']) ? (int) $input['chunk_index'] : -1;
    $chunkTotal = isset($input['chunk_total']) ? (int) $input['chunk_total'] : 0;
    $declaredSize = isset($input['file_size']) ? (int) $input['file_size'] : 0;
    $fileName = isset($input['file_name']) ? (string) $input['file_name'] : 'file';
    if ($chunkIndex === 0 && !fchat_rate_upload($ip, $channel)) {
        json_out(array('ok' => false, 'error' => '上传太频繁了，稍后再试'), 429);
    }
    fchat_chunk_cleanup();
    if (!isset($_FILES['file']) || !is_array($_FILES['file'])) {
        json_out(array('ok' => false, 'error' => '没有收到分片'), 422);
    }
    $chunk = $_FILES['file'];
    $chunkErr = isset($chunk['error']) ? (int) $chunk['error'] : UPLOAD_ERR_NO_FILE;
    if ($chunkErr !== UPLOAD_ERR_OK) {
        $message = $chunkErr === UPLOAD_ERR_INI_SIZE || $chunkErr === UPLOAD_ERR_FORM_SIZE ? '分片超过服务器限制' : '分片上传失败，请重试';
        json_out(array('ok' => false, 'error' => $message), 422);
    }
    if (!isset($chunk['size']) || (int) $chunk['size'] <= 0 || (int) $chunk['size'] > 4194304) {
        json_out(array('ok' => false, 'error' => '分片大小异常'), 413);
    }
    $error = '';
    $status = 422;
    $done = false;
    $row = fchat_chunk_receive(
        $uploadId,
        $guest,
        $chunkIndex,
        $chunkTotal,
        $declaredSize,
        $fileName,
        (string) $chunk['tmp_name'],
        $error,
        $status,
        $done,
        $encrypted,
        $fileMime,
        $plainSize,
        $channel
    );
    if ($row === null && $error !== '') {
        json_out(array('ok' => false, 'error' => $error), $status);
    }
    json_out(array(
        'ok' => true,
        'done' => $done ? 1 : 0,
        'attachment' => $done ? fchat_attachment_payload($row) : null,
        'max_mb' => (int) $channelSettings['max_file_mb'],
    ));
}

if (!fchat_rate_upload($ip, $channel)) {
    json_out(array('ok' => false, 'error' => '上传太频繁了，稍后再试'), 429);
}

if (!isset($_FILES['file']) || !is_array($_FILES['file'])) {
    json_out(array('ok' => false, 'error' => '没有收到文件'), 422);
}
$file = $_FILES['file'];
$err = isset($file['error']) ? (int) $file['error'] : UPLOAD_ERR_NO_FILE;
if ($err !== UPLOAD_ERR_OK) {
    $message = $err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE ? '文件超过服务器限制' : '上传失败，请重试';
    json_out(array('ok' => false, 'error' => $message), 422);
}

$maxMb = (int) $channelSettings['max_file_mb'];
$max = $maxMb * 1024 * 1024;
$size = isset($file['size']) ? (int) $file['size'] : 0;
if ($size <= 0 || $size > $max + ($encrypted ? 1048576 : 0) || ($encrypted && ($plainSize <= 0 || $plainSize > $max))) {
    json_out(array('ok' => false, 'error' => '单个文件最大 ' . $maxMb . ' MB'), 413);
}

$name = isset($file['name']) ? (string) $file['name'] : 'file';
$mime = $encrypted ? $fileMime : '';
if ($encrypted) {
    if ($mime === '') $mime = 'application/octet-stream';
} else {
    $mime = 'application/octet-stream';
    if (class_exists('finfo')) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detected = $finfo->file((string) $file['tmp_name']);
        if (is_string($detected) && $detected !== '') {
            $mime = $detected;
        }
    }
}

$row = fchat_store_upload((string) $file['tmp_name'], $name, $mime, $encrypted, $plainSize, $channelSettings);
if (!$row) {
    json_out(array('ok' => false, 'error' => '不支持这种文件，或文件已损坏'), 415);
}

json_out(array(
    'ok' => true,
    'attachment' => fchat_attachment_payload($row),
    'max_mb' => (int) $channelSettings['max_file_mb'],
));
