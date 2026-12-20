<?php

function user_by_id($id)
{
    $id = (int) $id;
    if ($id <= 0) {
        return null;
    }
    return db_one(db('users'), 'SELECT * FROM users WHERE id = ?', array($id));
}

function user_by_login($login)
{
    $login = (string) $login;
    return db_one(db('users'), 'SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1', array($login, $login));
}

function current_user($fresh = false)
{
    if (!$fresh && isset($GLOBALS['__user'])) {
        return $GLOBALS['__user'];
    }
    $uid = isset($_SESSION['uid']) ? (int) $_SESSION['uid'] : 0;
    $u = $uid ? user_by_id($uid) : null;
    if ($u && ($u['deleted_at'] !== null || (int) $u['status'] !== 1)) {
        $_SESSION = array();
        $u = null;
    }
    $GLOBALS['__user'] = $u;
    return $u;
}

function is_init($u = null)
{
    if ($u === null) {
        $u = current_user();
    }
    return $u && (int) $u['id'] === 1;
}

function is_admin($u = null)
{
    if ($u === null) {
        $u = current_user();
    }
    if (!$u) {
        return false;
    }
    return (int) $u['id'] === 1 || (int) $u['is_admin'] === 1;
}

function in_admin_mode()
{
    $u = current_user();
    if (!$u) {
        return false;
    }
    if ((int) $u['id'] === 1 || (int) $u['is_admin'] === 1) {
        return true;
    }
    return !empty($_SESSION['admin_mode']);
}

function require_login()
{
    if (!current_user()) {
        $target = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';
        if ($target !== '') {
            $_SESSION['_after_login'] = $target;
        }
        flash('error', '请先登录');
        redirect(url('login'));
    }
}

function require_admin()
{
    require_login();
    if (!in_admin_mode()) {
        flash('error', '需要管理员权限');
        redirect(url('settings', array('tab' => 'admin')));
    }
}

function require_init()
{
    require_login();
    if (!is_init()) {
        flash('error', '只有 InitUser 可以做这个操作');
        redirect(url('admin'));
    }
}

function login_user($row)
{
    session_regenerate_id(true);
    $_SESSION['uid'] = (int) $row['id'];
    $_SESSION['_csrf'] = bin2hex(random_bytes(24));
    if ((int) $row['id'] === 1) {
        $_SESSION['admin_mode'] = 1;
    }
    db_run(db('users'), 'UPDATE users SET last_login_at = ?, last_login_ip = ? WHERE id = ?', array(now(), client_ip(), (int) $row['id']));
    $GLOBALS['__user'] = user_by_id((int) $row['id']);
}

