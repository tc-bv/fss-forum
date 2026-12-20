<?php

/**
 * 公共帖子区：帖子、楼层回复、可见性、置顶量、锁定与软删除。
 * 可见性：
 *   read    公开只读，所有人可看，作者/管理员可编辑与管理
 *   edit    公开可编辑，所有人可看、登录成员都可编辑，没有所有者
 *   private 不公开，仅作者与管理员可看、可编辑
 * 置顶量默认 2；普通用户 1-64，隐私用户 1-2，管理员最高 1024。
 */
function forum_db()
{
    return db('social');
}

function forum_visibility_ok($visibility)
{
    return in_array((string) $visibility, array('private', 'read', 'edit'), true);
}

function forum_visibility($thread)
{
    $visibility = isset($thread['visibility']) ? (string) $thread['visibility'] : 'read';
    return forum_visibility_ok($visibility) ? $visibility : 'read';
}

function forum_visibility_label($visibility)
{
    $visibility = forum_visibility_ok($visibility) ? $visibility : 'read';
    if ($visibility === 'private') {
        return '不公开';
    }
    return $visibility === 'edit' ? '公开编辑' : '公开只读';
}

function forum_visibility_options()
{
    return array(
        'read' => array(
            'label' => '公开 · 所有人可见，不可编辑',
            'hint' => '帖子会出现在列表和搜索里；只有你和管理员可以编辑、锁定或删除。',
        ),
        'edit' => array(
            'label' => '公开 · 所有人可编辑（无所有者）',
            'hint' => '任何登录成员都可以修改标题和正文，创建者不再享有所有者权限；只有管理员可以锁定或删除。',
        ),
        'private' => array(
            'label' => '不公开 · 仅自己和管理员可见',
            'hint' => '不出现在列表和搜索里，只有你和管理员可以查看、编辑与管理。',
        ),
    );
}

function forum_is_public($thread)
{
    return forum_visibility($thread) !== 'private';
}

function forum_can_view($thread, $user)
{
    if (!$thread) {
        return false;
    }
    if (forum_is_public($thread)) {
        return true;
    }
    return $user && ((int) $thread['author_id'] === (int) $user['id'] || is_admin($user));
}

function forum_can_edit($thread, $user)
{
    if (!$thread || !$user) {
        return false;
    }
    if (is_admin($user)) {
        return true;
    }
    if (forum_visibility($thread) === 'edit') {
        return true;
    }
    return (int) $thread['author_id'] === (int) $user['id'];
}

function forum_can_manage($thread, $user)
{
    if (!$thread || !$user) {
        return false;
    }
    if (is_admin($user)) {
        return true;
    }
    if (forum_visibility($thread) === 'edit') {
        // 公开编辑帖子没有所有者，创建者也不能锁定、置顶或删除。
        return false;
    }
    return (int) $thread['author_id'] === (int) $user['id'];
}

function forum_thread_row($id, $withDeleted = false)
{
    $id = (int) $id;
    if ($id <= 0) {
        return null;
    }
    $sql = 'SELECT * FROM forum_threads WHERE id = ?';
    if (!$withDeleted) {
        $sql .= ' AND deleted = 0';
    }
    return db_one(forum_db(), $sql, array($id));
}

function forum_visible_where($viewer)
{
    if ($viewer && is_admin($viewer)) {
        return array('1 = 1', array());
    }
    if ($viewer) {
        return array('(COALESCE(visibility, \'read\') <> ? OR author_id = ?)', array('private', (int) $viewer['id']));
    }
    return array('COALESCE(visibility, \'read\') <> ?', array('private'));
}

function forum_thread_count($q = '', $viewer = null)
{
    $q = trim((string) $q);
    $where = forum_visible_where($viewer);
    $sql = 'SELECT COUNT(*) FROM forum_threads WHERE deleted = 0 AND ' . $where[0];
    $params = $where[1];
    if ($q !== '') {
        $sql .= ' AND (title LIKE ? OR content LIKE ?)';
        $params[] = '%' . $q . '%';
        $params[] = '%' . $q . '%';
    }
    return (int) db_val(forum_db(), $sql, $params, 0);
}

function forum_thread_list($q = '', $limit = 20, $offset = 0, $viewer = null)
{
    $q = trim((string) $q);
    $where = forum_visible_where($viewer);
    $sql = 'SELECT * FROM forum_threads WHERE deleted = 0 AND ' . $where[0];
    $params = $where[1];
    if ($q !== '') {
        $sql .= ' AND (title LIKE ? OR content LIKE ?)';
        $params[] = '%' . $q . '%';
        $params[] = '%' . $q . '%';
    }
    $sql .= ' ORDER BY sticky DESC, CASE WHEN last_reply_at <> \'\' THEN last_reply_at ELSE created_at END DESC, id DESC LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset;
    return db_all(forum_db(), $sql, $params);
}

function forum_reply_count($threadId)
{
    return (int) db_val(
        forum_db(),
        'SELECT COUNT(*) FROM forum_replies WHERE thread_id = ?',
        array((int) $threadId),
        0
    );
}

function forum_reply_list($threadId, $limit = 0, $offset = 0, $order = 'queue')
{
    $threadId = (int) $threadId;
    $order = (string) $order === 'stack' ? 'stack' : 'queue';
    $sql = 'SELECT * FROM forum_replies WHERE thread_id = ? ORDER BY '
        . ($order === 'stack' ? 'floor DESC, id DESC' : 'floor ASC, id ASC');
    if ((int) $limit > 0) {
        $sql .= ' LIMIT ' . max(1, (int) $limit) . ' OFFSET ' . max(0, (int) $offset);
    }
    return db_all(forum_db(), $sql, array($threadId));
}

