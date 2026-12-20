<?php

/**
 * 私信：数据访问、短期 WebSocket 令牌与联系人/会话查询。
 * 只使用 SQLite 与 PHP 内置函数，不依赖额外扩展。
 */

function im_secret()
{
    $secret = (string) cfg('im_secret', '');
    if (strlen($secret) < 32) {
        $secret = bin2hex(random_bytes(32));
        cfg_set('im_secret', $secret);
    }
    return $secret;
}

function im_token($uid)
{
    $uid = (int) $uid;
    $exp = time() + 300;
    $sig = hash_hmac('sha256', $uid . '.' . $exp, im_secret());
    return $uid . '.' . $exp . '.' . $sig;
}

function im_token_verify($token)
{
    $parts = explode('.', (string) $token);
    if (count($parts) !== 3 || !ctype_digit($parts[0]) || !ctype_digit($parts[1])) {
        return 0;
    }
    $uid = (int) $parts[0];
    $exp = (int) $parts[1];
    if ($uid <= 0 || $exp < time() || $exp > time() + 3600) {
        return 0;
    }
    $expect = hash_hmac('sha256', $uid . '.' . $exp, im_secret());
    return hash_equals($expect, (string) $parts[2]) ? $uid : 0;
}

/**
 * WebSocket 端口：优先读 WORKERMAN_MESSAGES.PORT（环境变量或项目根目录同名文本文件）。
 * 这样部署平台可以直接注入端口，不必改站点设置。
 */
function im_ws_port()
{
    $keys = array('WORKERMAN_MESSAGES.PORT', 'WORKERMAN_MESSAGES_PORT');
    foreach ($keys as $key) {
        $value = getenv($key);
        if ($value === false && isset($_SERVER[$key])) {
            $value = $_SERVER[$key];
        }
        if ($value === false && isset($_ENV[$key])) {
            $value = $_ENV[$key];
        }
        $value = trim((string) $value);
        if ($value !== '' && ctype_digit($value)) {
            $port = (int) $value;
            if ($port > 0 && $port <= 65535) {
                return $port;
            }
        }
    }
    $files = array(ND_ROOT . '/WORKERMAN_MESSAGES.PORT', ND_ROOT . '/.WORKERMAN_MESSAGES.PORT');
    foreach ($files as $file) {
        if (is_file($file)) {
            $value = trim((string) @file_get_contents($file));
            if ($value !== '' && ctype_digit($value)) {
                $port = (int) $value;
                if ($port > 0 && $port <= 65535) {
                    return $port;
                }
            }
        }
    }
    $port = (int) cfg('im_ws_port', 8282);
    return ($port > 0 && $port <= 65535) ? $port : 8282;
}

function im_ws_url()
{
    $custom = trim((string) cfg('im_ws_url', ''));
    if ($custom !== '') {
        return $custom;
    }
    $host = isset($_SERVER['HTTP_HOST']) ? (string) $_SERVER['HTTP_HOST'] : '127.0.0.1';
    $host = preg_replace('/:\d+$/', '', $host);
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'wss' : 'ws';
    return $scheme . '://' . $host . ':' . im_ws_port();
}

function im_user($id)
{
    $id = (int) $id;
    if ($id <= 0) {
        return null;
    }
    $u = db_one(db('users'), 'SELECT id, username, display_name, is_admin, status, deleted_at, last_login_at FROM users WHERE id = ?', array($id));
    if (!$u || (int) $u['status'] !== 1 || $u['deleted_at'] !== null) {
        return null;
    }
    return $u;
}

function im_display($u)
{
    if (!$u) {
        return '已注销用户';
    }
    $name = trim((string) (isset($u['display_name']) ? $u['display_name'] : ''));
    return $name !== '' ? $name : (string) $u['username'];
}

function im_initial($u)
{
    $name = im_display($u);
    return mb_strtoupper(mb_substr($name, 0, 1, 'UTF-8'), 'UTF-8');
}

function im_hue($u)
{
    $id = is_array($u) && isset($u['id']) ? (int) $u['id'] : (int) $u;
    return (int) (crc32('im-user-' . $id) % 360);
}

