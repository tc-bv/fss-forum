<?php

function db_connect($file)
{
    $dir = dirname($file);
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $db = new SQLite3($file);
    $db->busyTimeout(15000);
    $db->exec('PRAGMA journal_mode = WAL');
    if (function_exists('edition_forum') && edition_forum()) {
        // FSSForum 面向 2GB 小机器和中高并发：WAL + NORMAL 减少每次提交的 fsync，
        // 同时缩小页缓存、临时表落盘，避免并发请求把内存顶满。
        $db->exec('PRAGMA synchronous = NORMAL');
        $db->exec('PRAGMA cache_size = -2048');
        $db->exec('PRAGMA temp_store = FILE');
    } else {
        $db->exec('PRAGMA synchronous = FULL');
        $db->exec('PRAGMA cache_size = -8192');
        $db->exec('PRAGMA temp_store = MEMORY');
    }
    $db->exec('PRAGMA foreign_keys = ON');
    $db->exec('PRAGMA wal_autocheckpoint = 1000');
    return $db;
}

/**
 * 同一数据库内的多步写入统一走事务，避免进程中断后留下半条记录。
 * BEGIN IMMEDIATE 会尽早拿写锁，配合 busyTimeout 处理并发写入。
 */
function db_tx($db, $fn)
{
    static $depth = 0;
    if ($depth > 0) {
        return call_user_func($fn);
    }
    $db->exec('BEGIN IMMEDIATE');
    $depth = 1;
    try {
        $result = call_user_func($fn);
        $db->exec('COMMIT');
        $depth = 0;
        return $result;
    } catch (Throwable $e) {
        try {
            $db->exec('ROLLBACK');
        } catch (Throwable $ignored) {
        }
        $depth = 0;
        throw $e;
    }
}

function db($which, $uid = 0)
{
    static $pool = array();
    $which = (string) $which;
    $key = $which;
    $file = ND_CFG_DB;
    if ($which === 'users') {
        $file = ND_USERS_DB;
    } elseif ($which === 'logs') {
        $file = ND_LOGS_DB;
    } elseif ($which === 'public') {
        $file = ND_PUBLIC_DB;
    } elseif ($which === 'social') {
        $file = ND_SOCIAL_DB;
    } elseif ($which === 'user') {
        $uid = (int) $uid;
        if ($uid <= 0) {
            throw new RuntimeException('bad user id');
        }
        $key = 'u' . $uid;
        $file = sprintf(ND_UDIR . '/u%d.db', $uid);
    } elseif ($which === 'group') {
        $uid = (int) $uid;
        if ($uid <= 0) {
            throw new RuntimeException('bad group id');
        }
        $key = 'g' . $uid;
        $file = sprintf(ND_GROUPS_DB_DIR . '/g%d.db', $uid);
    } elseif ($which !== 'config') {
        throw new RuntimeException('unknown db ' . $which);
    }
    if (isset($pool[$key])) {
        return $pool[$key];
    }
    $db = db_connect($file);
    if ($which === 'users') {
        db_schema_users($db);
    } elseif ($which === 'logs') {
        db_schema_logs($db);
    } elseif ($which === 'public' || $which === 'user' || $which === 'group') {
        db_schema_files($db);
        if ($which === 'group') {
            db_schema_oi($db);
        }
        if ($which === 'user') {
            $db->exec('CREATE TABLE IF NOT EXISTS prefs (name TEXT PRIMARY KEY, value TEXT NOT NULL DEFAULT \'\')');
        }
    } elseif ($which === 'social') {
        db_schema_social($db);
    }
    $pool[$key] = $db;
    return $db;
}

function db_bind($stmt, $params)
{
    $i = 1;
    foreach ($params as $v) {
        if ($v === null) {
            $stmt->bindValue($i, null, SQLITE3_NULL);
        } elseif (is_int($v) || is_bool($v)) {
            $stmt->bindValue($i, (int) $v, SQLITE3_INTEGER);
        } elseif (is_float($v)) {
            $stmt->bindValue($i, $v, SQLITE3_FLOAT);
        } else {
            $stmt->bindValue($i, (string) $v, SQLITE3_TEXT);
        }
        $i++;
    }
}

function db_all($db, $sql, $params = array())
{
    $stmt = $db->prepare($sql);
    if (!$stmt) {
        throw new RuntimeException('sql prepare failed: ' . $db->lastErrorMsg());
    }
    db_bind($stmt, $params);
    $res = $stmt->execute();
    $out = array();
    while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
        $out[] = $row;
    }
    $stmt->close();
    return $out;
}

function db_one($db, $sql, $params = array())
{
    $rows = db_all($db, $sql, $params);
    return $rows ? $rows[0] : null;
}

function db_val($db, $sql, $params = array(), $default = null)
{
    $row = db_one($db, $sql, $params);
    if (!$row) {
        return $default;
    }
    $v = array_values($row);
    return isset($v[0]) ? $v[0] : $default;
}

function db_run($db, $sql, $params = array())
{
    $stmt = $db->prepare($sql);
    if (!$stmt) {
        throw new RuntimeException('sql prepare failed: ' . $db->lastErrorMsg());
    }
    db_bind($stmt, $params);
    $ok = $stmt->execute();
    $stmt->close();
    return (bool) $ok;
}

