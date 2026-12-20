<?php

function fs_db($scope, $owner)
{
    if ($scope === 'public') {
        return db('public');
    }
    if ($scope === 'group') {
        return db('group', $owner);
    }
    return db('user', $owner);
}

function fs_blob_dir($scope, $owner)
{
    return ND_UPLOADS . '/' . ($scope === 'group' ? 'g' : 'u') . (int) $owner;
}

function fs_storage_scope_ok($scope, $owner)
{
    $scope = (string) $scope;
    if ($scope === 'public') {
        return true;
    }
    if ($scope === 'group') {
        return (int) $owner > 0 && nd_group_row((int) $owner) !== null;
    }
    return (int) $owner > 0;
}

function fs_row($id, $withDeleted = false)
{
    $id = (int) $id;
    if ($id <= 0) {
        return null;
    }
    $m = db_one(db('config'), 'SELECT * FROM filemap WHERE id = ?', array($id));
    if (!$m) {
        return null;
    }
    if (!$withDeleted && (int) $m['deleted'] === 1) {
        return null;
    }
    $f = db_one(fs_db($m['scope'], (int) $m['owner']), 'SELECT * FROM files WHERE id = ?', array($id));
    if (!$f) {
        return null;
    }
    $f['scope'] = (string) $m['scope'];
    $f['owner_id'] = (int) $m['owner'];
    $f['is_public'] = (int) $m['is_public'];
    $f['has_pw'] = (int) $m['has_pw'];
    $f['deleted'] = (int) $m['deleted'];
    return $f;
}

function fs_sort_sql($sort)
{
    switch ($sort) {
        case 'size_desc':
            return 'is_dir DESC, size DESC, name COLLATE NOCASE ASC';
        case 'size_asc':
            return 'is_dir DESC, size ASC, name COLLATE NOCASE ASC';
        case 'time_desc':
            return 'is_dir DESC, updated_at DESC, name COLLATE NOCASE ASC';
        case 'time_asc':
            return 'is_dir DESC, updated_at ASC, name COLLATE NOCASE ASC';
        case 'type':
            return 'is_dir DESC, mime ASC, name COLLATE NOCASE ASC';
        default:
            return 'is_dir DESC, name COLLATE NOCASE ASC';
    }
}

