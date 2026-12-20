<?php

$me = current_user();
$id = (int) query('id', 0);
$user = user_by_id($id);
if (!$user || $user['deleted_at'] !== null || (int) $user['status'] !== 1) {
    render_view('error', array('title' => '用户不存在', 'code' => 404, 'message' => '这个成员不存在或已经注销。'));
    exit;
}

$isSelf = $me && (int) $me['id'] === $id;
$isPublic = (int) $user['profile_public'] === 1;
$limited = !$isPublic && !$isSelf && !is_init($me);
$tab = (string) query('tab', 'articles');
if (!in_array($tab, array('articles', 'followers', 'following', 'files'), true)) {
    $tab = 'articles';
}
$stats = social_user_stats($id);
$following = $me ? social_follow_state((int) $me['id'], $id) : false;

$articles = array();
if (!$limited && $tab === 'articles') {
    $rows = article_list_by_author($id, $me, 20, 0, $isSelf);
    foreach ($rows as $a) {
        $a['excerpt'] = md_plain($a['content'], 160);
        $a['like_count'] = article_like_count((int) $a['id']);
        $a['reply_count'] = article_reply_count((int) $a['id']);
        $a['author'] = $user;
        $articles[] = $a;
    }
}

$people = array();
if (!$limited && ($tab === 'followers' || $tab === 'following')) {
    $ids = $tab === 'followers' ? social_follower_ids($id) : social_following_ids($id);
    $map = social_users_map($ids);
    foreach ($ids as $uid) {
        if (!isset($map[(int) $uid]) || !empty($map[(int) $uid]['deleted_at'])) {
            continue;
        }
        $u = $map[(int) $uid];
        $u['stats'] = social_user_stats((int) $uid);
        $u['following'] = $me ? social_follow_state((int) $me['id'], (int) $uid) : false;
        $u['is_self'] = $me && (int) $me['id'] === (int) $uid;
        $people[] = $u;
    }
}

$files = array();
$fileCount = (int) db_val(db('public'), 'SELECT COUNT(*) FROM files WHERE owner = ? AND deleted = 0 AND is_dir = 0', array($id), 0);
if (!$limited && $tab === 'files') {
    $files = db_all(db('public'), 'SELECT * FROM files WHERE owner = ? AND deleted = 0 AND is_dir = 0 ORDER BY id DESC LIMIT 24', array($id));
    foreach ($files as $i => $f) {
        $f['scope'] = 'public';
        $f['owner_id'] = (int) $f['owner'];
        $f['kind'] = file_kind($f['name'], $f['mime']);
        $files[$i] = $f;
    }
}

render_view('profile', array(
    'title' => social_user_display($user) . ' 的主页',
    'user' => $user,
    'me' => $me,
    'stats' => $stats,
    'tab' => $tab,
    'limited' => $limited,
    'is_self' => $isSelf,
    'following' => $following,
    'articles' => $articles,
    'people' => $people,
    'files' => $files,
    'file_count' => $fileCount,
), $me ? 'app' : 'guest');
