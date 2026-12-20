<?php
/**
 * FSS Hub - 文件下载直链
 * 用法：/file/<id> 与 /share/<token>
 */

require dirname(__DIR__) . '/config/config.php';
require ND_APP . '/bootstrap.php';
require ND_APP . '/stream.php';

$fids = isset($_GET['fids']) ? (string) $_GET['fids'] : '';
if ($fids !== '') {
    require_login();
    require ND_APP . '/zip.php';
    $me = current_user();
    $ids = array();
    foreach (explode(',', $fids) as $one) {
        $one = (int) trim($one);
        if ($one > 0) {
            $ids[$one] = $one;
        }
        if (count($ids) >= 200) {
            break;
        }
    }
    $files = array();
    foreach ($ids as $one) {
        $r = fs_row($one);
        if (!$r || (int) $r['is_dir'] === 1 || !fs_can_download($r, $me) || nd_stream_needs_pw($r, $me)) {
            continue;
        }
        $files[] = $r;
    }
    if (!$files) {
        render_view('error', array(
            'title' => '没有可下载的文件',
            'code' => 400,
            'message' => '选中的文件要么没有权限，要么设置了下载密码，请逐个下载。',
        ), 'guest');
        exit;
    }
    foreach ($files as $f) {
        log_download((int) $f['id'], (int) $f['owner_id'], (string) $f['name'], 'download');
    }
    $zipName = count($files) === 1
        ? split_ext((string) $files[0]['name'])[0] . '.zip'
        : 'FSS-files-' . date('Ymd-His') . '.zip';
    nd_zip_send($files, $zipName);
}

$fid = isset($_GET['fid']) ? (int) $_GET['fid'] : (isset($_POST['fid']) ? (int) $_POST['fid'] : 0);
$token = isset($_GET['t']) ? trim((string) $_GET['t']) : (isset($_POST['t']) ? trim((string) $_POST['t']) : '');

$row = $fid > 0 ? fs_row($fid) : null;
$viaToken = false;
if ($token !== '') {
    $resolved = fs_share_token_lookup($token);
    if (!$resolved) {
        $row = null;
    } else {
        $row = $resolved['row'];
        if (!$resolved['active']) {
            render_view('error', array(
                'title' => '分享已关闭',
                'code' => 410,
                'message' => '这个分享链接已经关闭或过期，请联系分享者重新创建。',
            ), 'guest');
            exit;
        }
        $viaToken = true;
    }
}

if (!$row || (int) $row['is_dir'] === 1) {
    render_view('error', array(
        'title' => '链接无效',
        'code' => 404,
        'message' => '这个文件不存在或已被删除。',
    ), 'guest');
    exit;
}

$me = current_user();

if (nd_share_blocked($row, $me, $viaToken)) {
    render_view('error', array(
        'title' => '分享已过期',
        'code' => 410,
        'message' => '这个分享链接已经过期，请联系分享者重新生成。',
    ), 'guest');
    exit;
}

if (!nd_stream_allowed($row, $me, $viaToken)) {
    if (!$me) {
        $_SESSION['_after_login'] = url('file/download', $token !== '' ? array('t' => $token) : array('id' => (int) $row['id']));
        redirect(url('login'));
    }
    render_view('error', array(
        'title' => '无权访问',
        'code' => 403,
        'message' => '这个文件只对上传者本人开放，换个有权限的账号再试试。',
    ), 'guest');
    exit;
}

$selfUrl = url('file/download', $token !== '' ? array('t' => $token) : array('id' => (int) $row['id']));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'unlock') {
    csrf_check();
    if (pw_verify((string) post('pw'), (string) $row['pw'])) {
        $_SESSION['unlock'][nd_unlock_key($row, $me)] = 1;
        redirect($selfUrl);
    }
    render_view('download_password', array(
        'title' => '需要下载密码',
        'file' => $row,
        'token' => $token,
        'error' => '密码不正确',
        'action_url' => url('file/download', $token !== '' ? array('t' => $token) : array('id' => (int) $row['id'])),
    ), 'guest');
    exit;
}

if (nd_stream_needs_pw($row, $me)) {
    render_view('download_password', array(
        'title' => '需要下载密码',
        'file' => $row,
        'token' => $token,
        'error' => '',
        'action_url' => url('file/download', $token !== '' ? array('t' => $token) : array('id' => (int) $row['id'])),
    ), 'guest');
    exit;
}

nd_send_file($row, true, true);
