<?php

$me = current_user();
if (!cfg_bool('public_guest', true) && !$me) {
    require_login();
}
$dir = (int) query('dir', 0);
$q = trim((string) query('q', ''));
$hide = user_deleted_ids();

if ($dir > 0) {
    $d = fs_row($dir);
    if (!$d || $d['scope'] !== 'public' || (int) $d['is_dir'] !== 1) {
        flash('error', '目录不存在');
        redirect(url('public'));
    }
    if (!$me && !fs_guest_visible($d)) {
        render_view('error', array(
            'title' => '需要登录',
            'code' => 403,
            'message' => '这个目录仅对登录用户开放，请先登录。',
        ), 'guest');
        exit;
    }
    $crumbs = fs_breadcrumb('public', 0, $dir);
} else {
    $crumbs = array();
}

if ($q !== '') {
    $rows = fs_public_search($q);
} else {
    $rows = fs_children('public', 0, $dir);
}

$list = array();
foreach ($rows as $r) {
    if (!fs_owner_visible((int) $r['owner_id'], $hide)) {
        continue;
    }
    if (!$me && !fs_guest_visible($r)) {
        continue;
    }
    $r['kind'] = (int) $r['is_dir'] === 1 ? 'folder' : file_kind($r['name'], $r['mime']);
    $r['can_rename'] = $me ? fs_can_rename($r, $me) : false;
    $r['can_delete'] = $me ? fs_can_delete($r, $me) : false;
    $r['can_upload'] = $me ? fs_can_upload_into($r, $me) : false;
    $r['can_purge'] = fs_can_purge($me);
    $list[] = $r;
}

$parent = $dir > 0 ? fs_row($dir) : null;
$canUploadHere = $me && ($dir === 0 || ($parent && fs_can_upload_into($parent, $me)));

render_view('public', array(
    'title' => '公共文件',
    'items' => $list,
    'dir' => $dir,
    'crumbs' => $crumbs,
    'q' => $q,
    'me' => $me,
    'can_upload_here' => $canUploadHere,
));
