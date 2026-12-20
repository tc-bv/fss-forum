<?php
/**
 * 账号生命周期：邀请、批量开户、停用、离职归档、账号合并。
 */

function account_invite_create($data, $actor)
{
    $actorId = $actor ? (int) $actor['id'] : 0;
    $username = isset($data['username']) ? trim((string) $data['username']) : '';
    $email = isset($data['email']) ? trim((string) $data['email']) : '';
    $note = isset($data['note']) ? trim((string) $data['note']) : '';
    $gid = isset($data['group_id']) ? (int) $data['group_id'] : 0;
    $isAdmin = !empty($data['is_admin']) ? 1 : 0;
    $quota = isset($data['quota_mb']) ? max(0, (int) $data['quota_mb']) : 0;
    $maxUses = isset($data['max_uses']) ? max(1, min(500, (int) $data['max_uses'])) : 1;
    $hours = isset($data['expires_hours']) ? (int) $data['expires_hours'] : cfg_int('invite_expire_hours', 72, 0, 8760);
    if ($username !== '' && !preg_match('/^[A-Za-z0-9_\x{4e00}-\x{9fa5}]{3,20}$/u', $username)) {
        return array('error' => '预设用户名格式不正确');
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return array('error' => '预设邮箱格式不正确');
    }
    $ts = now();
    $expires = $hours > 0 ? date('Y-m-d H:i:s', time() + $hours * 3600) : '';
    $token = token_hex(24);
    db_run(
        db('users'),
        'INSERT INTO account_invites(token, username, email, note, group_id, is_admin, quota_mb, max_uses, used_count, expires_at, created_by, created_at, status)
         VALUES(?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, 1)',
        array($token, $username, $email, $note, $gid, $isAdmin, $quota, $maxUses, $expires, $actorId, $ts)
    );
    $id = (int) db('users')->lastInsertRowID();
    audit('invite_create', 'invite', $id, $username . ' / ' . $email);
    return array('id' => $id, 'token' => $token);
}

function account_invite_by_token($token)
{
    $token = trim((string) $token);
    if ($token === '' || !preg_match('/^[a-f0-9]{24,64}$/', $token)) {
        return null;
    }
    return db_one(db('users'), 'SELECT * FROM account_invites WHERE token = ?', array($token));
}

function account_invite_valid($invite)
{
    if (!$invite) {
        return false;
    }
    if ((int) $invite['status'] !== 1) {
        return false;
    }
    if ((int) $invite['used_count'] >= (int) $invite['max_uses']) {
        return false;
    }
    if ((string) $invite['expires_at'] !== '') {
        $ts = strtotime((string) $invite['expires_at']);
        if ($ts !== false && $ts < time()) {
            return false;
        }
    }
    return true;
}

function account_invite_consume($invite)
{
    if (!account_invite_valid($invite)) {
        return false;
    }
    db_run(db('users'), 'UPDATE account_invites SET used_count = used_count + 1 WHERE id = ? AND used_count < max_uses', array((int) $invite['id']));
    return true;
}

function account_invite_url($token)
{
    return abs_url('register', array('invite' => $token));
}

