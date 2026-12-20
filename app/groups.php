<?php
/**
 * 部门 / 项目组空间、成员与目录 ACL。
 * 组空间使用 files.scope = 'group'、owner = 组 ID，实体库在 store/groups/g<id>.db。
 */

function nd_group_db($gid)
{
    $gid = (int) $gid;
    if ($gid <= 0) {
        throw new RuntimeException('bad group id');
    }
    return db('group', $gid);
}

function nd_group_row($gid)
{
    $gid = (int) $gid;
    if ($gid <= 0) {
        return null;
    }
    return db_one(db('users'), 'SELECT * FROM groups WHERE id = ?', array($gid));
}

function nd_group_by_slug($slug)
{
    $slug = trim((string) $slug);
    if ($slug === '') {
        return null;
    }
    return db_one(db('users'), 'SELECT * FROM groups WHERE slug = ?', array($slug));
}

function nd_group_slug($name, $excludeId = 0)
{
    $base = strtolower(trim((string) $name));
    $base = preg_replace('/[^a-z0-9]+/', '-', $base);
    $base = trim((string) $base, '-');
    if ($base === '') {
        $base = 'team';
    }
    $base = substr($base, 0, 32);
    $slug = $base;
    $i = 2;
    while (db_one(db('users'), 'SELECT id FROM groups WHERE slug = ? AND id <> ? LIMIT 1', array($slug, (int) $excludeId))) {
        $slug = $base . '-' . $i;
        $i++;
    }
    return $slug;
}


function nd_group_types()
{
    return edition_oi() ? array('work' => '综合战队', 'oi' => 'OI 战队', 'custom' => '自定义') : array('work' => '工作团队', 'custom' => '自定义');
}

function nd_group_type_label($g)
{
    if (!$g) {
        return edition_oi() ? '综合战队' : '工作团队';
    }
    $type = (string) $g['type'];
    if ($type === 'custom') {
        $custom = trim((string) $g['type_label']);
        return $custom !== '' ? $custom : (edition_oi() ? '自定义战队' : '自定义团队');
    }
    $types = nd_group_types();
    return isset($types[$type]) ? $types[$type] : (edition_oi() ? '综合战队' : '工作团队');
}

function nd_group_list_for_user($uid)
{
    $uid = (int) $uid;
    if ($uid <= 0) {
        return array();
    }
    return db_all(
        db('users'),
        'SELECT g.*, m.role AS my_role FROM groups g JOIN group_members m ON m.group_id = g.id WHERE m.user_id = ? AND g.status = 1 ORDER BY g.name COLLATE NOCASE ASC',
        array($uid)
    );
}

function nd_group_list_all($withArchived = false)
{
    $sql = 'SELECT g.*, (SELECT COUNT(*) FROM group_members m WHERE m.group_id = g.id) AS member_count FROM groups g';
    if (!$withArchived) {
        $sql .= ' WHERE g.status = 1';
    }
    $sql .= ' ORDER BY g.name COLLATE NOCASE ASC';
    return db_all(db('users'), $sql);
}

function nd_group_role($gid, $uid)
{
    $gid = (int) $gid;
    $uid = (int) $uid;
    if ($gid <= 0 || $uid <= 0) {
        return '';
    }
    $g = nd_group_row($gid);
    if (!$g) {
        return '';
    }
    if ((int) $g['created_by'] === $uid) {
        return 'owner';
    }
    if ($uid === 1 || is_admin(user_by_id($uid))) {
        return 'admin';
    }
    $role = (string) db_val(db('users'), 'SELECT role FROM group_members WHERE group_id = ? AND user_id = ?', array($gid, $uid), '');
    return $role;
}

function nd_group_member($gid, $uid)
{
    return nd_group_role($gid, $uid) !== '';
}

function nd_group_can_manage($gid, $uid = 0)
{
    if ($uid <= 0) {
        $me = current_user();
        $uid = $me ? (int) $me['id'] : 0;
    }
    $role = nd_group_role($gid, $uid);
    return $role === 'owner' || $role === 'admin' || (int) $uid === 1 || is_admin(user_by_id($uid));
}