function forum_sticky_max($user)
{
    if (is_admin($user)) {
        return 1024;
    }
    if ($user && (int) $user['is_private'] === 1) {
        return 2;
    }
    return 64;
}

function forum_sticky_value($value, $user)
{
    $value = (int) $value;
    if ($value <= 0) {
        $value = 2;
    }
    $max = forum_sticky_max($user);
    if ($value > $max) {
        $value = $max;
    }
    if ($value < 1) {
        $value = 1;
    }
    return $value;
}

function forum_can_create($user)
{
    return (bool) $user;
}

function forum_public_daily_count($uid)
{
    return (int) db_val(
        forum_db(),
        'SELECT COUNT(*) FROM forum_threads WHERE author_id = ? AND deleted = 0 AND COALESCE(visibility, \'read\') <> ? AND created_at >= ?',
        array((int) $uid, 'private', date('Y-m-d 00:00:00')),
        0
    );
}

function forum_inc_views($id)
{
    db_run(forum_db(), 'UPDATE forum_threads SET views = views + 1 WHERE id = ?', array((int) $id));
}

function forum_create_thread($uid, $title, $content, $sticky, $visibility = 'read')
{
    $now = now();
    $visibility = forum_visibility_ok($visibility) ? $visibility : 'read';
    db_run(
        forum_db(),
        'INSERT INTO forum_threads(author_id, title, content, sticky, visibility, locked, deleted, views, reply_count, last_reply_at, last_reply_user_id, created_at, updated_at)
         VALUES(?, ?, ?, ?, ?, 0, 0, 0, 0, ?, ?, ?, ?)',
        array((int) $uid, (string) $title, (string) $content, (int) $sticky, $visibility, $now, (int) $uid, $now, $now)
    );
    return (int) forum_db()->lastInsertRowID();
}

function forum_update_thread($id, $title, $content, $visibility, $sticky)
{
    $visibility = forum_visibility_ok($visibility) ? $visibility : 'read';
    db_run(
        forum_db(),
        'UPDATE forum_threads SET title = ?, content = ?, visibility = ?, sticky = ?, updated_at = ? WHERE id = ?',
        array((string) $title, (string) $content, $visibility, (int) $sticky, now(), (int) $id)
    );
}

function forum_add_reply($thread, $uid, $content)
{
    $threadId = (int) $thread['id'];
    $floor = (int) db_val(forum_db(), 'SELECT MAX(floor) FROM forum_replies WHERE thread_id = ?', array($threadId), 1) + 1;
    if ($floor < 2) {
        $floor = 2;
    }
    $now = now();
    $db = forum_db();
    $id = (int) db_tx($db, function () use ($db, $threadId, $uid, $content, $floor, $now) {
        db_run(
            $db,
            'INSERT INTO forum_replies(thread_id, user_id, content, floor, deleted, created_at) VALUES(?, ?, ?, ?, 0, ?)',
            array($threadId, (int) $uid, (string) $content, $floor, $now)
        );
        $id = (int) $db->lastInsertRowID();
        db_run(
            $db,
            'UPDATE forum_threads SET reply_count = reply_count + 1, last_reply_at = ?, last_reply_user_id = ?, updated_at = ? WHERE id = ?',
            array($now, (int) $uid, $now, $threadId)
        );
        return $id;
    });
    return $id;
}

function forum_set_locked($id, $locked)
{
    db_run(forum_db(), 'UPDATE forum_threads SET locked = ?, updated_at = ? WHERE id = ?', array($locked ? 1 : 0, now(), (int) $id));
}

function forum_set_sticky($id, $sticky)
{
    db_run(forum_db(), 'UPDATE forum_threads SET sticky = ?, updated_at = ? WHERE id = ?', array((int) $sticky, now(), (int) $id));
}

function forum_set_visibility($id, $visibility)
{
    $visibility = forum_visibility_ok($visibility) ? $visibility : 'read';
    db_run(forum_db(), 'UPDATE forum_threads SET visibility = ?, updated_at = ? WHERE id = ?', array($visibility, now(), (int) $id));
}

function forum_delete_thread($id)
{
    db_run(forum_db(), 'UPDATE forum_threads SET deleted = 1, deleted_at = ? WHERE id = ?', array(now(), (int) $id));
}

function forum_floor_label($floor)
{
    return '#' . (int) $floor;
}

/**
 * 同一作者的其他帖子；公开编辑帖的发起人也会出现在这里。
 */
function forum_thread_list_by_author($authorId, $viewer, $limit = 4, $excludeId = 0)
{
    $authorId = (int) $authorId;
    if ($authorId <= 0) {
        return array();
    }
    $limit = max(1, min(8, (int) $limit));
    $where = forum_visible_where($viewer);
    $sql = 'SELECT * FROM forum_threads WHERE deleted = 0 AND author_id = ? AND ' . $where[0];
    $params = array($authorId);
    foreach ($where[1] as $v) {
        $params[] = $v;
    }
    if ((int) $excludeId > 0) {
        $sql .= ' AND id <> ?';
        $params[] = (int) $excludeId;
    }
    $sql .= ' ORDER BY id DESC LIMIT ' . $limit;
    return db_all(forum_db(), $sql, $params);
}
