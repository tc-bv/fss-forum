<?php

require __DIR__ . '/fchat-common.php';

if (fchat_api_method() !== 'GET') {
    json_out(array('ok' => false, 'error' => '只接受 GET'), 405);
}

$channel = fchat_api_channel();
$q = trim((string) query('q', ''));
if ($q === '') {
    json_out(array('ok' => true, 'items' => array(), 'q' => ''));
}

$items = array();
foreach (fchat_search($q, 50, (int) $channel['id']) as $row) {
    $body = trim(preg_replace('/\s+/u', ' ', (string) $row['body']));
    if (mb_strlen($body, 'UTF-8') > 180) {
        $body = mb_substr($body, 0, 180, 'UTF-8') . '…';
    }
    $att = isset($row['attachment_payload']) ? $row['attachment_payload'] : null;
    $author = fchat_message_author($row);
    $items[] = array(
        'id' => (int) $row['id'],
        'guest' => strtoupper(substr((string) $row['guest'], 0, 4)),
        'name' => $author['name'],
        'ip' => (string) $row['ip'],
        'body' => $body,
        'created_at' => (string) $row['created_at'],
        'created_ago' => time_ago((string) $row['created_at']),
        'attachment' => $att,
        'reply_id' => isset($row['reply_to']) ? (int) $row['reply_to'] : 0,
    );
}

json_out(array('ok' => true, 'items' => $items, 'q' => $q, 'channel' => fchat_channel_public($channel)));
