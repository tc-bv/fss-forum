<?php

require_login();
$me = current_user();

$isPrivate = (int) $me['is_private'] === 1;
$prefScope = (!$isPrivate && pref_get((int) $me['id'], 'default_public', '0') === '1') ? 'public' : 'user';
$scope = (string) post('scope', query('scope', $prefScope));
$scope = in_array($scope, array('public', 'group'), true) ? $scope : 'user';
$groupId = (int) post('group', query('group', 0));
$team = $scope === 'group' ? nd_group_row($groupId) : null;
if ($scope === 'group' && (!$team || !nd_group_member($groupId, (int) $me['id']) || (int) $team['status'] !== 1)) {
    flash('error', '团队空间不存在或你不是该组成员');
    redirect(url('teams'));
}
$ownerId = $scope === 'group' ? $groupId : (int) $me['id'];
$dir = (int) post('dir', query('dir', 0));
$visibility = (string) post('visibility', $scope === 'public' ? 'public' : 'private');
$pw = (string) post('pw', '');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $crumbs = array();
    if ($dir > 0) {
        $d = fs_row($dir);
        if (!$d || (int) $d['is_dir'] !== 1 || ($scope !== 'public' && ($d['scope'] !== $scope || (int) $d['owner_id'] !== $ownerId))) {
            $dir = 0;
        } elseif ($scope === 'group' && !fs_can_upload_into($d, $me)) {
            flash('error', '这个目录不允许你上传');
            redirect(url('team', array('id' => $groupId, 'dir' => $dir)));
        } else {
            $crumbs = fs_breadcrumb($scope, $ownerId, $dir);
        }
    }
    if ($scope === 'group' && $dir === 0 && !nd_group_can_upload_root($groupId, $me)) {
        flash('error', '这个团队的根目录不允许你上传');
        redirect(url('team', array('id' => $groupId)));
    }
    $oiKind = ND_OI_EDITION ? (string) query('oi', '') : '';
    if (!in_array($oiKind, array('source', 'binary'), true)) {
        $oiKind = '';
    }
    render_view('upload', array(
        'title' => $oiKind === 'source' ? '发布源码' : ($oiKind === 'binary' ? '发布预编译包' : '上传文件'),
        'oi_kind_default' => $oiKind,
        'scope' => $scope,
        'dir' => $dir,
        'crumbs' => $crumbs,
        'max_bytes' => max_upload_bytes(),
        'team' => $team,
        'group_id' => $groupId,
        'owner_id' => $ownerId,
        'default_pw' => pref_get((int) $me['id'], 'default_pw', ''),
        'allow_public' => true,
        'is_private_user' => $isPrivate,
        'privacy_file_max' => privacy_public_file_max(),
        'privacy_quota' => privacy_public_quota(),
        'privacy_used' => privacy_public_used_bytes((int) $me['id']),
        'wait_mb' => (int) cfg('bigfile_wait_mb', 100),
        'wait_sec' => (int) cfg('bigfile_wait_sec', 4),
    ));
    exit;
}

csrf_check();
$scope = (string) post('scope', 'user');
$scope = in_array($scope, array('public', 'group'), true) ? $scope : 'user';
$groupId = (int) post('group', 0);
$team = $scope === 'group' ? nd_group_row($groupId) : null;
if ($scope === 'group' && (!$team || !nd_group_member($groupId, (int) $me['id']) || (int) $team['status'] !== 1)) {
    json_out(array('ok' => false, 'error' => '团队空间不存在或你不是该组成员'), 403);
}
$ownerId = $scope === 'group' ? $groupId : (int) $me['id'];
$dir = (int) post('dir', 0);

if ($scope === 'group') {
    if ($dir > 0) {
        $p = fs_row($dir);
        if (!$p || $p['scope'] !== 'group' || (int) $p['owner_id'] !== $groupId || (int) $p['is_dir'] !== 1 || !fs_can_upload_into($p, $me)) {
            json_out(array('ok' => false, 'error' => '没有这个团队目录的上传权限'), 403);
        }
    } elseif (!nd_group_can_upload_root($groupId, $me)) {
        json_out(array('ok' => false, 'error' => '这个团队的根目录不允许你上传'), 403);
    }
} elseif ($scope === 'public') {
    if (!cfg_bool('public_guest', true) && !current_user()) {
        json_out(array('ok' => false, 'error' => '无权上传到公共空间'), 403);
    }
    if ($dir > 0) {
        $p = fs_row($dir);
        if (!$p || $p['scope'] !== 'public' || (int) $p['is_dir'] !== 1 || !fs_can_upload_into($p, $me)) {
            json_out(array('ok' => false, 'error' => '没有这个公共目录的上传权限'), 403);
        }
    }
} else {
    if ($dir > 0) {
        $p = fs_row($dir);
        if (!$p || $p['scope'] !== 'user' || (int) $p['owner_id'] !== (int) $me['id'] || (int) $p['is_dir'] !== 1) {
            json_out(array('ok' => false, 'error' => '目录不存在'), 404);
        }
    }
}