function account_batch_create($text, $actor, $groupId = 0, $quotaMb = 0)
{
    $out = array('created' => array(), 'errors' => array());
    $lines = preg_split('/\r\n|\r|\n/', (string) $text);
    $seen = array();
    foreach ($lines as $no => $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '#') === 0) {
            continue;
        }
        $parts = array_map('trim', explode(',', $line));
        $username = isset($parts[0]) ? $parts[0] : '';
        $email = isset($parts[1]) ? $parts[1] : '';
        $password = isset($parts[2]) ? $parts[2] : '';
        if (!preg_match('/^[A-Za-z0-9_\x{4e00}-\x{9fa5}]{3,20}$/u', $username)) {
            $out['errors'][] = '第 ' . ($no + 1) . ' 行：用户名格式不正确';
            continue;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $out['errors'][] = '第 ' . ($no + 1) . ' 行：邮箱格式不正确';
            continue;
        }
        if (isset($seen[strtolower($username)])) {
            $out['errors'][] = '第 ' . ($no + 1) . ' 行：用户名重复';
            continue;
        }
        $seen[strtolower($username)] = true;
        if ($password === '') {
            $password = account_random_password();
        }
        if (!pw_strength_ok($password)) {
            $out['errors'][] = '第 ' . ($no + 1) . ' 行：密码需要 8-128 位';
            continue;
        }
        if (db_val(db('users'), 'SELECT id FROM users WHERE username = ? OR LOWER(email) = LOWER(?)', array($username, $email), 0)) {
            $out['errors'][] = '第 ' . ($no + 1) . ' 行：用户名或邮箱已存在';
            continue;
        }
        try {
            $uid = register_user($username, $email, $password, 0);
        } catch (Exception $ex) {
            $out['errors'][] = '第 ' . ($no + 1) . ' 行：创建失败';
            continue;
        } catch (Error $ex) {
            $out['errors'][] = '第 ' . ($no + 1) . ' 行：创建失败';
            continue;
        }
        if ((int) $quotaMb > 0) {
            db_run(db('users'), 'UPDATE users SET quota_mb = ? WHERE id = ?', array((int) $quotaMb, $uid));
        }
        if ((int) $groupId > 0 && nd_group_row((int) $groupId)) {
            nd_group_add_member((int) $groupId, $uid, 'member', $actor ? (int) $actor['id'] : 0);
        }
        audit('batch_create_user', 'user', $uid, $username . ' / ' . $email);
        $out['created'][] = array('id' => $uid, 'username' => $username, 'email' => $email, 'password' => $password);
    }
    return $out;
}

function account_random_password($len = 14)
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%';
    $max = strlen($alphabet) - 1;
    $out = '';
    for ($i = 0; $i < $len; $i++) {
        $out .= $alphabet[random_int(0, $max)];
    }
    return $out;
}

function account_op_log($kind, $sourceId, $targetId, $actorId, $detail)
{
    db_run(
        db('users'),
        'INSERT INTO account_ops(kind, source_id, target_id, actor_id, detail, created_at) VALUES(?, ?, ?, ?, ?, ?)',
        array((string) $kind, (int) $sourceId, (int) $targetId, (int) $actorId, (string) $detail, now())
    );
}

function account_copy_row($dst, $table, $row, $overrides = array())
{
    foreach ($overrides as $k => $v) {
        $row[$k] = $v;
    }
    $cols = array_keys($row);
    $ph = array_fill(0, count($cols), '?');
    $sql = 'INSERT OR REPLACE INTO ' . $table . '(' . implode(',', $cols) . ') VALUES(' . implode(',', $ph) . ')';
    return db_run($dst, $sql, array_values($row));
}

