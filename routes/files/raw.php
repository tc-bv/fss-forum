<?php

require ND_APP . '/stream.php';

$token = (string) query('t', '');
$id = (int) query('id', 0);
$row = null;
$viaToken = false;

if ($token !== '') {
    $resolved = fs_share_token_lookup($token);
    if (!$resolved) {
        $row = null;
    } else {
        $row = $resolved['row'];
        if (!$resolved['active']) {
            http_response_code(410);
            header('Content-Type: text/plain; charset=utf-8');
            echo '分享已关闭或过期';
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

$me = current_user();
if (!nd_stream_allowed($row, current_user(), $viaToken)) {
    render_view('error', array('title' => '无权访问', 'code' => 403, 'message' => '这个文件是私有的，请用上传者的账号登录后再打开。'), 'guest');
    exit;
}
if (nd_stream_needs_pw($row, $me)) {
    render_view('download_password', array(
        'title' => '需要下载密码',
        'file' => $row,
        'next' => 'raw',
        'token' => $row['token'],
        'error' => '',
    ), 'guest');
    exit;
}

$preview = (string) query('p', '') === '1';
nd_send_file($row, !$preview, !$preview);