function nd_group_members($gid)
{
    return db_all(
        db('users'),
        'SELECT m.*, u.username, u.display_name, u.email, u.status, u.deleted_at, u.is_private
         FROM group_members m JOIN users u ON u.id = m.user_id
         WHERE m.group_id = ? ORDER BY CASE m.role WHEN \'owner\' THEN 0 WHEN \'admin\' THEN 1 ELSE 2 END, u.username COLLATE NOCASE ASC',
        array((int) $gid)
    );
}

function nd_group_create($name, $desc, $defaultVisibility, $quotaMb, $uid, $type = 'work', $typeLabel = '')
{
    $name = trim((string) $name);
    if ($name === '' || mb_strlen($name, 'UTF-8') > 60) {
        return 0;
    }
    $desc = trim((string) $desc);
    if (mb_strlen($desc, 'UTF-8') > 1000) {
        $desc = mb_substr($desc, 0, 1000, 'UTF-8');
    }
    $vis = in_array($defaultVisibility, array('private', 'group', 'site'), true) ? $defaultVisibility : 'group';
    $type = in_array($type, array('work', 'oi', 'custom'), true) ? $type : 'work';
    $typeLabel = trim((string) $typeLabel);
    if (mb_strlen($typeLabel, 'UTF-8') > 30) {
        $typeLabel = mb_substr($typeLabel, 0, 30, 'UTF-8');
    }
    $quotaMb = max(0, (int) $quotaMb);
    if ($quotaMb === 0) {
        $quotaMb = (int) cfg('group_quota_mb', 0);
    }
    $slug = nd_group_slug($name);
    $ts = now();
    $users = db('users');
    $gid = (int) db_tx($users, function () use ($users, $name, $slug, $desc, $uid, $ts, $quotaMb, $vis, $type, $typeLabel) {
        db_run(
            $users,
            'INSERT INTO groups(name, slug, description, created_by, created_at, updated_at, status, quota_mb, default_visibility, type, type_label)
             VALUES(?, ?, ?, ?, ?, ?, 1, ?, ?, ?, ?)',
            array($name, $slug, $desc, (int) $uid, $ts, $ts, $quotaMb, $vis, $type, $type === 'custom' ? $typeLabel : '')
        );
        $gid = (int) $users->lastInsertRowID();
        db_run($users, 'INSERT OR REPLACE INTO group_members(group_id, user_id, role, created_at) VALUES(?, ?, ?, ?)', array($gid, (int) $uid, 'owner', $ts));
        return $gid;
    });
    try {
        nd_group_db($gid);
    } catch (Throwable $e) {
        db_tx(db('users'), function () use ($gid) {
            $users = db('users');
            db_run($users, 'DELETE FROM group_members WHERE group_id = ?', array($gid));
            db_run($users, 'DELETE FROM groups WHERE id = ?', array($gid));
        });
        throw $e;
    }
    audit('group_create', 'group', $gid, $name);
    return $gid;
}