/** 把个人文件空间整体转交给另一个用户：重新分配全局文件 ID，保留目录结构与实体。 */
function fs_transfer_owner($from, $to)
{
    $from = (int) $from;
    $to = (int) $to;
    if ($from <= 0 || $to <= 0 || $from === $to || !user_by_id($to)) {
        return false;
    }
    $srcDb = db('user', $from);
    $dstDb = db('user', $to);
    $mapDb = db('config');
    $rows = db_all($srcDb, 'SELECT * FROM files ORDER BY parent ASC, id ASC');
    $srcDir = fs_blob_dir('user', $from);
    $dstDir = fs_blob_dir('user', $to);
    if (!is_dir($dstDir)) {
        @mkdir($dstDir, 0775, true);
    }
    $map = array();
    $tokens = array();
    foreach ($rows as $row) {
        $oldId = (int) $row['id'];
        $oldParent = (int) $row['parent'];
        $newParent = $oldParent > 0 && isset($map[$oldParent]) ? (int) $map[$oldParent] : 0;
        $newId = fs_create(
            'user', $to, $newParent, (string) $row['name'], (int) $row['is_dir'] === 1,
            (int) $row['size'], (string) $row['mime'], '', $to
        );
        if ($newId <= 0) {
            $map[$oldId] = 0;
            continue;
        }
        $created = fs_row($newId, true);
        $finalName = $created ? (string) $created['name'] : (string) $row['name'];
        $copy = $row;
        $copy['id'] = $newId;
        $copy['parent'] = $newParent;
        $copy['owner'] = $to;
        $copy['name'] = $finalName;
        $copy['created_by'] = $to;
        account_copy_row($dstDb, 'files', $copy);
        $tokens[$newId] = (string) $row['token'];
        db_run(
            $mapDb,
            'UPDATE filemap SET parent = ?, name = ?, is_dir = ?, size = ?, mime = ?, created_by = ?, visibility = ?, title = ?, description = ?, tags = ?, is_public = ?, has_pw = ?, starred = ?, deleted = ?, created_at = ?, updated_at = ? WHERE id = ?',
            array($newParent, $finalName, (int) $row['is_dir'], (int) $row['size'], (string) $row['mime'], $to, isset($row['visibility']) ? (string) $row['visibility'] : 'inherit', isset($row['title']) ? (string) $row['title'] : '', isset($row['description']) ? (string) $row['description'] : '', isset($row['tags']) ? (string) $row['tags'] : '', isset($row['is_public']) ? (int) $row['is_public'] : 0, isset($row['has_pw']) ? (int) $row['has_pw'] : (isset($row['pw']) && $row['pw'] !== '' ? 1 : 0), isset($row['starred']) ? (int) $row['starred'] : 0, (int) $row['deleted'], (string) $row['created_at'], (string) $row['updated_at'], $newId)
        );
        if ((int) $row['is_dir'] === 0 && is_file($srcDir . '/' . $oldId)) {
            @copy($srcDir . '/' . $oldId, $dstDir . '/' . $newId);
        }
        // 版本目录跟随文件 ID 重新落位，旧分享与旧版本仍然可用。
        foreach (db_all($mapDb, 'SELECT * FROM file_versions WHERE file_id = ? ORDER BY version ASC', array($oldId)) as $ver) {
            $vdir = ND_VERSIONS . '/' . $newId;
            if (!is_dir($vdir)) {
                @mkdir($vdir, 0775, true);
            }
            $vpath = $vdir . '/' . (int) $ver['version'];
            if (is_file((string) $ver['blob']) && @copy((string) $ver['blob'], $vpath)) {
                db_run(
                    $mapDb,
                    'INSERT OR REPLACE INTO file_versions(file_id, version, size, mime, blob, created_by, created_at) VALUES(?, ?, ?, ?, ?, ?, ?)',
                    array($newId, (int) $ver['version'], (int) $ver['size'], (string) $ver['mime'], $vpath, $to, (string) $ver['created_at'])
                );
            }
        }
        $oldVdir = ND_VERSIONS . '/' . $oldId;
        if (is_dir($oldVdir)) {
            foreach (glob($oldVdir . '/*') as $vf) {
                if (is_file($vf)) {
                    @unlink($vf);
                }
            }
            @rmdir($oldVdir);
        }
        $map[$oldId] = $newId;
    }

    // 旧文件 ID 的评论、分享、下载记录与搜索索引迁移到新 ID。
    foreach ($map as $oldId => $newId) {
        if ($newId <= 0) {
            continue;
        }
        db_run(db('social'), 'UPDATE file_comments SET file_id = ? WHERE file_id = ?', array($newId, $oldId));
        db_run(db('social'), "UPDATE social_shares SET target_id = ? WHERE kind = 'file' AND target_id = ?", array($newId, $oldId));
        db_run(db('logs'), 'UPDATE downloads SET file_id = ? WHERE file_id = ?', array($newId, $oldId));
        db_run($mapDb, 'DELETE FROM file_versions WHERE file_id = ?', array($oldId));
        db_run($mapDb, 'DELETE FROM search_docs WHERE file_id = ?', array($oldId));
        db_run($mapDb, 'DELETE FROM filemap WHERE id = ?', array($oldId));
        nd_index_file($newId);
    }
    // 旧 token 在旧 filemap 删除后再挂到新文件，避免唯一索引冲突，同时保持旧链接有效。
    foreach ($tokens as $newId => $token) {
        if ($token !== '') {
            db_run($mapDb, 'UPDATE filemap SET token = ? WHERE id = ?', array($token, (int) $newId));
        }
    }
    db_run($srcDb, 'DELETE FROM files');
    foreach (glob($srcDir . '/*') as $f) {
        if (is_file($f)) {
            @unlink($f);
        }
    }
    @rmdir($srcDir);

    // 公共空间里归该用户所有的文件，也随账号转交。
    db_run(db('public'), 'UPDATE files SET owner = ? WHERE owner = ?', array($to, $from));
    db_run($mapDb, 'UPDATE filemap SET owner = ? WHERE scope = ? AND owner = ?', array($to, 'public', $from));

    // 组内 created_by 一并改为接收人，便于审计与私有目录归属。
    db_run($mapDb, 'UPDATE filemap SET created_by = ? WHERE created_by = ?', array($to, $from));
    foreach (db_all(db('users'), 'SELECT id FROM groups') as $g) {
        db_run(nd_group_db((int) $g['id']), 'UPDATE files SET created_by = ? WHERE created_by = ?', array($to, $from));
    }
    db_run($mapDb, 'UPDATE search_docs SET owner = ? WHERE scope = ? AND owner = ?', array($to, 'user', $from));
    return true;
}

