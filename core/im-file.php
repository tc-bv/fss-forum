<?php

require dirname(__DIR__) . '/config/config.php';
require ND_APP . '/bootstrap.php';

$me = current_user();
if (!$me) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    echo '请先登录';
    exit;
}
$uid = (int) $me['id'];
$id = (int) query('id', 0);
$att = im_attachment_for_user($id, $uid);
if (!$att && is_init($me)) {
    $att = db_one(db('social'),
        'SELECT a.*, m.from_id AS msg_from, m.to_id AS msg_to
         FROM im_attachments a JOIN im_messages m ON m.id = a.message_id
         WHERE a.id = ?', array($id));
}
if (!$att) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    echo '附件不存在';
    exit;
}
$fileId = (int) (isset($att['file_id']) ? $att['file_id'] : 0);
$fileRow = $fileId > 0 ? fs_row($fileId) : null;
$isImage = (int) $att['is_image'] === 1;
if ($fileRow && (int) $fileRow['is_dir'] === 0) {
    // 私信文件已和普通上传一样落到 store/uploads/u<owner>/<fid>。
    $path = ND_UPLOADS . '/u' . (int) $fileRow['owner_id'] . '/' . (int) $fileRow['id'];
    $name = (string) $fileRow['name'];
    $mime = (string) $fileRow['mime'];
    $isImage = strpos($mime, 'image/') === 0;
} else {
    // 兼容旧版本临时附件。
    $path = ND_IMDIR . '/' . (string) $att['path'];
    $name = (string) $att['name'];
    $mime = (string) $att['mime'];
}
if (!is_file($path)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    echo '附件已丢失';
    exit;
}

$inline = (int) query('inline', 0) === 1 && $isImage;
if ($inline && !preg_match('~^image/(jpeg|png|gif|webp|bmp)$~i', $mime)) {
    $inline = false;
}
if ($mime === '') {
    $mime = 'application/octet-stream';
}
$ascii = preg_replace('/[^\x20-\x7E]/', '_', $name);
if ($ascii === '') {
    $ascii = 'download';
}
$ascii = str_replace(array('"', '\\'), '_', $ascii);
$size = (int) filesize($path);
$start = 0;
$end = $size - 1;
$range = isset($_SERVER['HTTP_RANGE']) ? (string) $_SERVER['HTTP_RANGE'] : '';
if ($range !== '' && preg_match('/bytes=(\d*)-(\d*)/i', $range, $m)) {
    if ($m[1] === '' && $m[2] !== '') {
        $suffix = (int) $m[2];
        $start = max(0, $size - $suffix);
        $end = $size - 1;
    } else {
        if ($m[1] !== '') {
            $start = (int) $m[1];
        }
        if ($m[2] !== '') {
            $end = (int) $m[2];
        }
    }
    if ($start > $end || $start >= $size) {
        http_response_code(416);
        header('Content-Range: bytes */' . $size);
        exit;
    }
    $end = min($end, $size - 1);
    http_response_code(206);
    header('Content-Range: bytes ' . $start . '-' . $end . '/' . $size);
} else {
    $start = 0;
    $end = $size - 1;
}
$length = $end - $start + 1;
header('Content-Type: ' . $mime);
header('Content-Length: ' . $length);
header('Accept-Ranges: bytes');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=0, no-store');
header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($name));
if ($_SERVER['REQUEST_METHOD'] === 'HEAD') {
    exit;
}
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}
$fp = fopen($path, 'rb');
if (!$fp) {
    exit;
}
fseek($fp, $start);
$left = $length;
while ($left > 0 && !feof($fp)) {
    $chunk = fread($fp, min(131072, $left));
    if ($chunk === false || $chunk === '') {
        break;
    }
    echo $chunk;
    $left -= strlen($chunk);
    if (ob_get_level() > 0) {
        @ob_flush();
    }
    @flush();
}
fclose($fp);
exit;
