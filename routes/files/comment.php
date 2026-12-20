<?php

require ND_APP . '/stream.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(url('files'));
}
csrf_check();

$me = current_user();
$action = (string) post('action');
$fileId = (int) post('id', 0);
$file = fs_row($fileId);
if (!$file || (int) $file['is_dir'] === 1) {
    flash('error', '文件不存在');
    redirect(url('files'));
}
$back = url('file/view', array('id' => $fileId)) . '#comments';

if (!fs_can_view($file, $me)) {
    flash('error', '没有权限访问这个文件');
    redirect($back);
}

if ($action === 'comment') {
    if (nd_stream_needs_pw($file, $me)) {
        flash('error', '请先解锁下载密码再参与讨论');
        redirect($back);
    }
    $content = trim((string) post('content'));
    if ($content === '' || mb_strlen($content, 'UTF-8') > 1000) {
        flash('error', '评论需要 1-1000 个字');
        redirect($back);
    }
    $commentId = file_comment_add($fileId, (int) $me['id'], $content);
    social_notify((int) $file['owner_id'], (int) $me['id'], 'file_comment', 0, 0, $fileId);
    audit('file_comment', 'file', $fileId, '评论 #' . $commentId);
    flash('success', '评论已发布');
    redirect($back);
}

if ($action === 'comment_delete') {
    $comment = file_comment_row((int) post('comment_id', 0));
    if (!$comment || (int) $comment['file_id'] !== $fileId) {
        flash('error', '评论不存在');
        redirect($back);
    }
    if (!file_comment_can_delete($comment, $file, $me)) {
        flash('error', '没有权限删除这条评论');
        redirect($back);
    }
    file_comment_delete((int) $comment['id']);
    audit('file_comment_delete', 'file', $fileId, '删除评论 #' . (int) $comment['id']);
    flash('success', '评论已删除');
    redirect($back);
}

flash('error', '未知操作');
redirect($back);