function fs_type_sql($type)
{
    $docExt = array('pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'md', 'csv', 'json', 'xml', 'html', 'rtf', 'odt', 'ods');
    $arcExt = array('zip', 'rar', '7z', 'gz', 'tar', 'bz2', 'xz', 'iso');
    if ($type === 'image') {
        return array("mime LIKE 'image/%'", array());
    }
    if ($type === 'video') {
        return array("mime LIKE 'video/%'", array());
    }
    if ($type === 'audio') {
        return array("mime LIKE 'audio/%'", array());
    }
    if ($type === 'doc' || $type === 'archive') {
        $exts = $type === 'doc' ? $docExt : $arcExt;
        $parts = array();
        $params = array();
        foreach ($exts as $ext) {
            $parts[] = 'lower(name) LIKE ?';
            $params[] = '%.' . $ext;
        }
        $sql = '(' . implode(' OR ', $parts) . ')';
        if ($type === 'doc') {
            $sql = '(' . $sql . " OR mime LIKE 'text/%' OR mime LIKE '%pdf%' OR mime LIKE '%word%' OR mime LIKE '%sheet%' OR mime LIKE '%presentation%')";
        } else {
            $sql = '(' . $sql . " OR mime LIKE '%zip%' OR mime LIKE '%rar%' OR mime LIKE '%compressed%' OR mime LIKE '%tar%')";
        }
        return array($sql, $params);
    }
    return array('', array());
}

function fs_children($scope, $owner, $parent, $withDeleted = false, $sort = 'name', $type = 'all')
{
    $sql = 'SELECT * FROM files WHERE parent = ?';
    $params = array((int) $parent);
    if (!$withDeleted) {
        $sql .= ' AND deleted = 0';
    }
    $t = fs_type_sql($type);
    if ($t[0] !== '') {
        $sql .= ' AND ' . $t[0];
        $params = array_merge($params, $t[1]);
    }
    $sql .= ' ORDER BY ' . fs_sort_sql($sort);
    $rows = db_all(fs_db($scope, $owner), $sql, $params);
    foreach ($rows as $i => $r) {
        $rows[$i]['scope'] = $scope;
        $rows[$i]['owner_id'] = (int) $r['owner'];
        $rows[$i]['is_public'] = $scope === 'public' ? 1 : 0;
        $rows[$i]['has_pw'] = $r['pw'] !== '' ? 1 : 0;
        if (!isset($rows[$i]['created_by'])) {
            $rows[$i]['created_by'] = 0;
        }
    }
    return $rows;
}

function fs_starred($owner, $limit = 500)
{
    $limit = max(1, min(500, (int) $limit));
    $rows = db_all(
        fs_db('user', $owner),
        'SELECT * FROM files WHERE deleted = 0 AND is_dir = 0 AND starred = 1 ORDER BY updated_at DESC LIMIT ' . $limit
    );
    foreach ($rows as $i => $r) {
        $rows[$i]['scope'] = 'user';
        $rows[$i]['owner_id'] = (int) $r['owner'];
        $rows[$i]['is_public'] = 0;
        $rows[$i]['has_pw'] = $r['pw'] !== '' ? 1 : 0;
    }
    return $rows;
}

function fs_shared($owner, $limit = 300)
{
    $limit = max(1, min(300, (int) $limit));
    $rows = db_all(
        fs_db('user', $owner),
        "SELECT * FROM files WHERE deleted = 0 AND is_dir = 0 AND (shared = 1 OR (expire_at <> '' AND expire_at <> '2000-01-01 00:00:00')) ORDER BY updated_at DESC LIMIT " . $limit
    );
    foreach ($rows as $i => $r) {
        $rows[$i]['scope'] = 'user';
        $rows[$i]['owner_id'] = (int) $r['owner'];
        $rows[$i]['is_public'] = 0;
        $rows[$i]['has_pw'] = $r['pw'] !== '' ? 1 : 0;
    }
    return $rows;
}

function fs_set_star($id, $on)
{
    $row = fs_row((int) $id);
    if (!$row || (int) $row['is_dir'] === 1) {
        return false;
    }
    $val = $on ? 1 : 0;
    db_run(fs_db($row['scope'], (int) $row['owner_id']), 'UPDATE files SET starred = ? WHERE id = ?', array($val, (int) $id));
    db_run(db('config'), 'UPDATE filemap SET starred = ? WHERE id = ?', array($val, (int) $id));
    return true;
}

function fs_recent_uploads($owner, $limit = 60)
{
    $limit = max(1, min(100, (int) $limit));
    $rows = db_all(
        db('logs'),
        'SELECT file_id, file_name, size, created_at FROM uploads WHERE owner_id = ? AND file_id > 0 ORDER BY id DESC LIMIT ' . ($limit * 3),
        array((int) $owner)
    );
    $out = array();
    $seen = array();
    foreach ($rows as $r) {
        $id = (int) $r['file_id'];
        if (isset($seen[$id])) {
            continue;
        }
        $seen[$id] = true;
        $f = fs_row($id);
        if (!$f || (int) $f['is_dir'] === 1 || (int) $f['owner_id'] !== (int) $owner || $f['scope'] !== 'user') {
            continue;
        }
        $f['uploaded_at'] = (string) $r['created_at'];
        $f['kind'] = file_kind($f['name'], $f['mime']);
        $out[] = $f;
        if (count($out) >= $limit) {
            break;
        }
    }
    return $out;
}

function fs_user_search($owner, $q)
{
    $like = '%' . str_replace(array('\\', '%', '_'), array('\\\\', '\\%', '\\_'), $q) . '%';
    $rows = db_all(
        fs_db('user', $owner),
        "SELECT * FROM files WHERE deleted = 0 AND (name LIKE ? ESCAPE '\\' OR title LIKE ? ESCAPE '\\' OR description LIKE ? ESCAPE '\\' OR tags LIKE ? ESCAPE '\\') ORDER BY is_dir DESC, name COLLATE NOCASE ASC LIMIT 300",
        array($like, $like, $like, $like)
    );
    foreach ($rows as $i => $r) {
        $rows[$i]['scope'] = 'user';
        $rows[$i]['owner_id'] = (int) $r['owner'];
        $rows[$i]['is_public'] = 0;
        $rows[$i]['has_pw'] = $r['pw'] !== '' ? 1 : 0;
    }
    return $rows;
}

function fs_breadcrumb($scope, $owner, $parent)
{
    $out = array();
    $guard = 0;
    $cur = (int) $parent;
    while ($cur > 0 && $guard < ND_MAX_DEPTH) {
        $row = fs_row($cur);
        if (!$row) {
            break;
        }
        array_unshift($out, $row);
        $cur = (int) $row['parent'];
        $guard++;
    }
    return $out;
}

function fs_unique_name($scope, $owner, $parent, $name, $excludeId = 0)
{
    $name = clean_name($name);
    if ($name === '') {
        $name = '未命名';
    }
    $candidate = $name;
    $i = 2;
    while (true) {
        $row = db_one(
            fs_db($scope, $owner),
            'SELECT id FROM files WHERE parent = ? AND name = ? AND id <> ? LIMIT 1',
            array((int) $parent, $candidate, (int) $excludeId)
        );
        if (!$row) {
            return $candidate;
        }
        $parts = split_ext($name);
        $candidate = $parts[0] . ' (' . $i . ')' . $parts[1];
        $i++;
        if ($i > 9999) {
            return $parts[0] . ' (' . token_hex(3) . ')' . $parts[1];
        }
    }
}

function fs_depth_ok($scope, $owner, $parent)
{
    $depth = 0;
    $cur = (int) $parent;
    while ($cur > 0) {
        $row = fs_row($cur);
        if (!$row) {
            break;
        }
        $cur = (int) $row['parent'];
        $depth++;
        if ($depth > ND_MAX_DEPTH) {
            return false;
        }
    }
    return true;
}

function fs_create($scope, $owner, $parent, $name, $isDir, $size = 0, $mime = '', $token = '', $createdBy = 0)
{
    $scope = in_array($scope, array('public', 'group'), true) ? $scope : 'user';
    $owner = (int) $owner;
    $parent = (int) $parent;
    if ($scope === 'user' && $owner <= 0) {
        return 0;
    }
    if ($scope === 'group' && !fs_storage_scope_ok('group', $owner)) {
        return 0;
    }
    if ($parent > 0) {
        $p = fs_row($parent);
        if (!$p || (int) $p['is_dir'] !== 1) {
            return 0;
        }
        if ($scope !== 'public' && ($p['scope'] !== $scope || (int) $p['owner_id'] !== $owner)) {
            return 0;
        }
        if ($scope === 'public' && $p['scope'] !== 'public') {
            return 0;
        }
    }
    if (!fs_depth_ok($scope, $owner, $parent)) {
        return 0;
    }
    $name = fs_unique_name($scope, $owner, $parent, $name);
    if ($token === '') {
        $token = token_hex(20);
    }
    $createdBy = (int) $createdBy;
    if ($createdBy <= 0) {
        $me = current_user();
        $createdBy = $me ? (int) $me['id'] : ($scope === 'user' ? $owner : 0);
    }
    $ts = now();
    $map = db('config');
    $fdb = fs_db($scope, $owner);
    db_run(
        $map,
        'INSERT INTO filemap(scope, owner, created_by, parent, name, is_dir, size, mime, token, is_public, has_pw, deleted, created_at, updated_at)
         VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0, ?, ?)',
        array($scope, $owner, $createdBy, $parent, $name, $isDir ? 1 : 0, (int) $size, $mime, $token, $scope === 'public' ? 1 : 0, $ts, $ts)
    );
    $id = (int) $map->lastInsertRowID();
    $ok = db_run(
        $fdb,
        'INSERT INTO files(id, parent, name, is_dir, size, mime, token, owner, created_by, deleted, created_at, updated_at)
         VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?)',
        array($id, $parent, $name, $isDir ? 1 : 0, (int) $size, $mime, $token, $owner, $createdBy, $ts, $ts)
    );
    if (!$ok) {
        db_run($map, 'DELETE FROM filemap WHERE id = ?', array($id));
        return 0;
    }
    db_run($map, 'UPDATE filemap SET created_by = ? WHERE id = ?', array($createdBy, $id));
    nd_index_file($id);
    return $id;
}

function fs_mkdir($scope, $owner, $parent, $name)
{
    return fs_create($scope, $owner, $parent, $name, true);
}

function fs_blob_path($id)
{
    $row = fs_row($id, true);
    if (!$row) {
        return '';
    }
    return fs_blob_dir($row['scope'], (int) $row['owner_id']) . '/' . (int) $row['id'];
}

