<?php

require_login();
$me = current_user();
$isPrivate = (int) $me['is_private'] === 1;
$publicToday = $isPrivate ? privacy_article_daily_count((int) $me['id']) : 0;
$publicLeft = max(0, privacy_daily_post_limit() - $publicToday);
$id = (int) query('id', 0);
$article = $id > 0 ? article_row($id) : null;
$oiAttachAllowed = $id <= 0 || ($article && (int) $article['author_id'] === (int) $me['id']);
if ($id > 0) {
    if (!$article) {
        render_view('error', array('title' => '文章不存在', 'code' => 404, 'message' => '这篇文章不存在或已被删除。'));
        exit;
    }
    if (!article_can_edit($article, $me)) {
        render_view('error', array('title' => '无权编辑', 'code' => 403, 'message' => '只有作者或 InitUser 可以编辑这篇文章。'));
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $title = trim((string) post('title'));
    $content = (string) post('content');
    $visibility = (string) post('visibility', $isPrivate ? 'private' : 'public');
    $tags = article_tags_input((string) post('tags'));
    $allowReply = bool_post('allow_reply') ? 1 : 0;
    $oiFiles = isset($_POST['oi_files']) && is_array($_POST['oi_files']) ? $_POST['oi_files'] : array();
    $wasPublic = $article && $article['visibility'] === 'public';

    if (!article_visibility_ok($visibility)) {
        $visibility = $isPrivate ? 'private' : 'public';
    }
    if ($isPrivate && $visibility === 'public' && !$wasPublic && $publicLeft <= 0) {
        flash('error', '隐私用户每天最多发布 ' . privacy_daily_post_limit() . ' 篇公开文章，今天已经用完，可以保存为登录可见或私有。');
    } elseif ($title === '' || mb_strlen($title, 'UTF-8') > 120) {
        flash('error', '标题需要 1-120 个字');
    } elseif (trim($content) === '' || mb_strlen($content, 'UTF-8') > 100000) {
        flash('error', '正文需要 1-100000 个字');
    } elseif ($id > 0) {
        article_update($id, $title, $content, $tags, $visibility, $allowReply);
        if (ND_OI_EDITION && $oiAttachAllowed) {
            oi_attachment_save('article', $id, $oiFiles, (int) $me['id']);
        }
        audit('article_update', 'article', $id, $title);
        flash('success', '文章已更新');
        $__row = article_row($id);
        redirect(url('article', $__row ? array('t' => (string) $__row['token']) : array('id' => $id)));
    } else {
        $id = article_create((int) $me['id'], $title, $content, $tags, $visibility, $allowReply);
        if (ND_OI_EDITION) {
            oi_attachment_save('article', $id, $oiFiles, (int) $me['id']);
        }
        audit('article_create', 'article', $id, $title);
        flash('success', '文章已发布');
        $__row = article_row($id);
        redirect(url('article', $__row ? array('t' => (string) $__row['token']) : array('id' => $id)));
    }
}

if (!$article) {
    $article = array(
        'id' => 0,
        'title' => '',
        'content' => '',
        'tags' => '',
        'visibility' => $isPrivate ? 'private' : 'public',
        'allow_reply' => 1,
    );
}

render_view('article_edit', array(
    'title' => $id > 0 ? '编辑文章' : '写文章',
    'article' => $article,
    'me' => $me,
    'is_new' => $id <= 0,
    'is_private' => $isPrivate,
    'public_today' => $publicToday,
    'public_left' => $publicLeft,
    'public_limit' => privacy_daily_post_limit(),
    'oi_candidates' => ND_OI_EDITION ? oi_attachment_candidates((int) $me['id']) : array(),
    'oi_selected' => ND_OI_EDITION && $id > 0 ? oi_attachment_ids('article', $id) : array(),
    'oi_can_attach' => $oiAttachAllowed,
));