/** 把个人文件复制成公共归档，释放原账号。 */
function fs_publish_owner($from, $label)
{
    $from = (int) $from;
    if ($from <= 0) {
        return 0;
    }
    $archive = db_one(fs_db('public', 0), 'SELECT id FROM files WHERE parent = 0 AND name = ? AND is_dir = 1 AND deleted = 0 LIMIT 1', array('离职归档'));
    $archiveId = $archive ? (int) $archive['id'] : (int) fs_mkdir('public', 0, 0, '离职归档');
    if ($archiveId <= 0) {
        return 0;
    }
    $label = clean_name($label === '' ? ('user-' . $from) : $label);
    $rootId = (int) fs_mkdir('public', 0, $archiveId, $label);
    if ($rootId <= 0) {
        return 0;
    }
    $roots = fs_children('user', $from, 0);
    foreach ($roots as $r) {
        account_export_tree((int) $r['id'], $rootId);
    }
    return $rootId;
}

function account_export_tree($id, $dstParent)
{
    $row = fs_row((int) $id);
    if (!$row) {
        return false;
    }
    $isDir = (int) $row['is_dir'] === 1;
    if ($isDir) {
        $newId = fs_create('public', 0, $dstParent, (string) $row['name'], true, 0, '', '', 1);
    } else {
        $src = fs_blob_path((int) $id);
        if ($src === '' || !is_file($src)) {
            return false;
        }
        $newId = fs_create('public', 0, $dstParent, (string) $row['name'], false, (int) $row['size'], (string) $row['mime'], '', 1);
        if ($newId > 0) {
            $dstDir = fs_blob_dir('public', 0);
            if (!is_dir($dstDir)) {
                @mkdir($dstDir, 0775, true);
            }
            @copy($src, $dstDir . '/' . $newId);
        }
    }
    if ($newId <= 0) {
        return false;
    }
    if (trim((string) $row['title']) !== '' || trim((string) $row['description']) !== '') {
        fs_set_meta($newId, (string) $row['title'], (string) $row['description'], isset($row['tags']) ? (string) $row['tags'] : '', false);
    }
    if ($isDir) {
        foreach (fs_children('user', (int) $row['owner_id'], (int) $id) as $child) {
            account_export_tree((int) $child['id'], $newId);
        }
    }
    nd_index_file($newId);
    return $newId;
}