$paths = isset($_POST['paths']) ? (array) $_POST['paths'] : array();
$max = max_upload_bytes();
$items = array();
$errors = array();

if (empty($_FILES['files']) || !isset($_FILES['files']['name'])) {
    json_out(array('ok' => false, 'error' => '没有收到文件'), 400);
}

$waitMb = max(0, (int) cfg('bigfile_wait_mb', 100));
$waitSec = max(0, (int) cfg('bigfile_wait_sec', 4));
$waitToken = (string) post('wait_token', '');
$count = count($_FILES['files']['name']);
for ($i = 0; $i < $count; $i++) {
    $err = (int) $_FILES['files']['error'][$i];
    $origName = (string) $_FILES['files']['name'][$i];
    $size = (int) $_FILES['files']['size'][$i];
    $tmp = (string) $_FILES['files']['tmp_name'][$i];
    if ($err !== UPLOAD_ERR_OK) {
        $errors[] = $origName . '：' . nd_upload_error_text($err);
        continue;
    }
    if ($max > 0 && $size > $max) {
        $errors[] = $origName . '：超过单文件上限 ' . fmt_size($max);
        continue;
    }
    if ($scope === 'public' && $isPrivate) {
        $privacyError = privacy_public_upload_check((int) $me['id'], $size);
        if ($privacyError !== '') {
            $errors[] = $origName . '：' . $privacyError;
            continue;
        }
    }
    if ($waitSec > 0 && $waitMb > 0 && $size > $waitMb * 1048576) {
        $pass = false;
        if ($waitToken !== '' && isset($_SESSION['upwait'][$waitToken])) {
            $w = $_SESSION['upwait'][$waitToken];
            $pass = (int) $w['size'] === $size && (time() - (int) $w['at']) >= $waitSec;
        }
        if (!$pass) {
            $errors[] = $origName . '：大文件需要稍等片刻再上传';
            continue;
        }
    }
    $rel = isset($paths[$i]) ? (string) $paths[$i] : '';
    $segments = array();
    if ($rel !== '') {
        foreach (explode('/', str_replace('\\', '/', $rel)) as $seg) {
            $seg = clean_name($seg);
            if ($seg !== '') {
                $segments[] = $seg;
            }
        }
        if ($segments) {
            array_pop($segments);
        }
    }
    $name = clean_name($origName);
    if ($name === '') {
        $errors[] = '文件名不合法：' . $origName;
        continue;
    }
    if ($scope === 'group') {
        if (!nd_group_quota_ok($groupId, $size)) {
            $errors[] = $name . '：团队空间不足';
            continue;
        }
    } elseif (!fs_quota_ok((int) $me['id'], $size)) {
        $errors[] = $name . '：空间不足';
        continue;
    }

    $parent = $dir;
    $okDir = true;
    foreach ($segments as $seg) {
        $found = db_one(
            fs_db($scope, $ownerId),
            'SELECT * FROM files WHERE parent = ? AND name = ? AND is_dir = 1 AND deleted = 0 LIMIT 1',
            array((int) $parent, $seg)
        );
        if ($found) {
            $parent = (int) $found['id'];
            continue;
        }
        $newId = fs_mkdir($scope, $ownerId, $parent, $seg);
        if (!$newId) {
            $okDir = false;
            break;
        }
        $parent = $newId;
    }
    if (!$okDir) {
        $errors[] = $name . '：无法创建目录';
        continue;
    }

    $mime = mime_of($tmp, $name);
    $id = fs_store_upload($scope, $ownerId, $parent, $tmp, $name, $size, $mime);
    if (!$id) {
        $errors[] = $name . '：' . (!empty($GLOBALS['__fs_upload_error']) ? $GLOBALS['__fs_upload_error'] : '保存失败');
        continue;
    }
    if ($pw !== '') {
        fs_set_pw($id, $pw);
    }
    if (ND_OI_EDITION) {
        $oiKind = (string) post('oi_kind', '');
        if (in_array($oiKind, array('source', 'binary'), true)) {
            fs_oi_set_meta($id, $oiKind, (string) post('oi_lang', ''), (string) post('oi_platform', ''), (string) post('oi_version', ''), (string) post('oi_build', ''));
        }
    }
    log_upload($id, $ownerId, $name, $scope, $size);
    audit('upload', 'file', $id, $name . ' (' . $scope . ($scope === 'group' ? ' #' . $groupId : '') . ')');
    $items[] = array('id' => $id, 'name' => $name, 'scope' => $scope);
}

json_out(array('ok' => (bool) $items, 'items' => $items, 'errors' => $errors));
