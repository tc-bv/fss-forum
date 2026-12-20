<?php

require dirname(dirname(__DIR__)) . '/config/config.php';
require ND_APP . '/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(array('ok' => false, 'error' => 'Method Not Allowed'), 405);
}
$me = current_user();
if (!$me) {
    json_out(array('ok' => false, 'error' => '请先登录'), 401);
}
csrf_check();

$uid = (int) $me['id'];
$to = (int) post('to', 0);
$attachment = (int) post('attachment', 0);
$mode = (string) post('mode', 'link') === 'direct' ? 'direct' : 'link';
$desc = (string) post('desc', '');
$note = (string) post('note', '');

if ($to <= 0 || $to === $uid || !im_user($to)) {
    json_out(array('ok' => false, 'error' => '联系人不存在'), 404);
}
if (im_is_blocked($uid, $to)) {
    json_out(array('ok' => false, 'error' => '当前会话已被拉黑，无法发送文件'), 403);
}
$att = im_attachment_get($attachment);
if (!$att || (int) $att['owner_id'] !== $uid || (int) $att['message_id'] > 0) {
    json_out(array('ok' => false, 'error' => '附件不存在或已经发送'), 422);
}

$saved = im_attachment_to_netdisk($uid, $to, $attachment, $desc, $mode);
if (isset($saved['error'])) {
    json_out(array('ok' => false, 'error' => $saved['error']), 422);
}
$file = $saved['file'];
$row = im_send($uid, $to, $note, client_ip(), $attachment, true);
if (!$row) {
    json_out(array('ok' => false, 'error' => '文件已保存到网盘，但私信发送失败；请重试或手动分享'), 502);
}
json_out(array(
    'ok' => true,
    'mode' => $mode,
    'message' => im_message_public($row, $uid),
    'file' => array(
        'id' => (int) $file['id'],
        'name' => (string) $file['name'],
        'title' => trim((string) $file['title']) !== '' ? (string) $file['title'] : (string) $file['name'],
        'description' => (string) $file['description'],
        'mode' => $mode,
        'url' => (string) $saved['url'],
    ),
    'unread' => im_unread_total($uid),
));
