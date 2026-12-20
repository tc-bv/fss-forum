<?php

function log_download($fileId, $ownerId, $fileName, $kind)
{
    $u = current_user();
    db_run(
        db('logs'),
        'INSERT INTO downloads(file_id, owner_id, user_id, username, file_name, ip, ua, kind, created_at)
         VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?)',
        array(
            (int) $fileId, (int) $ownerId,
            $u ? (int) $u['id'] : 0,
            $u ? (string) $u['username'] : '游客',
            str_limit($fileName, 160),
            client_ip(), user_agent(), $kind, now(),
        )
    );
}

function log_upload($fileId, $ownerId, $fileName, $scope, $size)
{
    $u = current_user();
    db_run(
        db('logs'),
        'INSERT INTO uploads(file_id, owner_id, user_id, username, file_name, scope, size, ip, created_at)
         VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?)',
        array(
            (int) $fileId, (int) $ownerId,
            $u ? (int) $u['id'] : 0,
            $u ? (string) $u['username'] : '',
            str_limit($fileName, 160), $scope, (int) $size, client_ip(), now(),
        )
    );
}

function audit($action, $type = '', $targetId = 0, $detail = '')
{
    $u = current_user();
    db_run(
        db('logs'),
        'INSERT INTO audit(actor_id, actor_name, action, target_type, target_id, detail, ip, created_at)
         VALUES(?, ?, ?, ?, ?, ?, ?, ?)',
        array(
            $u ? (int) $u['id'] : 0,
            $u ? (string) $u['username'] : 'system',
            $action, $type, (int) $targetId, str_limit($detail, 500), client_ip(), now(),
        )
    );
}

function log_page($table, $page, $perPage, $where = '1 = 1', $params = array())
{
    $table = in_array($table, array('downloads', 'uploads', 'audit'), true) ? $table : 'downloads';
    $page = max(1, (int) $page);
    $perPage = max(10, min(200, (int) $perPage));
    $db = db('logs');
    $total = (int) db_val($db, 'SELECT COUNT(*) FROM ' . $table . ' WHERE ' . $where, $params, 0);
    $rows = db_all(
        $db,
        'SELECT * FROM ' . $table . ' WHERE ' . $where . ' ORDER BY id DESC LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage),
        $params
    );
    return array('rows' => $rows, 'total' => $total, 'page' => $page, 'per' => $perPage, 'pages' => max(1, (int) ceil($total / $perPage)));
}

function stats_summary()
{
    $users = (int) db_val(db('users'), 'SELECT COUNT(*) FROM users WHERE deleted_at IS NULL', array(), 0);
    $public = (int) db_val(db('config'), 'SELECT COUNT(*) FROM filemap WHERE deleted = 0 AND is_dir = 0 AND scope = ?', array('public'), 0);
    $files = (int) db_val(db('config'), 'SELECT COUNT(*) FROM filemap WHERE deleted = 0 AND is_dir = 0 AND scope = ?', array('user'), 0);
    $bytes = (int) db_val(db('config'), 'SELECT COALESCE(SUM(size), 0) FROM filemap WHERE deleted = 0 AND is_dir = 0', array(), 0);
    $downloads = (int) db_val(db('logs'), 'SELECT COUNT(*) FROM downloads', array(), 0);
    return array('users' => $users, 'public' => $public, 'files' => $files, 'bytes' => $bytes, 'downloads' => $downloads);
}
