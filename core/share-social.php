<?php

require dirname(__DIR__) . '/config/config.php';
require ND_APP . '/bootstrap.php';

$token = trim((string) query('t', ''));
$share = social_share_by_token($token);
if (!$share) {
    render_view('error', array(
        'title' => '分享链接不存在',
        'code' => 404,
        'message' => '这个分享链接无效，或分享者已经停用了它。',
    ), 'guest');
    exit;
}

if (social_share_expired($share)) {
    render_view('error', array(
        'title' => '分享链接已过期',
        'code' => 410,
        'message' => '这条分享链接已经超过有效期。请向分享者索取新的链接。',
    ), 'guest');
    exit;
}

social_share_hit($share);
$share['hits'] = (int) (isset($share['hits']) ? $share['hits'] : 0) + 1;
$share['last_hit_at'] = now();

$me = current_user();
$kind = (string) $share['kind'];
$targetId = (int) $share['target_id'];
$item = null;
$author = null;
$canonical = '';
$canonicalVisible = false;
$kindLabel = '';
$content = '';
$createdAt = '';

if ($kind === 'article') {
    $item = article_row($targetId);
    if ($item) {
        $author = user_by_id((int) $item['author_id']);
        if (!$author || $author['deleted_at'] !== null) {
            $item = null;
        }
    }
    if ($item) {
        $kindLabel = '文章';
        $content = (string) $item['content'];
        $createdAt = (string) $item['created_at'];
        $canonical = article_share_url($item, false);
        $canonicalVisible = article_can_view($item, $me, false);
    }
} elseif ($kind === 'forum') {
    $item = forum_thread_row($targetId);
    if ($item) {
        $author = user_by_id((int) $item['author_id']);
        if ($author && $author['deleted_at'] !== null) {
            $author = null;
        }
        forum_inc_views($targetId);
        $item['views'] = (int) $item['views'] + 1;
    }
    if ($item) {
        $kindLabel = '帖子';
        $content = (string) $item['content'];
        $createdAt = (string) $item['created_at'];
        $canonical = url('forum/post', array('id' => $targetId));
        $canonicalVisible = forum_can_view($item, $me);
    }
}

if (!$item) {
    render_view('error', array(
        'title' => '内容不可用',
        'code' => 404,
        'message' => '这条分享指向的文章或帖子已经不存在。',
    ), 'guest');
    exit;
}

render_view('share_social', array(
    'title' => (string) $item['title'],
    'share' => $share,
    'kind' => $kind,
    'kind_label' => $kindLabel,
    'item' => $item,
    'author' => $author,
    'content' => $content,
    'created_at' => $createdAt,
    'canonical' => $canonical,
    'canonical_visible' => $canonicalVisible,
    'expires_at' => social_share_expires_text($share),
    'left_text' => social_share_left_text($share),
    'need_math' => true,
), $me ? 'app' : 'guest');
