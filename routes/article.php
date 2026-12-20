<?php

$me = current_user();
$token = trim((string) query('t', ''));
$article = null;
$viaToken = false;
if ($token !== '') {
    $article = article_by_token($token);
    $viaToken = $article !== null;
}
if (!$article) {
    $article = article_row((int) query('id', 0));
}

if (!$article) {
    render_view('error', array('title' => '文章不存在', 'code' => 404, 'message' => '这篇文章不存在或已被删除。'));
    exit;
}

if (!article_can_view($article, $me, $viaToken)) {
    if (!$me) {
        $_SESSION['_after_login'] = url('article', array('t' => (string) $article['token']));
        flash('error', '登录后才能阅读这篇文章');
        redirect(url('login'));
    }
    render_view('error', array('title' => '无权阅读', 'code' => 403, 'message' => '这篇文章仅作者可见，或者需要登录后阅读。'));
    exit;
}

$seen = isset($_SESSION['seen_article']) ? $_SESSION['seen_article'] : array();
if (empty($seen[(int) $article['id']])) {
    article_view_inc((int) $article['id']);
    $_SESSION['seen_article'][(int) $article['id']] = 1;
}

$author = user_by_id((int) $article['author_id']);
if (!$author || $author['deleted_at'] !== null) {
    render_view('error', array('title' => '文章不可用', 'code' => 404, 'message' => '作者已注销，文章不再展示。'));
    exit;
}
$replyPage = max(1, (int) query('page', 1));
$replyPer = cfg_int('reply_page_size', 10, 5, 100);
$replyOrder = cfg_choice('reply_order', 'stack', array('stack', 'queue'));
$replyTotal = article_reply_count((int) $article['id']);
$replyPages = max(1, (int) ceil($replyTotal / $replyPer));
$replyPage = min($replyPage, $replyPages);
$replies = article_replies((int) $article['id'], $replyPer, ($replyPage - 1) * $replyPer, $replyOrder);
$replyUserIds = array();
foreach ($replies as $r) {
    $replyUserIds[] = (int) $r['user_id'];
}
$replyMap = array();
$missingParents = array();
foreach ($replies as $r) {
    $replyMap[(int) $r['id']] = $r;
    if ((int) $r['parent_id'] > 0) {
        $missingParents[] = (int) $r['parent_id'];
    }
}
foreach (article_reply_rows($missingParents) as $pid => $pr) {
    if (!isset($replyMap[$pid])) {
        $replyMap[$pid] = $pr;
        $replyUserIds[] = (int) $pr['user_id'];
    }
}
$replyUsers = social_users_map($replyUserIds);
$replyAuthorIds = array();
foreach ($replies as $r) {
    if ((int) $r['parent_id'] > 0 && isset($replyMap[(int) $r['parent_id']])) {
        $replyAuthorIds[] = (int) $replyMap[(int) $r['parent_id']]['user_id'];
    }
}
$replyAuthors = social_users_map($replyAuthorIds);

render_view('article', array(
    'title' => $article['title'],
    'article' => $article,
    'author' => $author,
    'author_stats' => $author ? social_user_stats((int) $author['id']) : array(),
    'me' => $me,
    'via_token' => $viaToken,
    'can_edit' => article_can_edit($article, $me),
    'can_delete' => article_can_delete($article, $me),
    'can_interact' => article_can_view($article, $me, false),
    'can_reply' => !empty($article['allow_reply']) && $me && article_can_view($article, $me, false),
    'liked' => $me ? article_liked((int) $article['id'], (int) $me['id']) : false,
    'like_count' => article_like_count((int) $article['id']),
    'replies' => $replies,
    'reply_page' => $replyPage,
    'reply_pages' => $replyPages,
    'reply_total' => $replyTotal,
    'reply_order' => $replyOrder,
    'reply_users' => $replyUsers,
    'reply_map' => $replyMap,
    'reply_authors' => $replyAuthors,
    'share_link' => social_share_current('article', (int) $article['id'], $me ? (int) $me['id'] : 0),
    'related' => article_related($article, $me, 4),
    'copy_text' => $article['title'] . "\n\n" . $article['content'],
    'oi_attachments' => ND_OI_EDITION ? oi_attachment_rows('article', (int) $article['id']) : array(),
    'tags' => article_tags($article['tags']),
    'following' => $me && $author ? social_follow_state((int) $me['id'], (int) $author['id']) : false,
    'need_math' => true,
), $me ? 'app' : 'guest');