function nd_group_update($gid, $data, $uid)
{
    $g = nd_group_row($gid);
    if (!$g || !nd_group_can_manage($gid, $uid)) {
        return false;
    }
    $name = isset($data['name']) ? trim((string) $data['name']) : (string) $g['name'];
    if ($name === '' || mb_strlen($name, 'UTF-8') > 60) {
        return false;
    }
    $desc = isset($data['description']) ? trim((string) $data['description']) : (string) $g['description'];
    if (mb_strlen($desc, 'UTF-8') > 1000) {
        $desc = mb_substr($desc, 0, 1000, 'UTF-8');
    }
    $vis = isset($data['default_visibility']) ? (string) $data['default_visibility'] : (string) $g['default_visibility'];
    if (!in_array($vis, array('private', 'group', 'site'), true)) {
        $vis = 'group';
    }
    $type = isset($data['type']) ? (string) $data['type'] : (string) $g['type'];
    if (!in_array($type, array('work', 'oi', 'custom'), true)) {
        $type = 'work';
    }
    $typeLabel = isset($data['type_label']) ? trim((string) $data['type_label']) : (string) $g['type_label'];
    if (mb_strlen($typeLabel, 'UTF-8') > 30) {
        $typeLabel = mb_substr($typeLabel, 0, 30, 'UTF-8');
    }
    $quota = isset($data['quota_mb']) ? max(0, (int) $data['quota_mb']) : (int) $g['quota_mb'];
    $status = isset($data['status']) ? (int) $data['status'] : (int) $g['status'];
    $status = $status === 1 ? 1 : 0;
    $perms = array();
    foreach (nd_acl_keys() as $k) {
        if (isset($data['perm'][$k])) {
            $v = (int) $data['perm'][$k];
            $perms[$k] = ($v === 0 || $v === 1) ? $v : -1;
        } else {
            $perms[$k] = isset($g['perm_' . $k]) ? (int) $g['perm_' . $k] : -1;
        }
    }
    $slug = nd_group_slug($name, (int) $gid);
    db_run(
        db('users'),
        'UPDATE groups SET name = ?, slug = ?, description = ?, default_visibility = ?, quota_mb = ?, status = ?, updated_at = ?, type = ?, type_label = ?, perm_view = ?, perm_download = ?, perm_upload = ?, perm_share = ?, perm_rename = ?, perm_delete = ? WHERE id = ?',
        array($name, $slug, $desc, $vis, $quota, $status, now(), $type, $type === 'custom' ? $typeLabel : '', $perms['view'], $perms['download'], $perms['upload'], $perms['share'], $perms['rename'], $perms['delete'], (int) $gid)
    );
    audit('group_update', 'group', (int) $gid, $name);
    return true;
}

function nd_group_add_member($gid, $uid, $role = 'member', $actor = 0)
{
    $gid = (int) $gid;
    $uid = (int) $uid;
    if ($gid <= 0 || $uid <= 0 || !nd_group_row($gid) || !user_by_id($uid)) {
        return false;
    }
    if ($actor > 0 && !nd_group_can_manage($gid, $actor)) {
        return false;
    }
    if (!in_array($role, array('admin', 'member'), true)) {
        $role = 'member';
    }
    db_run(db('users'), 'INSERT OR IGNORE INTO group_members(group_id, user_id, role, created_at) VALUES(?, ?, ?, ?)', array($gid, $uid, $role, now()));
    db_run(db('users'), 'UPDATE group_members SET role = ? WHERE group_id = ? AND user_id = ?', array($role, $gid, $uid));
    audit('group_add_member', 'group', $gid, 'user#' . $uid . ' ' . $role);
    return true;
}

function nd_group_remove_member($gid, $uid, $actor = 0)
{
    $gid = (int) $gid;
    $uid = (int) $uid;
    $g = nd_group_row($gid);
    if (!$g || !$uid) {
        return false;
    }
    if ((int) $g['created_by'] === $uid) {
        return false;
    }
    if ($actor > 0 && !nd_group_can_manage($gid, $actor) && $actor !== $uid) {
        return false;
    }
    db_run(db('users'), 'DELETE FROM group_members WHERE group_id = ? AND user_id = ?', array($gid, $uid));
    audit('group_remove_member', 'group', $gid, 'user#' . $uid);
    return true;
}

function nd_group_set_role($gid, $uid, $role, $actor = 0)
{
    $g = nd_group_row($gid);
    if (!$g || !$uid || (int) $g['created_by'] === (int) $uid) {
        return false;
    }
    if ($actor > 0 && !nd_group_can_manage($gid, $actor)) {
        return false;
    }
    if (!in_array($role, array('admin', 'member'), true)) {
        return false;
    }
    db_run(db('users'), 'UPDATE group_members SET role = ? WHERE group_id = ? AND user_id = ?', array($role, (int) $gid, (int) $uid));
    audit('group_set_role', 'group', (int) $gid, 'user#' . $uid . ' ' . $role);
    return true;
}

/** 目录可见性基线。 */
function nd_acl_base($visibility)
{
    if ($visibility === 'private') {
        return array('view' => 0, 'download' => 0, 'upload' => 0, 'share' => 0, 'rename' => 0, 'delete' => 0);
    }
    if ($visibility === 'site') {
        return array('view' => 1, 'download' => 1, 'upload' => 0, 'share' => 0, 'rename' => 0, 'delete' => 0);
    }
    return array('view' => 1, 'download' => 1, 'upload' => 1, 'share' => 1, 'rename' => 0, 'delete' => 0);
}