function logout_user()
{
    $_SESSION = array();
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function register_user($username, $email, $password, $private = 0)
{
    $uid = 0;
    $private = (int) $private === 1 ? 1 : 0;
    $users = db('users');
    $uid = (int) db_tx($users, function () use ($users, $username, $email, $password, $private) {
        db_run(
            $users,
            'INSERT INTO users(username, email, password, is_admin, status, quota_mb, created_at, is_private, profile_public) VALUES(?, ?, ?, 0, 1, ?, ?, ?, ?)',
            array($username, $email, pw_hash($password), (int) cfg('default_quota_mb', 0), now(), $private, $private ? 0 : 1)
        );
        return (int) $users->lastInsertRowID();
    });
    try {
        db('user', $uid);
        prefs_seed($uid);
    } catch (Throwable $e) {
        db_tx($users, function () use ($users, $uid) {
            db_run($users, 'DELETE FROM users WHERE id = ?', array($uid));
        });
        @unlink(sprintf(ND_UDIR . '/u%d.db', $uid));
        @unlink(sprintf(ND_UDIR . '/u%d.db-wal', $uid));
        @unlink(sprintf(ND_UDIR . '/u%d.db-shm', $uid));
        throw $e;
    }
    return $uid;
}

function enter_admin_mode($password)
{
    $stored = cfg('admin_password', '');
    if ($stored === '' || !pw_verify($password, $stored)) {
        return false;
    }
    $_SESSION['admin_mode'] = 1;
    return true;
}

function exit_admin_mode()
{
    unset($_SESSION['admin_mode']);
}

function user_deleted_ids()
{
    $rows = db_all(db('users'), 'SELECT id FROM users WHERE deleted_at IS NOT NULL');
    $ids = array();
    foreach ($rows as $r) {
        $ids[] = (int) $r['id'];
    }
    return $ids;
}

function can_manage_user($target, $actor = null)
{
    if ($actor === null) {
        $actor = current_user();
    }
    if (!$actor || !$target) {
        return false;
    }
    if ((int) $target['id'] === 1) {
        return false;
    }
    if ((int) $actor['id'] === 1) {
        return true;
    }
    if (!in_admin_mode()) {
        return false;
    }
    return (int) $target['is_admin'] === 0;
}

function soft_delete_user($id, $actor = null)
{
    $id = (int) $id;
    if ($id <= 1) {
        return false;
    }
    if ($actor === null) {
        $actor = current_user();
    }
    db_run(db('users'), 'UPDATE users SET deleted_at = ?, deleted_by = ? WHERE id = ?', array(now(), $actor ? (int) $actor['id'] : 0, $id));
    audit('user_soft_delete', 'user', $id, '标记注销');
    return true;
}

function restore_user($id)
{
    $id = (int) $id;
    if ($id <= 1) {
        return false;
    }
    db_run(db('users'), 'UPDATE users SET deleted_at = NULL, deleted_by = 0 WHERE id = ?', array($id));
    audit('user_restore', 'user', $id, '恢复账号');
    return true;
}

function purge_user($id)
{
    $id = (int) $id;
    if ($id <= 1 || !is_init()) {
        return false;
    }
    fs_purge_owner($id);
    $file = sprintf(ND_UDIR . '/u%d.db', $id);
    db_run(db('users'), 'DELETE FROM users WHERE id = ?', array($id));
    foreach (array('', '-wal', '-shm') as $suffix) {
        if (is_file($file . $suffix)) {
            @unlink($file . $suffix);
        }
    }
    audit('user_purge', 'user', $id, '彻底删除账号');
    return true;
}

function prefs_seed($uid)
{
    $db = db('user', $uid);
    $defaults = array(
        'theme_style' => cfg('default_theme_style', ND_DEFAULT_THEME_STYLE),
        'theme_mode' => cfg('default_theme_mode', ND_DEFAULT_THEME_MODE),
        'default_public' => '0',
        'default_pw' => '',
        'view_mode' => 'list',
    );
    foreach ($defaults as $k => $v) {
        db_run($db, 'INSERT OR IGNORE INTO prefs(name, value) VALUES(?, ?)', array($k, $v));
    }
}

function pref_get($uid, $key, $default = '')
{
    $v = db_val(db('user', $uid), 'SELECT value FROM prefs WHERE name = ?', array($key), null);
    return $v === null ? $default : $v;
}

function pref_set($uid, $key, $value)
{
    db_run(db('user', $uid), 'INSERT OR REPLACE INTO prefs(name, value) VALUES(?, ?)', array($key, (string) $value));
}

function ui_styles()
{
    return array('gorgeous', 'balanced', 'light', 'minimal', 'editorial', 'editorial-balanced', 'editorial-light', 'editorial-minimal', 'ember', 'ember-balanced', 'ember-light', 'ember-minimal', 'forum');
}

function ui_theme_file($style)
{
    if ($style === 'forum') {
        return 'theme-forum.css';
    }
    if (strpos((string) $style, 'editorial') === 0) {
        return 'theme-editorial.css';
    }
    if (strpos((string) $style, 'ember') === 0 || strpos((string) $style, 'graphite') === 0) {
        return 'theme-ember.css';
    }
    return 'theme-' . $style . '.css';
}

function ui_theme()
{
    $u = current_user();
    if ($u) {
        $style = pref_get((int) $u['id'], 'theme_style', cfg('default_theme_style', ND_DEFAULT_THEME_STYLE));
        $mode = pref_get((int) $u['id'], 'theme_mode', cfg('default_theme_mode', ND_DEFAULT_THEME_MODE));
    } else {
        $style = cfg('default_theme_style', ND_DEFAULT_THEME_STYLE);
        $mode = cfg('default_theme_mode', ND_DEFAULT_THEME_MODE);
    }
    if (strpos((string) $style, 'graphite') === 0) {
        $style = 'ember' . substr((string) $style, 8);
    }
    if (!in_array($style, ui_styles(), true)) {
        $style = 'balanced';
    }
    if (!in_array($mode, array('auto', 'light', 'dark'), true)) {
        $mode = 'auto';
    }
    return array('style' => $style, 'mode' => $mode);
}

function is_private_user($user = null)
{
    if (!$user) {
        $user = current_user();
    }
    return (bool) $user && (int) $user['is_private'] === 1;
}

/** 隐私用户的公共空间限制：单文件、公共累计、每日公开文章。 */
function privacy_public_file_max()
{
    return 64 * 1024 * 1024;
}

function privacy_public_quota()
{
    return 256 * 1024 * 1024;
}

function privacy_daily_post_limit()
{
    return 3;
}

function privacy_public_used_bytes($uid)
{
    return (int) db_val(
        db('config'),
        'SELECT COALESCE(SUM(size), 0) FROM filemap WHERE owner = ? AND scope = ? AND deleted = 0 AND is_dir = 0',
        array((int) $uid, 'public'),
        0
    );
}

function privacy_public_upload_check($uid, $size)
{
    if ((int) $size > privacy_public_file_max()) {
        return '隐私用户的公共空间单个文件不能超过 ' . fmt_size(privacy_public_file_max()) . '。';
    }
    if (privacy_public_used_bytes($uid) + (int) $size > privacy_public_quota()) {
        return '隐私用户的公共空间最多使用 ' . fmt_size(privacy_public_quota()) . '，可以在「我的文件」里删除旧文件释放额度。';
    }
    return '';
}

function privacy_article_daily_count($uid)
{
    return (int) db_val(
        db('social'),
        'SELECT COUNT(*) FROM articles WHERE author_id = ? AND deleted = 0 AND visibility = ? AND created_at >= ?',
        array((int) $uid, 'public', date('Y-m-d 00:00:00')),
        0
    );
}
