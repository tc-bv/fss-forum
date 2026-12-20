<?php

require_login();
$me = current_user();
$rows = social_notifications((int) $me['id'], 100);
$actorIds = array();
$articleIds = array();
$fileIds = array();
foreach ($rows as $n) {
    $actorIds[] = (int) $n['actor_id'];
    if ((int) $n['article_id'] > 0) {
        $articleIds[] = (int) $n['article_id'];
    }
    if (isset($n['file_id']) && (int) $n['file_id'] > 0) {
        $fileIds[] = (int) $n['file_id'];
    }
}
$actors = social_users_map($actorIds);
$titles = array();
$articleTokens = array();
foreach (array_unique($articleIds) as $aid) {
    $a = article_row($aid, true);
    if ($a) {
        $titles[(int) $aid] = $a['title'];
        $articleTokens[(int) $aid] = (string) $a['token'];
    }
}
$fileTitles = array();
foreach (array_unique($fileIds) as $fid) {
    $f = fs_row($fid, true);
    if ($f) {
        $fileTitles[(int) $fid] = trim((string) $f['title']) !== '' ? $f['title'] : $f['name'];
    }
}
social_notifications_read((int) $me['id']);
render_view('notifications', array(
    'title' => '通知',
    'rows' => $rows,
    'actors' => $actors,
    'titles' => $titles,
    'article_tokens' => $articleTokens,
    'file_titles' => $fileTitles,
    'me' => $me,
));
