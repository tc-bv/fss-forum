<?php

require_login();
$me = current_user();
if (!forum_can_create($me)) {
    render_view('error', array('title' => '无法发帖', 'code' => 403, 'message' => '当前账号不能发布帖子。'));
    exit;
}

$stickyMax = forum_sticky_max($me);
$isPrivate = (int) $me['is_private'] === 1;
$publicToday = $isPrivate ? forum_public_daily_count((int) $me['id']) : 0;
$publicLimit = privacy_daily_post_limit();
$publicLeft = $isPrivate ? max(0, $publicLimit - $publicToday) : -1;
$error = '';
$title = '';
$content = '';
$sticky = 2;
$visibility = ($isPrivate && $publicLeft <= 0) ? 'private' : 'read';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $title = trim((string) post('title'));
    $content = (string) post('content');
    $sticky = forum_sticky_value((int) post('sticky', 2), $me);
    $visibility = (string) post('visibility', 'read');
    $oiFiles = isset($_POST['oi_files']) && is_array($_POST['oi_files']) ? $_POST['oi_files'] : array();
    if (!forum_visibility_ok($visibility)) {
        $visibility = 'read';
    }

    if ($title === '' || mb_strlen($title, 'UTF-8') > 120) {
        $error = '标题需要 1-120 个字';
    } elseif (trim($content) === '' || mb_strlen($content, 'UTF-8') > 100000) {
        $error = '正文需要 1-100000 个字';
    } elseif ($isPrivate && $visibility !== 'private' && $publicLeft <= 0) {
        $error = '隐私用户每天最多发布 ' . $publicLimit . ' 个公开帖子，今天已经用完；可以先存为不公开。';
    } else {
        $id = forum_create_thread((int) $me['id'], $title, $content, $sticky, $visibility);
        if (ND_OI_EDITION) {
            oi_attachment_save('forum', $id, $oiFiles, (int) $me['id']);
        }
        audit('forum_thread_create', 'forum_thread', $id, $title . ' (' . $visibility . ')');
        flash('success', '帖子已发布');
        redirect(url('forum/post', array('id' => $id)));
    }
}

render_view('forum_new', array(
    'title' => '发帖',
    'me' => $me,
    'error' => $error,
    'thread_title' => $title,
    'thread_content' => $content,
    'sticky' => $sticky,
    'sticky_max' => $stickyMax,
    'visibility' => $visibility,
    'visibility_options' => forum_visibility_options(),
    'is_private' => $isPrivate,
    'public_today' => $publicToday,
    'public_left' => $publicLeft,
    'public_limit' => $publicLimit,
    'oi_candidates' => ND_OI_EDITION ? oi_attachment_candidates((int) $me['id']) : array(),
    'oi_selected' => array(),
    'oi_can_attach' => true,
    'extra_css' => array('forum.css'),
    'extra_js' => array('forum-editor.js'),
    'need_math' => true,
));