function im_pair_sql()
{
    return '((from_id = ? AND to_id = ?) OR (from_id = ? AND to_id = ?))';
}

function im_message_row($id)
{
    return db_one(db('social'), 'SELECT * FROM im_messages WHERE id = ?', array((int) $id));
}

function im_message_public($row, $meId = 0)
{
    if (!$row) {
        return null;
    }
    $meId = (int) $meId;
    $from = (int) $row['from_id'];
    $att = (isset($row['_attachment']) && $row['_attachment']) ? im_attachment_public($row['_attachment']) : null;
    if ($att) {
        $att['note'] = (string) $row['body'];
    }
    return array(
        'id' => (int) $row['id'],
        'from' => $from,
        'to' => (int) $row['to_id'],
        'body' => (string) $row['body'],
        'created_at' => (string) $row['created_at'],
        'read_at' => (string) (isset($row['read_at']) ? $row['read_at'] : ''),
        'read' => (string) (isset($row['read_at']) ? $row['read_at'] : '') !== '',
        'mine' => $meId > 0 ? ($from === $meId) : false,
        'attachment' => $att,
    );
}

function im_messages($uid, $peer, $limit = 80, $after = 0)
{
    $uid = (int) $uid;
    $peer = (int) $peer;
    $limit = max(1, min(200, (int) $limit));
    if ($uid <= 0 || $peer <= 0 || $uid === $peer || !im_user($peer)) {
        return array();
    }
    $sql = 'SELECT * FROM im_messages WHERE ' . im_pair_sql();
    $params = array($uid, $peer, $peer, $uid);
    if ((int) $after > 0) {
        $sql .= ' AND id > ?';
        $params[] = (int) $after;
        $sql .= ' ORDER BY id ASC LIMIT ' . $limit;
        return im_attach_rows(db_all(db('social'), $sql, $params));
    }
    $sql .= ' ORDER BY id DESC LIMIT ' . $limit;
    $rows = db_all(db('social'), $sql, $params);
    return im_attach_rows(array_reverse($rows));
}

function im_mark_read($uid, $peer)
{
    $uid = (int) $uid;
    $peer = (int) $peer;
    if ($uid <= 0 || $peer <= 0) {
        return 0;
    }
    $db = db('social');
    db_run($db, 'UPDATE im_messages SET read_at = ? WHERE to_id = ? AND from_id = ? AND read_at = ?', array(now(), $uid, $peer, ''));
    return (int) db_val($db, 'SELECT MAX(id) FROM im_messages WHERE to_id = ? AND from_id = ? AND read_at <> ?', array($uid, $peer, ''), 0);
}

function im_read_last($reader, $author)
{
    $reader = (int) $reader;
    $author = (int) $author;
    if ($reader <= 0 || $author <= 0) {
        return 0;
    }
    return (int) db_val(db('social'), 'SELECT MAX(id) FROM im_messages WHERE to_id = ? AND from_id = ? AND read_at <> ?', array($reader, $author, ''), 0);
}

function im_unread_total($uid)
{
    return (int) db_val(db('social'), 'SELECT COUNT(*) FROM im_messages WHERE to_id = ? AND read_at = ?', array((int) $uid, ''), 0);
}

function im_unread_by_peer($uid)
{
    $rows = db_all(db('social'), 'SELECT from_id AS peer, COUNT(*) AS n FROM im_messages WHERE to_id = ? AND read_at = ? GROUP BY from_id', array((int) $uid, ''));
    $out = array();
    foreach ($rows as $r) {
        $out[(int) $r['peer']] = (int) $r['n'];
    }
    return $out;
}

