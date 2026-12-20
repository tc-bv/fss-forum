<?php
/**
 * 文件名 / 目录名 / 标题 / 描述 / 标签 / 文件正文的站内搜索。
 * 正文索引写入 config.db 的 search_docs，不把大文件整体读进内存。
 */

function nd_search_extract_plain($path, $limit)
{
    $fh = @fopen($path, 'rb');
    if (!$fh) {
        return '';
    }
    $raw = '';
    $left = $limit;
    while ($left > 0 && !feof($fh)) {
        $chunk = fread($fh, min(65536, $left));
        if ($chunk === false || $chunk === '') {
            break;
        }
        $raw .= $chunk;
        $left -= strlen($chunk);
    }
    fclose($fh);
    return $raw;
}

function nd_search_extract_docx($path, $limit)
{
    if (!class_exists('ZipArchive')) {
        return '';
    }
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) {
        return '';
    }
    $out = '';
    $names = array('word/document.xml');
    foreach ($names as $name) {
        $idx = $zip->locateName($name);
        if ($idx === false) {
            continue;
        }
        $stat = $zip->statIndex($idx);
        if ($stat && (int) $stat['size'] > $limit * 8) {
            continue;
        }
        $xml = $zip->getFromIndex($idx);
        if ($xml !== false) {
            $out .= ' ' . strip_tags(str_replace(array('</w:p>', '<w:br/>'), "\n", $xml));
        }
    }
    $zip->close();
    return $out;
}

function nd_search_extract_ooxml($path, $limit)
{
    if (!class_exists('ZipArchive')) {
        return '';
    }
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) {
        return '';
    }
    $out = '';
    $total = 0;
    for ($i = 0; $i < $zip->numFiles && $total < $limit * 2; $i++) {
        $name = (string) $zip->getNameIndex($i);
        if (!preg_match('#^(xl/sharedStrings\.xml|xl/worksheets/[^/]+\.xml|ppt/slides/[^/]+\.xml)$#', $name)) {
            continue;
        }
        $stat = $zip->statIndex($i);
        if ($stat && (int) $stat['size'] > $limit * 4) {
            continue;
        }
        $xml = $zip->getFromIndex($i);
        if ($xml === false) {
            continue;
        }
        $text = html_entity_decode(strip_tags(str_replace('><', '> <', $xml)), ENT_QUOTES, 'UTF-8');
        $out .= ' ' . $text;
        $total += strlen($text);
    }
    $zip->close();
    return $out;
}

function nd_search_extract_pdf($path, $limit)
{
    if (!function_exists('exec')) {
        return '';
    }
    $bin = '';
    foreach (array('/usr/bin/pdftotext', '/usr/local/bin/pdftotext') as $candidate) {
        if (is_executable($candidate)) {
            $bin = $candidate;
            break;
        }
    }
    if ($bin === '') {
        return '';
    }
    $tmp = tempnam(ND_TMP, 'pdf');
    if ($tmp === false) {
        return '';
    }
    $cmd = escapeshellarg($bin) . ' -l 40 -q ' . escapeshellarg($path) . ' ' . escapeshellarg($tmp) . ' 2>/dev/null';
    @exec($cmd);
    $text = is_file($tmp) ? nd_search_extract_plain($tmp, $limit) : '';
    @unlink($tmp);
    return $text;
}

function nd_search_extract($row)
{
    if (!$row || (int) $row['is_dir'] === 1) {
        return '';
    }
    $path = fs_blob_path((int) $row['id']);
    if ($path === '' || !is_file($path)) {
        return '';
    }
    $kb = cfg_int('search_content_kb', 512, 0, 8192);
    if ($kb <= 0) {
        return '';
    }
    $limit = $kb * 1024;
    $name = strtolower((string) $row['name']);
    $ext = pathinfo($name, PATHINFO_EXTENSION);
    $text = '';
    if ($ext === 'docx') {
        $text = nd_search_extract_docx($path, $limit);
    } elseif (in_array($ext, array('xlsx', 'pptx'), true)) {
        $text = nd_search_extract_ooxml($path, $limit);
    } elseif ($ext === 'pdf') {
        $text = nd_search_extract_pdf($path, $limit);
    } elseif (in_array($ext, array('txt', 'md', 'markdown', 'csv', 'json', 'xml', 'html', 'htm', 'css', 'js', 'php', 'py', 'sql', 'log', 'ini', 'yaml', 'yml', 'tex', 'srt', 'ass', 'vtt', 'rtf'), true)) {
        $text = nd_search_extract_plain($path, $limit);
        if (in_array($ext, array('html', 'htm', 'xml', 'rtf'), true)) {
            $text = strip_tags($text);
        }
    }
    $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]+/u', ' ', (string) $text);
    $text = preg_replace('/\s+/u', ' ', (string) $text);
    if (mb_strlen($text, 'UTF-8') > $limit) {
        $text = mb_substr($text, 0, $limit, 'UTF-8');
    }
    return trim($text);
}