function db_schema_users($db)
{
    $db->exec('CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        username TEXT NOT NULL UNIQUE,
        email TEXT NOT NULL UNIQUE,
        password TEXT NOT NULL,
        is_admin INTEGER NOT NULL DEFAULT 0,
        status INTEGER NOT NULL DEFAULT 1,
        quota_mb INTEGER NOT NULL DEFAULT 0,
        created_at TEXT NOT NULL DEFAULT \'\',
        last_login_at TEXT NOT NULL DEFAULT \'\',
        last_login_ip TEXT NOT NULL DEFAULT \'\',
        deleted_at TEXT DEFAULT NULL,
        deleted_by INTEGER NOT NULL DEFAULT 0,
        display_name TEXT NOT NULL DEFAULT \'\',
        bio TEXT NOT NULL DEFAULT \'\',
        website TEXT NOT NULL DEFAULT \'\',
        location TEXT NOT NULL DEFAULT \'\',
        profile_public INTEGER NOT NULL DEFAULT 1,
        is_private INTEGER NOT NULL DEFAULT 0
    )');
    foreach (array(
        'display_name' => "TEXT NOT NULL DEFAULT ''",
        'bio' => "TEXT NOT NULL DEFAULT ''",
        'website' => "TEXT NOT NULL DEFAULT ''",
        'location' => "TEXT NOT NULL DEFAULT ''",
        'profile_public' => 'INTEGER NOT NULL DEFAULT 1',
        'is_private' => 'INTEGER NOT NULL DEFAULT 0',
    ) as $col => $def) {
        db_ensure_col($db, 'users', $col, $def);
    }
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_users_deleted ON users(deleted_at)');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_users_admin ON users(is_admin)');
    db_schema_groups($db);
}

function db_schema_groups($db)
{
    $db->exec('CREATE TABLE IF NOT EXISTS groups (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        slug TEXT NOT NULL UNIQUE,
        description TEXT NOT NULL DEFAULT \'\',
        created_by INTEGER NOT NULL DEFAULT 0,
        created_at TEXT NOT NULL DEFAULT \'\',
        updated_at TEXT NOT NULL DEFAULT \'\',
        status INTEGER NOT NULL DEFAULT 1,
        quota_mb INTEGER NOT NULL DEFAULT 0,
        default_visibility TEXT NOT NULL DEFAULT \'group\'
    )');
    foreach (array(
        'description' => "TEXT NOT NULL DEFAULT ''",
        'created_by' => 'INTEGER NOT NULL DEFAULT 0',
        'created_at' => "TEXT NOT NULL DEFAULT ''",
        'updated_at' => "TEXT NOT NULL DEFAULT ''",
        'status' => 'INTEGER NOT NULL DEFAULT 1',
        'quota_mb' => 'INTEGER NOT NULL DEFAULT 0',
        'default_visibility' => "TEXT NOT NULL DEFAULT 'group'",
        'type' => "TEXT NOT NULL DEFAULT 'work'",
        'type_label' => "TEXT NOT NULL DEFAULT ''",
        'perm_view' => 'INTEGER NOT NULL DEFAULT -1',
        'perm_download' => 'INTEGER NOT NULL DEFAULT -1',
        'perm_upload' => 'INTEGER NOT NULL DEFAULT -1',
        'perm_share' => 'INTEGER NOT NULL DEFAULT -1',
        'perm_rename' => 'INTEGER NOT NULL DEFAULT -1',
        'perm_delete' => 'INTEGER NOT NULL DEFAULT -1',
    ) as $col => $def) {
        db_ensure_col($db, 'groups', $col, $def);
    }
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_groups_status ON groups(status, name)');

    $db->exec('CREATE TABLE IF NOT EXISTS group_members (
        group_id INTEGER NOT NULL DEFAULT 0,
        user_id INTEGER NOT NULL DEFAULT 0,
        role TEXT NOT NULL DEFAULT \'member\',
        created_at TEXT NOT NULL DEFAULT \'\',
        PRIMARY KEY(group_id, user_id)
    )');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_group_members_user ON group_members(user_id, group_id)');

    $db->exec('CREATE TABLE IF NOT EXISTS account_invites (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        token TEXT NOT NULL UNIQUE,
        username TEXT NOT NULL DEFAULT \'\',
        email TEXT NOT NULL DEFAULT \'\',
        note TEXT NOT NULL DEFAULT \'\',
        group_id INTEGER NOT NULL DEFAULT 0,
        is_admin INTEGER NOT NULL DEFAULT 0,
        quota_mb INTEGER NOT NULL DEFAULT 0,
        max_uses INTEGER NOT NULL DEFAULT 1,
        used_count INTEGER NOT NULL DEFAULT 0,
        expires_at TEXT NOT NULL DEFAULT \'\',
        created_by INTEGER NOT NULL DEFAULT 0,
        created_at TEXT NOT NULL DEFAULT \'\',
        status INTEGER NOT NULL DEFAULT 1
    )');
    foreach (array(
        'username' => "TEXT NOT NULL DEFAULT ''",
        'email' => "TEXT NOT NULL DEFAULT ''",
        'note' => "TEXT NOT NULL DEFAULT ''",
        'group_id' => 'INTEGER NOT NULL DEFAULT 0',
        'is_admin' => 'INTEGER NOT NULL DEFAULT 0',
        'quota_mb' => 'INTEGER NOT NULL DEFAULT 0',
        'max_uses' => 'INTEGER NOT NULL DEFAULT 1',
        'used_count' => 'INTEGER NOT NULL DEFAULT 0',
        'expires_at' => "TEXT NOT NULL DEFAULT ''",
        'created_by' => 'INTEGER NOT NULL DEFAULT 0',
        'created_at' => "TEXT NOT NULL DEFAULT ''",
        'status' => 'INTEGER NOT NULL DEFAULT 1',
    ) as $col => $def) {
        db_ensure_col($db, 'account_invites', $col, $def);
    }
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_invites_status ON account_invites(status, id)');

    $db->exec('CREATE TABLE IF NOT EXISTS account_ops (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        kind TEXT NOT NULL DEFAULT \'\',
        source_id INTEGER NOT NULL DEFAULT 0,
        target_id INTEGER NOT NULL DEFAULT 0,
        actor_id INTEGER NOT NULL DEFAULT 0,
        detail TEXT NOT NULL DEFAULT \'\',
        created_at TEXT NOT NULL DEFAULT \'\'
    )');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_account_ops_source ON account_ops(source_id, id)');
}

