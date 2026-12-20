<?php

require dirname(__DIR__) . '/config/config.php';
require ND_APP . '/bootstrap.php';

require_login();
$me = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim((string) post('name'));
    $desc = (string) post('description');
    $vis = (string) post('default_visibility', cfg('group_default_visibility', 'group'));
    $quota = (int) post('quota_mb', cfg_int('group_quota_mb', 0, 0));
    $type = (string) post('type', cfg('group_default_type', 'work'));
    $typeLabel = (string) post('type_label', '');
    $canCreate = is_admin($me) || cfg_bool('allow_user_create_group', false);
    if (!$canCreate) {
        flash('error', '当前只有管理员可以创建团队空间');
        redirect(url('teams'));
    }
    if ($name === '') {
        flash('error', '请填写团队名称');
        redirect(url('teams'));
    }
    $gid = nd_group_create($name, $desc, $vis, $quota, (int) $me['id'], $type, $typeLabel);
    if ($gid <= 0) {
        flash('error', '创建失败，请检查名称');
        redirect(url('teams'));
    }
    flash('success', '团队空间已创建');
    redirect(url('team', array('id' => $gid)));
}

$my = nd_group_list_for_user((int) $me['id']);
if (is_admin($me)) {
    $all = nd_group_list_all(true);
    $byId = array();
    foreach ($my as $g) {
        $byId[(int) $g['id']] = $g;
    }
    foreach ($all as $g) {
        if (!isset($byId[(int) $g['id']])) {
            $g['my_role'] = '';
            $my[] = $g;
        }
    }
    usort($my, function ($a, $b) {
        return strcasecmp($a['name'], $b['name']);
    });
}
foreach ($my as $i => $g) {
    $my[$i]['used'] = nd_group_used_bytes((int) $g['id']);
    $my[$i]['quota'] = nd_group_quota_bytes((int) $g['id']);
    $my[$i]['files'] = nd_group_file_count((int) $g['id']);
    $my[$i]['members'] = (int) db_val(db('users'), 'SELECT COUNT(*) FROM group_members WHERE group_id = ?', array((int) $g['id']), 0);
    if ($my[$i]['my_role'] === '') {
        $my[$i]['my_role'] = nd_group_role((int) $g['id'], (int) $me['id']);
    }
}
render_view('teams', array(
    'title' => '团队空间',
    'groups' => $my,
    'me' => $me,
    'can_create' => is_admin($me) || cfg_bool('allow_user_create_group', false),
));
