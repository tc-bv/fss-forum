<?php

if (!function_exists('current_user')) {
    require dirname(__DIR__) . '/config/config.php';
    require ND_APP . '/bootstrap.php';
}

$GLOBALS['nd_page_key'] = 'discuss';
$me = current_user();
$__discussBack = edition_oi() ? url('home') : url('discuss');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$me) {
        flash('error', '登录后才能发言');
        redirect(url('login'));
    }
    csrf_check();
    $action = (string) post('action', 'post');
    if ($action === 'delete') {
        if (discuss_delete((int) post('id'), (int) $me['id'], (int) $me['id'] === 1 || is_admin($me))) {
            flash('success', '消息已删除');
        } else {
            flash('error', '不能删除这条消息');
        }
        redirect($__discussBack);
    }
    $id = discuss_add((int) $me['id'], (string) post('body'), (int) post('reply_to'));
    if ($id <= 0) {
        flash('error', '消息不能为空');
    }
    redirect($__discussBack . '#m' . $id);
}

$messages = discuss_latest(60);
$count = discuss_count();
$today = discuss_today_count();
$participants = array();
foreach (db_all(social_db(), 'SELECT user_id, MAX(id) AS last_id FROM public_messages WHERE deleted = 0 GROUP BY user_id ORDER BY last_id DESC LIMIT 12') as $row) {
    $u = user_by_id((int) $row['user_id']);
    if ($u) {
        $participants[] = $u;
    }
}

render_view('discuss', array(
    'title' => '公共讨论区',
    'me' => $me,
    'messages' => $messages,
    'message_count' => $count,
    'today_count' => $today,
    'participants' => $participants,
), $me ? 'app' : 'guest');