function db_schema_logs($db)
{
    $db->exec('CREATE TABLE IF NOT EXISTS downloads (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        file_id INTEGER NOT NULL DEFAULT 0,
        owner_id INTEGER NOT NULL DEFAULT 0,
        user_id INTEGER NOT NULL DEFAULT 0,
        username TEXT NOT NULL DEFAULT \'\',
        file_name TEXT NOT NULL DEFAULT \'\',
        ip TEXT NOT NULL DEFAULT \'\',
        ua TEXT NOT NULL DEFAULT \'\',
        kind TEXT NOT NULL DEFAULT \'download\',
        created_at TEXT NOT NULL DEFAULT \'\'
    )');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_dl_file ON downloads(file_id, created_at)');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_dl_user ON downloads(user_id, created_at)');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_dl_time ON downloads(created_at)');

    $db->exec('CREATE TABLE IF NOT EXISTS uploads (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        file_id INTEGER NOT NULL DEFAULT 0,
        owner_id INTEGER NOT NULL DEFAULT 0,
        user_id INTEGER NOT NULL DEFAULT 0,
        username TEXT NOT NULL DEFAULT \'\',
        file_name TEXT NOT NULL DEFAULT \'\',
        scope TEXT NOT NULL DEFAULT \'user\',
        size INTEGER NOT NULL DEFAULT 0,
        ip TEXT NOT NULL DEFAULT \'\',
        created_at TEXT NOT NULL DEFAULT \'\'
    )');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_ul_user ON uploads(user_id, created_at)');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_ul_time ON uploads(created_at)');

    $db->exec('CREATE TABLE IF NOT EXISTS audit (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        actor_id INTEGER NOT NULL DEFAULT 0,
        actor_name TEXT NOT NULL DEFAULT \'\',
        action TEXT NOT NULL DEFAULT \'\',
        target_type TEXT NOT NULL DEFAULT \'\',
        target_id INTEGER NOT NULL DEFAULT 0,
        detail TEXT NOT NULL DEFAULT \'\',
        ip TEXT NOT NULL DEFAULT \'\',
        created_at TEXT NOT NULL DEFAULT \'\'
    )');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_audit_time ON audit(created_at)');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_audit_actor ON audit(actor_id, created_at)');
}

function db_schema_files($db)
{
    $db->exec('CREATE TABLE IF NOT EXISTS files (
        id INTEGER PRIMARY KEY,
        parent INTEGER NOT NULL DEFAULT 0,
        name TEXT NOT NULL DEFAULT \'\',
        is_dir INTEGER NOT NULL DEFAULT 0,
        size INTEGER NOT NULL DEFAULT 0,
        mime TEXT NOT NULL DEFAULT \'\',
        token TEXT NOT NULL DEFAULT \'\',
        pw TEXT NOT NULL DEFAULT \'\',
        owner INTEGER NOT NULL DEFAULT 0,
        created_by INTEGER NOT NULL DEFAULT 0,
        visibility TEXT NOT NULL DEFAULT \'inherit\',
        perm_view INTEGER NOT NULL DEFAULT -1,
        perm_download INTEGER NOT NULL DEFAULT -1,
        perm_upload INTEGER NOT NULL DEFAULT -1,
        perm_share INTEGER NOT NULL DEFAULT -1,
        perm_rename INTEGER NOT NULL DEFAULT -1,
        perm_delete INTEGER NOT NULL DEFAULT -1,
        version INTEGER NOT NULL DEFAULT 1,
        allow_rename INTEGER NOT NULL DEFAULT 0,
        allow_delete INTEGER NOT NULL DEFAULT 0,
        allow_upload INTEGER NOT NULL DEFAULT 0,
        allow_guest INTEGER NOT NULL DEFAULT 1,
        expire_at TEXT NOT NULL DEFAULT \'\',
        title TEXT NOT NULL DEFAULT \'\',
        description TEXT NOT NULL DEFAULT \'\',
        tags TEXT NOT NULL DEFAULT \'\',
        oi_kind TEXT NOT NULL DEFAULT \'\',
        oi_lang TEXT NOT NULL DEFAULT \'\',
        oi_platform TEXT NOT NULL DEFAULT \'\',
        oi_version TEXT NOT NULL DEFAULT \'\',
        oi_build TEXT NOT NULL DEFAULT \'\',
        oi_sha256 TEXT NOT NULL DEFAULT \'\',
        starred INTEGER NOT NULL DEFAULT 0,
        shared INTEGER NOT NULL DEFAULT 0,
        deleted INTEGER NOT NULL DEFAULT 0,
        deleted_at TEXT DEFAULT NULL,
        created_at TEXT NOT NULL DEFAULT \'\',
        updated_at TEXT NOT NULL DEFAULT \'\'
    )');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_files_parent ON files(parent, deleted)');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_files_token ON files(token)');
}

function db_try_exec($db, $sql)
{
    try {
        $db->exec($sql);
    } catch (Exception $ex) {
        // 旧库缺列时先跳过，等迁移补列后再建索引
    }
}

function db_table_has_col($db, $table, $col)
{
    foreach (db_all($db, 'PRAGMA table_info(' . $table . ')') as $c) {
        if ((string) $c['name'] === $col) {
            return true;
        }
    }
    return false;
}

function db_ensure_col($db, $table, $col, $def)
{
    if (!db_table_has_col($db, $table, $col)) {
        $db->exec('ALTER TABLE ' . $table . ' ADD COLUMN ' . $col . ' ' . $def);
    }
}