function im_send($from, $to, $body, $ip = '', $attachmentId = 0, $rawBody = false)
{
    $from = (int) $from;
    $to = (int) $to;
    $attachmentId = (int) $attachmentId;
    if (!$rawBody) {
        $body = trim((string) $body);
    } else {
        $body = (string) $body;
    }
    if ($from <= 0 || $to <= 0 || $from === $to) {
        return null;
    }
    if (!$rawBody && mb_strlen($body, 'UTF-8') > 2000) {
        $body = mb_substr($body, 0, 2000, 'UTF-8');
    }
    if (!im_user($from) || !im_user($to) || im_is_blocked($from, $to)) {
        return null;
    }
    $attachment = null;
    if ($attachmentId > 0) {
        $attachment = im_attachment_get($attachmentId);
        if (!$attachment || (int) $attachment['owner_id'] !== $from || (int) $attachment['message_id'] > 0) {
            return null;
        }
    }
    if ($body === '' && !$attachment) {
        return null;
    }
    $db = db('social');
    $id = (int) db_tx($db, function () use ($db, $from, $to, $body, $ip, $attachmentId, $attachment) {
        db_run($db, 'INSERT INTO im_messages(from_id, to_id, body, ip, created_at, read_at) VALUES(?, ?, ?, ?, ?, ?)', array($from, $to, $body, (string) $ip, now(), ''));
        $id = (int) $db->lastInsertRowID();
        if ($id > 0 && $attachment) {
            db_run($db, 'UPDATE im_attachments SET message_id = ? WHERE id = ? AND owner_id = ? AND message_id = 0', array($id, $attachmentId, $from));
        }
        if ($id > 0) {
            im_draft_clear($from, $to);
        }
        return $id;
    });
    if ($id <= 0) {
        return null;
    }
    if ($attachment) {
        $attachment['message_id'] = $id;
    }
    $row = im_message_row($id);
    if ($row && $attachment) {
        $row['_attachment'] = $attachment;
    }
    return $row;
}

function im_contacts($uid, $q = '')
{
    $uid = (int) $uid;
    $q = trim((string) $q);
    $params = array($uid);
    $sql = 'SELECT id, username, display_name, is_admin, last_login_at FROM users WHERE status = 1 AND deleted_at IS NULL AND id <> ?';
    if ($q !== '') {
        $sql .= ' AND (username LIKE ? OR display_name LIKE ?)';
        $params[] = '%' . $q . '%';
        $params[] = '%' . $q . '%';
    }
    $sql .= ' ORDER BY id ASC';
    $users = db_all(db('users'), $sql, $params);

    $last = array();
    $rows = db_all(db('social'),
        'SELECT m.id, m.from_id, m.to_id, m.body, m.created_at
         FROM im_messages m
         JOIN (
             SELECT CASE WHEN from_id = ? THEN to_id ELSE from_id END AS peer, MAX(id) AS max_id
             FROM im_messages WHERE from_id = ? OR to_id = ?
             GROUP BY peer
         ) t ON m.id = t.max_id',
        array($uid, $uid, $uid));
    foreach ($rows as $r) {
        $peer = ((int) $r['from_id'] === $uid) ? (int) $r['to_id'] : (int) $r['from_id'];
        $last[$peer] = $r;
    }

    $lastIds = array();
    foreach ($last as $r) {
        $lastIds[] = (int) $r['id'];
    }
    $lastAtt = array();
    if ($lastIds) {
        $ph = implode(',', array_fill(0, count($lastIds), '?'));
        foreach (db_all(db('social'), 'SELECT message_id, is_image, name FROM im_attachments WHERE message_id IN (' . $ph . ')', $lastIds) as $a) {
            $lastAtt[(int) $a['message_id']] = $a;
        }
    }
    $unread = im_unread_by_peer($uid);
    $drafts = array();
    foreach (db_all(db('social'), 'SELECT to_id, body, updated_at FROM im_drafts WHERE from_id = ?', array($uid)) as $d) {
        $drafts[(int) $d['to_id']] = $d;
    }
    $blockSelf = array();
    foreach (db_all(db('social'), 'SELECT blocked_id FROM im_blocks WHERE user_id = ?', array($uid)) as $b) {
        $blockSelf[(int) $b['blocked_id']] = true;
    }
    $blockPeer = array();
    foreach (db_all(db('social'), 'SELECT user_id FROM im_blocks WHERE blocked_id = ?', array($uid)) as $b) {
        $blockPeer[(int) $b['user_id']] = true;
    }
    $out = array();
    foreach ($users as $u) {
        $id = (int) $u['id'];
        $u['display'] = im_display($u);
        $u['initial'] = im_initial($u);
        $u['hue'] = im_hue($u);
        $u['last_body'] = isset($last[$id]) ? (string) $last[$id]['body'] : '';
        $u['last_id'] = isset($last[$id]) ? (int) $last[$id]['id'] : 0;
        if ($u['last_body'] === '' && isset($lastAtt[$u['last_id']])) {
            $u['last_body'] = (int) $lastAtt[$u['last_id']]['is_image'] === 1 ? '[图片]' : '[文件] ' . (string) $lastAtt[$u['last_id']]['name'];
        }
        $u['last_at'] = isset($last[$id]) ? (string) $last[$id]['created_at'] : '';
        $u['unread'] = isset($unread[$id]) ? (int) $unread[$id] : 0;
        $u['online'] = false;
        $u['draft'] = isset($drafts[$id]) ? (string) $drafts[$id]['body'] : '';
        $u['has_draft'] = $u['draft'] !== '';
        $u['block_state'] = isset($blockSelf[$id]) ? 'self' : (isset($blockPeer[$id]) ? 'peer' : '');
        $out[] = $u;
    }
    usort($out, function ($a, $b) {
        if ((int) $a['last_id'] !== (int) $b['last_id']) {
            return (int) $b['last_id'] - (int) $a['last_id'];
        }
        return strcmp((string) $a['display'], (string) $b['display']);
    });
    return $out;
}

