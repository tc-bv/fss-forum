<?php

function social_db()
{
    return db('social');
}

function article_row($id, $withDeleted = false)
{
    $id = (int) $id;
    if ($id <= 0) {
        return null;
    }
    $sql = 'SELECT * FROM articles WHERE id = ?';
    if (!$withDeleted) {
        $sql .= ' AND deleted = 0';
    }
    return db_one(social_db(), $sql, array($id));
}

function article_by_token($token)
{
    $token = trim((string) $token);
    if ($token === '' || !preg_match('/^[a-f0-9]{16,64}$/', $token)) {
        return null;
    }
    return db_one(social_db(), 'SELECT * FROM articles WHERE token = ? AND deleted = 0', array($token));
}

function article_visibility_ok($visibility)
{
    return in_array($visibility, array('public', 'login', 'private'), true);
}

function article_is_author($article, $user)
{
    return $article && $user && (int) $article['author_id'] === (int) $user['id'];
}

function article_can_view($article, $user = null, $viaToken = false)
{
    if (!$article || (int) $article['deleted'] === 1) {
        return false;
    }
    if ($viaToken) {
        return true;
    }
    if (article_is_author($article, $user) || is_init($user)) {
        return true;
    }
    if ($article['visibility'] === 'public') {
        return true;
    }
    if ($article['visibility'] === 'login' && $user) {
        return true;
    }
    return false;
}

function article_can_edit($article, $user)
{
    return $article && $user && (article_is_author($article, $user) || is_init($user));
}

function article_can_delete($article, $user)
{
    return article_can_edit($article, $user);
}

function article_token($article)
{
    if (!$article) {
        return '';
    }
    if (!empty($article['token'])) {
        return (string) $article['token'];
    }
    $token = token_hex(20);
    db_run(social_db(), 'UPDATE articles SET token = ? WHERE id = ?', array($token, (int) $article['id']));
    return $token;
}

function article_share_url($article, $absolute = true)
{
    $token = article_token($article);
    if ($token === '') {
        return '';
    }
    $url = url('article', array('t' => $token));
    if (!$absolute) {
        return $url;
    }
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
    return ($https ? 'https://' : 'http://') . $host . $url;
}

function article_tags($tags)
{
    $out = array();
    foreach (explode(',', (string) $tags) as $tag) {
        $tag = trim($tag);
        if ($tag !== '' && mb_strlen($tag, 'UTF-8') <= 20) {
            $out[] = $tag;
        }
        if (count($out) >= 6) {
            break;
        }
    }
    return $out;
}

function article_tags_input($tags)
{
    $out = array();
    foreach (explode(',', (string) $tags) as $tag) {
        $tag = trim(preg_replace('/\s+/u', ' ', $tag));
        if ($tag !== '' && mb_strlen($tag, 'UTF-8') <= 20) {
            $out[] = $tag;
        }
        if (count($out) >= 6) {
            break;
        }
    }
    return implode(',', $out);
}

function article_public_sql($viewer, $alias = '')
{
    $p = $alias === '' ? '' : $alias . '.';
    if ($viewer) {
        return "(" . $p . "visibility IN ('public', 'login'))";
    }
    return "(" . $p . "visibility = 'public')";
}

function article_list_public($viewer, $limit = 12, $offset = 0, $q = '')
{
    $limit = max(1, min(60, (int) $limit));
    $offset = max(0, (int) $offset);
    $sql = 'SELECT * FROM articles WHERE deleted = 0 AND ' . article_public_sql($viewer);
    $params = array();
    if (trim((string) $q) !== '') {
        $like = '%' . str_replace(array('\\', '%', '_'), array('\\\\', '\\%', '\\_'), trim((string) $q)) . '%';
        $sql .= " AND (title LIKE ? ESCAPE '\\' OR content LIKE ? ESCAPE '\\' OR tags LIKE ? ESCAPE '\\')";
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }
    $sql .= ' ORDER BY id DESC LIMIT ' . $limit . ' OFFSET ' . $offset;
    return db_all(social_db(), $sql, $params);
}