function fs_store_upload($scope, $owner, $parent, $tmpPath, $name, $size, $mime)
{
    $scope = in_array($scope, array('public', 'group'), true) ? $scope : 'user';
    $owner = (int) $owner;
    $name = clean_name($name);
    if ($name === '' || !fs_storage_scope_ok($scope, $owner)) {
        $GLOBALS['__fs_upload_error'] = '文件名或保存位置不合法';
        return 0;
    }
    if ($scope === 'group' && !nd_group_quota_ok($owner, (int) $size)) {
        $GLOBALS['__fs_upload_error'] = '团队空间不足';
        return 0;
    }

    $existing = db_one(
        fs_db($scope, $owner),
        'SELECT * FROM files WHERE parent = ? AND name = ? AND is_dir = 0 AND deleted = 0 LIMIT 1',
        array((int) $parent, $name)
    );
    $policy = (string) cfg('overwrite_mode', 'version');
    if (!in_array($policy, array('version', 'rename', 'reject'), true)) {
        $policy = 'version';
    }

    if ($existing && $policy === 'reject') {
        $GLOBALS['__fs_upload_error'] = '同名文件已存在，已阻止覆盖';
        return 0;
    }

    if ($existing && $policy === 'version') {
        $id = (int) $existing['id'];
        $dir = fs_blob_dir($scope, $owner);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $dest = $dir . '/' . $id;
        $oldBlob = is_file($dest) ? $dest : '';
        $version = max(1, (int) $existing['version']);
        $backup = '';
        if ($oldBlob !== '') {
            $vdir = ND_VERSIONS . '/' . $id;
            if (!is_dir($vdir)) {
                @mkdir($vdir, 0775, true);
            }
            $backup = $vdir . '/' . $version;
            if (!@copy($oldBlob, $backup)) {
                $backup = '';
            }
        }
        $moved = is_uploaded_file($tmpPath) ? @move_uploaded_file($tmpPath, $dest) : @rename($tmpPath, $dest);
        if (!$moved && is_file($tmpPath)) {
            $moved = @copy($tmpPath, $dest);
            if ($moved) {
                @unlink($tmpPath);
            }
        }
        if (!$moved) {
            if ($backup !== '') {
                @unlink($backup);
            }
            $GLOBALS['__fs_upload_error'] = '保存失败';
            return 0;
        }
        @chmod($dest, 0644);
        if ($backup !== '') {
            db_run(
                db('config'),
                'INSERT INTO file_versions(file_id, version, size, mime, blob, created_by, created_at) VALUES(?, ?, ?, ?, ?, ?, ?)',
                array($id, $version, (int) $existing['size'], (string) $existing['mime'], $backup, (int) $existing['created_by'], now())
            );
        }
        $ts = now();
        $newVersion = $version + 1;
        db_run(fs_db($scope, $owner), 'UPDATE files SET size = ?, mime = ?, version = ?, updated_at = ? WHERE id = ?', array((int) $size, $mime, $newVersion, $ts, $id));
        db_run(db('config'), 'UPDATE filemap SET size = ?, mime = ?, updated_at = ? WHERE id = ?', array((int) $size, $mime, $ts, $id));
        $GLOBALS['__fs_upload_error'] = '';
        nd_index_file($id);
        return $id;
    }

    $id = fs_create($scope, $owner, $parent, $name, false, $size, $mime);
    if ($id <= 0) {
        $GLOBALS['__fs_upload_error'] = '无法创建文件记录';
        return 0;
    }
    $dir = fs_blob_dir($scope, $owner);
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $dest = $dir . '/' . $id;
    $moved = is_uploaded_file($tmpPath) ? @move_uploaded_file($tmpPath, $dest) : @rename($tmpPath, $dest);
    if (!$moved && is_file($tmpPath)) {
        $moved = @copy($tmpPath, $dest);
        if ($moved) {
            @unlink($tmpPath);
        }
    }
    if (!$moved) {
        fs_purge($id);
        $GLOBALS['__fs_upload_error'] = '保存失败';
        return 0;
    }
    @chmod($dest, 0644);
    $GLOBALS['__fs_upload_error'] = '';
    nd_index_file($id);
    return $id;
}

function fs_touch($id)
{
    $row = fs_row($id, true);
    if (!$row) {
        return;
    }
    $ts = now();
    db_run(fs_db($row['scope'], $row['owner_id']), 'UPDATE files SET updated_at = ? WHERE id = ?', array($ts, (int) $id));
    db_run(db('config'), 'UPDATE filemap SET updated_at = ? WHERE id = ?', array($ts, (int) $id));
}

function fs_rename($id, $name)
{
    $row = fs_row($id);
    if (!$row) {
        return false;
    }
    $name = clean_name($name);
    if ($name === '') {
        return false;
    }
    $name = fs_unique_name($row['scope'], (int) $row['owner_id'], (int) $row['parent'], $name, (int) $id);
    $ts = now();
    db_run(fs_db($row['scope'], $row['owner_id']), 'UPDATE files SET name = ?, updated_at = ? WHERE id = ?', array($name, $ts, (int) $id));
    db_run(db('config'), 'UPDATE filemap SET name = ?, updated_at = ? WHERE id = ?', array($name, $ts, (int) $id));
    nd_index_file((int) $id);
    return true;
}

function fs_tags_normalize($tags)
{
    $tags = str_replace(array('，', '#'), array(',', ''), (string) $tags);
    $parts = preg_split('/\s*,\s*/u', trim($tags));
    $out = array();
    foreach ($parts as $part) {
        $part = trim($part);
        if ($part === '') {
            continue;
        }
        if (mb_strlen($part, 'UTF-8') > 20) {
            $part = mb_substr($part, 0, 20, 'UTF-8');
        }
        if (!in_array($part, $out, true)) {
            $out[] = $part;
        }
        if (count($out) >= 8) {
            break;
        }
    }
    return implode(',', $out);
}

function fs_set_meta($id, $title, $desc, $tags = '', $limit = true)
{
    $row = fs_row($id);
    if (!$row) {
        return false;
    }
    $title = (string) $title;
    $desc = (string) $desc;
    $tags = fs_tags_normalize($tags);
    if ($limit) {
        $title = trim($title);
        $desc = trim($desc);
        if (mb_strlen($title, 'UTF-8') > 120) {
            $title = mb_substr($title, 0, 120, 'UTF-8');
        }
        if (mb_strlen($desc, 'UTF-8') > 2000) {
            $desc = mb_substr($desc, 0, 2000, 'UTF-8');
        }
    }
    $ts = now();
    db_run(
        fs_db($row['scope'], (int) $row['owner_id']),
        'UPDATE files SET title = ?, description = ?, tags = ?, updated_at = ? WHERE id = ?',
        array($title, $desc, $tags, $ts, (int) $id)
    );
    db_run(
        db('config'),
        'UPDATE filemap SET title = ?, description = ?, tags = ?, updated_at = ? WHERE id = ?',
        array($title, $desc, $tags, $ts, (int) $id)
    );
    nd_index_file((int) $id);
    return true;
}

