<?php

require_login();
csrf_check();
$me = current_user();
$action = (string) post('action');
$id = (int) post('id', 0);
$article = article_row($id, true);

if (!$article) {
    flash('error', '文章不存在');
    redirect(url('articles'));
}

$back = url('article', array('t' => (string) $article['token']));
$canView = article_can_view($article, $me, false);

if ($action === 'like') {
    if (!$canView) {
        flash('error', '没有权限操作这篇文章');
    } else {
        $on = article_like_toggle($id, (int) $me['id']);
        if ($on) {
            social_notify((int) $article['author_id'], (int) $me['id'], 'like', $id, 0);
        }
        flash('success', $on ? '已点赞' : '已取消点赞');
    }
    redirect($back);
}

if ($action === 'reply') {
    $content = trim((string) post('content'));
    $parent = (int) post('parent_id', 0);
    if (!$canView || (int) $article['deleted'] === 1) {
        flash('error', '这篇文章不能回复');
    } elseif (empty($article['allow_reply'])) {
        flash('error', '作者关闭了这篇文章的回复');
    } elseif ($content === '' || mb_strlen($content, 'UTF-8') > 2000) {
        flash('error', '回复需要 1-2000 个字');
    } else {
        $replyId = article_reply_add($id, (int) $me['id'], $parent, $content);
        social_notify((int) $article['author_id'], (int) $me['id'], 'reply', $id, $replyId);
        if ($parent > 0) {
            $parentRow = article_reply_row($parent);
            if ($parentRow && (int) $parentRow['user_id'] !== (int) $me['id']) {
                social_notify((int) $parentRow['user_id'], (int) $me['id'], 'reply', $id, $replyId);
            }
        }
        flash('success', '回复已发布');
    }
    $replyPer = cfg_int('reply_page_size', 10, 5, 100);
    $replyOrder = cfg_choice('reply_order', 'stack', array('stack', 'queue'));
    $replyTotal = article_reply_count($id);
    $targetPage = $replyOrder === 'queue' ? max(1, (int) ceil($replyTotal / $replyPer)) : 1;
    $target = url('article', array('t' => (string) $article['token'], 'page' => $targetPage > 1 ? $targetPage : null));
    redirect($target . '#reply-' . (isset($replyId) ? (int) $replyId : '') );
}

if ($action === 'reply_delete') {
    $reply = article_reply_row((int) post('reply_id', 0));
    if (!$reply || (int) $reply['article_id'] !== $id) {
        flash('error', '回复不存在');
    } elseif ((int) $reply['user_id'] !== (int) $me['id'] && !article_can_edit($article, $me)) {
        flash('error', '没有权限删除这条回复');
    } else {
        article_reply_delete((int) $reply['id']);
        flash('success', '回复已删除');
    }
    redirect($back . '#replies');
}

if ($action === 'share_create') {
    if (!article_can_edit($article, $me) || (int) $article['deleted'] === 1) {
        flash('error', '没有权限操作这篇文章');
    } elseif (social_share_create('article', $id, (int) post('days', 7), (int) $me['id'])) {
        audit('article_share', 'article', $id, '生成分享链接');
        flash('success', (int) post('days', 7) === 0 ? '永久分享链接已生成' : '分享链接已生成，到期后自动失效');
    } else {
        flash('error', '分享链接生成失败');
    }
    redirect($back);
}

if ($action === 'share_revoke') {
    if (!article_can_edit($article, $me)) {
        flash('error', '没有权限操作这篇文章');
    } else {
        social_share_revoke('article', $id, (int) $me['id']);
        audit('article_share_revoke', 'article', $id, '停用分享链接');
        flash('success', '分享链接已停用');
    }
    redirect($back);
}

if ($action === 'share') {
    if (!article_can_edit($article, $me)) {
        flash('error', '没有权限操作这篇文章');
    } else {
        article_token($article);
        db_run(social_db(), 'UPDATE articles SET shared = 1 WHERE id = ?', array($id));
        flash('success', '分享链接已就绪');
    }
    redirect($back);
}

if ($action === 'delete') {
    if (!article_can_delete($article, $me)) {
        flash('error', '没有权限删除这篇文章');
    } else {
        article_delete($id, false);
        audit('article_delete', 'article', $id, $article['title']);
        flash('success', '文章已移入回收站');
    }
    redirect(url('articles/mine'));
}

if ($action === 'restore') {
    if (!article_can_edit($article, $me)) {
        flash('error', '没有权限恢复这篇文章');
    } else {
        article_restore($id);
        flash('success', '文章已恢复');
    }
    redirect(url('articles/trash'));
}

if ($action === 'purge') {
    if (!is_init($me)) {
        flash('error', '只有 InitUser 可以彻底删除文章');
    } else {
        article_delete($id, true);
        audit('article_purge', 'article', $id, $article['title']);
        flash('success', '文章已彻底删除');
    }
    redirect(url('articles/trash'));
}

redirect($back);
