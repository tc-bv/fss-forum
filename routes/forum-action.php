<?php

require_login();
csrf_check();
$me = current_user();
$id = (int) post('id', 0);
$thread = forum_thread_row($id);
if (!$thread || !forum_can_view($thread, $me)) {
    flash('error', '帖子不存在，或你没有操作权限');
    redirect(url('forum'));
}

$action = (string) post('action', '');

if ($action === 'reply') {
    if (!forum_can_view($thread, $me)) {
        flash('error', '你没有回复这个帖子的权限');
        redirect(url('forum'));
    }
    if ((int) $thread['locked'] === 1) {
        flash('error', '帖子已锁定，不能再回复');
        redirect(url('forum/post', array('id' => $id)));
    }
    $content = (string) post('content', '');
    if (trim($content) === '') {
        flash('error', '回复不能为空');
    } elseif (mb_strlen($content, 'UTF-8') > 100000) {
        flash('error', '回复太长了');
    } else {
        $replyId = forum_add_reply($thread, (int) $me['id'], $content);
        audit('forum_reply', 'forum_thread', $id, '回复 #' . $replyId);
        flash('success', '回复已发布');
        $replyPer = cfg_int('reply_page_size', 10, 5, 100);
        $replyOrder = cfg_choice('reply_order', 'stack', array('stack', 'queue'));
        $replyTotal = forum_reply_count($id);
        $targetPage = $replyOrder === 'queue' ? max(1, (int) ceil($replyTotal / $replyPer)) : 1;
        $target = url('forum/post', array('id' => $id, 'page' => $targetPage > 1 ? $targetPage : null));
        redirect($target . '#reply-' . $replyId);
    }
    redirect(url('forum/post', array('id' => $id)) . '#reply');
}

if ($action === 'share_create' || $action === 'share_revoke') {
    if (!forum_can_manage($thread, $me)) {
        flash('error', '只有楼主或管理员可以管理这个帖子的分享链接');
        redirect(url('forum/post', array('id' => $id)));
    }
    if ($action === 'share_create') {
        if (social_share_create('forum', $id, (int) post('days', 7), (int) $me['id'])) {
            audit('forum_share', 'forum_thread', $id, '生成分享链接');
            flash('success', (int) post('days', 7) === 0 ? '永久分享链接已生成' : '分享链接已生成，到期后自动失效');
        } else {
            flash('error', '分享链接生成失败');
        }
    } else {
        social_share_revoke('forum', $id, (int) $me['id']);
        audit('forum_share_revoke', 'forum_thread', $id, '停用分享链接');
        flash('success', '分享链接已停用');
    }
    redirect(url('forum/post', array('id' => $id)));
}

if (!forum_can_manage($thread, $me)) {
    flash('error', forum_visibility($thread) === 'edit' ? '公开编辑帖子没有所有者，只有管理员可以锁定、置顶或删除' : '只有楼主或管理员可以操作这个帖子');
    redirect(url('forum/post', array('id' => $id)));
}

if ($action === 'lock') {
    $locked = (int) $thread['locked'] === 1 ? 0 : 1;
    forum_set_locked($id, $locked);
    audit('forum_lock', 'forum_thread', $id, $locked ? '锁定' : '解除锁定');
    flash('success', $locked ? '帖子已锁定' : '帖子已解除锁定');
    redirect(url('forum/post', array('id' => $id)));
}

if ($action === 'sticky') {
    $raw = (int) post('sticky', 2);
    $max = forum_sticky_max($me);
    if ($raw < 1 || $raw > $max) {
        flash('error', '置顶量需要在 1-' . $max . ' 之间');
    } else {
        forum_set_sticky($id, $raw);
        audit('forum_sticky', 'forum_thread', $id, '置顶量 ' . $raw);
        flash('success', '置顶量已更新');
    }
    redirect(url('forum/post', array('id' => $id)));
}

if ($action === 'delete') {
    forum_delete_thread($id);
    audit('forum_delete', 'forum_thread', $id, (string) $thread['title']);
    flash('success', '帖子已删除');
    redirect(url('forum'));
}

flash('error', '未知操作');
redirect(url('forum/post', array('id' => $id)));
