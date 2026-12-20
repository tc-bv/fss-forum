<?php

require_login();
$me = current_user();
$rows = article_list_my((int) $me['id'], false);
$items = array();
foreach ($rows as $a) {
    $a['like_count'] = article_like_count((int) $a['id']);
    $a['reply_count'] = article_reply_count((int) $a['id']);
    $a['excerpt'] = md_plain($a['content'], 140);
    $items[] = $a;
}
render_view('my_articles', array(
    'title' => '我的文章',
    'items' => $items,
    'me' => $me,
));