function db_migrate_config($db)
{
    // 旧版本品牌名迁移到当前产品名（用户自定义过的站名不覆盖）
    db_run($db, 'UPDATE settings SET value = ? WHERE name = ? AND value IN (?, ?)', array(ND_DEFAULT_SITE_NAME, 'site_name', 'FSS Shared Net Disk', 'FSS Drive'));
    db_run($db, 'UPDATE settings SET value = ? WHERE name = ? AND value = ?', array(ND_DEFAULT_SLOGAN, 'site_slogan', '把文件放在自己的服务器上'));
    foreach (array(
        'scope' => "TEXT NOT NULL DEFAULT 'user'",
        'owner' => 'INTEGER NOT NULL DEFAULT 0',
        'created_by' => 'INTEGER NOT NULL DEFAULT 0',
        'visibility' => "TEXT NOT NULL DEFAULT 'inherit'",
        'parent' => 'INTEGER NOT NULL DEFAULT 0',
        'name' => "TEXT NOT NULL DEFAULT ''",
        'is_dir' => 'INTEGER NOT NULL DEFAULT 0',
        'size' => 'INTEGER NOT NULL DEFAULT 0',
        'mime' => "TEXT NOT NULL DEFAULT ''",
        'token' => "TEXT NOT NULL DEFAULT ''",
        'title' => "TEXT NOT NULL DEFAULT ''",
        'description' => "TEXT NOT NULL DEFAULT ''",
        'tags' => "TEXT NOT NULL DEFAULT ''",
        'oi_kind' => "TEXT NOT NULL DEFAULT ''",
        'oi_lang' => "TEXT NOT NULL DEFAULT ''",
        'oi_platform' => "TEXT NOT NULL DEFAULT ''",
        'oi_version' => "TEXT NOT NULL DEFAULT ''",
        'oi_build' => "TEXT NOT NULL DEFAULT ''",
        'oi_sha256' => "TEXT NOT NULL DEFAULT ''",
        'is_public' => 'INTEGER NOT NULL DEFAULT 0',
        'has_pw' => 'INTEGER NOT NULL DEFAULT 0',
        'starred' => 'INTEGER NOT NULL DEFAULT 0',
        'shared' => 'INTEGER NOT NULL DEFAULT 0',
        'deleted' => 'INTEGER NOT NULL DEFAULT 0',
        'created_at' => "TEXT NOT NULL DEFAULT ''",
        'updated_at' => "TEXT NOT NULL DEFAULT ''",
    ) as $col => $def) {
        db_ensure_col($db, 'filemap', $col, $def);
    }
}

function db_migrate_logs($db)
{
    foreach (array(
        'file_id' => 'INTEGER NOT NULL DEFAULT 0',
        'owner_id' => 'INTEGER NOT NULL DEFAULT 0',
        'user_id' => 'INTEGER NOT NULL DEFAULT 0',
        'username' => "TEXT NOT NULL DEFAULT ''",
        'file_name' => "TEXT NOT NULL DEFAULT ''",
        'scope' => "TEXT NOT NULL DEFAULT 'user'",
        'size' => 'INTEGER NOT NULL DEFAULT 0',
        'ip' => "TEXT NOT NULL DEFAULT ''",
        'created_at' => "TEXT NOT NULL DEFAULT ''",
    ) as $col => $def) {
        db_ensure_col($db, 'uploads', $col, $def);
    }
    foreach (array(
        'actor_id' => 'INTEGER NOT NULL DEFAULT 0',
        'actor_name' => "TEXT NOT NULL DEFAULT ''",
        'action' => "TEXT NOT NULL DEFAULT ''",
        'target_type' => "TEXT NOT NULL DEFAULT ''",
        'target_id' => 'INTEGER NOT NULL DEFAULT 0',
        'detail' => "TEXT NOT NULL DEFAULT ''",
        'ip' => "TEXT NOT NULL DEFAULT ''",
        'created_at' => "TEXT NOT NULL DEFAULT ''",
    ) as $col => $def) {
        db_ensure_col($db, 'audit', $col, $def);
    }
}

function db_migrate_files($db)
{
    $defs = array(
        'parent' => 'INTEGER NOT NULL DEFAULT 0',
        'name' => "TEXT NOT NULL DEFAULT ''",
        'is_dir' => 'INTEGER NOT NULL DEFAULT 0',
        'size' => 'INTEGER NOT NULL DEFAULT 0',
        'mime' => "TEXT NOT NULL DEFAULT ''",
        'token' => "TEXT NOT NULL DEFAULT ''",
        'pw' => "TEXT NOT NULL DEFAULT ''",
        'owner' => 'INTEGER NOT NULL DEFAULT 0',
        'created_by' => 'INTEGER NOT NULL DEFAULT 0',
        'visibility' => "TEXT NOT NULL DEFAULT 'inherit'",
        'perm_view' => 'INTEGER NOT NULL DEFAULT -1',
        'perm_download' => 'INTEGER NOT NULL DEFAULT -1',
        'perm_upload' => 'INTEGER NOT NULL DEFAULT -1',
        'perm_share' => 'INTEGER NOT NULL DEFAULT -1',
        'perm_rename' => 'INTEGER NOT NULL DEFAULT -1',
        'perm_delete' => 'INTEGER NOT NULL DEFAULT -1',
        'version' => 'INTEGER NOT NULL DEFAULT 1',
        'allow_rename' => 'INTEGER NOT NULL DEFAULT 0',
        'allow_delete' => 'INTEGER NOT NULL DEFAULT 0',
        'allow_upload' => 'INTEGER NOT NULL DEFAULT 0',
        'allow_guest' => 'INTEGER NOT NULL DEFAULT 1',
        'expire_at' => "TEXT NOT NULL DEFAULT ''",
        'title' => "TEXT NOT NULL DEFAULT ''",
        'description' => "TEXT NOT NULL DEFAULT ''",
        'tags' => "TEXT NOT NULL DEFAULT ''",
        'oi_kind' => "TEXT NOT NULL DEFAULT ''",
        'oi_lang' => "TEXT NOT NULL DEFAULT ''",
        'oi_platform' => "TEXT NOT NULL DEFAULT ''",
        'oi_version' => "TEXT NOT NULL DEFAULT ''",
        'oi_build' => "TEXT NOT NULL DEFAULT ''",
        'oi_sha256' => "TEXT NOT NULL DEFAULT ''",
        'starred' => 'INTEGER NOT NULL DEFAULT 0',
        'shared' => 'INTEGER NOT NULL DEFAULT 0',
        'deleted' => 'INTEGER NOT NULL DEFAULT 0',
        'deleted_at' => 'TEXT DEFAULT NULL',
        'created_at' => "TEXT NOT NULL DEFAULT ''",
        'updated_at' => "TEXT NOT NULL DEFAULT ''",
    );
    foreach ($defs as $col => $def) {
        db_ensure_col($db, 'files', $col, $def);
    }
}

