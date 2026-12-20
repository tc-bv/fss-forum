<?php

require_admin();
$me = current_user();
$id = (int) query('id', 0);
$u = user_by_id($id);
if (!$u) {
    flash('error', '账号不存在');
    redirect(url('admin/users'));
}
if (!can_manage_user($u, $me) && (int) $u['id'] !== (int) $me['id']) {
    flash('error', '没有权限查看这个账号');
    redirect(url('admin/users'));
}

$roots = fs_children('user', $id, 0);
$used = fs_used_bytes($id);
$quota = fs_quota_bytes($id);
$downloads = (int) db_val(db('logs'), 'SELECT COUNT(*) FROM downloads WHERE owner_id = ?', array($id), 0);
$uploads = (int) db_val(db('logs'), 'SELECT COUNT(*) FROM uploads WHERE owner_id = ?', array($id), 0);
$public = (int) db_val(db('config'), 'SELECT COUNT(*) FROM filemap WHERE owner = ? AND scope = ? AND deleted = 0', array($id, 'public'), 0);
$recent = db_all(db('logs'), 'SELECT * FROM downloads WHERE owner_id = ? ORDER BY id DESC LIMIT 10', array($id));
$targets = db_all(db('users'), 'SELECT id, username, email FROM users WHERE id <> ? AND status = 1 AND deleted_at IS NULL ORDER BY username LIMIT 500', array($id));
$teams = db_all(db('users'), 'SELECT g.id, g.name, m.role FROM group_members m JOIN groups g ON g.id = m.group_id WHERE m.user_id = ? ORDER BY g.name', array($id));

render_view('admin_user', array(
    'title' => '账号 #' . $id,
    'u' => $u,
    'me' => $me,
    'roots' => $roots,
    'used' => $used,
    'quota' => $quota,
    'downloads' => $downloads,
    'uploads' => $uploads,
    'public_count' => $public,
    'recent' => $recent,
    'targets' => $targets,
    'teams' => $teams,
));