/**
 * 把指定历史版本恢复为当前内容。
 * 恢复前先给当前内容补一份快照，恢复后版本号继续递增，旧版本仍可下载。
 */
function fs_restore_version($id, $version, $uid = 0)
{
    $id = (int) $id;
    $version = (int) $version;
    $row = fs_row($id);
    if (!$row || (int) $row['is_dir'] === 1 || $version <= 0) {
        return false;
    }
    $ver = db_one(db('config'), 'SELECT * FROM file_versions WHERE file_id = ? AND version = ? LIMIT 1', array($id, $version));
    if (!$ver) {
        return false;
    }
    $src = realpath((string) $ver['blob']);
    $base = realpath(ND_VERSIONS);
    if ($src === false || $base === false || strpos($src, $base . DIRECTORY_SEPARATOR) !== 0 || !is_file($src)) {
        return false;
    }
    $scope = (string) $row['scope'];
    $owner = (int) $row['owner_id'];
    $dir = fs_blob_dir($scope, $owner);
    if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
        return false;
    }
    $dest = $dir . '/' . $id;
    $current = max(1, (int) $row['version']);
    $snapshot = ND_VERSIONS . '/' . $id . '/' . $current;
    if (is_file($dest)) {
        $have = (int) db_val(db('config'), 'SELECT COUNT(*) FROM file_versions WHERE file_id = ? AND version = ?', array($id, $current), 0);
        if ($have === 0) {
            if (!is_dir(dirname($snapshot)) && !@mkdir(dirname($snapshot), 0775, true) && !is_dir(dirname($snapshot))) {
                return false;
            }
            if (!@copy($dest, $snapshot)) {
                return false;
            }
            db_run(
                db('config'),
                'INSERT INTO file_versions(file_id, version, size, mime, blob, created_by, created_at) VALUES(?, ?, ?, ?, ?, ?, ?)',
                array($id, $current, (int) $row['size'], (string) $row['mime'], $snapshot, (int) $uid, now())
            );
        }
    }
    $tmp = $dest . '.restore-' . getmypid();
    if (!@copy($src, $tmp)) {
        return false;
    }
    $ok = @copy($tmp, $dest);
    @unlink($tmp);
    if (!$ok) {
        return false;
    }
    @chmod($dest, 0644);
    $ts = now();
    $newVersion = $current + 1;
    $size = (int) $ver['size'];
    $mime = (string) ($ver['mime'] !== '' ? $ver['mime'] : $row['mime']);
    db_run(
        fs_db($scope, $owner),
        'UPDATE files SET size = ?, mime = ?, version = ?, updated_at = ? WHERE id = ?',
        array($size, $mime, $newVersion, $ts, $id)
    );
    db_run(db('config'), 'UPDATE filemap SET size = ?, mime = ?, updated_at = ? WHERE id = ?', array($size, $mime, $ts, $id));
    nd_index_file($id);
    return true;
}

function fs_oi_kind_label($kind)
{
    if ($kind === 'source') {
        return 'OI 源码';
    }
    if ($kind === 'binary') {
        return 'OI 预编译包';
    }
    return '';
}

function fs_oi_lang_options()
{
    return array('C++17', 'C++14', 'C++20', 'C11', 'Python 3', 'Java 17', 'Rust', 'Go', 'Pascal', 'Node.js', 'Kotlin', 'C#', '源码压缩包');
}

function fs_oi_platform_options()
{
    return array('Windows x64', 'Windows x86', 'Linux x64', 'Linux ARM64', 'macOS', 'Android', '跨平台');
}

function fs_oi_guess_lang($name)
{
    $ext = strtolower(pathinfo((string) $name, PATHINFO_EXTENSION));
    $map = array(
        'cpp' => 'C++17', 'cc' => 'C++17', 'cxx' => 'C++17', 'c++' => 'C++17', 'cp' => 'C++17',
        'c' => 'C11', 'py' => 'Python 3', 'java' => 'Java 17', 'rs' => 'Rust', 'go' => 'Go',
        'pas' => 'Pascal', 'js' => 'Node.js', 'kt' => 'Kotlin', 'cs' => 'C#',
        'zip' => '源码压缩包', '7z' => '源码压缩包', 'tar' => '源码压缩包', 'gz' => '源码压缩包',
    );
    return isset($map[$ext]) ? $map[$ext] : '';
}

function fs_oi_guess_platform($name)
{
    $lower = strtolower((string) $name);
    $ext = strtolower(pathinfo($lower, PATHINFO_EXTENSION));
    if ($ext === 'exe' || $ext === 'msi') {
        return 'Windows x64';
    }
    if ($ext === 'apk') {
        return 'Android';
    }
    if ($ext === 'dmg') {
        return 'macOS';
    }
    if ($ext === 'deb' || $ext === 'rpm' || $ext === 'appimage') {
        return 'Linux x64';
    }
    if ($ext === 'zip' || $ext === '7z') {
        return '跨平台';
    }
    if ($ext === 'tar' || $ext === 'gz' || substr($lower, -4) === '.tar') {
        return 'Linux x64';
    }
    return '';
}

function fs_oi_hash($row)
{
    if (!$row || (int) $row['is_dir'] === 1) {
        return '';
    }
    $path = fs_blob_dir($row['scope'], (int) $row['owner_id']) . '/' . (int) $row['id'];
    if (!is_file($path)) {
        return '';
    }
    $hash = @hash_file('sha256', $path);
    return is_string($hash) ? $hash : '';
}

/**
 * 给文件打上 OI 源码 / 预编译包标记。kind 传空字符串表示清除。
 * 语言、平台留空时按扩展名推断；SHA-256 在文件落盘后流式计算。
 */
