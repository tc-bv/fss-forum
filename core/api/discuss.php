<?php

require dirname(dirname(__DIR__)) . '/config/config.php';
require ND_APP . '/bootstrap.php';

header('Cache-Control: no-store');
$me = current_user();
if (!$me) {
    json_out(array('ok' => false, 'error' => '请先登录'), 401);
}

$uid = (int) $me['id'];
$admin = (int) $uid === 1 || is_admin($me);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) post('action', 'post');
    if ($action === 'delete') {
        $id = (int) post('id');
        if (!discuss_delete($id, $uid, $admin)) {
            json_out(array('ok' => false, 'error' => '不能删除这条消息'), 403);
        }
        json_out(array('ok' => true, 'id' => $id));
    }

    $body = (string) post('body');
    if (trim($body) === '') {
        json_out(array('ok' => false, 'error' => '消息不能为空'), 422);
    }
    $id = discuss_add($uid, $body, (int) post('reply_to'));
    if ($id <= 0) {
        json_out(array('ok' => false, 'error' => '发送失败'), 500);
    }
    $row = discuss_row($id);
    $rows = discuss_decorate(array($row));
    json_out(array(
        'ok' => true,
        'id' => $id,
        'html' => discuss_render_message($rows[0], $me),
        'count' => discuss_count(),
    ));
}

$after = max(0, (int) query('after', 0));
$before = max(0, (int) query('before', 0));
if ($before > 0) {
    $rows = discuss_before($before, 50);
    $items = array();
    foreach ($rows as $r) {
        $items[] = array('id' => (int) $r['id'], 'html' => discuss_render_message($r, $me));
    }
    json_out(array('ok' => true, 'items' => $items, 'has_more' => count($rows) >= 50));
}

$rows = discuss_after($after, 60);
$items = array();
foreach ($rows as $r) {
    $items[] = array('id' => (int) $r['id'], 'html' => discuss_render_message($r, $me));
}
json_out(array(
    'ok' => true,
    'items' => $items,
    'count' => discuss_count(),
));
