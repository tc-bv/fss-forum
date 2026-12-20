<?php

$me = current_user();
$q = trim((string) query('q', ''));
$page = max(1, (int) query('page', 1));
$per = cfg_int('forum_thread_page_size', 20, 5, 100);
$total = forum_thread_count($q, $me);
$threads = forum_thread_list($q, $per, ($page - 1) * $per, $me);
$authorIds = array();
foreach ($threads as $t) {
    $authorIds[] = (int) $t['last_reply_user_id'];
    $authorIds[] = (int) $t['author_id'];
}
$authors = social_users_map($authorIds);
$items = array();
foreach ($threads as $t) {
    $t['author'] = isset($authors[(int) $t['author_id']]) ? $authors[(int) $t['author_id']] : null;
    $t['last_user'] = isset($authors[(int) $t['last_reply_user_id']]) ? $authors[(int) $t['last_reply_user_id']] : null;
    $items[] = $t;
}

render_view('forum', array(
    'title' => '帖子区',
    'me' => $me,
    'threads' => $items,
    'q' => $q,
    'page' => $page,
    'pages' => max(1, (int) ceil($total / $per)),
    'total' => $total,
    'extra_css' => array('forum.css'),
), $me ? 'app' : 'guest');