function nd_acl_full()
{
    return array('view' => 1, 'download' => 1, 'upload' => 1, 'share' => 1, 'rename' => 1, 'delete' => 1);
}

function nd_acl_keys()
{
    return array('view', 'download', 'upload', 'share', 'rename', 'delete');
}

/** 计算组内文件/目录的继承 ACL；$user 为 null 表示游客。 */
function nd_acl_resolve($row, $user = null)
{
    if (!$row || $row['scope'] !== 'group') {
        return nd_acl_base('group');
    }
    $uid = $user ? (int) $user['id'] : 0;
    if ($uid === 1) {
        return nd_acl_full();
    }
    $gid = (int) $row['owner_id'];
    $role = nd_group_role($gid, $uid);
    if ($role === 'owner' || $role === 'admin') {
        return nd_acl_full();
    }
    $g = nd_group_row($gid);
    $vis = $g ? (string) $g['default_visibility'] : 'group';
    $nonMember = $role === '';
    if ($nonMember && $vis !== 'site') {
        return nd_acl_base('private');
    }
    $state = nd_acl_base($vis);
    if ($g) {
        foreach (nd_acl_keys() as $k) {
            if (isset($g['perm_' . $k]) && (int) $g['perm_' . $k] >= 0) {
                $state[$k] = (int) $g['perm_' . $k];
            }
        }
    }
    $chain = array();
    $cur = $row;
    $guard = 0;
    while ($cur && $guard < ND_MAX_DEPTH + 2) {
        array_unshift($chain, $cur);
        $parent = (int) $cur['parent'];
        if ($parent <= 0) {
            break;
        }
        $cur = fs_row($parent, true);
        $guard++;
    }

    $blocked = false;
    foreach ($chain as $node) {
        $v = isset($node['visibility']) ? (string) $node['visibility'] : '';
        if (in_array($v, array('private', 'group', 'site'), true)) {
            $state = nd_acl_base($v);
        }
        foreach (nd_acl_keys() as $k) {
            $col = 'perm_' . $k;
            if (isset($node[$col]) && (int) $node[$col] >= 0) {
                $state[$k] = (int) $node[$col] === 1 ? 1 : 0;
            }
        }
        $creator = isset($node['created_by']) ? (int) $node['created_by'] : 0;
        if ($creator === $uid) {
            $state = nd_acl_full();
        } elseif (!$state['view']) {
            $blocked = true;
        }
    }
    if ($blocked) {
        $state['view'] = 0;
        $state['download'] = 0;
        $state['upload'] = 0;
        $state['share'] = 0;
        $state['rename'] = 0;
        $state['delete'] = 0;
    }
    if ($nonMember) {
        // 非成员最多只能读取全站可见的内容，子目录不能把写权限重新放开。
        $state['upload'] = 0;
        $state['share'] = 0;
        $state['rename'] = 0;
        $state['delete'] = 0;
    }
    if ($uid <= 0) {
        $state['view'] = 0;
        $state['download'] = 0;
        $state['upload'] = 0;
        $state['share'] = 0;
        $state['rename'] = 0;
        $state['delete'] = 0;
    }
    return $state;
}

function nd_acl_can($row, $perm, $user = null)
{
    if (!$row) {
        return false;
    }
    if ($row['scope'] !== 'group') {
        return false;
    }
    $acl = nd_acl_resolve($row, $user);
    return !empty($acl[$perm]);
}

