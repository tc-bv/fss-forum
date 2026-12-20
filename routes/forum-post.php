<?php

$me = current_user();
$id = (int) query('id', 0);
$thread = forum_thread_row($id);
if (!$thread || !forum_can_view($thread, $me)) {
    render_view('error', array('title' => '帖子不存在', 'code' => 404, 'message' => '这个帖子不存在、已被删除，或你没有查看权限。'), $me ? 'app' : 'guest');
    exit;
}
forum_inc_views($id);
$thread['views'] = (int) $thread['views'] + 1;

$replyPage = max(1, (int) query('page', 1));
$replyPer = cfg_int('reply_page_size', 10, 5, 100);
$replyOrder = cfg_choice('reply_order', 'stack', array('stack', 'queue'));
$replyTotal = forum_reply_count($id);
$replyPages = max(1, (int) ceil($replyTotal / $replyPer));
$replyPage = min($replyPage, $replyPages);
$replies = forum_reply_list($id, $replyPer, ($replyPage - 1) * $replyPer, $replyOrder);
$userIds = array((int) $thread['author_id']);
foreach ($replies as $r) {
    $userIds[] = (int) $r['user_id'];
}
$users = social_users_map($userIds);
$author = isset($users[(int) $thread['author_id']]) ? $users[(int) $thread['author_id']] : null;
foreach ($replies as $i => $r) {
    $replies[$i]['user'] = isset($users[(int) $r['user_id']]) ? $users[(int) $r['user_id']] : null;
}
$authorThreads = forum_thread_list_by_author((int) $thread['author_id'], $me, 4, (int) $thread['id']);
$latestThreads = $authorThreads ? array() : forum_thread_list('', 5, 0, $me);

render_view('forum_post', array(
    'title' => $thread['title'],
    'me' => $me,
    'thread' => $thread,
    'author' => $author,
    'replies' => $replies,
    'reply_page' => $replyPage,
    'reply_pages' => $replyPages,
    'reply_total' => $replyTotal,
    'reply_order' => $replyOrder,
    'can_manage' => forum_can_manage($thread, $me),
    'can_edit' => forum_can_edit($thread, $me),
    'can_reply' => $me && forum_can_view($thread, $me) && (int) $thread['locked'] !== 1,
    'sticky_max' => forum_sticky_max($me),
    'copy_text' => $thread['title'] . "\n\n" . $thread['content'],
    'oi_attachments' => ND_OI_EDITION ? oi_attachment_rows('forum', (int) $thread['id']) : array(),
    'share_link' => social_share_current('forum', (int) $thread['id'], $me ? (int) $me['id'] : 0),
    'author_threads' => $authorThreads,
    'latest_threads' => $latestThreads,
    'extra_css' => array('forum.css'),
    'need_math' => true,
), $me ? 'app' : 'guest');
