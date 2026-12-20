<?php

require_login();
$me = current_user();
$id = (int) query('id', 0);
$thread = forum_thread_row($id);
if (!$thread || !forum_can_view($thread, $me)) {
    render_view('error', array('title' => '帖子不存在', 'code' => 404, 'message' => '这个帖子不存在、已被删除，或你没有查看权限。'));
    exit;
}
if (!forum_can_edit($thread, $me)) {
    render_view('error', array('title' => '无权编辑', 'code' => 403, 'message' => '只有楼主、登录成员（公开编辑帖）或管理员可以编辑这个帖子。'));
    exit;
}

$canManage = forum_can_manage($thread, $me);
$stickyMax = forum_sticky_max($me);
$isPrivate = (int) $me['is_private'] === 1;
$publicToday = $isPrivate ? forum_public_daily_count((int) $me['id']) : 0;
$publicLimit = privacy_daily_post_limit();
$publicLeft = $isPrivate ? max(0, $publicLimit - $publicToday) : -1;
$error = '';
$title = (string) $thread['title'];
$content = (string) $thread['content'];
$sticky = (int) $thread['sticky'];
$visibility = forum_visibility($thread);
$oiAttachAllowed = (int) $thread['author_id'] === (int) $me['id'] || forum_visibility($thread) === 'edit';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $title = trim((string) post('title'));
    $content = (string) post('content');
    $oiFiles = isset($_POST['oi_files']) && is_array($_POST['oi_files']) ? $_POST['oi_files'] : array();
    if ($canManage) {
        $sticky = forum_sticky_value((int) post('sticky', $sticky), $me);
        $newVisibility = (string) post('visibility', $visibility);
        if (forum_visibility_ok($newVisibility)) {
            $visibility = $newVisibility;
        }
    }

    $wasPublic = forum_visibility($thread) !== 'private';
    if ($title === '' || mb_strlen($title, 'UTF-8') > 120) {
        $error = '标题需要 1-120 个字';
    } elseif (trim($content) === '' || mb_strlen($content, 'UTF-8') > 100000) {
        $error = '正文需要 1-100000 个字';
    } elseif ($canManage && $isPrivate && !$wasPublic && $visibility !== 'private' && $publicLeft <= 0) {
        $error = '隐私用户每天最多发布 ' . $publicLimit . ' 个公开帖子，今天已经用完。';
    } else {
        forum_update_thread($id, $title, $content, $visibility, $sticky);
        if (ND_OI_EDITION && $oiAttachAllowed) {
            oi_attachment_save('forum', $id, $oiFiles, (int) $me['id']);
        }
        audit('forum_thread_update', 'forum_thread', $id, $title);
        flash('success', '帖子已保存');
        redirect(url('forum/post', array('id' => $id)));
    }
}

render_view('forum_edit', array(
    'title' => '编辑帖子',
    'me' => $me,
    'thread' => $thread,
    'error' => $error,
    'thread_title' => $title,
    'thread_content' => $content,
    'sticky' => $sticky,
    'sticky_max' => $stickyMax,
    'visibility' => $visibility,
    'visibility_options' => forum_visibility_options(),
    'can_manage' => $canManage,
    'is_private' => $isPrivate,
    'public_today' => $publicToday,
    'public_left' => $publicLeft,
    'public_limit' => $publicLimit,
    'oi_candidates' => ND_OI_EDITION ? oi_attachment_candidates((int) $me['id']) : array(),
    'oi_selected' => ND_OI_EDITION ? oi_attachment_ids('forum', $id) : array(),
    'oi_can_attach' => $oiAttachAllowed,
    'extra_css' => array('forum.css'),
    'extra_js' => array('forum-editor.js'),
    'need_math' => true,
));
