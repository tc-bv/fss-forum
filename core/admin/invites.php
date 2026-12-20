<?php

require dirname(dirname(__DIR__)) . '/config/config.php';
require ND_APP . '/bootstrap.php';

require_admin();
$me = current_user();
$batch = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) post('action');
    if ($action === 'create') {
        $r = account_invite_create(array(
            'username' => (string) post('username'),
            'email' => (string) post('email'),
            'note' => (string) post('note'),
            'group_id' => (int) post('group_id'),
            'is_admin' => bool_post('is_admin'),
            'quota_mb' => (int) post('quota_mb'),
            'max_uses' => (int) post('max_uses', 1),
            'expires_hours' => (int) post('expires_hours'),
        ), $me);
        if (isset($r['error'])) {
            flash('error', $r['error']);
        } else {
            flash('success', '邀请已创建：' . account_invite_url($r['token']));
        }
        redirect(url('admin/invites'));
    } elseif ($action === 'revoke') {
        $id = (int) post('id');
        db_run(db('users'), 'UPDATE account_invites SET status = 0 WHERE id = ?', array($id));
        audit('invite_revoke', 'invite', $id, '');
        flash('success', '邀请已停用');
        redirect(url('admin/invites'));
    } elseif ($action === 'batch') {
        $batch = account_batch_create((string) post('lines'), $me, (int) post('group_id'), (int) post('quota_mb'));
        audit('batch_create', 'user', 0, '批量开户 ' . count($batch['created']) . ' 个');
    }
}

$invites = db_all(
    db('users'),
    'SELECT i.*, u.username AS creator_name FROM account_invites i LEFT JOIN users u ON u.id = i.created_by ORDER BY i.id DESC LIMIT 200'
);
$groups = nd_group_list_all(false);
$ops = db_all(db('users'), 'SELECT * FROM account_ops ORDER BY id DESC LIMIT 40');
$batchGroups = array();
foreach ($groups as $g) {
    $batchGroups[(int) $g['id']] = $g;
}
render_view('admin_invites', array(
    'title' => '邀请与批量开户',
    'me' => $me,
    'invites' => $invites,
    'groups' => $groups,
    'batch' => $batch,
    'ops' => $ops,
));
