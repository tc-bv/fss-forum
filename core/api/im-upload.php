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
$uid = (int) $me['id'];
$to = (int) post('to', 0);
if ($to <= 0 || $to === $uid || !im_user($to)) {
    json_out(array('ok' => false, 'error' => '联系人不存在'), 404);
}
if (im_is_blocked($uid, $to)) {
    json_out(array('ok' => false, 'error' => '当前会话已被拉黑，无法发送文件'), 403);
}
if (!isset($_FILES['file'])) {
    json_out(array('ok' => false, 'error' => '没有收到文件'), 422);
}
$f = $_FILES['file'];
if (is_array($f['name'])) {
    json_out(array('ok' => false, 'error' => '一次只能上传一个文件'), 422);
}
if (!empty($f['error'])) {
    $map = array(
        UPLOAD_ERR_INI_SIZE => '文件超过服务器 upload_max_filesize',
        UPLOAD_ERR_FORM_SIZE => '文件超过表单限制',
        UPLOAD_ERR_PARTIAL => '文件只上传了一部分',
        UPLOAD_ERR_NO_FILE => '没有选择文件',
        UPLOAD_ERR_NO_TMP_DIR => '服务器缺少临时目录',
        UPLOAD_ERR_CANT_WRITE => '服务器无法写入临时文件',
        UPLOAD_ERR_EXTENSION => '上传被服务器扩展阻止',
    );
    $code = (int) $f['error'];
    json_out(array('ok' => false, 'error' => isset($map[$code]) ? $map[$code] : '上传失败（错误码 ' . $code . '）'), 422);
}
if (!is_uploaded_file($f['tmp_name'])) {
    json_out(array('ok' => false, 'error' => '上传临时文件无效'), 422);
}
$size = (int) $f['size'];
if ($size <= 0) {
    json_out(array('ok' => false, 'error' => '文件为空'), 422);
}
if ($size > im_file_max_bytes()) {
    json_out(array('ok' => false, 'error' => '私信附件不能超过 ' . (int) cfg('im_file_max_mb', 64) . ' MB'), 422);
}
$name = clean_name((string) $f['name']);
if ($name === '') {
    $name = 'file';
}
$mime = mime_of($f['tmp_name'], $name);
if ($mime === '') {
    $mime = 'application/octet-stream';
}
$isImage = preg_match('~^image/(jpeg|png|gif|webp|bmp)$~i', $mime) ? 1 : 0;

$dir = ND_IMDIR . '/u' . $uid;
if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
    json_out(array('ok' => false, 'error' => '无法创建附件目录'), 500);
}
$stored = bin2hex(random_bytes(16));
$path = 'u' . $uid . '/' . $stored;
$full = ND_IMDIR . '/' . $path;
if (!@move_uploaded_file($f['tmp_name'], $full)) {
    json_out(array('ok' => false, 'error' => '保存文件失败'), 500);
}
$realSize = (int) @filesize($full);
if ($realSize <= 0) {
    $realSize = $size;
}
$db = db('social');
db_run($db, 'INSERT INTO im_attachments(message_id, owner_id, name, mime, size, path, is_image, created_at) VALUES(0, ?, ?, ?, ?, ?, ?, ?)',
    array($uid, $name, $mime, $realSize, $path, $isImage, now()));
$id = (int) $db->lastInsertRowID();
if ($id <= 0) {
    @unlink($full);
    json_out(array('ok' => false, 'error' => '附件记录写入失败'), 500);
}
$att = im_attachment_get($id);
json_out(array('ok' => true, 'attachment' => im_attachment_public($att)));
