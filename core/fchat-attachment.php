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
$path = fchat_file_path((string) $att['hash']);
if ($path === '' || !is_file($path)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo '文件数据不存在';
    exit;
}

if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}
@set_time_limit(0);
@ini_set('zlib.output_compression', 'Off');
@ini_set('output_buffering', 'Off');

$size = (int) filesize($path);
$mtime = (int) filemtime($path);
$hash = (string) $att['hash'];
$etag = '"' . substr($hash, 0, 24) . '-' . dechex($size) . '"';
$isImage = (int) $att['is_image'] === 1;
$encrypted = !empty($att['encrypted']);
$download = (isset($_SERVER['ND_ROUTE_KEY']) && (string) $_SERVER['ND_ROUTE_KEY'] === 'fchat/download')
    || (isset($_GET['dl']) && (string) $_GET['dl'] !== '' && (string) $_GET['dl'] !== '0');
$inline = $isImage && !$encrypted && !$download;

header('Accept-Ranges: bytes');
header('ETag: ' . $etag);
header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');
header('Cache-Control: private, max-age=31536000, immutable');
header('Vary: Cookie');
header('X-Content-Type-Options: nosniff');
header('X-Accel-Buffering: no');
if ($inline) {
    header('Content-Security-Policy: default-src \'none\'; sandbox');
}
if (isset($_SERVER['HTTP_IF_NONE_MATCH']) && trim((string) $_SERVER['HTTP_IF_NONE_MATCH']) === $etag) {
    http_response_code(304);
    exit;
}

$name = (string) $att['name'];
$fallback = preg_replace('/[^A-Za-z0-9._-]/', '_', $name);
if ($fallback === '' || $fallback === '_') {
    $fallback = 'file';
}
$disposition = $inline ? 'inline' : 'attachment';
header('Content-Disposition: ' . $disposition . '; filename="' . $fallback . '"; filename*=UTF-8\'\'' . rawurlencode($name));
$mime = $encrypted ? 'application/octet-stream' : (string) $att['mime'];
if ($mime === '') {
    $mime = 'application/octet-stream';
}
header('Content-Type: ' . $mime);

$start = 0;
$end = $size - 1;
$range = isset($_SERVER['HTTP_RANGE']) ? (string) $_SERVER['HTTP_RANGE'] : '';
if ($range !== '' && preg_match('/bytes=(\d*)-(\d*)/i', $range, $m)) {
    if ($m[1] === '' && $m[2] !== '') {
        $want = (int) $m[2];
        if ($want <= 0) {
            http_response_code(416);
            header('Content-Range: bytes */' . $size);
            exit;
        }
        $start = max(0, $size - $want);
    } else {
        $start = (int) $m[1];
        if ($m[2] !== '') {
            $end = min($size - 1, (int) $m[2]);
        }
    }
    if ($start > $end || $start >= $size) {
        http_response_code(416);
        header('Content-Range: bytes */' . $size);
        exit;
    }
    http_response_code(206);
    header('Content-Range: bytes ' . $start . '-' . $end . '/' . $size);
}
header('Content-Length: ' . ($end - $start + 1));

if (strtoupper((string) (isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET')) === 'HEAD') {
    exit;
}

$fp = @fopen($path, 'rb');
if (!$fp) {
    exit;
}
fseek($fp, $start);
$left = $end - $start + 1;
while ($left > 0 && !feof($fp)) {
    $chunk = fread($fp, min(1048576, $left));
    if ($chunk === false || $chunk === '') {
        break;
    }
    echo $chunk;
    $left -= strlen($chunk);
    @ob_flush();
    @flush();
    if (connection_aborted()) {
        break;
    }
}
fclose($fp);