function im_contact($uid, $peer)
{
    $peer = (int) $peer;
    foreach (im_contacts($uid) as $c) {
        if ((int) $c['id'] === $peer) {
            return $c;
        }
    }
    return null;
}

function im_attachment_get($id)
{
    $id = (int) $id;
    if ($id <= 0) {
        return null;
    }
    return db_one(db('social'), 'SELECT * FROM im_attachments WHERE id = ?', array($id));
}

function im_attachment_public($row)
{
    if (!$row) {
        return null;
    }
    $id = (int) $row['id'];
    $fileId = (int) (isset($row['file_id']) ? $row['file_id'] : 0);
    $file = $fileId > 0 ? fs_row($fileId) : null;
    $mode = (isset($row['mode']) && (string) $row['mode'] === 'link') ? 'link' : 'direct';
    $shareUrl = isset($row['share_url']) ? (string) $row['share_url'] : '';
    if ($file && $mode === 'link' && $shareUrl === '' && (int) $file['shared'] === 1) {
        $shareUrl = fs_share_url($file, true, (int) $file['owner_id']);
    }
    $name = $file ? (string) $file['name'] : (string) $row['name'];
    $title = $file && trim((string) $file['title']) !== '' ? (string) $file['title'] : $name;
    return array(
        'id' => $id,
        'file_id' => $fileId,
        'name' => $name,
        'title' => $title,
        'description' => $file ? (string) $file['description'] : '',
        'mode' => $mode,
        'share_url' => $shareUrl,
        'mime' => $file ? (string) $file['mime'] : (string) $row['mime'],
        'size' => $file ? (int) $file['size'] : (int) $row['size'],
        'is_image' => $file ? (strpos((string) $file['mime'], 'image/') === 0) : ((int) $row['is_image'] === 1),
        'url' => url('im-file', array('id' => $id)),
        'direct_url' => abs_url('im-file', array('id' => $id)),
        'inline_url' => url('im-file', array('id' => $id, 'inline' => 1)),
    );
}

function im_attach_rows($rows)
{
    if (!$rows) {
        return $rows;
    }
    $ids = array();
    foreach ($rows as $r) {
        if (isset($r['id'])) {
            $ids[] = (int) $r['id'];
        }
    }
    if (!$ids) {
        return $rows;
    }
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $atts = db_all(db('social'), 'SELECT * FROM im_attachments WHERE message_id IN (' . $ph . ')', $ids);
    $map = array();
    foreach ($atts as $a) {
        $map[(int) $a['message_id']] = $a;
    }
    foreach ($rows as $i => $r) {
        if (isset($map[(int) $r['id']])) {
            $rows[$i]['_attachment'] = $map[(int) $r['id']];
        }
    }
    return $rows;
}

