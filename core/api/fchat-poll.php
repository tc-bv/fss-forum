<?php

require __DIR__ . '/fchat-common.php';

if (fchat_api_method() !== 'GET') {
    json_out(array('ok' => false, 'error' => '只接受 GET'), 405);
}

$after = max(0, (int) query('after', 0));
$before = max(0, (int) query('before', 0));
$event = max(0, (int) query('event', 0));
$limit = (int) query('limit', 0);
$limit = $limit > 0 ? max(1, min(200, $limit)) : 0;
$channel = fchat_api_channel();
$channelId = (int) $channel['id'];

$items = array();
$hasMore = false;
if ($before > 0) {
    $pageLimit = $limit ?: 50;
    $rows = fchat_before($before, $pageLimit, $channelId);
    $hasMore = count($rows) >= $pageLimit;
    foreach ($rows as $row) {
        $items[] = fchat_payload_decorated($row);
    }
} else {
    $pageLimit = $limit ?: ($after > 0 ? 100 : 40);
    $rows = $after > 0 ? fchat_after($after, $pageLimit, $channelId) : fchat_latest($pageLimit, $channelId);
    $hasMore = count($rows) >= $pageLimit;
    foreach ($rows as $row) {
        $items[] = fchat_payload_decorated($row);
    }
}

$events = fchat_events_after($event, 200, $channelId);
$eventItems = array();
foreach ($events as $ev) {
    $eventItems[] = array(
        'id' => (int) $ev['id'],
        'kind' => (string) $ev['kind'],
        'message_id' => (int) $ev['message_id'],
        'channel_id' => isset($ev['channel_id']) ? (int) $ev['channel_id'] : $channelId,
    );
}

json_out(array(
    'ok' => true,
    'items' => $items,
    'has_more' => $hasMore ? 1 : 0,
    'last' => fchat_last_id($channelId),
    'channel' => fchat_channel_public($channel),
    'events' => $eventItems,
    'last_event' => fchat_last_event_id($channelId),
));
