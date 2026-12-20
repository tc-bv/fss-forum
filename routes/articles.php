<?php

$me = current_user();
$q = trim((string) query('q', ''));
$page = max(1, (int) query('page', 1));
$per = cfg_int('article_page_size', 10, 5, 50);
$total = article_count_public($me, $q);
$items = article_list_public($me, $per, ($page - 1) * $per, $q);
$authorIds = array();
foreach ($items as $a) {
    $authorIds[] = (int) $a['author_id'];
}
$authors = social_users_map($authorIds);
$stats = article_author_stats_map($authorIds);
$posts = array();
foreach ($items as $a) {
    $author = isset($authors[(int) $a['author_id']]) ? $authors[(int) $a['author_id']] : null;
    if (!$author || !empty($author['deleted_at'])) {
        continue;
    }
    $a['excerpt'] = md_plain($a['content'], 150);
    $a['like_count'] = article_like_count((int) $a['id']);
    $a['reply_count'] = article_reply_count((int) $a['id']);
    $a['author'] = $author;
    $a['author_stats'] = isset($stats[(int) $a['author_id']]) ? $stats[(int) $a['author_id']] : array();
    $posts[] = $a;
}

render_view('articles', array(
    'title' => '文章广场',
    'me' => $me,
    'posts' => $posts,
    'q' => $q,
    'page' => $page,
    'pages' => max(1, (int) ceil($total / $per)),
    'total' => $total,
), $me ? 'app' : 'guest');