function im_attachment_for_user($id, $uid)
{
    $id = (int) $id;
    $uid = (int) $uid;
    if ($id <= 0 || $uid <= 0) {
        return null;
    }
    return db_one(db('social'),
        'SELECT a.*, m.from_id AS msg_from, m.to_id AS msg_to
         FROM im_attachments a JOIN im_messages m ON m.id = a.message_id
         WHERE a.id = ? AND (m.from_id = ? OR m.to_id = ?)',
        array($id, $uid, $uid));
}

/**
 * 找到或创建当前用户的「聊天文件 / 对方用户名」私有目录。
 * 仅用于私信附件转存网盘，不改变对方空间。
 */
function im_chat_folder($uid, $peerName)
{
    $uid = (int) $uid;
    $peerName = clean_name((string) $peerName);
    if ($uid <= 0 || $peerName === '') {
        return 0;
    }
    $db = fs_db('user', $uid);
    $root = db_one($db, 'SELECT id FROM files WHERE parent = 0 AND name = ? AND is_dir = 1 AND deleted = 0 LIMIT 1', array('聊天文件'));
    $rootId = $root ? (int) $root['id'] : 0;
    if ($rootId <= 0) {
        $rootId = (int) fs_mkdir('user', $uid, 0, '聊天文件');
    }
    if ($rootId <= 0) {
        return 0;
    }
    $peer = db_one($db, 'SELECT id FROM files WHERE parent = ? AND name = ? AND is_dir = 1 AND deleted = 0 LIMIT 1', array($rootId, $peerName));
    if ($peer) {
        return (int) $peer['id'];
    }
    return (int) fs_mkdir('user', $uid, $rootId, $peerName);
}

/**
 * 把私信临时附件转为私有网盘文件；按需开启分享链接。
 * 文件名使用源文件名（重名自动加序号），标题保留源文件名，描述原样保存。
 * 返回 array(error=>...) 或 array(file=>..., url=>...)
 */
function im_attachment_to_netdisk($uid, $to, $attachmentId, $desc = '', $mode = 'link')
{
    $uid = (int) $uid;
    $to = (int) $to;
    $attachmentId = (int) $attachmentId;
    $mode = $mode === 'link' ? 'link' : 'direct';
    $att = im_attachment_get($attachmentId);
    if (!$att || (int) $att['owner_id'] !== $uid || (int) $att['message_id'] > 0) {
        return array('error' => '附件不存在或已经发送');
    }
    $peer = im_user($to);
    if (!$peer || $to === $uid || im_is_blocked($uid, $to)) {
        return array('error' => '联系人不存在或当前会话不可发送');
    }
    $existingId = (int) (isset($att['file_id']) ? $att['file_id'] : 0);
    $existing = $existingId > 0 ? fs_row($existingId) : null;
    $created = false;
    if ($existing) {
        // 上次已经落盘但消息没发出去，重试时复用同一个文件，避免重复占空间。
        $id = $existingId;
        $sourceName = (string) $existing['name'];
    } else {
        $size = (int) $att['size'];
        if (!fs_quota_ok($uid, $size)) {
            return array('error' => '网盘空间不足，无法保存这个文件');
        }
        $src = ND_IMDIR . '/' . (string) $att['path'];
        if (!is_file($src)) {
            return array('error' => '附件实体已丢失');
        }
        $dirId = im_chat_folder($uid, (string) $peer['username']);
        if ($dirId <= 0) {
            return array('error' => '无法创建聊天文件目录');
        }
        $sourceName = (string) $att['name'];
        // 和普通上传一样进入 files/filemap，实体在 store/uploads/u<owner>/<fid>。
        $id = (int) fs_store_upload('user', $uid, $dirId, $src, $sourceName, $size, (string) $att['mime']);
        if ($id <= 0) {
            return array('error' => '保存到网盘失败');
        }
        $created = true;
    }
    // 私信文件描述原样保留，不裁剪空白、不限制字数。
    if (!fs_set_meta($id, $sourceName, (string) $desc, '', false)) {
        if ($created) {
            fs_purge($id);
        }
        return array('error' => '保存文件信息失败');
    }
    $url = '';
    if ($mode === 'link') {
        if (!fs_share_set($id, 0, true)) {
            if ($created) {
                fs_purge($id);
            }
            return array('error' => '创建分享链接失败');
        }
        $forUrl = fs_row($id);
        if (!$forUrl) {
            if ($created) {
                fs_purge($id);
            }
            return array('error' => '网盘文件读取失败');
        }
        $url = fs_share_url($forUrl, true);
        if ($url === '') {
            if ($created) {
                fs_purge($id);
            }
            return array('error' => '分享链接生成失败');
        }
    }
    $ok = db_run(db('social'),
        'UPDATE im_attachments SET file_id = ?, mode = ?, share_url = ? WHERE id = ? AND owner_id = ? AND message_id = 0',
        array($id, $mode, $url, $attachmentId, $uid));
    if (!$ok) {
        if ($created) {
            fs_purge($id);
        }
        return array('error' => '保存附件记录失败');
    }
    $file = fs_row($id);
    if (!$file) {
        return array('error' => '网盘文件读取失败');
    }
    return array('file' => $file, 'url' => $url);
}

