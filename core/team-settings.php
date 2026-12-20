<?php

require dirname(__DIR__) . '/config/config.php';
require ND_APP . '/bootstrap.php';

require_login();
$me = current_user();
$gid = (int) query('id', 0);
$g = nd_group_row($gid);
if (!$g) {
    flash('error', '团队空间不存在');
    redirect(url('teams'));
}
$canManage = nd_group_can_manage($gid, (int) $me['id']);
if (!$canManage) {
    flash('error', '只有团队管理员可以修改设置');
    redirect(url('team', array('id' => $gid)));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) post('action');
    if ($action === 'update') {
        $ok = nd_group_update($gid, array(
            'name' => (string) post('name'),
            'description' => (string) post('description'),
            'type' => (string) post('type', 'work'),
            'type_label' => (string) post('type_label', ''),
            'default_visibility' => (string) post('default_visibility'),
            'quota_mb' => (int) post('quota_mb'),
            'status' => (int) post('status', 1),
            'perm' => isset($_POST['perm']) && is_array($_POST['perm']) ? $_POST['perm'] : array(),
        ), (int) $me['id']);
        flash($ok ? 'success' : 'error', $ok ? '团队设置已保存' : '保存失败');
    } elseif ($action === 'add_member') {
        $username = trim((string) post('username'));
        $u = user_by_login($username);
        $role = (string) post('role', 'member');
        if (!$u || $u['deleted_at'] !== null || (int) $u['status'] !== 1) {
            flash('error', '账号不存在或已停用');
        } elseif (!nd_group_add_member($gid, (int) $u['id'], $role, (int) $me['id'])) {
            flash('error', '添加成员失败');
        } else {
            flash('success', '已加入团队：' . $u['username']);
        }
    } elseif ($action === 'remove_member') {
        $uid = (int) post('user_id');
        if (nd_group_remove_member($gid, $uid, (int) $me['id'])) {
            flash('success', '成员已移出团队');
        } else {
            flash('error', '不能移出团队创建者');
        }
    } elseif ($action === 'role') {
        $uid = (int) post('user_id');
        $role = (string) post('role');
        if (nd_group_set_role($gid, $uid, $role, (int) $me['id'])) {
            flash('success', '角色已更新');
        } else {
            flash('error', '角色更新失败');
        }
    }
    redirect(url('team/settings', array('id' => $gid)));
}

$members = nd_group_members($gid);
render_view('team_settings', array(
    'title' => $g['name'] . ' · 设置',
    'g' => $g,
    'me' => $me,
    'members' => $members,
    'used' => nd_group_used_bytes($gid),
    'quota' => nd_group_quota_bytes($gid),
    'can_manage' => $canManage,
));