function article_count_public($viewer, $q = '')
{
    $sql = 'SELECT COUNT(*) FROM articles WHERE deleted = 0 AND ' . article_public_sql($viewer);
    $params = array();
    if (trim((string) $q) !== '') {
        $like = '%' . str_replace(array('\\', '%', '_'), array('\\\\', '\\%', '\\_'), trim((string) $q)) . '%';
        $sql .= " AND (title LIKE ? ESCAPE '\\' OR content LIKE ? ESCAPE '\\' OR tags LIKE ? ESCAPE '\\')";
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }
    return (int) db_val(social_db(), $sql, $params, 0);
}

function article_list_by_author($authorId, $viewer, $limit = 20, $offset = 0, $includePrivate = false)
{
    $authorId = (int) $authorId;
    $limit = max(1, min(60, (int) $limit));
    $offset = max(0, (int) $offset);
    $sql = 'SELECT * FROM articles WHERE deleted = 0 AND author_id = ? AND ' . article_public_sql($viewer);
    $params = array($authorId);
    if ($includePrivate && $viewer && (int) $viewer['id'] === $authorId) {
        $sql = 'SELECT * FROM articles WHERE deleted = 0 AND author_id = ?';
        $params = array($authorId);
    }
    $sql .= ' ORDER BY id DESC LIMIT ' . $limit . ' OFFSET ' . $offset;
    return db_all(social_db(), $sql, $params);
}

function article_list_my($uid, $deleted = false)
{
    return db_all(
        social_db(),
        'SELECT * FROM articles WHERE author_id = ? AND deleted = ? ORDER BY id DESC LIMIT 300',
        array((int) $uid, $deleted ? 1 : 0)
    );
}

function article_list_feed($viewer, $limit = 20, $offset = 0)
{
    $limit = max(1, min(60, (int) $limit));
    $offset = max(0, (int) $offset);
    $ids = social_following_ids((int) $viewer['id']);
    $ids[] = (int) $viewer['id'];
    $ids = array_values(array_unique(array_map('intval', $ids)));
    $in = implode(',', array_fill(0, count($ids), '?'));
    $params = $ids;
    $params[] = (int) $viewer['id'];
    return db_all(
        social_db(),
        "SELECT * FROM articles WHERE deleted = 0 AND author_id IN ($in)
         AND (visibility IN ('public', 'login') OR author_id = ?)
         ORDER BY id DESC LIMIT " . $limit . ' OFFSET ' . $offset,
        $params
    );
}

function article_feed_count($viewer)
{
    $ids = social_following_ids((int) $viewer['id']);
    $ids[] = (int) $viewer['id'];
    $ids = array_values(array_unique(array_map('intval', $ids)));
    $in = implode(',', array_fill(0, count($ids), '?'));
    $params = $ids;
    $params[] = (int) $viewer['id'];
    return (int) db_val(
        social_db(),
        "SELECT COUNT(*) FROM articles WHERE deleted = 0 AND author_id IN ($in)
         AND (visibility IN ('public', 'login') OR author_id = ?)",
        $params,
        0
    );
}

function article_create($uid, $title, $content, $tags, $visibility, $allowReply)
{
    if (!article_visibility_ok($visibility)) {
        $visibility = 'public';
    }
    $token = token_hex(20);
    $ts = now();
    db_run(
        social_db(),
        'INSERT INTO articles(author_id, title, content, tags, visibility, allow_reply, token, shared, views, deleted, created_at, updated_at)
         VALUES(?, ?, ?, ?, ?, ?, ?, 0, 0, 0, ?, ?)',
        array((int) $uid, (string) $title, (string) $content, (string) $tags, $visibility, $allowReply ? 1 : 0, $token, $ts, $ts)
    );
    return (int) social_db()->lastInsertRowID();
}

function article_update($id, $title, $content, $tags, $visibility, $allowReply)
{
    if (!article_visibility_ok($visibility)) {
        $visibility = 'public';
    }
    db_run(
        social_db(),
        'UPDATE articles SET title = ?, content = ?, tags = ?, visibility = ?, allow_reply = ?, updated_at = ? WHERE id = ?',
        array((string) $title, (string) $content, (string) $tags, $visibility, $allowReply ? 1 : 0, now(), (int) $id)
    );
}