function db_schema_config($db)
{
    $db->exec('CREATE TABLE IF NOT EXISTS settings (name TEXT PRIMARY KEY, value TEXT NOT NULL DEFAULT \'\')');
    $db->exec('CREATE TABLE IF NOT EXISTS filemap (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        scope TEXT NOT NULL DEFAULT \'user\',
        owner INTEGER NOT NULL DEFAULT 0,
        created_by INTEGER NOT NULL DEFAULT 0,
        visibility TEXT NOT NULL DEFAULT \'inherit\',
        parent INTEGER NOT NULL DEFAULT 0,
        name TEXT NOT NULL DEFAULT \'\',
        is_dir INTEGER NOT NULL DEFAULT 0,
        size INTEGER NOT NULL DEFAULT 0,
        mime TEXT NOT NULL DEFAULT \'\',
        token TEXT NOT NULL DEFAULT \'\',
        title TEXT NOT NULL DEFAULT \'\',
        description TEXT NOT NULL DEFAULT \'\',
        tags TEXT NOT NULL DEFAULT \'\',
        is_public INTEGER NOT NULL DEFAULT 0,
        has_pw INTEGER NOT NULL DEFAULT 0,
        starred INTEGER NOT NULL DEFAULT 0,
        shared INTEGER NOT NULL DEFAULT 0,
        deleted INTEGER NOT NULL DEFAULT 0,
        created_at TEXT NOT NULL DEFAULT \'\',
        updated_at TEXT NOT NULL DEFAULT \'\'
    )');
    db_try_exec($db, 'CREATE UNIQUE INDEX IF NOT EXISTS idx_map_token ON filemap(token)');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_map_owner ON filemap(owner, deleted)');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_map_parent ON filemap(scope, parent, deleted)');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_map_name ON filemap(name)');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_map_public ON filemap(is_public, deleted)');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_map_scope_owner ON filemap(scope, owner, deleted)');

    $db->exec('CREATE TABLE IF NOT EXISTS file_versions (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        file_id INTEGER NOT NULL DEFAULT 0,
        version INTEGER NOT NULL DEFAULT 1,
        size INTEGER NOT NULL DEFAULT 0,
        mime TEXT NOT NULL DEFAULT \'\',
        blob TEXT NOT NULL DEFAULT \'\',
        created_by INTEGER NOT NULL DEFAULT 0,
        created_at TEXT NOT NULL DEFAULT \'\'
    )');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_versions_file ON file_versions(file_id, version DESC)');

    $db->exec('CREATE TABLE IF NOT EXISTS search_docs (
        file_id INTEGER PRIMARY KEY,
        scope TEXT NOT NULL DEFAULT \'user\',
        owner INTEGER NOT NULL DEFAULT 0,
        name TEXT NOT NULL DEFAULT \'\',
        title TEXT NOT NULL DEFAULT \'\',
        description TEXT NOT NULL DEFAULT \'\',
        tags TEXT NOT NULL DEFAULT \'\',
        content TEXT NOT NULL DEFAULT \'\',
        updated_at TEXT NOT NULL DEFAULT \'\'
    )');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_search_scope ON search_docs(scope, owner)');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_search_name ON search_docs(name)');

    if (!edition_oi()) {
        $db->exec('CREATE TABLE IF NOT EXISTS site_notices (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL DEFAULT \'\',
            body TEXT NOT NULL DEFAULT \'\',
            level TEXT NOT NULL DEFAULT \'info\',
            pinned INTEGER NOT NULL DEFAULT 0,
            active INTEGER NOT NULL DEFAULT 1,
            starts_at TEXT NOT NULL DEFAULT \'\',
            expires_at TEXT NOT NULL DEFAULT \'\',
            created_by INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL DEFAULT \'\',
            updated_at TEXT NOT NULL DEFAULT \'\'
        )');
        db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_notices_active ON site_notices(active, pinned DESC, id DESC)');
    }
}