function account_transfer_social($from, $to)
{
    $from = (int) $from;
    $to = (int) $to;
    $db = db('social');
    foreach (array('articles' => 'author_id', 'article_replies' => 'user_id', 'file_comments' => 'user_id') as $table => $col) {
        db_run($db, 'UPDATE ' . $table . ' SET ' . $col . ' = ? WHERE ' . $col . ' = ?', array($to, $from));
    }
    db_run($db, 'UPDATE forum_threads SET author_id = ?, last_reply_user_id = CASE WHEN last_reply_user_id = ? THEN ? ELSE last_reply_user_id END WHERE author_id = ?', array($to, $from, $to, $from));
    db_run($db, 'UPDATE forum_replies SET user_id = ? WHERE user_id = ?', array($to, $from));
    db_run($db, 'UPDATE notifications SET user_id = ? WHERE user_id = ?', array($to, $from));
    db_run($db, 'UPDATE notifications SET actor_id = ? WHERE actor_id = ?', array($to, $from));
    db_run($db, 'UPDATE social_shares SET created_by = ? WHERE created_by = ?', array($to, $from));

    // 点赞与关注可能重复，先去重再删旧记录。
    foreach (db_all($db, 'SELECT * FROM article_likes WHERE user_id = ?', array($from)) as $r) {
        db_run($db, 'INSERT OR IGNORE INTO article_likes(article_id, user_id, created_at) VALUES(?, ?, ?)', array((int) $r['article_id'], $to, (string) $r['created_at']));
    }
    db_run($db, 'DELETE FROM article_likes WHERE user_id = ?', array($from));
    foreach (db_all($db, 'SELECT * FROM follows WHERE follower_id = ?', array($from)) as $r) {
        if ((int) $r['followee_id'] !== $to) {
            db_run($db, 'INSERT OR IGNORE INTO follows(follower_id, followee_id, created_at) VALUES(?, ?, ?)', array($to, (int) $r['followee_id'], (string) $r['created_at']));
        }
    }
    foreach (db_all($db, 'SELECT * FROM follows WHERE followee_id = ?', array($from)) as $r) {
        if ((int) $r['follower_id'] !== $to) {
            db_run($db, 'INSERT OR IGNORE INTO follows(follower_id, followee_id, created_at) VALUES(?, ?, ?)', array((int) $r['follower_id'], $to, (string) $r['created_at']));
        }
    }
    db_run($db, 'DELETE FROM follows WHERE follower_id = ? OR followee_id = ?', array($from, $from));

    // 私信：双方都改成接收人；合并后自己发给自己的消息直接清理。
    db_run($db, 'UPDATE im_messages SET from_id = ? WHERE from_id = ?', array($to, $from));
    db_run($db, 'UPDATE im_messages SET to_id = ? WHERE to_id = ?', array($to, $from));
    db_run($db, 'DELETE FROM im_messages WHERE from_id = to_id');
    db_run($db, 'DELETE FROM im_drafts WHERE from_id = ? OR to_id = ?', array($from, $from));
    db_run($db, 'UPDATE im_blocks SET user_id = ? WHERE user_id = ?', array($to, $from));
    db_run($db, 'UPDATE im_blocks SET blocked_id = ? WHERE blocked_id = ?', array($to, $from));
    db_run($db, 'DELETE FROM im_blocks WHERE user_id = blocked_id');

    // 私信临时附件与已发送附件。
    $oldPrefix = 'u' . $from . '/';
    $newPrefix = 'u' . $to . '/';
    $srcDir = ND_IMDIR . '/u' . $from;
    $dstDir = ND_IMDIR . '/u' . $to;
    if (!is_dir($dstDir)) {
        @mkdir($dstDir, 0775, true);
    }
    foreach (db_all($db, 'SELECT * FROM im_attachments WHERE owner_id = ?', array($from)) as $att) {
        $path = (string) $att['path'];
        $base = basename($path);
        $newPath = $newPrefix . $base;
        if (is_file($srcDir . '/' . $base)) {
            @rename($srcDir . '/' . $base, $dstDir . '/' . $base);
        }
        db_run($db, 'UPDATE im_attachments SET owner_id = ?, path = ? WHERE id = ?', array($to, $newPath, (int) $att['id']));
    }
    if (is_dir($srcDir)) {
        @rmdir($srcDir);
    }

    db_run(db('users'), 'DELETE FROM group_members WHERE user_id = ?', array($from));
}