function nd_acl_set($id, $visibility, $perms, $actor = 0)
{
    $row = fs_row((int) $id);
    if (!$row || $row['scope'] !== 'group') {
        return false;
    }
    if ($actor > 0 && !nd_acl_can($row, 'rename', user_by_id($actor)) && !nd_group_can_manage((int) $row['owner_id'], $actor)) {
        return false;
    }
    if (!in_array($visibility, array('inherit', 'private', 'group', 'site'), true)) {
        $visibility = 'inherit';
    }
    $vals = array();
    foreach (nd_acl_keys() as $k) {
        $v = isset($perms[$k]) ? (int) $perms[$k] : -1;
        if ($v !== 0 && $v !== 1) {
            $v = -1;
        }
        $vals[$k] = $v;
    }
    db_run(
        fs_db('group', (int) $row['owner_id']),
        'UPDATE files SET visibility = ?, perm_view = ?, perm_download = ?, perm_upload = ?, perm_share = ?, perm_rename = ?, perm_delete = ?, updated_at = ? WHERE id = ?',
        array($visibility, $vals['view'], $vals['download'], $vals['upload'], $vals['share'], $vals['rename'], $vals['delete'], now(), (int) $id)
    );
    db_run(db('config'), 'UPDATE filemap SET visibility = ?, updated_at = ? WHERE id = ?', array($visibility, now(), (int) $id));
    audit('group_acl', 'file', (int) $id, $visibility . ' ' . json_encode($vals));
    return true;
}


/** 组根目录的伪文件行，用于套用同一套 ACL。 */
function nd_group_root_row($gid)
{
    return array(
        'id' => 0, 'scope' => 'group', 'owner_id' => (int) $gid, 'parent' => 0, 'is_dir' => 1,
        'visibility' => 'inherit', 'perm_view' => -1, 'perm_download' => -1, 'perm_upload' => -1,
        'perm_share' => -1, 'perm_rename' => -1, 'perm_delete' => -1,
    );
}

function nd_group_root_acl($gid, $user = null)
{
    return nd_acl_resolve(nd_group_root_row($gid), $user);
}

function nd_group_can_upload_root($gid, $user = null)
{
    if (!$user) {
        $user = current_user();
    }
    if (!$user) {
        return false;
    }
    return !empty(nd_group_root_acl($gid, $user)['upload']);
}

function nd_group_used_bytes($gid)
{
    return (int) db_val(
        db('config'),
        'SELECT COALESCE(SUM(size), 0) FROM filemap WHERE scope = ? AND owner = ? AND deleted = 0 AND is_dir = 0',
        array('group', (int) $gid),
        0
    );
}

function nd_group_quota_bytes($gid)
{
    $g = nd_group_row($gid);
    $mb = $g ? (int) $g['quota_mb'] : 0;
    return $mb > 0 ? $mb * 1024 * 1024 : 0;
}

function nd_group_quota_ok($gid, $add)
{
    $quota = nd_group_quota_bytes($gid);
    if ($quota <= 0) {
        return true;
    }
    return nd_group_used_bytes($gid) + (int) $add <= $quota;
}

function nd_group_file_count($gid)
{
    return (int) db_val(db('config'), 'SELECT COUNT(*) FROM filemap WHERE scope = ? AND owner = ? AND deleted = 0 AND is_dir = 0', array('group', (int) $gid), 0);
}

function nd_group_space_visible($gid, $uid)
{
    $g = nd_group_row($gid);
    if (!$g || (int) $g['status'] !== 1) {
        return false;
    }
    if ((int) $uid === 1 || is_admin(user_by_id($uid)) || nd_group_member($gid, $uid)) {
        return true;
    }
    return (string) $g['default_visibility'] === 'site';
}

function nd_group_search($gid, $q, $limit = 200)
{
    $tokens = nd_search_tokens($q);
    if (!$tokens) {
        return array();
    }
    $where = array();
    $params = array('group', (int) $gid);
    foreach ($tokens as $t) {
        $where[] = "(name LIKE ? ESCAPE '\\' OR title LIKE ? ESCAPE '\\' OR description LIKE ? ESCAPE '\\' OR tags LIKE ? ESCAPE '\\' OR content LIKE ? ESCAPE '\\')";
        $like = nd_like($t);
        for ($i = 0; $i < 5; $i++) {
            $params[] = $like;
        }
    }
    $rows = db_all(
        db('config'),
        'SELECT file_id FROM search_docs WHERE scope = ? AND owner = ? AND ' . implode(' AND ', $where) . ' ORDER BY updated_at DESC LIMIT ' . (int) $limit,
        $params
    );
    $out = array();
    $me = current_user();
    foreach ($rows as $r) {
        $row = fs_row((int) $r['file_id']);
        if ($row && fs_can_view($row, $me)) {
            $out[] = $row;
        }
    }
    return $out;
}