/**
 * 删除尚未发送的私信临时附件（取消弹窗时调用）。
 */
function im_attachment_remove($uid, $attachmentId)
{
    $uid = (int) $uid;
    $att = im_attachment_get((int) $attachmentId);
    if (!$att || (int) $att['owner_id'] !== $uid || (int) $att['message_id'] > 0) {
        return false;
    }
    $path = ND_IMDIR . '/' . (string) $att['path'];
    if (is_file($path)) {
        @unlink($path);
    }
    db_run(db('social'), 'DELETE FROM im_attachments WHERE id = ? AND owner_id = ? AND message_id = 0', array((int) $attachmentId, $uid));
    return true;
}

function im_draft_get($uid, $peer)
{
    $uid = (int) $uid;
    $peer = (int) $peer;
    if ($uid <= 0 || $peer <= 0) {
        return '';
    }
    return (string) db_val(db('social'), 'SELECT body FROM im_drafts WHERE from_id = ? AND to_id = ?', array($uid, $peer), '');
}

function im_draft_save($uid, $peer, $body)
{
    $uid = (int) $uid;
    $peer = (int) $peer;
    $body = (string) $body;
    if ($uid <= 0 || $peer <= 0 || $uid === $peer || !im_user($peer)) {
        return false;
    }
    if (mb_strlen($body, 'UTF-8') > 2000) {
        $body = mb_substr($body, 0, 2000, 'UTF-8');
    }
    if (trim($body) === '') {
        im_draft_clear($uid, $peer);
        return true;
    }
    db_run(db('social'), 'INSERT OR REPLACE INTO im_drafts(from_id, to_id, body, updated_at) VALUES(?, ?, ?, ?)', array($uid, $peer, $body, now()));
    return true;
}

function im_draft_clear($uid, $peer)
{
    db_run(db('social'), 'DELETE FROM im_drafts WHERE from_id = ? AND to_id = ?', array((int) $uid, (int) $peer));
}

function im_blocked_state($uid, $peer)
{
    $uid = (int) $uid;
    $peer = (int) $peer;
    if ($uid <= 0 || $peer <= 0 || $uid === $peer) {
        return '';
    }
    if (db_val(db('social'), 'SELECT 1 FROM im_blocks WHERE user_id = ? AND blocked_id = ?', array($uid, $peer), 0)) {
        return 'self';
    }
    if (db_val(db('social'), 'SELECT 1 FROM im_blocks WHERE user_id = ? AND blocked_id = ?', array($peer, $uid), 0)) {
        return 'peer';
    }
    return '';
}

function im_is_blocked($uid, $peer)
{
    return im_blocked_state($uid, $peer) !== '';
}

function im_block($uid, $peer)
{
    $uid = (int) $uid;
    $peer = (int) $peer;
    if ($uid <= 0 || $peer <= 0 || $uid === $peer || !im_user($peer)) {
        return false;
    }
    db_run(db('social'), 'INSERT OR REPLACE INTO im_blocks(user_id, blocked_id, created_at) VALUES(?, ?, ?)', array($uid, $peer, now()));
    return true;
}

function im_unblock($uid, $peer)
{
    db_run(db('social'), 'DELETE FROM im_blocks WHERE user_id = ? AND blocked_id = ?', array((int) $uid, (int) $peer));
    return true;
}

