<?php

require_login();
$me = current_user();
$page = max(1, (int) query('page', 1));
$per = cfg_int('feed_page_size', 15, 5, 100);
$total = article_feed_count($me);
$pages = max(1, (int) ceil($total / $per));
$page = min($page, $pages);
$rows = article_list_feed($me, $per, ($page - 1) * $per);
$ids = array();
foreach ($rows as $a) {
    $ids[] = (int) $a['author_id'];
}
$authors = social_users_map($ids);
$stats = article_author_stats_map($ids);
$items = array();
foreach ($rows as $a) {
    $author = isset($authors[(int) $a['author_id']]) ? $authors[(int) $a['author_id']] : null;
    if (!$author || !empty($author['deleted_at'])) {
        continue;
    }
    $a['author'] = $author;
    $a['author_stats'] = isset($stats[(int) $a['author_id']]) ? $stats[(int) $a['author_id']] : array();
    $a['excerpt'] = md_plain($a['content'], 160);
    $a['like_count'] = article_like_count((int) $a['id']);
    $a['reply_count'] = article_reply_count((int) $a['id']);
    $items[] = $a;
}

$followingIds = social_following_ids((int) $me['id']);
$suggest = array();
foreach (social_people('', 30, 0) as $u) {
    if ((int) $u['id'] === (int) $me['id'] || in_array((int) $u['id'], $followingIds, true)) {
        continue;
    }
    $u['stats'] = social_user_stats((int) $u['id']);
    $u['following'] = false;
    $u['is_self'] = false;
    $suggest[] = $u;
    if (count($suggest) >= 4) {
        break;
    }
}

render_view('feed', array(
    'title' => '关注动态',
    'me' => $me,
    'items' => $items,
    'suggest' => $suggest,
    'page' => $page,
    'pages' => $pages,
    'total' => $total,
));