function article_delete($id, $hard = false)
{
    $id = (int) $id;
    if ($hard) {
        $db = social_db();
        db_tx($db, function () use ($db, $id) {
            db_run($db, 'DELETE FROM article_replies WHERE article_id = ?', array($id));
            db_run($db, 'DELETE FROM article_likes WHERE article_id = ?', array($id));
            db_run($db, 'DELETE FROM articles WHERE id = ?', array($id));
        });
    } else {
        db_run(social_db(), 'UPDATE articles SET deleted = 1, deleted_at = ? WHERE id = ?', array(now(), $id));
    }
}

function article_restore($id)
{
    db_run(social_db(), 'UPDATE articles SET deleted = 0, deleted_at = NULL WHERE id = ?', array((int) $id));
}

function article_view_inc($id)
{
    db_run(social_db(), 'UPDATE articles SET views = views + 1 WHERE id = ?', array((int) $id));
}

function article_like_count($id)
{
    return (int) db_val(social_db(), 'SELECT COUNT(*) FROM article_likes WHERE article_id = ?', array((int) $id), 0);
}

function article_liked($id, $uid)
{
    if (!$uid) {
        return false;
    }
    return (bool) db_val(social_db(), 'SELECT 1 FROM article_likes WHERE article_id = ? AND user_id = ?', array((int) $id, (int) $uid), 0);
}

function article_like_toggle($id, $uid)
{
    $db = social_db();
    if (db_val($db, 'SELECT 1 FROM article_likes WHERE article_id = ? AND user_id = ?', array((int) $id, (int) $uid), 0)) {
        db_run($db, 'DELETE FROM article_likes WHERE article_id = ? AND user_id = ?', array((int) $id, (int) $uid));
        return false;
    }
    db_run($db, 'INSERT OR IGNORE INTO article_likes(article_id, user_id, created_at) VALUES(?, ?, ?)', array((int) $id, (int) $uid, now()));
    return true;
}

function article_reply_count($id)
{
    return (int) db_val(social_db(), 'SELECT COUNT(*) FROM article_replies WHERE article_id = ? AND deleted = 0', array((int) $id), 0);
}

function article_replies($id, $limit = 300, $offset = 0, $order = 'queue')
{
    $limit = max(1, min(500, (int) $limit));
    $offset = max(0, (int) $offset);
    $order = (string) $order === 'stack' ? 'stack' : 'queue';
    return db_all(
        social_db(),
        'SELECT * FROM article_replies WHERE article_id = ? AND deleted = 0 ORDER BY '
        . ($order === 'stack' ? 'id DESC' : 'id ASC')
        . ' LIMIT ' . $limit . ' OFFSET ' . $offset,
        array((int) $id)
    );
}

function article_reply_rows($ids)
{
    $ids = array_values(array_unique(array_filter(array_map('intval', (array) $ids))));
    if (!$ids) {
        return array();
    }
    $in = implode(',', array_fill(0, count($ids), '?'));
    $rows = db_all(social_db(), 'SELECT * FROM article_replies WHERE id IN (' . $in . ')', $ids);
    $out = array();
    foreach ($rows as $r) {
        $out[(int) $r['id']] = $r;
    }
    return $out;
}

function article_reply_add($articleId, $uid, $parentId, $content)
{
    $parentId = (int) $parentId;
    if ($parentId > 0) {
        $parent = db_one(social_db(), 'SELECT id FROM article_replies WHERE id = ? AND article_id = ? AND deleted = 0', array($parentId, (int) $articleId));
        if (!$parent) {
            $parentId = 0;
        }
    }
    db_run(
        social_db(),
        'INSERT INTO article_replies(article_id, user_id, parent_id, content, ip, deleted, created_at) VALUES(?, ?, ?, ?, ?, 0, ?)',
        array((int) $articleId, (int) $uid, $parentId, (string) $content, client_ip(), now())
    );
    return (int) social_db()->lastInsertRowID();
}

function article_reply_row($id)
{
    return db_one(social_db(), 'SELECT * FROM article_replies WHERE id = ?', array((int) $id));
}

function article_reply_delete($id)
{
    db_run(social_db(), 'UPDATE article_replies SET deleted = 1 WHERE id = ?', array((int) $id));
}

function social_user_display($u)
{
    if (!$u) {
        return '已注销用户';
    }
    $name = isset($u['display_name']) ? trim((string) $u['display_name']) : '';
    return $name !== '' ? $name : (string) $u['username'];
}