/** 账号合并/离职时转交团队所有权与成员关系。 */
function account_transfer_groups($from, $to, $actorId = 0)
{
    $from = (int) $from;
    $to = (int) $to;
    if ($from <= 0 || $to <= 0 || $from === $to) {
        return;
    }
    $owned = db_all(db('users'), 'SELECT id FROM groups WHERE created_by = ?', array($from));
    foreach ($owned as $g) {
        $gid = (int) $g['id'];
        db_run(db('users'), 'UPDATE groups SET created_by = ?, updated_at = ? WHERE id = ?', array($to, now(), $gid));
        db_run(db('users'), 'INSERT OR REPLACE INTO group_members(group_id, user_id, role, created_at) VALUES(?, ?, ?, ?)', array($gid, $to, 'owner', now()));
        audit('group_transfer', 'group', $gid, 'owner user#' . $from . ' -> user#' . $to . ' by user#' . (int) $actorId);
    }
    $joined = db_all(db('users'), 'SELECT group_id, role FROM group_members WHERE user_id = ?', array($from));
    foreach ($joined as $m) {
        $gid = (int) $m['group_id'];
        if ((int) db_val(db('users'), 'SELECT COUNT(*) FROM group_members WHERE group_id = ? AND user_id = ?', array($gid, $to), 0) === 0) {
            db_run(db('users'), 'INSERT OR IGNORE INTO group_members(group_id, user_id, role, created_at) VALUES(?, ?, ?, ?)', array($gid, $to, (string) $m['role'] === 'owner' ? 'member' : (string) $m['role'], now()));
        }
    }
}

function account_merge_into($sourceId, $targetId, $actor)
{
    $sourceId = (int) $sourceId;
    $targetId = (int) $targetId;
    $source = user_by_id($sourceId);
    $target = user_by_id($targetId);
    if (!$source || !$target || $sourceId <= 1 || $sourceId === $targetId) {
        return false;
    }
    if (!$actor || !can_manage_user($source, $actor)) {
        return false;
    }
    if (!fs_quota_ok($targetId, fs_used_bytes($sourceId)) && fs_quota_bytes($targetId) > 0) {
        return false;
    }
    account_transfer_groups($sourceId, $targetId, (int) $actor['id']);
    fs_transfer_owner($sourceId, $targetId);
    account_transfer_social($sourceId, $targetId);
    account_op_log('merge', $sourceId, $targetId, (int) $actor['id'], $source['username'] . ' -> ' . $target['username']);
    $file = sprintf(ND_UDIR . '/u%d.db', $sourceId);
    db_run(db('users'), 'DELETE FROM users WHERE id = ?', array($sourceId));
    foreach (array('', '-wal', '-shm') as $suffix) {
        if (is_file($file . $suffix)) {
            @unlink($file . $suffix);
        }
    }
    audit('user_merge', 'user', $sourceId, '合并到 ' . $target['username']);
    return true;
}

/**
 * 离职处理：
 * - transfer：文件与社交内容转交给另一个账号，源账号注销；
 * - public：文件复制到公共空间“离职归档/用户名”，源账号注销且密码随机化；
 * - keep：只注销，保留数据等待恢复。
 */
function account_retire($sourceId, $mode, $targetId, $actor)
{
    $sourceId = (int) $sourceId;
    $source = user_by_id($sourceId);
    if (!$source || $sourceId <= 1 || !$actor || !can_manage_user($source, $actor)) {
        return false;
    }
    $mode = in_array($mode, array('transfer', 'public', 'keep'), true) ? $mode : 'keep';
    if ($mode === 'transfer') {
        if (!account_merge_into($sourceId, (int) $targetId, $actor)) {
            return false;
        }
        return true;
    }
    $detail = $source['username'];
    if ($mode === 'public') {
        $rootId = fs_publish_owner($sourceId, (string) $source['username']);
        if ($rootId <= 0) {
            return false;
        }
        fs_purge_owner($sourceId);
        $detail .= ' -> 公共归档 #' . $rootId;
    }
    // 无密码：随机密码哈希，禁止再次登录；保留账号行用于历史内容显示。
    $locked = pw_hash(account_random_password(36));
    db_run(
        db('users'),
        'UPDATE users SET status = 0, deleted_at = ?, deleted_by = ?, password = ? WHERE id = ?',
        array(now(), (int) $actor['id'], $locked, $sourceId)
    );
    $keep = (int) $actor['id'] > 0 ? (int) $actor['id'] : 1;
    account_transfer_groups($sourceId, $keep, $keep);
    db_run(db('users'), 'DELETE FROM group_members WHERE user_id = ?', array($sourceId));
    account_op_log($mode, $sourceId, (int) $targetId, (int) $actor['id'], $detail);
    audit('user_retire', 'user', $sourceId, $mode . ' ' . $detail);
    return true;
}