function nd_index_file($id)
{
    $id = (int) $id;
    if ($id <= 0) {
        return false;
    }
    $row = fs_row($id, true);
    if (!$row) {
        return false;
    }
    $content = nd_search_extract($row);
    db_run(
        db('config'),
        'INSERT OR REPLACE INTO search_docs(file_id, scope, owner, name, title, description, tags, content, updated_at)
         VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?)',
        array(
            $id,
            (string) $row['scope'],
            (int) $row['owner_id'],
            (string) $row['name'],
            isset($row['title']) ? (string) $row['title'] : '',
            isset($row['description']) ? (string) $row['description'] : '',
            isset($row['tags']) ? (string) $row['tags'] : '',
            $content,
            now(),
        )
    );
    return true;
}

function nd_index_remove($id)
{
    db_run(db('config'), 'DELETE FROM search_docs WHERE file_id = ?', array((int) $id));
}

function nd_purge_versions($id)
{
    $id = (int) $id;
    db_run(db('config'), 'DELETE FROM file_versions WHERE file_id = ?', array($id));
    $dir = ND_VERSIONS . '/' . $id;
    if (is_dir($dir)) {
        foreach (glob($dir . '/*') as $f) {
            if (is_file($f)) {
                @unlink($f);
            }
        }
        @rmdir($dir);
    }
}

function nd_file_versions($id)
{
    return db_all(db('config'), 'SELECT * FROM file_versions WHERE file_id = ? ORDER BY version DESC', array((int) $id));
}

function nd_search_rebuild($limit = 10000)
{
    $limit = max(1, min(100000, (int) $limit));
    $rows = db_all(db('config'), 'SELECT id FROM filemap WHERE deleted = 0 ORDER BY id ASC LIMIT ' . $limit);
    $n = 0;
    foreach ($rows as $r) {
        if (nd_index_file((int) $r['id'])) {
            $n++;
        }
    }
    return $n;
}

function nd_search_tokens($q)
{
    $q = trim((string) $q);
    if ($q === '') {
        return array();
    }
    $parts = preg_split('/\s+/u', $q);
    $out = array();
    foreach ($parts as $p) {
        $p = trim($p);
        if ($p !== '' && mb_strlen($p, 'UTF-8') <= 60 && !in_array($p, $out, true)) {
            $out[] = $p;
        }
        if (count($out) >= 8) {
            break;
        }
    }
    return $out;
}

function nd_like($q)
{
    return '%' . str_replace(array('\\', '%', '_'), array('\\\\', '\\%', '\\_'), (string) $q) . '%';
}

function nd_search_scope_where($uid, $alias = '')
{
    $p = $alias === '' ? '' : $alias . '.';
    $uid = (int) $uid;
    $groups = array();
    $gids = array();
    if ($uid === 1 || is_admin(user_by_id($uid))) {
        foreach (db_all(db('users'), 'SELECT id FROM groups WHERE status = 1') as $g) {
            $gids[] = (int) $g['id'];
        }
    } else {
        foreach (nd_group_list_for_user($uid) as $g) {
            $gids[] = (int) $g['id'];
        }
        foreach (db_all(db('users'), "SELECT id FROM groups WHERE status = 1 AND default_visibility = 'site'") as $g) {
            $gids[] = (int) $g['id'];
        }
    }
    $groups = array_values(array_unique(array_filter($gids)));
    $sql = '(' . $p . "scope = 'public' OR (" . $p . "scope = 'user' AND " . $p . 'owner = ?)';
    $params = array($uid);
    if ($groups) {
        $sql .= ' OR (' . $p . "scope = 'group' AND " . $p . 'owner IN (' . implode(',', array_fill(0, count($groups), '?')) . '))';
        foreach ($groups as $gid) {
            $params[] = $gid;
        }
    }
    return array($sql . ')', $params);
}

function nd_search_snippet($text, $tokens, $len = 160)
{
    $text = trim((string) $text);
    if ($text === '') {
        return '';
    }
    $pos = false;
    foreach ($tokens as $t) {
        $pos = mb_stripos($text, $t, 0, 'UTF-8');
        if ($pos !== false) {
            break;
        }
    }
    if ($pos === false) {
        return mb_substr($text, 0, $len, 'UTF-8') . (mb_strlen($text, 'UTF-8') > $len ? '…' : '');
    }
    $start = max(0, $pos - (int) ($len / 3));
    $s = mb_substr($text, $start, $len, 'UTF-8');
    return ($start > 0 ? '…' : '') . $s . (mb_strlen($text, 'UTF-8') > $start + $len ? '…' : '');
}

