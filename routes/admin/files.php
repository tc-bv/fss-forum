<?php

require_admin();
$me = current_user();
$scope = (string) query('scope', 'public');
$scope = $scope === 'user' ? 'user' : 'public';
$uid = (int) query('uid', 0);
$dir = (int) query('dir', 0);

$userlist = db_all(db('users'), 'SELECT id, username, is_admin, deleted_at FROM users ORDER BY id ASC');
if ($scope === 'user' && $uid <= 0) {
    foreach ($userlist as $u) {
        if ((int) $u['id'] > 1 && $u['deleted_at'] === null) {
            $uid = (int) $u['id'];
            break;
        }
    }
    if ($uid <= 0) {
        $uid = 1;
    }
}

$owner = $scope === 'user' ? user_by_id($uid) : null;
if ($scope === 'user' && !$owner) {
    flash('error', '账号不存在');
    redirect(url('admin/files'));
}

if ($dir > 0) {
    $d = fs_row($dir);
    if (!$d || (int) $d['is_dir'] !== 1 || $d['scope'] !== $scope || ($scope === 'user' && (int) $d['owner_id'] !== $uid)) {
        flash('error', '目录不存在');
        redirect(url('admin/files', array('scope' => $scope, 'uid' => $uid)));
    }
}

$rows = fs_children($scope, $uid, $dir);
$list = array();
foreach ($rows as $r) {
    $r['kind'] = (int) $r['is_dir'] === 1 ? 'folder' : file_kind($r['name'], $r['mime']);
    $r['can_purge'] = fs_can_purge($me);
    $list[] = $r;
}
$crumbs = fs_breadcrumb($scope, $uid, $dir);

$trash = array();
if ((string) query('trash', '') === '1') {
    $trash = fs_trash($scope, $uid);
}

render_view('admin_files', array(
    'title' => '文件管理',
    'scope' => $scope,
    'uid' => $uid,
    'owner' => $owner,
    'userlist' => $userlist,
    'items' => $list,
    'dir' => $dir,
    'crumbs' => $crumbs,
    'trash' => $trash,
    'me' => $me,
));
