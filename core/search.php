<?php

require dirname(__DIR__) . '/config/config.php';
require ND_APP . '/bootstrap.php';

require_login();
$me = current_user();
$q = trim((string) query('q', ''));
$tab = (string) query('tab', 'all');
if (!in_array($tab, array('all', 'files', 'articles', 'forum'), true)) {
    $tab = 'all';
}
$files = array();
$articles = array();
$threads = array();
if ($q !== '') {
    if ($tab === 'all' || $tab === 'files') {
        $files = nd_search_files($q, $me, 120);
    }
    if ($tab === 'all' || $tab === 'articles' || $tab === 'forum') {
        $social = nd_search_social($q, $me, 40);
        $articles = $social['articles'];
        $threads = $social['threads'];
    }
}
render_view('search', array(
    'title' => $q === '' ? '搜索' : ('搜索：' . $q),
    'q' => $q,
    'tab' => $tab,
    'files' => $files,
    'articles' => $articles,
    'threads' => $threads,
    'me' => $me,
));
