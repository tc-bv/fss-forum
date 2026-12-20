<?php

/** 公共讨论区：所有登录成员共用一个时间线，数据在 social.db。 */

function discuss_add($uid, $body, $replyTo = 0, $ip = null)
{
    $uid = (int) $uid;
    $body = trim((string) $body);
    if ($uid <= 0 || $body === '') {
        return 0;
    }
    if (mb_strlen($body, 'UTF-8') > 50000) {
        $body = mb_substr($body, 0, 50000, 'UTF-8');
    }
    $replyTo = (int) $replyTo;
    if ($replyTo > 0) {
        $parent = discuss_row($replyTo);
        if (!$parent || (int) $parent['deleted'] === 1) {
            $replyTo = 0;
        }
    }
    $db = social_db();
    $ip = $ip === null ? client_ip() : (string) $ip;
    $id = (int) db_tx($db, function () use ($db, $uid, $body, $replyTo, $ip) {
        db_run(
            $db,
            'INSERT INTO public_messages(user_id, body, reply_to, ip, created_at) VALUES(?, ?, ?, ?, ?)',
            array($uid, $body, $replyTo, $ip, now())
        );
        return (int) $db->lastInsertRowID();
    });
    return $id;
}

function discuss_row($id)
{
    return db_one(social_db(), 'SELECT * FROM public_messages WHERE id = ?', array((int) $id));
}

function discuss_query($where, $params, $order, $limit)
{
    $rows = db_all(
        social_db(),
        'SELECT * FROM public_messages WHERE deleted = 0' . $where . ' ORDER BY id ' . $order . ' LIMIT ' . (int) $limit,
        $params
    );
    return discuss_decorate($rows);
}

function discuss_decorate($rows)
{
    $users = array();
    $parents = array();
    foreach ($rows as $r) {
        $uid = (int) $r['user_id'];
        if (!isset($users[$uid])) {
            $users[$uid] = user_by_id($uid);
        }
        $rid = (int) $r['reply_to'];
        if ($rid > 0 && !isset($parents[$rid])) {
            $parents[$rid] = discuss_row($rid);
        }
    }
    foreach ($rows as $i => $r) {
        $uid = (int) $r['user_id'];
        $rows[$i]['user'] = $users[$uid];
        $rows[$i]['username'] = $users[$uid] ? $users[$uid]['username'] : '已注销用户';
        $rows[$i]['display_name'] = $users[$uid] ? $users[$uid]['display_name'] : '';
        $rid = (int) $r['reply_to'];
        $rows[$i]['parent'] = $rid > 0 && isset($parents[$rid]) ? $parents[$rid] : null;
        if ($rows[$i]['parent']) {
            $pu = user_by_id((int) $rows[$i]['parent']['user_id']);
            $rows[$i]['parent']['username'] = $pu ? $pu['username'] : '已注销用户';
            $rows[$i]['parent']['display_name'] = $pu ? $pu['display_name'] : '';
        }
        $rows[$i]['body_html'] = im_linkify((string) $r['body']);
    }
    return $rows;
}

function discuss_latest($limit = 60)
{
    $rows = discuss_query('', array(), 'DESC', $limit);
    return array_reverse($rows);
}

function discuss_after($afterId, $limit = 60)
{
    return discuss_query(' AND id > ?', array((int) $afterId), 'ASC', $limit);
}

function discuss_before($beforeId, $limit = 50)
{
    $rows = discuss_query(' AND id < ?', array((int) $beforeId), 'DESC', $limit);
    return array_reverse($rows);
}

function discuss_delete($id, $uid, $isAdmin = false)
{
    $row = discuss_row($id);
    if (!$row || (int) $row['deleted'] === 1) {
        return false;
    }
    if (!$isAdmin && (int) $row['user_id'] !== (int) $uid) {
        return false;
    }
    db_run(social_db(), 'UPDATE public_messages SET deleted = 1 WHERE id = ?', array((int) $id));
    return true;
}

function discuss_count()
{
    return (int) db_val(social_db(), 'SELECT COUNT(*) FROM public_messages WHERE deleted = 0', array(), 0);
}

function discuss_today_count()
{
    return (int) db_val(social_db(), 'SELECT COUNT(*) FROM public_messages WHERE deleted = 0 AND created_at >= ?', array(date('Y-m-d') . ' 00:00:00'), 0);
}

function discuss_render_message($m, $me)
{
    ob_start();
    include ND_ROOT . '/views/discuss_message.php';
    return ob_get_clean();
}

/**
 * WebSocket 广播用的纯数据消息，避免服务端在 CLI 里渲染整页模板。
 * 正文只做 HTML 转义和链接识别，不支持 Markdown。
 */
function discuss_public_payload($row)
{
    if (!$row) {
        return null;
    }
    $rows = discuss_decorate(array($row));
    $m = $rows[0];
    $u = $m['user'];
    $name = social_user_display($u);
    $role = '';
    if ($u && (int) $u['id'] === 1) {
        $role = '站务';
    } elseif ($u && (int) $u['is_admin'] === 1) {
        $role = '管理员';
    }
    $parent = null;
    if (!empty($m['parent'])) {
        $p = $m['parent'];
        $excerpt = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $p['body'])));
        if (mb_strlen($excerpt, 'UTF-8') > 90) {
            $excerpt = mb_substr($excerpt, 0, 90, 'UTF-8') . '…';
        }
        $parent = array(
            'id' => (int) $p['id'],
            'name' => social_user_display($p),
            'excerpt' => $excerpt,
        );
    }
    return array(
        'id' => (int) $m['id'],
        'user_id' => (int) $m['user_id'],
        'username' => (string) $m['username'],
        'name' => $name,
        'initial' => mb_substr($name !== '' ? $name : '?', 0, 1, 'UTF-8'),
        'role' => $role,
        'body' => (string) $m['body'],
        'body_html' => (string) $m['body_html'],
        'created_at' => (string) $m['created_at'],
        'created_ago' => time_ago((string) $m['created_at']),
        'reply_to' => (int) $m['reply_to'],
        'parent' => $parent,
    );
}
