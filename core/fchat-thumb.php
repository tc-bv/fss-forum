<?php

require dirname(__DIR__) . '/config/config.php';
require ND_APP . '/bootstrap.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$att = fchat_attachment_row($id);
if (!$att) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo '文件不存在';
    exit;
}
if (!fchat_attachment_access($id)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
    echo '需要频道密码';
    exit;
}
if (!empty($att['encrypted'])) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    exit;
}
$path = fchat_thumb_path((string) $att['hash']);
if ($path === '' || !is_file($path)) {
    header('Location: ' . url('fchat/attachment', array('id' => $id)), true, 302);
    exit;
}
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}
$size = (int) filesize($path);
$mtime = (int) filemtime($path);
$etag = '"t' . substr((string) $att['hash'], 0, 23) . '-' . dechex($size) . '"';
header('Content-Type: image/jpeg');
header('Content-Length: ' . $size);
header('Cache-Control: private, max-age=31536000, immutable');
header('Vary: Cookie');
header('ETag: ' . $etag);
header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');
header('X-Content-Type-Options: nosniff');
if (isset($_SERVER['HTTP_IF_NONE_MATCH']) && trim((string) $_SERVER['HTTP_IF_NONE_MATCH']) === $etag) {
    http_response_code(304);
    exit;
}
readfile($path);