function db_schema_social($db)
{
    $db->exec('CREATE TABLE IF NOT EXISTS articles (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        author_id INTEGER NOT NULL DEFAULT 0,
        title TEXT NOT NULL DEFAULT \'\',
        content TEXT NOT NULL DEFAULT \'\',
        tags TEXT NOT NULL DEFAULT \'\',
        visibility TEXT NOT NULL DEFAULT \'public\',
        allow_reply INTEGER NOT NULL DEFAULT 1,
        token TEXT NOT NULL DEFAULT \'\',
        shared INTEGER NOT NULL DEFAULT 0,
        views INTEGER NOT NULL DEFAULT 0,
        deleted INTEGER NOT NULL DEFAULT 0,
        deleted_at TEXT DEFAULT NULL,
        created_at TEXT NOT NULL DEFAULT \'\',
        updated_at TEXT NOT NULL DEFAULT \'\'
    )');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_article_public ON articles(deleted, visibility, id)');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_article_author ON articles(author_id, deleted, id)');
    db_try_exec($db, 'CREATE UNIQUE INDEX IF NOT EXISTS idx_article_token ON articles(token)');

    $db->exec('CREATE TABLE IF NOT EXISTS article_replies (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        article_id INTEGER NOT NULL DEFAULT 0,
        user_id INTEGER NOT NULL DEFAULT 0,
        parent_id INTEGER NOT NULL DEFAULT 0,
        content TEXT NOT NULL DEFAULT \'\',
        ip TEXT NOT NULL DEFAULT \'\',
        deleted INTEGER NOT NULL DEFAULT 0,
        created_at TEXT NOT NULL DEFAULT \'\'
    )');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_reply_article ON article_replies(article_id, deleted, id)');

    $db->exec('CREATE TABLE IF NOT EXISTS article_likes (
        article_id INTEGER NOT NULL DEFAULT 0,
        user_id INTEGER NOT NULL DEFAULT 0,
        created_at TEXT NOT NULL DEFAULT \'\',
        PRIMARY KEY(article_id, user_id)
    )');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_like_user ON article_likes(user_id, article_id)');

    $db->exec('CREATE TABLE IF NOT EXISTS follows (
        follower_id INTEGER NOT NULL DEFAULT 0,
        followee_id INTEGER NOT NULL DEFAULT 0,
        created_at TEXT NOT NULL DEFAULT \'\',
        PRIMARY KEY(follower_id, followee_id)
    )');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_follow_followee ON follows(followee_id, follower_id)');

    $db->exec('CREATE TABLE IF NOT EXISTS file_comments (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        file_id INTEGER NOT NULL DEFAULT 0,
        user_id INTEGER NOT NULL DEFAULT 0,
        content TEXT NOT NULL DEFAULT \'\',
        ip TEXT NOT NULL DEFAULT \'\',
        deleted INTEGER NOT NULL DEFAULT 0,
        created_at TEXT NOT NULL DEFAULT \'\'
    )');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_fcomment_file ON file_comments(file_id, deleted, id)');

    $db->exec('CREATE TABLE IF NOT EXISTS notifications (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL DEFAULT 0,
        actor_id INTEGER NOT NULL DEFAULT 0,
        kind TEXT NOT NULL DEFAULT \'\',
        article_id INTEGER NOT NULL DEFAULT 0,
        reply_id INTEGER NOT NULL DEFAULT 0,
        file_id INTEGER NOT NULL DEFAULT 0,
        is_read INTEGER NOT NULL DEFAULT 0,
        created_at TEXT NOT NULL DEFAULT \'\'
    )');
    db_ensure_col($db, 'notifications', 'file_id', 'INTEGER NOT NULL DEFAULT 0');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_notify_user ON notifications(user_id, is_read, id)');

    $db->exec('CREATE TABLE IF NOT EXISTS im_messages (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        from_id INTEGER NOT NULL DEFAULT 0,
        to_id INTEGER NOT NULL DEFAULT 0,
        body TEXT NOT NULL DEFAULT \'\',
        ip TEXT NOT NULL DEFAULT \'\',
        created_at TEXT NOT NULL DEFAULT \'\',
        read_at TEXT NOT NULL DEFAULT \'\'
    )');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_im_from_to ON im_messages(from_id, to_id, id)');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_im_to_from ON im_messages(to_id, from_id, id)');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_im_unread ON im_messages(to_id, read_at, id)');

    $db->exec('CREATE TABLE IF NOT EXISTS im_drafts (
        from_id INTEGER NOT NULL DEFAULT 0,
        to_id INTEGER NOT NULL DEFAULT 0,
        body TEXT NOT NULL DEFAULT \'\',
        updated_at TEXT NOT NULL DEFAULT \'\',
        PRIMARY KEY (from_id, to_id)
    )');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_im_draft_user ON im_drafts(from_id, updated_at)');

    $db->exec('CREATE TABLE IF NOT EXISTS im_blocks (
        user_id INTEGER NOT NULL DEFAULT 0,
        blocked_id INTEGER NOT NULL DEFAULT 0,
        created_at TEXT NOT NULL DEFAULT \'\',
        PRIMARY KEY (user_id, blocked_id)
    )');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_im_blocked ON im_blocks(blocked_id, user_id)');

    $db->exec('CREATE TABLE IF NOT EXISTS im_attachments (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        message_id INTEGER NOT NULL DEFAULT 0,
        owner_id INTEGER NOT NULL DEFAULT 0,
        name TEXT NOT NULL DEFAULT \'\',
        mime TEXT NOT NULL DEFAULT \'\',
        size INTEGER NOT NULL DEFAULT 0,
        path TEXT NOT NULL DEFAULT \'\',
        is_image INTEGER NOT NULL DEFAULT 0,
        file_id INTEGER NOT NULL DEFAULT 0,
        mode TEXT NOT NULL DEFAULT \'direct\',
        share_url TEXT NOT NULL DEFAULT \'\',
        created_at TEXT NOT NULL DEFAULT \'\'
    )');
    db_ensure_col($db, 'im_attachments', 'file_id', 'INTEGER NOT NULL DEFAULT 0');
    db_ensure_col($db, 'im_attachments', 'mode', "TEXT NOT NULL DEFAULT 'direct'");
    db_ensure_col($db, 'im_attachments', 'share_url', "TEXT NOT NULL DEFAULT ''");
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_im_att_msg ON im_attachments(message_id)');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_im_att_owner ON im_attachments(owner_id, id)');

    $db->exec('CREATE TABLE IF NOT EXISTS public_messages (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL DEFAULT 0,
        body TEXT NOT NULL DEFAULT \'\',
        reply_to INTEGER NOT NULL DEFAULT 0,
        ip TEXT NOT NULL DEFAULT \'\',
        deleted INTEGER NOT NULL DEFAULT 0,
        created_at TEXT NOT NULL DEFAULT \'\'
    )');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_public_msg_stream ON public_messages(deleted, id)');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_public_msg_user ON public_messages(user_id, id)');

    /* FSSForum：匿名公共聊天，和站内讨论区完全分表，避免两套身份模型互相污染。 */
    $db->exec('CREATE TABLE IF NOT EXISTS forum_chat_channels (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        slug TEXT NOT NULL UNIQUE,
        name TEXT NOT NULL DEFAULT \'\',
        password TEXT NOT NULL DEFAULT \'\',
        secure INTEGER NOT NULL DEFAULT 0,
        secure_salt TEXT NOT NULL DEFAULT \'\',
        secure_iter INTEGER NOT NULL DEFAULT 150000,
        limits_json TEXT NOT NULL DEFAULT \'\',
        created_at TEXT NOT NULL DEFAULT \'\',
        last_at TEXT NOT NULL DEFAULT \'\'
    )');
    db_ensure_col($db, 'forum_chat_channels', 'secure', 'INTEGER NOT NULL DEFAULT 0');
    db_ensure_col($db, 'forum_chat_channels', 'secure_salt', 'TEXT NOT NULL DEFAULT \'\'');
    db_ensure_col($db, 'forum_chat_channels', 'secure_iter', 'INTEGER NOT NULL DEFAULT 150000');
    db_ensure_col($db, 'forum_chat_channels', 'limits_json', "TEXT NOT NULL DEFAULT ''");
    $db->exec("INSERT OR IGNORE INTO forum_chat_channels(id, slug, name, password, created_at, last_at) VALUES(1, 'main', '大厅', '', '" . date('Y-m-d H:i:s') . "', '" . date('Y-m-d H:i:s') . "')");
    // 大厅和所有无密码频道都只能是普通频道；安全频道必须带密码。
    $db->exec("UPDATE forum_chat_channels SET secure = 0 WHERE password = ''");
    $db->exec('CREATE TABLE IF NOT EXISTS forum_chat_messages (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        channel_id INTEGER NOT NULL DEFAULT 1,
        guest TEXT NOT NULL DEFAULT \'\',
        body TEXT NOT NULL DEFAULT \'\',
        ip TEXT NOT NULL DEFAULT \'\',
        ua TEXT NOT NULL DEFAULT \'\',
        attachment_id INTEGER NOT NULL DEFAULT 0,
        reply_to INTEGER NOT NULL DEFAULT 0,
        deleted INTEGER NOT NULL DEFAULT 0,
        created_at TEXT NOT NULL DEFAULT \'\'
    )');
    db_ensure_col($db, 'forum_chat_messages', 'reply_to', 'INTEGER NOT NULL DEFAULT 0');
    db_ensure_col($db, 'forum_chat_messages', 'channel_id', 'INTEGER NOT NULL DEFAULT 1');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_fchat_stream ON forum_chat_messages(deleted, id)');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_fchat_channel_stream ON forum_chat_messages(channel_id, deleted, id)');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_fchat_guest ON forum_chat_messages(guest, id)');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_fchat_day ON forum_chat_messages(deleted, created_at)');

    $db->exec('CREATE TABLE IF NOT EXISTS forum_chat_attachments (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        hash TEXT NOT NULL DEFAULT \'\',
        name TEXT NOT NULL DEFAULT \'\',
        mime TEXT NOT NULL DEFAULT \'\',
        size INTEGER NOT NULL DEFAULT 0,
        width INTEGER NOT NULL DEFAULT 0,
        height INTEGER NOT NULL DEFAULT 0,
        is_image INTEGER NOT NULL DEFAULT 0,
        encrypted INTEGER NOT NULL DEFAULT 0,
        plain_size INTEGER NOT NULL DEFAULT 0,
        created_at TEXT NOT NULL DEFAULT \'\'
    )');
    db_ensure_col($db, 'forum_chat_attachments', 'encrypted', 'INTEGER NOT NULL DEFAULT 0');
    db_ensure_col($db, 'forum_chat_attachments', 'plain_size', 'INTEGER NOT NULL DEFAULT 0');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_fchat_att_hash ON forum_chat_attachments(hash)');

    $db->exec('CREATE TABLE IF NOT EXISTS forum_chat_events (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        channel_id INTEGER NOT NULL DEFAULT 1,
        kind TEXT NOT NULL DEFAULT \'\',
        message_id INTEGER NOT NULL DEFAULT 0,
        created_at TEXT NOT NULL DEFAULT \'\'
    )');
    db_ensure_col($db, 'forum_chat_events', 'channel_id', 'INTEGER NOT NULL DEFAULT 1');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_fchat_event_stream ON forum_chat_events(id)');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_fchat_event_channel ON forum_chat_events(channel_id, id)');

    $db->exec('CREATE TABLE IF NOT EXISTS forum_chat_guests (
        guest TEXT PRIMARY KEY,
        name TEXT NOT NULL DEFAULT \'\',
        signature TEXT NOT NULL DEFAULT \'\',
        created_at TEXT NOT NULL DEFAULT \'\',
        updated_at TEXT NOT NULL DEFAULT \'\'
    )');

    $db->exec('CREATE TABLE IF NOT EXISTS forum_threads (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        author_id INTEGER NOT NULL DEFAULT 0,
        title TEXT NOT NULL DEFAULT \'\',
        content TEXT NOT NULL DEFAULT \'\',
        sticky INTEGER NOT NULL DEFAULT 2,
        visibility TEXT NOT NULL DEFAULT \'read\',
        locked INTEGER NOT NULL DEFAULT 0,
        deleted INTEGER NOT NULL DEFAULT 0,
        deleted_at TEXT DEFAULT NULL,
        views INTEGER NOT NULL DEFAULT 0,
        reply_count INTEGER NOT NULL DEFAULT 0,
        last_reply_at TEXT NOT NULL DEFAULT \'\',
        last_reply_user_id INTEGER NOT NULL DEFAULT 0,
        created_at TEXT NOT NULL DEFAULT \'\',
        updated_at TEXT NOT NULL DEFAULT \'\'
    )');
    db_ensure_col($db, 'forum_threads', 'visibility', "TEXT NOT NULL DEFAULT 'read'");
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_forum_thread_public ON forum_threads(deleted, sticky, id)');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_forum_thread_visibility ON forum_threads(visibility, deleted, id)');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_forum_thread_author ON forum_threads(author_id, deleted, id)');

    $db->exec('CREATE TABLE IF NOT EXISTS forum_replies (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        thread_id INTEGER NOT NULL DEFAULT 0,
        user_id INTEGER NOT NULL DEFAULT 0,
        content TEXT NOT NULL DEFAULT \'\',
        floor INTEGER NOT NULL DEFAULT 2,
        deleted INTEGER NOT NULL DEFAULT 0,
        created_at TEXT NOT NULL DEFAULT \'\'
    )');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_forum_reply_thread ON forum_replies(thread_id, deleted, floor, id)');

    $db->exec('CREATE TABLE IF NOT EXISTS social_shares (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        kind TEXT NOT NULL DEFAULT \'\',
        target_id INTEGER NOT NULL DEFAULT 0,
        token TEXT NOT NULL DEFAULT \'\',
        created_by INTEGER NOT NULL DEFAULT 0,
        expires_at TEXT NOT NULL DEFAULT \'\',
        revoked INTEGER NOT NULL DEFAULT 0,
        hits INTEGER NOT NULL DEFAULT 0,
        last_hit_at TEXT NOT NULL DEFAULT \'\',
        created_at TEXT NOT NULL DEFAULT \'\'
    )');
    db_ensure_col($db, 'social_shares', 'hits', 'INTEGER NOT NULL DEFAULT 0');
    db_ensure_col($db, 'social_shares', 'last_hit_at', "TEXT NOT NULL DEFAULT ''");
    db_try_exec($db, 'CREATE UNIQUE INDEX IF NOT EXISTS idx_social_share_token ON social_shares(token)');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_social_share_target ON social_shares(kind, target_id, revoked, id)');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_social_share_owner ON social_shares(kind, target_id, created_by, revoked, id)');

    $db->exec('CREATE TABLE IF NOT EXISTS oi_attachments (
        kind TEXT NOT NULL DEFAULT \'\',
        target_id INTEGER NOT NULL DEFAULT 0,
        file_id INTEGER NOT NULL DEFAULT 0,
        created_at TEXT NOT NULL DEFAULT \'\',
        PRIMARY KEY(kind, target_id, file_id)
    )');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_oi_attach_target ON oi_attachments(kind, target_id, file_id)');
}