function nd_search_files($q, $user, $limit = 120)
{
    $tokens = nd_search_tokens($q);
    if (!$tokens || !$user) {
        return array();
    }
    $uid = (int) $user['id'];
    $limit = max(1, min(300, (int) $limit));
    $scope = nd_search_scope_where($uid, 'd');
    $where = array();
    $params = $scope[1];
    foreach ($tokens as $t) {
        $where[] = '(d.name LIKE ? ESCAPE \'\\\' OR d.title LIKE ? ESCAPE \'\\\' OR d.description LIKE ? ESCAPE \'\\\' OR d.tags LIKE ? ESCAPE \'\\\' OR d.content LIKE ? ESCAPE \'\\\')';
        $like = nd_like($t);
        for ($i = 0; $i < 5; $i++) {
            $params[] = $like;
        }
    }
    $sql = 'SELECT d.* FROM search_docs d WHERE ' . $scope[0] . ' AND ' . implode(' AND ', $where) . ' ORDER BY d.updated_at DESC LIMIT ' . ($limit * 3);
    $rows = db_all(db('config'), $sql, $params);

    // 旧数据可能还没建正文索引，用 filemap 补一次名称/标题/描述/标签搜索。
    $mapScope = nd_search_scope_where($uid, 'm');
    $mapWhere = array();
    $mapParams = $mapScope[1];
    foreach ($tokens as $t) {
        $mapWhere[] = '(m.name LIKE ? ESCAPE \'\\\' OR m.title LIKE ? ESCAPE \'\\\' OR m.description LIKE ? ESCAPE \'\\\' OR m.tags LIKE ? ESCAPE \'\\\')';
        $like = nd_like($t);
        for ($i = 0; $i < 4; $i++) {
            $mapParams[] = $like;
        }
    }
    $maps = db_all(
        db('config'),
        'SELECT m.* FROM filemap m WHERE m.deleted = 0 AND ' . $mapScope[0] . ' AND ' . implode(' AND ', $mapWhere) . ' ORDER BY m.updated_at DESC LIMIT ' . ($limit * 2),
        $mapParams
    );
    $byId = array();
    foreach ($maps as $m) {
        $byId[(int) $m['id']] = array('id' => (int) $m['id'], 'name' => $m['name'], 'title' => $m['title'], 'description' => $m['description'], 'tags' => $m['tags'], 'content' => '', 'scope' => $m['scope'], 'owner' => (int) $m['owner']);
    }
    foreach ($rows as $r) {
        $byId[(int) $r['file_id']] = $r;
    }
    $out = array();
    foreach ($byId as $id => $doc) {
        $row = fs_row((int) $id);
        if (!$row || !fs_can_view($row, $user)) {
            continue;
        }
        $row['search_snippet'] = nd_search_snippet($doc['content'] !== '' ? $doc['content'] : ($doc['description'] !== '' ? $doc['description'] : $doc['title']), $tokens);
        $row['group'] = null;
        if ($row['scope'] === 'group') {
            $row['group'] = nd_group_row((int) $row['owner_id']);
        }
        if ($row['scope'] === 'public') {
            $row['scope_label'] = '公共空间';
        } elseif ($row['scope'] === 'group') {
            $row['scope_label'] = $row['group'] ? $row['group']['name'] : '团队空间';
        } else {
            $row['scope_label'] = '我的文件';
        }
        $out[] = $row;
        if (count($out) >= $limit) {
            break;
        }
    }
    return $out;
}

function nd_search_social($q, $user, $limit = 40)
{
    $tokens = nd_search_tokens($q);
    if (!$tokens || !$user) {
        return array('articles' => array(), 'threads' => array());
    }
    $uid = (int) $user['id'];
    $limit = max(1, min(100, (int) $limit));
    $outA = array();
    $params = array();
    $where = array();
    foreach ($tokens as $t) {
        $where[] = '(title LIKE ? ESCAPE \'\\\' OR content LIKE ? ESCAPE \'\\\' OR tags LIKE ? ESCAPE \'\\\')';
        $like = nd_like($t);
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }
    if ($user) {
        $params[] = 'private';
        $params[] = $uid;
        $vis = "(visibility IN ('public', 'login') OR author_id = ?)";
        $params2 = array_slice($params, 0, -2);
        $params2[] = $uid;
        $sql = 'SELECT * FROM articles WHERE deleted = 0 AND ' . implode(' AND ', $where) . ' AND (visibility IN (\'public\', \'login\') OR author_id = ?) ORDER BY updated_at DESC LIMIT ' . $limit;
        $outA = db_all(social_db(), $sql, $params2);
    }
    $whereT = array();
    $paramsT = array();
    foreach ($tokens as $t) {
        $whereT[] = '(title LIKE ? ESCAPE \'\\\' OR content LIKE ? ESCAPE \'\\\')';
        $like = nd_like($t);
        $paramsT[] = $like;
        $paramsT[] = $like;
    }
    $paramsT[] = $uid;
    $outT = db_all(
        social_db(),
        'SELECT * FROM forum_threads WHERE deleted = 0 AND ' . implode(' AND ', $whereT) . " AND (COALESCE(visibility, 'read') <> 'private' OR author_id = ?) ORDER BY updated_at DESC LIMIT " . $limit,
        $paramsT
    );
    return array('articles' => $outA, 'threads' => $outT);
}
