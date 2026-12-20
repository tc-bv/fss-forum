<?php

if (edition_forum()) {
    require ND_ROOT . '/routes/forum-chat.php';
    exit;
}

if (edition_oi()) {
    require ND_ROOT . '/core/discuss.php';
    exit;
}

$stats = stats_summary();
$hide = user_deleted_ids();
$recent = array();
$homeLimit = cfg_int('home_public_limit', 6, 1, 24);
$rows = db_all(db('public'), 'SELECT * FROM files WHERE deleted = 0 AND is_dir = 0 ORDER BY id DESC LIMIT ' . ($homeLimit * 3));
foreach ($rows as $r) {
    if (!fs_owner_visible((int) $r['owner'], $hide)) {
        continue;
    }
    $r['scope'] = 'public';
    $r['owner_id'] = (int) $r['owner'];
    $recent[] = $r;
    if (count($recent) >= $homeLimit) {
        break;
    }
}

$user = current_user();
$notices = notice_active(3);
render_view('home', array(
    'title' => cfg('site_name', 'FSS Hub'),
    'stats' => $stats,
    'recent' => $recent,
    'notices' => $notices,
    'levels' => notice_levels(),
    'user' => $user,
), $user ? 'app' : 'guest');
