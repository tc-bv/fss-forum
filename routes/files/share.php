<?php

require ND_APP . '/stream.php';

$token = trim((string) query('t', ''));
$resolved = $token !== '' ? fs_share_token_lookup($token) : null;
$row = $resolved ? $resolved['row'] : null;
$shareRow = $resolved ? $resolved['share'] : null;

if (!$row || (int) $row['is_dir'] === 1) {
    render_view('error', array(
        'title' => '分享不存在',
        'code' => 404,
        'message' => '这个分享链接无效，或文件已经被删除。',
    ), 'guest');
    exit;
}

$me = current_user();
$isOwner = fs_is_owner($row, $me) || is_init($me)
    || ($shareRow && $me && (int) $shareRow['created_by'] === (int) $me['id']);
$expired = !$resolved['active'];
if ($expired) {
    render_view('error', array(
        'title' => '分享已失效',
        'code' => 410,
        'message' => '分享者已经关闭或让这个链接过期了。',
    ), 'guest');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'unlock') {
    csrf_check();
    if (pw_verify((string) post('pw'), (string) $row['pw'])) {
        $_SESSION['unlock'][nd_unlock_key($row, $me)] = 1;
        redirect(url('share', array('t' => $token)));
    }
    $error = '密码不正确，请重试';
}

$needPw = nd_stream_needs_pw($row, $me);
$owner = (int) $row['owner_id'];
$uploader = $owner > 0 ? db_one(db('users'), 'SELECT id, username, display_name FROM users WHERE id = ?', array($owner)) : null;
$kind = file_kind($row['name'], $row['mime']);
$downloadUrl = url('file/download', array('t' => $token));
$previewUrl = url('file/preview', array('id' => (int) $row['id'], 't' => $token));
$fileTitle = trim((string) $row['title']) !== '' ? (string) $row['title'] : (string) $row['name'];

render_view('share', array(
    'title' => $fileTitle,
    'file' => $row,
    'file_title' => $fileTitle,
    'kind' => $kind,
    'token' => $token,
    'need_pw' => $needPw,
    'unlock_error' => $error,
    'download_url' => $downloadUrl,
    'preview_url' => $previewUrl,
    'uploader' => $uploader,
    'expired' => $expired,
    'is_owner' => $isOwner,
    'dl_count' => fs_download_count((int) $row['id']),
    'upload_log' => fs_upload_log((int) $row['id']),
), 'guest');
