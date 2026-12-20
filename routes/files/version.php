<?php

require dirname(dirname(__DIR__)) . '/config/config.php';
require ND_APP . '/bootstrap.php';

require_login();
$me = current_user();
$id = (int) query('id', 0);
$v = (int) query('v', 0);
$row = fs_row($id);
if (!$row || (int) $row['is_dir'] === 1 || $v <= 0 || !fs_can_download($row, $me)) {
    render_view('error', array('title' => '没有权限', 'code' => 403, 'message' => '这个历史版本不存在，或你没有下载权限。'), 'guest');
    exit;
}
$ver = db_one(db('config'), 'SELECT * FROM file_versions WHERE file_id = ? AND version = ? LIMIT 1', array($id, $v));
if (!$ver) {
    render_view('error', array('title' => '版本不存在', 'code' => 404, 'message' => '这个历史版本已经被清理。'), 'guest');
    exit;
}
$path = (string) $ver['blob'];
$real = realpath($path);
$base = realpath(ND_VERSIONS);
if ($real === false || $base === false || strpos($real, $base . DIRECTORY_SEPARATOR) !== 0 || !is_file($real)) {
    render_view('error', array('title' => '版本不可用', 'code' => 410, 'message' => '历史版本的实体文件已被清理。'), 'guest');
    exit;
}
$name = (string) $row['name'];
$mime = (string) ($ver['mime'] !== '' ? $ver['mime'] : $row['mime']);
@set_time_limit(0);
@ini_set('zlib.output_compression', 'Off');
if (function_exists('session_status') && session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}
header('Content-Type: ' . ($mime !== '' ? $mime : 'application/octet-stream'));
header('Content-Length: ' . filesize($real));
header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $name) . '"; filename*=UTF-8\'\'' . rawurlencode($name));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=0, must-revalidate');
$fp = fopen($real, 'rb');
if ($fp) {
    fpassthru($fp);
    fclose($fp);
}