function db_settings_defaults()
{
    return array(
        'site_name' => ND_DEFAULT_SITE_NAME,
        'site_slogan' => ND_DEFAULT_SLOGAN,
        'site_notice' => '',
        'allow_register' => '1',
        'email_check' => 'dns_smtp',
        'email_unknown_pass' => '0',
        'max_upload_mb' => '512',
        'default_quota_mb' => '0',
        'bigfile_wait_mb' => '100',
        'bigfile_wait_sec' => '4',
        'public_guest' => '1',
        'default_theme_style' => ND_DEFAULT_THEME_STYLE,
        'default_theme_mode' => ND_DEFAULT_THEME_MODE,
        'im_ws_port' => '8282',
        'im_ws_url' => '',
        'im_file_max_mb' => '64',
        'group_quota_mb' => '0',
        'group_default_visibility' => 'group',
        'group_default_type' => ND_DEFAULT_TEAM_TYPE,
        'group_page_size' => '20',
        'allow_user_create_group' => '0',
        'overwrite_mode' => 'version',
        'search_content_kb' => '512',
        'invite_expire_hours' => '72',
        'installed_at' => now(),
    );
}

function db_init()
{
    $cfg = db('config');
    db_schema_config($cfg);

    $have = array();
    foreach (db_all($cfg, 'SELECT name FROM settings') as $row) {
        $have[$row['name']] = true;
    }
    foreach (db_settings_defaults() as $k => $v) {
        if (!isset($have[$k])) {
            db_run($cfg, 'INSERT INTO settings(name, value) VALUES(?, ?)', array($k, $v));
        }
    }
    if (!isset($have['admin_password'])) {
        db_run($cfg, 'INSERT INTO settings(name, value) VALUES(?, ?)', array('admin_password', pw_hash('123456789abcdefgh')));
    }

    $users = db('users');
    db_schema_users($users);
    db_schema_groups($users);
    db_schema_config($cfg);
    if (!db_one($users, 'SELECT id FROM users WHERE id = 1')) {
        db_run(
            $users,
            'INSERT INTO users(id, username, email, password, is_admin, status, quota_mb, created_at)
             VALUES(1, ?, ?, ?, 1, 1, 0, ?)',
            array('InitUser', 'init@localhost', pw_hash('123456789abcdefgh'), now())
        );
    }
    $seq = (int) db_val($users, 'SELECT seq FROM sqlite_sequence WHERE name = ?', array('users'), 0);
    if ($seq > 0 && $seq < 9) {
        db_run($users, 'UPDATE sqlite_sequence SET seq = 9 WHERE name = ?', array('users'));
    }

    db_migrate_config($cfg);
    db_migrate_logs(db('logs'));
    db_schema_social(db('social'));
    db_schema_config($cfg);
    db_schema_logs(db('logs'));
    db_migrate_files(db('public'));

    foreach (db_all($users, 'SELECT id FROM users') as $row) {
        db_migrate_files(db('user', (int) $row['id']));
    }
    foreach (db_all($users, 'SELECT id FROM groups') as $row) {
        db_migrate_files(db('group', (int) $row['id']));
    }
}
