<?php

require_admin();
$me = current_user();
$isInit = is_init($me);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) post('action');
    $id = (int) post('id');
    $target = user_by_id($id);

    if (!$target || !can_manage_user($target, $me)) {
        flash('error', '没有权限管理这个账号');
        redirect(url('admin/users'));
    }

    if ($action === 'disable') {
        db_run(db('users'), 'UPDATE users SET status = 0 WHERE id = ?', array($id));
        audit('user_disable', 'user', $id, $target['username']);
        flash('success', '已停用 ' . $target['username']);
    } elseif ($action === 'enable') {
        db_run(db('users'), 'UPDATE users SET status = 1 WHERE id = ?', array($id));
        audit('user_enable', 'user', $id, $target['username']);
        flash('success', '已启用 ' . $target['username']);
    } elseif ($action === 'soft_delete') {
        soft_delete_user($id, $me);
        flash('success', '已注销 ' . $target['username'] . '（软删除，可恢复）');
    } elseif ($action === 'retire_transfer' || $action === 'retire_public' || $action === 'retire_keep') {
        if (!$isInit && (int) $me['id'] !== 1 && !in_admin_mode()) {
            flash('error', '没有权限处理离职');
        } else {
            $mode = $action === 'retire_transfer' ? 'transfer' : ($action === 'retire_public' ? 'public' : 'keep');
            $targetId = (int) post('target_id');
            if (account_retire($id, $mode, $targetId, $me)) {
                flash('success', $mode === 'transfer' ? '文件与内容已转交，原账号已注销' : ($mode === 'public' ? '已归档到公共空间，原账号已注销' : '账号已注销'));
                redirect(url('admin/users'));
            } else {
                flash('error', '离职处理失败：请检查目标账号、配额或文件权限');
            }
        }
    } elseif ($action === 'merge') {
        $targetId = (int) post('target_id');
        if ($targetId === $id) {
            flash('error', '不能合并到自身');
        } elseif (account_merge_into($id, $targetId, $me)) {
            flash('success', '账号已合并，原账号已删除');
            redirect(url('admin/users'));
        } else {
            flash('error', '合并失败：目标账号不可用或空间不足');
        }
    } elseif ($action === 'restore') {
        restore_user($id);
        flash('success', '已恢复 ' . $target['username']);
    } elseif ($action === 'purge') {
        if (!$isInit) {
            flash('error', '只有 InitUser 可以彻底删除账号');
        } else {
            purge_user($id);
            flash('success', '账号与全部文件已彻底删除');
        }
    } elseif ($action === 'grant') {
        if (!$isInit) {
            flash('error', '只有 InitUser 可以授予管理员');
        } else {
            db_run(db('users'), 'UPDATE users SET is_admin = 1 WHERE id = ?', array($id));
            audit('user_grant_admin', 'user', $id, $target['username']);
            flash('success', '已授予管理员');
        }
    } elseif ($action === 'revoke') {
        if (!$isInit) {
            flash('error', '只有 InitUser 可以撤销管理员');
        } else {
            db_run(db('users'), 'UPDATE users SET is_admin = 0 WHERE id = ?', array($id));
            audit('user_revoke_admin', 'user', $id, $target['username']);
            flash('success', '已撤销管理员');
        }
    } elseif ($action === 'reset_password') {
        $new = (string) post('new_password');
        if (!pw_strength_ok($new)) {
            flash('error', '新密码需要 8-128 位');
        } elseif ($id === 1 && !$isInit) {
            flash('error', '无权修改 InitUser');
        } else {
            db_run(db('users'), 'UPDATE users SET password = ? WHERE id = ?', array(pw_hash($new), $id));
            audit('user_reset_password', 'user', $id, $target['username']);
            flash('success', '密码已重置');
        }
    }
    redirect(url('admin/users', array('id' => $id)));
}

$q = trim((string) query('q', ''));
$filter = (string) query('filter', 'all');
$page = max(1, (int) query('page', 1));
$per = cfg_int('admin_user_page_size', 20, 10, 100);

$where = '1 = 1';
$params = array();
if ($q !== '') {
    $where .= ' AND (username LIKE ? OR email LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
if ($filter === 'active') {
    $where .= ' AND deleted_at IS NULL AND status = 1';
} elseif ($filter === 'disabled') {
    $where .= ' AND deleted_at IS NULL AND status = 0';
} elseif ($filter === 'deleted') {
    $where .= ' AND deleted_at IS NOT NULL';
} elseif ($filter === 'admin') {
    $where .= ' AND is_admin = 1';
}

$db = db('users');
$total = (int) db_val($db, 'SELECT COUNT(*) FROM users WHERE ' . $where, $params, 0);
$rows = db_all($db, 'SELECT * FROM users WHERE ' . $where . ' ORDER BY id ASC LIMIT ' . $per . ' OFFSET ' . (($page - 1) * $per), $params);

foreach ($rows as $i => $u) {
    $rows[$i]['files'] = (int) db_val(db('config'), 'SELECT COUNT(*) FROM filemap WHERE owner = ? AND deleted = 0 AND is_dir = 0', array((int) $u['id']), 0);
    $rows[$i]['bytes'] = fs_used_bytes((int) $u['id']);
}

render_view('admin_users', array(
    'title' => ed_text('用户管理', '选手管理'),
    'rows' => $rows,
    'q' => $q,
    'filter' => $filter,
    'page' => $page,
    'pages' => max(1, (int) ceil($total / $per)),
    'total' => $total,
    'me' => $me,
));
