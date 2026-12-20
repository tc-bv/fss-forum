<?php

$me = current_user();
$q = trim((string) query('q', ''));
$page = max(1, (int) query('page', 1));
$per = cfg_int('people_page_size', 18, 6, 100);
$total = social_people_count($q);
$rows = social_people($q, $per, ($page - 1) * $per);
$people = array();
foreach ($rows as $u) {
    $u['stats'] = social_user_stats((int) $u['id']);
    $u['following'] = $me ? social_follow_state((int) $me['id'], (int) $u['id']) : false;
    $u['is_self'] = $me && (int) $me['id'] === (int) $u['id'];
    $people[] = $u;
}
render_view('people', array(
    'title' => '社区成员',
    'me' => $me,
    'people' => $people,
    'q' => $q,
    'page' => $page,
    'pages' => max(1, (int) ceil($total / $per)),
    'total' => $total,
), $me ? 'app' : 'guest');