function fs_oi_set_meta($id, $kind, $lang = '', $platform = '', $version = '', $build = '')
{
    $row = fs_row($id);
    if (!$row || (int) $row['is_dir'] === 1) {
        return false;
    }
    $kind = in_array((string) $kind, array('source', 'binary'), true) ? (string) $kind : '';
    $lang = trim((string) $lang);
    $platform = trim((string) $platform);
    $version = trim((string) $version);
    $build = (string) $build;
    $sha = '';
    if ($kind === 'source') {
        $lang = $lang !== '' ? $lang : fs_oi_guess_lang($row['name']);
        $platform = '';
        $sha = fs_oi_hash($row);
    } elseif ($kind === 'binary') {
        $platform = $platform !== '' ? $platform : fs_oi_guess_platform($row['name']);
        $lang = '';
        $sha = fs_oi_hash($row);
    } else {
        $lang = '';
        $platform = '';
        $version = '';
        $build = '';
    }
    $ts = now();
    db_run(
        fs_db($row['scope'], (int) $row['owner_id']),
        'UPDATE files SET oi_kind = ?, oi_lang = ?, oi_platform = ?, oi_version = ?, oi_build = ?, oi_sha256 = ?, updated_at = ? WHERE id = ?',
        array($kind, $lang, $platform, $version, $build, $sha, $ts, (int) $id)
    );
    db_run(
        db('config'),
        'UPDATE filemap SET oi_kind = ?, oi_lang = ?, oi_platform = ?, oi_version = ?, oi_build = ?, oi_sha256 = ?, updated_at = ? WHERE id = ?',
        array($kind, $lang, $platform, $version, $build, $sha, $ts, (int) $id)
    );
    nd_index_file((int) $id);
    return true;
}

function fs_set_pw($id, $pw)
{
    $row = fs_row($id);
    if (!$row || (int) $row['is_dir'] === 1) {
        return false;
    }
    $pw = trim((string) $pw);
    if ($pw !== '' && (strlen($pw) < 3 || strlen($pw) > 32)) {
        return false;
    }
    $stored = $pw === '' ? '' : pw_hash($pw);
    $ts = now();
    db_run(fs_db($row['scope'], $row['owner_id']), 'UPDATE files SET pw = ?, updated_at = ? WHERE id = ?', array($stored, $ts, (int) $id));
    db_run(db('config'), 'UPDATE filemap SET has_pw = ?, updated_at = ? WHERE id = ?', array($stored === '' ? 0 : 1, $ts, (int) $id));
    return true;
}

function fs_set_perms($id, $rename, $delete, $upload, $guest = true)
{
    $row = fs_row($id);
    if (!$row) {
        return false;
    }
    $ts = now();
    db_run(
        fs_db($row['scope'], $row['owner_id']),
        'UPDATE files SET allow_rename = ?, allow_delete = ?, allow_upload = ?, allow_guest = ?, updated_at = ? WHERE id = ?',
        array($rename ? 1 : 0, $delete ? 1 : 0, $upload ? 1 : 0, $guest ? 1 : 0, $ts, (int) $id)
    );
    db_run(db('config'), 'UPDATE filemap SET updated_at = ? WHERE id = ?', array($ts, (int) $id));
    return true;
}

function fs_tree_ids($scope, $owner, $id)
{
    $db = fs_db($scope, $owner);
    $out = array();
    $stack = array((int) $id);
    $guard = 0;
    while ($stack && $guard < 100000) {
        $cur = (int) array_pop($stack);
        $out[] = $cur;
        foreach (db_all($db, 'SELECT id FROM files WHERE parent = ?', array($cur)) as $r) {
            $stack[] = (int) $r['id'];
        }
        $guard++;
    }
    return $out;
}

function fs_soft_delete($id)
{
    $row = fs_row($id);
    if (!$row) {
        return false;
    }
    $ids = fs_tree_ids($row['scope'], (int) $row['owner_id'], (int) $id);
    $ts = now();
    $fdb = fs_db($row['scope'], $row['owner_id']);
    $map = db('config');
    foreach ($ids as $fid) {
        db_run($fdb, 'UPDATE files SET deleted = 1, deleted_at = ? WHERE id = ? AND deleted = 0', array($ts, $fid));
        db_run($map, 'UPDATE filemap SET deleted = 1, updated_at = ? WHERE id = ?', array($ts, $fid));
    }
    return true;
}

function fs_restore($id)
{
    $row = fs_row($id, true);
    if (!$row) {
        return false;
    }
    if ((int) $row['parent'] > 0) {
        $p = fs_row((int) $row['parent']);
        if (!$p || (int) $p['is_dir'] !== 1) {
            return false;
        }
    }
    $ids = fs_tree_ids($row['scope'], (int) $row['owner_id'], (int) $id);
    $ts = now();
    $fdb = fs_db($row['scope'], $row['owner_id']);
    $map = db('config');
    foreach ($ids as $fid) {
        db_run($fdb, 'UPDATE files SET deleted = 0, deleted_at = NULL WHERE id = ?', array($fid));
        db_run($map, 'UPDATE filemap SET deleted = 0, updated_at = ? WHERE id = ?', array($ts, $fid));
    }
    return true;
}

function fs_purge($id)
{
    $row = fs_row($id, true);
    if (!$row) {
        return false;
    }
    $ids = fs_tree_ids($row['scope'], (int) $row['owner_id'], (int) $id);
    $fdb = fs_db($row['scope'], $row['owner_id']);
    $map = db('config');
    foreach ($ids as $fid) {
        $r = db_one($fdb, 'SELECT is_dir, owner FROM files WHERE id = ?', array($fid));
        if ($r && (int) $r['is_dir'] === 0) {
            $path = fs_blob_dir($row['scope'], (int) $row['owner_id']) . '/' . $fid;
            if (is_file($path)) {
                @unlink($path);
            }
        }
        nd_purge_versions($fid);
        nd_index_remove($fid);
        db_run($fdb, 'DELETE FROM files WHERE id = ?', array($fid));
        db_run($map, 'DELETE FROM filemap WHERE id = ?', array($fid));
    }
    return true;
}

function fs_purge_owner($owner)
{
    $owner = (int) $owner;
    if ($owner <= 0) {
        return;
    }
    $ids = db_all(db('config'), "SELECT id FROM filemap WHERE owner = ? AND scope IN ('user', 'public')", array($owner));
    foreach ($ids as $r) {
        fs_purge((int) $r['id']);
    }
    $dir = ND_UPLOADS . '/u' . $owner;
    if (is_dir($dir)) {
        foreach (glob($dir . '/*') as $f) {
            if (is_file($f)) {
                @unlink($f);
            }
        }
        @rmdir($dir);
    }
}

