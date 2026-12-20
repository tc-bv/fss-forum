<?php

require ND_APP . '/stream.php';

$me = current_user();
$token = isset($_GET['t']) ? (string) $_GET['t'] : (isset($_POST['t']) ? (string) $_POST['t'] : '');
$id = isset($_GET['id']) ? (int) $_GET['id'] : (isset($_POST['id']) ? (int) $_POST['id'] : 0);
$row = null;
$viaToken = false;

if ($token !== '') {
    $resolved = fs_share_token_lookup($token);
    if (!$resolved) {
        $row = null;
    } else {
        $row = $resolved['row'];
        if (!$resolved['active']) {
            render_view('error', array('title' => '分享已关闭', 'code' => 410, 'message' => '这个分享链接已经关闭或过期，请联系分享者重新创建。'), 'guest');
            exit;
        }
        $viaToken = true;
    }
} elseif ($id > 0) {
    $row = fs_row($id);
}

if (!$row || (int) $row['is_dir'] === 1) {
    render_view('error', array('title' => '链接无效', 'code' => 404, 'message' => '这个文件不存在或已被删除。'), 'guest');
    exit;
}
if (!nd_stream_allowed($row, current_user(), $viaToken) || (!$viaToken && !fs_can_download($row, $me))) {
    render_view('error', array('title' => '无权访问', 'code' => 403, 'message' => '这个文件没有下载权限，或需要具有下载权限的账号登录。'), 'guest');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'unlock') {
    csrf_check();
    $pw = (string) post('pw');
    if (pw_verify($pw, (string) $row['pw'])) {
        $_SESSION['unlock'][nd_unlock_key($row, $me)] = 1;
        redirect($token !== '' ? url('file/raw', array('t' => $token)) : url('file/download', array('id' => $row['id'])));
    }
    render_view('download_password', array(
        'title' => '需要下载密码',
        'file' => $row,
        'next' => 'download',
        'token' => $token,
        'error' => '密码不正确',
    ), 'guest');
    exit;
}

if (nd_stream_needs_pw($row, $me)) {
    render_view('download_password', array(
        'title' => '需要下载密码',
        'file' => $row,
        'next' => 'download',
        'token' => $token,
        'error' => '',
    ), 'guest');
    exit;
}

nd_send_file($row, true, true);
