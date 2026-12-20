<?php

require dirname(__DIR__) . '/config/config.php';
require ND_APP . '/bootstrap.php';

require_login();
$me = current_user();
$gid = (int) query('id', 0);
$g = nd_group_row($gid);
if (!$g || (int) $g['status'] !== 1) {
    flash('error', '团队空间不存在');
    redirect(url('teams'));
}
if (!nd_group_space_visible($gid, (int) $me['id'])) {
    flash('error', '你不是这个团队的成员');
    redirect(url('teams'));
}
$role = nd_group_role($gid, (int) $me['id']);
$canManage = nd_group_can_manage($gid, (int) $me['id']);
$dir = (int) query('dir', 0);
$q = trim((string) query('q', ''));
$page = max(1, (int) query('page', 1));
$per = cfg_int('group_page_size', 20, 5, 200);
$sort = (string) query('sort', 'name');
if (!in_array($sort, array('name', 'size_desc', 'size_asc', 'time_desc', 'time_asc', 'type'), true)) {
    $sort = 'name';
}
$type = (string) query('type', 'all');
if (!in_array($type, array('all', 'image', 'video', 'audio', 'doc', 'archive'), true)) {
    $type = 'all';
}

$crumbs = array();
if ($dir > 0) {
    $d = fs_row($dir);
    if (!$d || $d['scope'] !== 'group' || (int) $d['owner_id'] !== $gid || (int) $d['is_dir'] !== 1 || !fs_can_view($d, $me)) {
        flash('error', '目录不存在或没有访问权限');
        redirect(url('team', array('id' => $gid)));
    }
    $crumbs = fs_breadcrumb('group', $gid, $dir);
}

if ($q !== '') {
    $items = nd_group_search($gid, $q, 500);
} else {
    $items = fs_children('group', $gid, $dir, false, $sort, $type);
}
$items = array_values(array_filter($items, function ($it) use ($me) {
    return fs_can_view($it, $me);
}));
$total = count($items);
$pages = max(1, (int) ceil($total / $per));
if ($page > $pages) {
    $page = $pages;
}
$items = array_slice($items, ($page - 1) * $per, $per);
foreach ($items as $i => $it) {
    $items[$i]['kind'] = (int) $it['is_dir'] === 1 ? 'folder' : file_kind($it['name'], $it['mime']);
    $items[$i]['can_rename'] = fs_can_rename($it, $me);
    $items[$i]['can_delete'] = fs_can_delete($it, $me);
    $items[$i]['can_share'] = fs_can_share($it, $me);
    $items[$i]['can_download'] = fs_can_download($it, $me);
    $items[$i]['acl'] = nd_acl_resolve($it, $me);
}
$rootAcl = nd_group_root_acl($gid, $me);
$isMember = nd_group_member($gid, (int) $me['id']) || $canManage;
$canUploadHere = $isMember && ($dir > 0 ? fs_can_upload_into(fs_row($dir), $me) : !empty($rootAcl['upload']));
$canMkdirHere = $canUploadHere;
render_view('team', array(
    'title' => $g['name'],
    'g' => $g,
    'me' => $me,
    'role' => $role,
    'can_manage' => $canManage,
    'items' => $items,
    'dir' => $dir,
    'crumbs' => $crumbs,
    'q' => $q,
    'page' => $page,
    'pages' => $pages,
    'total' => $total,
    'per' => $per,
    'sort' => $sort,
    'type' => $type,
    'used' => nd_group_used_bytes($gid),
    'quota' => nd_group_quota_bytes($gid),
    'member_count' => (int) db_val(db('users'), 'SELECT COUNT(*) FROM group_members WHERE group_id = ?', array($gid), 0),
    'can_upload_here' => $canUploadHere,
    'can_mkdir_here' => $canMkdirHere,
    'root_acl' => $rootAcl,
));
