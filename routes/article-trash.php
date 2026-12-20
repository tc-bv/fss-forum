<?php

require_login();
$me = current_user();
$rows = article_list_my((int) $me['id'], true);
$items = array();
foreach ($rows as $a) {
    $a['excerpt'] = md_plain($a['content'], 140);
    $items[] = $a;
}
render_view('article_trash', array(
    'title' => '文章回收站',
    'items' => $items,
    'me' => $me,
));