function social_users_map($ids)
{
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
    if (!$ids) {
        return array();
    }
    $in = implode(',', array_fill(0, count($ids), '?'));
    $rows = db_all(db('users'), 'SELECT id, username, display_name, bio, is_admin, is_private, deleted_at FROM users WHERE id IN (' . $in . ')', $ids);
    $map = array();
    foreach ($rows as $r) {
        $map[(int) $r['id']] = $r;
    }
    return $map;
}

function social_user_stats($uid)
{
    $uid = (int) $uid;
    return array(
        'articles' => (int) db_val(social_db(), 'SELECT COUNT(*) FROM articles WHERE author_id = ? AND deleted = 0 AND visibility = ?', array($uid, 'public'), 0),
        'followers' => (int) db_val(social_db(), 'SELECT COUNT(*) FROM follows WHERE followee_id = ?', array($uid), 0),
        'following' => (int) db_val(social_db(), 'SELECT COUNT(*) FROM follows WHERE follower_id = ?', array($uid), 0),
        'likes' => (int) db_val(social_db(), 'SELECT COUNT(*) FROM article_likes l JOIN articles a ON a.id = l.article_id WHERE a.author_id = ? AND a.deleted = 0', array($uid), 0),
    );
}

function social_following_ids($uid)
{
    $rows = db_all(social_db(), 'SELECT followee_id FROM follows WHERE follower_id = ?', array((int) $uid));
    $out = array();
    foreach ($rows as $r) {
        $out[] = (int) $r['followee_id'];
    }
    return $out;
}

function social_follower_ids($uid)
{
    $rows = db_all(social_db(), 'SELECT follower_id FROM follows WHERE followee_id = ?', array((int) $uid));
    $out = array();
    foreach ($rows as $r) {
        $out[] = (int) $r['follower_id'];
    }
    return $out;
}

function social_follow_state($follower, $followee)
{
    if (!$follower || !$followee || (int) $follower === (int) $followee) {
        return false;
    }
    return (bool) db_val(social_db(), 'SELECT 1 FROM follows WHERE follower_id = ? AND followee_id = ?', array((int) $follower, (int) $followee), 0);
}

function social_follow_toggle($follower, $followee)
{
    $follower = (int) $follower;
    $followee = (int) $followee;
    if ($follower <= 0 || $followee <= 0 || $follower === $followee) {
        return null;
    }
    if (social_follow_state($follower, $followee)) {
        db_run(social_db(), 'DELETE FROM follows WHERE follower_id = ? AND followee_id = ?', array($follower, $followee));
        return false;
    }
    db_run(social_db(), 'INSERT OR IGNORE INTO follows(follower_id, followee_id, created_at) VALUES(?, ?, ?)', array($follower, $followee, now()));
    social_notify($followee, $follower, 'follow', 0, 0);
    return true;
}

function file_comment_count($fileId)
{
    return (int) db_val(social_db(), 'SELECT COUNT(*) FROM file_comments WHERE file_id = ? AND deleted = 0', array((int) $fileId), 0);
}

function file_comments($fileId, $limit = 100)
{
    $limit = max(1, min(300, (int) $limit));
    return db_all(
        social_db(),
        'SELECT * FROM file_comments WHERE file_id = ? AND deleted = 0 ORDER BY id ASC LIMIT ' . $limit,
        array((int) $fileId)
    );
}

function file_comment_add($fileId, $uid, $content)
{
    db_run(
        social_db(),
        'INSERT INTO file_comments(file_id, user_id, content, ip, deleted, created_at) VALUES(?, ?, ?, ?, 0, ?)',
        array((int) $fileId, (int) $uid, (string) $content, client_ip(), now())
    );
    return (int) social_db()->lastInsertRowID();
}

function file_comment_row($id)
{
    return db_one(social_db(), 'SELECT * FROM file_comments WHERE id = ?', array((int) $id));
}

function file_comment_delete($id)
{
    db_run(social_db(), 'UPDATE file_comments SET deleted = 1 WHERE id = ?', array((int) $id));
}

function file_comment_can_delete($comment, $file, $user)
{
    if (!$comment || !$file || !$user) {
        return false;
    }
    return (int) $comment['user_id'] === (int) $user['id']
        || (int) $file['owner_id'] === (int) $user['id']
        || is_init($user)
        || in_admin_mode();
}