function im_blocked_list($uid)
{
    $rows = db_all(db('social'), 'SELECT blocked_id, created_at FROM im_blocks WHERE user_id = ? ORDER BY created_at DESC', array((int) $uid));
    $out = array();
    foreach ($rows as $r) {
        $u = im_user((int) $r['blocked_id']);
        if (!$u || (int) $u['status'] !== 1 || !empty($u['deleted_at'])) {
            continue;
        }
        $u['created_at'] = (string) $r['created_at'];
        $out[] = $u;
    }
    return $out;
}

function im_linkify($text)
{
    $text = (string) $text;
    $parts = preg_split('~(https?://[^\s<>"\']+)~i', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
    if ($parts === false) {
        return e($text);
    }
    $out = '';
    foreach ($parts as $part) {
        if ($part === '') {
            continue;
        }
        if (preg_match('~^https?://~i', $part) && filter_var($part, FILTER_VALIDATE_URL)) {
            $out .= '<a class="im-link" href="' . e($part) . '" target="_blank" rel="noopener noreferrer nofollow">' . e($part) . '</a>';
        } else {
            $out .= e($part);
        }
    }
    return $out;
}

function im_attr_text($text)
{
    return str_replace(
        array('&', '"', '<', '>', "\r", "\n", "\t"),
        array('&amp;', '&quot;', '&lt;', '&gt;', '&#13;', '&#10;', '&#9;'),
        (string) $text
    );
}

function im_attachment_html($att)
{
    if (!$att) {
        return '';
    }
    $url = e((string) $att['url']);
    $inlineUrl = e((string) (isset($att['inline_url']) ? $att['inline_url'] : $att['url']));
    $name = (string) $att['name'];
    $title = trim((string) (isset($att['title']) ? $att['title'] : '')) !== '' ? (string) $att['title'] : $name;
    $desc = (string) (isset($att['description']) ? $att['description'] : '');
    $note = (string) (isset($att['note']) ? $att['note'] : '');
    $share = (string) (isset($att['share_url']) ? $att['share_url'] : '');
    $size = fmt_size((int) $att['size']);
    $h = '<div class="im-file-card"><div class="im-file-main">';
    if (!empty($att['is_image'])) {
        $h .= '<a class="im-image-link" href="' . $inlineUrl . '" target="_blank" rel="noopener">'
            . '<img class="im-image" src="' . $inlineUrl . '" alt="' . e($name) . '" loading="lazy" decoding="async">'
            . '</a>';
    }
    $h .= '<a class="im-file" href="' . $url . '" rel="noopener" download>'
        . '<span class="im-file-ico">' . icon('file', 20) . '</span>'
        . '<span class="im-file-body"><b class="im-file-name">' . e($title) . '</b>'
        . '<span class="im-file-meta">' . e($name) . ' · ' . $size . '</span></span></a>';
    if ($desc !== '') {
        $h .= '<div class="im-file-desc">' . e($desc) . '</div>';
    }
    if ($note !== '') {
        $h .= '<div class="im-file-note">' . e($note) . '</div>';
    }
    $direct = (string) (isset($att['direct_url']) ? $att['direct_url'] : $att['url']);
    $h .= '<div class="im-file-actions"><a class="im-file-action" href="' . $url . '" download>下载文件</a>'
        . '<button type="button" class="im-file-action" data-copy-text="' . im_attr_text($direct) . '" data-copy-label="文件直链已复制">复制文件直链</button>';
    if ($share !== '') {
        $h .= '<button type="button" class="im-file-action" data-copy-text="' . im_attr_text($share) . '" data-copy-label="分享链接已复制">复制分享链接</button>';
    }
    if ($desc !== '') {
        $h .= '<button type="button" class="im-file-action" data-copy-text="' . im_attr_text($desc) . '" data-copy-label="描述已复制">复制描述</button>';
    }
    $h .= '</div></div></div>';
    return $h;
}

function im_file_max_bytes()
{
    $mb = (int) cfg('im_file_max_mb', 64);
    if ($mb < 1) {
        $mb = 1;
    }
    if ($mb > 2048) {
        $mb = 2048;
    }
    return $mb * 1048576;
}