function fs_trash($scope, $owner)
{
    $rows = db_all(fs_db($scope, $owner), 'SELECT * FROM files WHERE deleted = 1 ORDER BY deleted_at DESC, id DESC');
    $byId = array();
    foreach ($rows as $r) {
        $byId[(int) $r['id']] = $r;
    }
    $out = array();
    foreach ($rows as $r) {
        $p = (int) $r['parent'];
        if ($p === 0 || !isset($byId[$p])) {
            $r['scope'] = $scope;
            $r['owner_id'] = (int) $r['owner'];
            $r['is_public'] = $scope === 'public' ? 1 : 0;
            $r['has_pw'] = $r['pw'] !== '' ? 1 : 0;
            $out[] = $r;
        }
    }
    return $out;
}

function fs_used_bytes($owner)
{
    return (int) db_val(
        db('config'),
        "SELECT COALESCE(SUM(size), 0) FROM filemap WHERE scope = 'user' AND owner = ? AND deleted = 0 AND is_dir = 0",
        array((int) $owner),
        0
    );
}

function fs_quota_bytes($owner)
{
    $mb = (int) db_val(db('users'), 'SELECT quota_mb FROM users WHERE id = ?', array((int) $owner), 0);
    return $mb > 0 ? $mb * 1024 * 1024 : 0;
}

function fs_quota_ok($owner, $add)
{
    $quota = fs_quota_bytes($owner);
    if ($quota <= 0) {
        return true;
    }
    return fs_used_bytes($owner) + (int) $add <= $quota;
}

function fs_public_search($q, $limit = 200)
{
    $like = '%' . str_replace(array('\\', '%', '_'), array('\\\\', '\\%', '\\_'), (string) $q) . '%';
    return db_all(
        db('public'),
        "SELECT * FROM files WHERE deleted = 0 AND (name LIKE ? ESCAPE '\\' OR title LIKE ? ESCAPE '\\' OR description LIKE ? ESCAPE '\\' OR tags LIKE ? ESCAPE '\\') ORDER BY is_dir DESC, name COLLATE NOCASE ASC LIMIT " . (int) $limit,
        array($like, $like, $like, $like)
    );
}

function fs_owner_visible($ownerId, $deletedIds)
{
    return !in_array((int) $ownerId, $deletedIds, true);
}

function fs_guest_visible($row)
{
    if (!$row || $row['scope'] !== 'public') {
        return false;
    }
    $guard = 0;
    $cur = $row;
    while ($cur && $guard < ND_MAX_DEPTH) {
        if ((int) $cur['allow_guest'] !== 1) {
            return false;
        }
        if ((int) $cur['parent'] === 0) {
            return true;
        }
        $cur = fs_row((int) $cur['parent'], true);
        $guard++;
    }
    return false;
}

function fs_can_view($row, $user = null)
{
    if (!$row) {
        return false;
    }
    if ($row['scope'] === 'group') {
        return nd_acl_can($row, 'view', $user);
    }
    if ($row['scope'] === 'public' || (int) $row['is_public'] === 1) {
        return true;
    }
    if (!$user) {
        return false;
    }
    if ((int) $user['id'] === (int) $row['owner_id'] || (int) $user['id'] === 1) {
        return true;
    }
    return in_admin_mode();
}

function fs_is_owner($row, $user)
{
    return $user && (int) $user['id'] === (int) $row['owner_id'];
}

function fs_can_rename($row, $user = null)
{
    if (!$row || !$user) {
        return false;
    }
    if ($row['scope'] === 'group') {
        return nd_acl_can($row, 'rename', $user);
    }
    if (fs_is_owner($row, $user) || (int) $user['id'] === 1) {
        return true;
    }
    if (in_admin_mode() && (int) $row['owner_id'] !== 1) {
        return true;
    }
    return $row['scope'] === 'public' && (int) $row['allow_rename'] === 1;
}

function fs_can_delete($row, $user = null)
{
    if (!$row || !$user) {
        return false;
    }
    if ($row['scope'] === 'group') {
        return nd_acl_can($row, 'delete', $user);
    }
    if (fs_is_owner($row, $user) || (int) $user['id'] === 1) {
        return true;
    }
    if (in_admin_mode() && (int) $row['owner_id'] !== 1) {
        return true;
    }
    return $row['scope'] === 'public' && (int) $row['allow_delete'] === 1;
}

function fs_can_upload_into($row, $user = null)
{
    if (!$row || (int) $row['is_dir'] !== 1) {
        return false;
    }
    if (!$user) {
        return false;
    }
    if ($row['scope'] === 'group') {
        return nd_acl_can($row, 'upload', $user);
    }
    if (fs_is_owner($row, $user) || (int) $user['id'] === 1) {
        return true;
    }
    if (in_admin_mode()) {
        return true;
    }
    return $row['scope'] === 'public' && (int) $row['allow_upload'] === 1;
}

function fs_can_download($row, $user = null)
{
    if (!$row) {
        return false;
    }
    if ($row['scope'] === 'group') {
        return nd_acl_can($row, 'download', $user);
    }
    return fs_can_view($row, $user);
}

function fs_can_share($row, $user = null)
{
    if (!$row || !$user || (int) $row['is_dir'] === 1) {
        return false;
    }
    if ($row['scope'] === 'group') {
        return nd_acl_can($row, 'share', $user);
    }
    return fs_is_owner($row, $user) || (int) $user['id'] === 1 || in_admin_mode();
}

function fs_can_purge($user = null)
{
    return $user && (int) $user['id'] === 1;
}

function fs_direct_url($row, $inline = false, $absolute = false)
{
    $rel = $inline
        ? url('file/preview', array('id' => (int) $row['id']))
        : url('file/download', array('id' => (int) $row['id']));
    if (!$absolute) {
        return $rel;
    }
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
    return ($https ? 'https://' : 'http://') . $host . $rel;
}

function fs_share_user_id($userId = 0)
{
    $userId = (int) $userId;
    if ($userId > 0) {
        return $userId;
    }
    $me = current_user();
    return $me ? (int) $me['id'] : 0;
}

function fs_share_current($fileId, $userId = 0)
{
    $fileId = (int) $fileId;
    $userId = fs_share_user_id($userId);
    $key = $fileId . ':' . $userId;
    if (isset($GLOBALS['__fs_share_cache']) && array_key_exists($key, $GLOBALS['__fs_share_cache'])) {
        return $GLOBALS['__fs_share_cache'][$key];
    }
    $row = social_share_current('file', $fileId, $userId);
    if (!isset($GLOBALS['__fs_share_cache'])) {
        $GLOBALS['__fs_share_cache'] = array();
    }
    $GLOBALS['__fs_share_cache'][$key] = $row;
    return $row;
}

