<?php

/**
 * Workerman WebSocket 私信服务。
 * 由 messages.php 在 CLI 下加载：php messages.php start
 */

$imWmDir = ND_ROOT . '/vendor/workerman/' . (PHP_VERSION_ID >= 80000 ? 'workerman-8' : 'workerman');
require_once $imWmDir . '/Autoloader.php';

use Workerman\Worker;

$imPort = im_ws_port();
if ($imPort <= 0 || $imPort > 65535) {
    $imPort = 8282;
}

$worker = new Worker('websocket://0.0.0.0:' . $imPort);
$worker->name = ND_PRODUCT . ' IM';
$worker->count = 1;

$imClients = array();   // uid => array(connection id => connection)
$imConnUser = array();  // connection id => uid
$pubClients = array();  // connection id => connection，公共讨论区订阅者

$imSend = function ($connection, $payload) {
    if ($connection && is_object($connection)) {
        $connection->send(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
};

$pubBroadcast = function ($payload) use (&$pubClients, $imSend) {
    foreach ($pubClients as $connection) {
        $imSend($connection, $payload);
    }
};

$imSendUid = function ($uid, $payload) use (&$imClients, $imSend) {
    $uid = (int) $uid;
    if (!isset($imClients[$uid])) {
        return;
    }
    foreach ($imClients[$uid] as $connection) {
        $imSend($connection, $payload);
    }
};

$imOnline = function () use (&$imClients) {
    $ids = array_keys($imClients);
    sort($ids);
    return array_map('intval', $ids);
};

$imMessagePayload = function ($row) {
    return im_message_public($row, 0);
};

$worker->onWorkerStart = function () {
    date_default_timezone_set(defined('ND_TIMEZONE') ? ND_TIMEZONE : 'Asia/Shanghai');
    db_init();
};

$worker->onMessage = function ($connection, $raw) use (&$imClients, &$imConnUser, &$pubClients, $imSend, $imSendUid, $imOnline, $imMessagePayload, $pubBroadcast) {
    $data = json_decode((string) $raw, true);
    if (!is_array($data)) {
        $imSend($connection, array('type' => 'error', 'message' => '无法识别的消息格式'));
        return;
    }
    $type = isset($data['type']) ? (string) $data['type'] : '';

    if ($type === 'auth') {
        $uid = im_token_verify(isset($data['token']) ? $data['token'] : '');
        if ($uid <= 0 || !im_user($uid)) {
            $imSend($connection, array('type' => 'auth_fail', 'message' => '登录凭据已过期，请刷新页面'));
            $connection->close();
            return;
        }
        $imConnUser[$connection->id] = $uid;
        if (!isset($imClients[$uid])) {
            $imClients[$uid] = array();
        }
        $imClients[$uid][$connection->id] = $connection;
        $pubClients[$connection->id] = $connection;
        $me = im_user($uid);
        $imSend($connection, array(
            'type' => 'ready',
            'me' => $uid,
            'admin' => ($me && ((int) $me['is_admin'] === 1 || $uid === 1)) ? 1 : 0,
            'online' => $imOnline(),
            'unread' => im_unread_by_peer($uid),
            'unread_total' => im_unread_total($uid),
        ));
        $presence = array('type' => 'presence', 'online' => $imOnline());
        foreach ($imClients as $connections) {
            foreach ($connections as $c) {
                $imSend($c, $presence);
            }
        }
        return;
    }

    if (!isset($imConnUser[$connection->id])) {
        $imSend($connection, array('type' => 'auth_fail', 'message' => '请先认证'));
        return;
    }
    $uid = (int) $imConnUser[$connection->id];

    if ($type === 'send') {
        $to = isset($data['to']) ? (int) $data['to'] : 0;
        $body = isset($data['body']) ? (string) $data['body'] : '';
        $attachment = isset($data['attachment']) ? (int) $data['attachment'] : 0;
        $row = im_send($uid, $to, $body, $connection->getRemoteIp(), $attachment);
        if (!$row) {
            $imSend($connection, array('type' => 'error', 'message' => '消息为空、联系人不存在或已被拉黑'));
            return;
        }
        $payload = array('type' => 'message', 'message' => $imMessagePayload($row));
        $imSendUid($to, $payload);
        $sent = array('type' => 'sent', 'message' => $imMessagePayload($row));
        $imSendUid($uid, $sent);
        return;
    }

    if ($type === 'public_send') {
        $body = isset($data['body']) ? (string) $data['body'] : '';
        $replyTo = isset($data['reply_to']) ? (int) $data['reply_to'] : 0;
        $id = discuss_add($uid, $body, $replyTo, $connection->getRemoteIp());
        if ($id <= 0) {
            $imSend($connection, array('type' => 'error', 'message' => '内容不能为空'));
            return;
        }
        $payload = discuss_public_payload(discuss_row($id));
        if ($payload) {
            $pubBroadcast(array('type' => 'public_message', 'message' => $payload));
        }
        return;
    }

    if ($type === 'public_delete') {
        $id = isset($data['id']) ? (int) $data['id'] : 0;
        $me = im_user($uid);
        $isAdmin = $uid === 1 || ($me && (int) $me['is_admin'] === 1);
        if ($id <= 0 || !discuss_delete($id, $uid, $isAdmin)) {
            $imSend($connection, array('type' => 'error', 'message' => '没有权限删除这条消息'));
            return;
        }
        $pubBroadcast(array('type' => 'public_delete', 'id' => $id));
        return;
    }

    if ($type === 'typing') {
        $to = isset($data['to']) ? (int) $data['to'] : 0;
        $active = isset($data['active']) ? (int) $data['active'] : 1;
        if ($to > 0 && $to !== $uid && im_user($to)) {
            $imSendUid($to, array('type' => 'typing', 'from' => $uid, 'active' => $active ? 1 : 0));
        }
        return;
    }

    if ($type === 'read') {
        $peer = isset($data['peer']) ? (int) $data['peer'] : 0;
        if ($peer > 0) {
            $last = im_mark_read($uid, $peer);
            $imSendUid($peer, array('type' => 'read', 'by' => $uid, 'peer' => $peer, 'last_id' => (int) $last));
            $imSend($connection, array('type' => 'read_ok', 'peer' => $peer, 'last_id' => (int) $last));
        }
        return;
    }

    if ($type === 'ping') {
        $imSend($connection, array('type' => 'pong'));
    }
};

$worker->onClose = function ($connection) use (&$imClients, &$imConnUser, &$pubClients, $imSend) {
    $uid = isset($imConnUser[$connection->id]) ? (int) $imConnUser[$connection->id] : 0;
    unset($imConnUser[$connection->id], $pubClients[$connection->id]);
    if ($uid > 0 && isset($imClients[$uid])) {
        unset($imClients[$uid][$connection->id]);
        if (!$imClients[$uid]) {
            unset($imClients[$uid]);
        }
    }
    if ($uid > 0) {
        $online = array();
        foreach (array_keys($imClients) as $id) {
            $online[] = (int) $id;
        }
        sort($online);
        foreach ($imClients as $connections) {
            foreach ($connections as $c) {
                $imSend($c, array('type' => 'presence', 'online' => $online));
            }
        }
    }
};

Worker::runAll();