function social_notify($userId, $actorId, $kind, $articleId = 0, $replyId = 0, $fileId = 0)
{
    $userId = (int) $userId;
    $actorId = (int) $actorId;
    if ($userId <= 0 || $actorId <= 0 || $userId === $actorId) {
        return;
    }
    db_run(
        social_db(),
        'INSERT INTO notifications(user_id, actor_id, kind, article_id, reply_id, file_id, is_read, created_at) VALUES(?, ?, ?, ?, ?, ?, 0, ?)',
        array($userId, $actorId, (string) $kind, (int) $articleId, (int) $replyId, (int) $fileId, now())
    );
}

function social_unread_count($uid)
{
    if (!$uid) {
        return 0;
    }
    return (int) db_val(social_db(), 'SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', array((int) $uid), 0);
}

function social_notifications($uid, $limit = 80)
{
    $limit = max(1, min(200, (int) $limit));
    return db_all(social_db(), 'SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT ' . $limit, array((int) $uid));
}

function social_notifications_read($uid)
{
    db_run(social_db(), 'UPDATE notifications SET is_read = 1 WHERE user_id = ?', array((int) $uid));
}

function social_people($q = '', $limit = 24, $offset = 0)
{
    $limit = max(1, min(60, (int) $limit));
    $offset = max(0, (int) $offset);
    $sql = 'SELECT * FROM users WHERE deleted_at IS NULL AND status = 1 AND profile_public = 1';
    $params = array();
    if (trim((string) $q) !== '') {
        $like = '%' . str_replace(array('\\', '%', '_'), array('\\\\', '\\%', '\\_'), trim((string) $q)) . '%';
        $sql .= " AND (username LIKE ? ESCAPE '\\' OR display_name LIKE ? ESCAPE '\\' OR bio LIKE ? ESCAPE '\\')";
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }
    $sql .= ' ORDER BY id ASC LIMIT ' . $limit . ' OFFSET ' . $offset;
    return db_all(db('users'), $sql, $params);
}

function social_people_count($q = '')
{
    $sql = 'SELECT COUNT(*) FROM users WHERE deleted_at IS NULL AND status = 1 AND profile_public = 1';
    $params = array();
    if (trim((string) $q) !== '') {
        $like = '%' . str_replace(array('\\', '%', '_'), array('\\\\', '\\%', '\\_'), trim((string) $q)) . '%';
        $sql .= " AND (username LIKE ? ESCAPE '\\' OR display_name LIKE ? ESCAPE '\\' OR bio LIKE ? ESCAPE '\\')";
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }
    return (int) db_val(db('users'), $sql, $params, 0);
}

function article_author_stats_map($ids)
{
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
    $out = array();
    foreach ($ids as $id) {
        $out[$id] = social_user_stats($id);
    }
    return $out;
}

/**
 * 按标签重合度推荐文章；没有共同标签时用最近文章补足。
 * 只返回当前访问者能看的公开/登录可见文章。
 */
function article_related($article, $viewer, $limit = 4)
{
    if (!$article) {
        return array();
    }
    $limit = max(1, min(6, (int) $limit));
    $baseTags = article_tags(isset($article['tags']) ? $article['tags'] : '');
    $base = array();
    foreach ($baseTags as $tag) {
        $base[$tag] = true;
    }
    $rows = article_list_public($viewer, 48, 0, '');
    $scored = array();
    $fallback = array();
    foreach ($rows as $row) {
        if ((int) $row['id'] === (int) $article['id']) {
            continue;
        }
        if (!article_can_view($row, $viewer, false)) {
            continue;
        }
        $score = 0;
        foreach (article_tags(isset($row['tags']) ? $row['tags'] : '') as $tag) {
            if (isset($base[$tag])) {
                $score += 3;
            }
        }
        $row['_score'] = $score;
        if ($score > 0) {
            $scored[] = $row;
        } elseif (count($fallback) < $limit) {
            $fallback[] = $row;
        }
    }
    usort($scored, function ($a, $b) {
        if ($a['_score'] !== $b['_score']) {
            return $b['_score'] - $a['_score'];
        }
        return (int) $b['id'] - (int) $a['id'];
    });
    $out = array_slice($scored, 0, $limit);
    if (count($out) < $limit) {
        foreach ($fallback as $row) {
            $out[] = $row;
            if (count($out) >= $limit) {
                break;
            }
        }
    }
    return $out;
}