function fs_share_token_for($row, $userId = 0)
{
    if (!$row) {
        return '';
    }
    $uid = fs_share_user_id($userId);
    $share = fs_share_current((int) $row['id'], $uid);
    if ($share && social_share_active($share)) {
        return (string) $share['token'];
    }
    // 旧版单文件 token 只回退给文件所有者，避免把别人的旧链接显示成当前用户的。
    if ($uid > 0 && (int) $row['owner_id'] === $uid && fs_share_active($row) && !empty($row['token'])) {
        return (string) $row['token'];
    }
    return '';
}

/**
 * 解析文件分享令牌：先查按用户隔离的新表，再兼容旧版 filemap.token。
 * 返回 row / share / active，找不到返回 null。
 */
function fs_share_token_lookup($token)
{
    $token = trim((string) $token);
    if ($token === '' || !preg_match('/^[a-f0-9]{16,64}$/', $token)) {
        return null;
    }
    $share = social_share_by_token($token);
    if ($share && (string) $share['kind'] === 'file') {
        $row = fs_row((int) $share['target_id']);
        if (!$row || (int) $row['is_dir'] === 1) {
            return null;
        }
        return array(
            'row' => $row,
            'share' => $share,
            'active' => social_share_active($share),
            'legacy' => false,
        );
    }
    $map = db_one(db('config'), 'SELECT id FROM filemap WHERE token = ? AND deleted = 0', array($token));
    if (!$map) {
        return null;
    }
    $row = fs_row((int) $map['id']);
    if (!$row || (int) $row['is_dir'] === 1) {
        return null;
    }
    return array(
        'row' => $row,
        'share' => null,
        'active' => fs_share_active($row),
        'legacy' => true,
    );
}

function fs_token_download_url($row, $inline = false, $absolute = false)
{
    $token = fs_share_token_for($row);
    if ($token === '') {
        return '';
    }
    $rel = $inline
        ? url('file/preview', array('id' => (int) $row['id'], 't' => $token))
        : url('file/download', array('t' => $token));
    if (!$absolute) {
        return $rel;
    }
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
    return ($https ? 'https://' : 'http://') . $host . $rel;
}

function fs_share_url($row, $absolute = true, $userId = 0)
{
    $token = fs_share_token_for($row, $userId);
    if ($token === '') {
        return '';
    }
    $rel = url('share', array('t' => $token));
    if (!$absolute) {
        return $rel;
    }
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
    return ($https ? 'https://' : 'http://') . $host . $rel;
}

/* 兼容旧调用：界面上的“下载”一律走不带分享令牌的直链 */
function fs_download_url($row, $inline = false, $absolute = false)
{
    return fs_direct_url($row, $inline, $absolute);
}

function fs_public_link($row)
{
    return fs_share_url($row, true);
}

function fs_folder_list($scope, $owner, $exclude = 0)
{
    $rows = db_all(fs_db($scope, $owner), 'SELECT id, parent, name FROM files WHERE is_dir = 1 AND deleted = 0');
    $byId = array();
    foreach ($rows as $r) {
        $byId[(int) $r['id']] = $r;
    }
    $skip = array();
    if ($exclude > 0) {
        foreach (fs_tree_ids($scope, $owner, (int) $exclude) as $sid) {
            $skip[(int) $sid] = true;
        }
    }
    $pathOf = null;
    $pathOf = function ($id) use (&$byId, &$pathOf) {
        $id = (int) $id;
        if ($id <= 0 || !isset($byId[$id])) {
            return '';
        }
        $name = (string) $byId[$id]['name'];
        $parent = (int) $byId[$id]['parent'];
        if ($parent <= 0) {
            return $name;
        }
        $prefix = $pathOf($parent);
        return $prefix === '' ? $name : $prefix . ' / ' . $name;
    };
    $out = array(array('id' => 0, 'path' => '根目录'));
    foreach ($byId as $id => $r) {
        if (isset($skip[$id])) {
            continue;
        }
        $out[] = array('id' => (int) $id, 'path' => $pathOf($id));
    }
    usort($out, function ($a, $b) {
        if ($a['id'] === 0) {
            return -1;
        }
        if ($b['id'] === 0) {
            return 1;
        }
        return strcasecmp($a['path'], $b['path']);
    });
    if (count($out) > 1500) {
        $out = array_slice($out, 0, 1500);
    }
    return $out;
}

function fs_move($id, $target)
{
    $row = fs_row((int) $id);
    $target = (int) $target;
    if (!$row || (int) $id === $target) {
        return false;
    }
    $owner = (int) $row['owner_id'];
    if ($target > 0) {
        $dst = fs_row($target);
        if (!$dst || (int) $dst['is_dir'] !== 1) {
            return false;
        }
        if ($dst['scope'] !== $row['scope']) {
            return false;
        }
        if ($row['scope'] !== 'public' && (int) $dst['owner_id'] !== $owner) {
            return false;
        }
        if (in_array($target, fs_tree_ids($row['scope'], $owner, (int) $id), true)) {
            return false;
        }
        if (!fs_depth_ok($row['scope'], $owner, $target)) {
            return false;
        }
    }
    $name = fs_unique_name($row['scope'], $owner, $target, (string) $row['name'], (int) $id);
    $ts = now();
    db_run(
        fs_db($row['scope'], $owner),
        'UPDATE files SET parent = ?, name = ?, updated_at = ? WHERE id = ?',
        array($target, $name, $ts, (int) $id)
    );
    db_run(db('config'), 'UPDATE filemap SET parent = ?, name = ?, updated_at = ? WHERE id = ?', array($target, $name, $ts, (int) $id));
    nd_index_file((int) $id);
    return true;
}

function fs_copy($id, $target)
{
    $row = fs_row((int) $id);
    if (!$row) {
        return 0;
    }
    $target = (int) $target;
    $owner = (int) $row['owner_id'];
    $isDir = (int) $row['is_dir'] === 1;
    $name = fs_unique_name($row['scope'], $owner, $target, (string) $row['name']);
    $newId = fs_create($row['scope'], $owner, $target, $name, $isDir, (int) $row['size'], (string) $row['mime']);
    if ($newId <= 0) {
        return 0;
    }
    db_run(
        fs_db($row['scope'], $owner),
        'UPDATE files SET pw = ?, allow_rename = ?, allow_delete = ?, allow_upload = ?, allow_guest = ?, title = ?, description = ?, tags = ?, visibility = ?, perm_view = ?, perm_download = ?, perm_upload = ?, perm_share = ?, perm_rename = ?, perm_delete = ? WHERE id = ?',
        array(
            (string) $row['pw'], (int) $row['allow_rename'], (int) $row['allow_delete'],
            (int) $row['allow_upload'], (int) $row['allow_guest'],
            isset($row['title']) ? (string) $row['title'] : '',
            isset($row['description']) ? (string) $row['description'] : '',
            isset($row['tags']) ? (string) $row['tags'] : '',
            isset($row['visibility']) ? (string) $row['visibility'] : 'inherit',
            isset($row['perm_view']) ? (int) $row['perm_view'] : -1,
            isset($row['perm_download']) ? (int) $row['perm_download'] : -1,
            isset($row['perm_upload']) ? (int) $row['perm_upload'] : -1,
            isset($row['perm_share']) ? (int) $row['perm_share'] : -1,
            isset($row['perm_rename']) ? (int) $row['perm_rename'] : -1,
            isset($row['perm_delete']) ? (int) $row['perm_delete'] : -1,
            (int) $newId,
        )
    );
    db_run(db('config'), 'UPDATE filemap SET title = ?, description = ?, tags = ? WHERE id = ?', array(
        isset($row['title']) ? (string) $row['title'] : '',
        isset($row['description']) ? (string) $row['description'] : '',
        isset($row['tags']) ? (string) $row['tags'] : '',
        (int) $newId,
    ));
    db_run(db('config'), 'UPDATE filemap SET has_pw = ? WHERE id = ?', array($row['pw'] !== '' ? 1 : 0, (int) $newId));

    if (!$isDir) {
        $src = fs_blob_dir($row['scope'], $owner) . '/' . (int) $id;
        $dstDir = fs_blob_dir($row['scope'], $owner);
        if (!is_dir($dstDir)) {
            @mkdir($dstDir, 0775, true);
        }
        $dst = $dstDir . '/' . (int) $newId;
        $ok = false;
        if (is_file($src)) {
            $fin = @fopen($src, 'rb');
            $fout = @fopen($dst, 'wb');
            if ($fin && $fout) {
                $ok = stream_copy_to_stream($fin, $fout) !== false;
            }
            if ($fin) {
                fclose($fin);
            }
            if ($fout) {
                fclose($fout);
            }
            if (!$ok) {
                @unlink($dst);
            }
        }
        if (!$ok) {
            fs_purge((int) $newId);
            return 0;
        }
        @chmod($dst, 0644);
        return (int) $newId;
    }

    foreach (fs_children($row['scope'], $owner, (int) $id) as $child) {
        fs_copy((int) $child['id'], (int) $newId);
    }
    return (int) $newId;
}

function fs_download_count($id)
{
    return (int) db_val(db('logs'), 'SELECT COUNT(*) FROM downloads WHERE file_id = ?', array((int) $id), 0);
}

function fs_recent_downloads($id, $limit = 12)
{
    $limit = max(1, min(50, (int) $limit));
    return db_all(
        db('logs'),
        'SELECT username, ip, kind, user_id, created_at FROM downloads WHERE file_id = ? ORDER BY id DESC LIMIT ' . $limit,
        array((int) $id)
    );
}

function fs_upload_log($id)
{
    return db_one(
        db('logs'),
        'SELECT username, ip, created_at FROM uploads WHERE file_id = ? ORDER BY id ASC LIMIT 1',
        array((int) $id)
    );
}

function fs_share_active($row)
{
    return $row && (int) $row['shared'] === 1 && !fs_share_expired($row);
}

function fs_share_expired($row)
{
    if (!$row || empty($row['expire_at'])) {
        return false;
    }
    $ts = strtotime((string) $row['expire_at']);
    return $ts !== false && $ts < time();
}

function fs_share_off($id, $userId = 0)
{
    $row = fs_row((int) $id);
    if (!$row) {
        return false;
    }
    $uid = fs_share_user_id($userId);
    if ($uid <= 0) {
        return false;
    }
    unset($GLOBALS['__fs_share_cache']);
    $ok = social_share_revoke('file', (int) $id, $uid);
    // 旧版文件 token 只有文件所有者可以关闭。
    if ((int) $row['owner_id'] === $uid || $uid === 1) {
        db_run(fs_db($row['scope'], (int) $row['owner_id']), 'UPDATE files SET expire_at = ?, shared = 0 WHERE id = ?', array('2000-01-01 00:00:00', (int) $id));
        db_run(db('config'), 'UPDATE filemap SET shared = 0 WHERE id = ?', array((int) $id));
        $ok = true;
    }
    return $ok;
}

function fs_share_set($id, $days, $regen = false, $userId = 0)
{
    $row = fs_row((int) $id);
    if (!$row) {
        return false;
    }
    $uid = fs_share_user_id($userId);
    if ($uid <= 0) {
        return false;
    }
    $days = (int) $days;
    if (!in_array($days, array(0, 1, 7, 30), true)) {
        $days = 0;
    }
    unset($GLOBALS['__fs_share_cache']);
    $current = fs_share_current((int) $id, $uid);
    if (!$regen && $current && social_share_active($current)) {
        $expire = $days > 0 ? date('Y-m-d H:i:s', time() + $days * 86400) : '';
        db_run(
            social_db(),
            'UPDATE social_shares SET expires_at = ? WHERE id = ? AND created_by = ?',
            array($expire, (int) $current['id'], $uid)
        );
        unset($GLOBALS['__fs_share_cache']);
        return true;
    }
    $created = social_share_create('file', (int) $id, $days, $uid);
    unset($GLOBALS['__fs_share_cache']);
    return (bool) $created;
}

function fs_shared_social($uid)
{
    $uid = (int) $uid;
    if ($uid <= 0) {
        return array();
    }
    $rows = db_all(
        social_db(),
        'SELECT * FROM social_shares WHERE kind = ? AND created_by = ? AND revoked = 0 ORDER BY id DESC LIMIT 300',
        array('file', $uid)
    );
    $out = array();
    foreach ($rows as $share) {
        $file = fs_row((int) $share['target_id']);
        if (!$file || (int) $file['is_dir'] === 1) {
            continue;
        }
        $file['owner_id'] = (int) $file['owner_id'];
        $file['is_public'] = (int) $file['scope'] === 'public' ? 1 : 0;
        $file['has_pw'] = $file['pw'] !== '' ? 1 : 0;
        $file['expire_at'] = (string) $share['expires_at'];
        $file['share_url'] = social_share_active($share) ? abs_url('share', array('t' => (string) $share['token'])) : '';
        $file['expired'] = !social_share_active($share);
        $file['share_row'] = $share;
        $out[] = $file;
    }
    return $out;
}
