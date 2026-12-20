<?php

/**
 * FSSForum 实时广播服务。
 *
 * 客户端通过 HTTP 发消息；这里轮询数据库里的新消息和删除事件，再按频道广播。
 * 密码频道在 hello 时校验频道令牌，未通过不会进入该频道的广播集合。
 */

$fchatWmDir = ND_ROOT . '/vendor/workerman/' . (PHP_VERSION_ID >= 80000 ? 'workerman-8' : 'workerman');
require_once $fchatWmDir . '/Autoloader.php';

use Workerman\Worker;
use Workerman\Timer;

$fchatPort = defined('ND_FORUM_WS_PORT') ? (int) ND_FORUM_WS_PORT : 8283;
if ($fchatPort <= 0 || $fchatPort > 65535) {
    $fchatPort = 8283;
}

$fchatWorkers = defined('ND_FORUM_WS_WORKERS') ? (int) ND_FORUM_WS_WORKERS : 2;
$fchatWorkers = max(1, min(8, $fchatWorkers));
// Windows 的 Workerman 只支持单进程；Linux 下默认两个 worker 分担连接。
if (DIRECTORY_SEPARATOR === '\\') {
    $fchatWorkers = 1;
}

$worker = new Worker('websocket://0.0.0.0:' . $fchatPort);
$worker->name = ND_PRODUCT . ' Forum';
$worker->count = $fchatWorkers;

$clients = array();
$lastId = 0;
$lastEvent = 0;
$maxClients = defined('ND_FORUM_WS_MAX') ? (int) ND_FORUM_WS_MAX : 2000;
$maxClients = max(100, min(10000, $maxClients));
$maxSendBuffer = 262144;

$send = function ($connection, $payload) {
    if ($connection && is_object($connection)) {
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json !== false) {
            $connection->send($json);
        }
    }
};

$broadcast = function ($payload, $channelId = 0) use (&$clients, $maxSendBuffer) {
    $channelId = (int) $channelId;
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        return;
    }
    foreach ($clients as $id => $client) {
        if ($channelId > 0 && (int) $client['channel'] !== $channelId) {
            continue;
        }
        $conn = isset($client['conn']) ? $client['conn'] : null;
        if (!is_object($conn)) {
            unset($clients[$id]);
            continue;
        }
        // 慢客户端不能无限堆积发送缓冲，否则 2GB 机器会被一个卡住的浏览器拖垮。
        if (method_exists($conn, 'getSendBufferQueueSize') && $conn->getSendBufferQueueSize() > $maxSendBuffer) {
            try {
                $conn->close();
            } catch (Throwable $e) {
            }
            unset($clients[$id]);
            continue;
        }
        try {
            $conn->send($json);
        } catch (Throwable $e) {
            unset($clients[$id]);
        }
    }
};

$worker->onWorkerStart = function () use (&$lastId, &$lastEvent, &$clients, $broadcast) {
    date_default_timezone_set(defined('ND_TIMEZONE') ? ND_TIMEZONE : 'Asia/Shanghai');
    db_init();
    $lastId = fchat_last_id(0);
    $lastEvent = fchat_last_event_id(0);

    Timer::add(0.6, function () use (&$lastId, &$lastEvent, $broadcast) {
        $rows = fchat_after($lastId, 200, 0);
        foreach ($rows as $row) {
            $lastId = max($lastId, (int) $row['id']);
            $payload = fchat_payload_decorated($row);
            if ($payload) {
                $broadcast(array('type' => 'message', 'message' => $payload), (int) $row['channel_id']);
            }
        }
        $events = fchat_events_after($lastEvent, 200, 0);
        foreach ($events as $ev) {
            $lastEvent = max($lastEvent, (int) $ev['id']);
            if ((string) $ev['kind'] === 'delete') {
                $broadcast(array(
                    'type' => 'delete',
                    'id' => (int) $ev['message_id'],
                    'channel_id' => (int) $ev['channel_id'],
                ), (int) $ev['channel_id']);
            }
        }
    });

    // 清理长时间不回 ping 的连接，避免长期运行时连接表越积越大。
    Timer::add(60, function () use (&$clients) {
        $now = time();
        foreach ((array) $clients as $id => $client) {
            if ($now - (int) $client['seen'] > 180) {
                $client['conn']->close();
                unset($clients[$id]);
            }
        }
    });
};

$worker->onMessage = function ($connection, $raw) use (&$clients, $send, $maxClients) {
    $data = json_decode((string) $raw, true);
    if (!is_array($data)) {
        $send($connection, array('type' => 'error', 'message' => '无法识别的消息'));
        return;
    }
    $type = isset($data['type']) ? (string) $data['type'] : '';
    if ($type === 'hello') {
        $channelId = isset($data['channel']) ? max(1, (int) $data['channel']) : 1;
        $channel = fchat_channel_row($channelId);
        if (!$channel) {
            $send($connection, array('type' => 'error', 'message' => '频道不存在'));
            return;
        }
        $token = isset($data['token']) ? (string) $data['token'] : '';
        if (!fchat_channel_token_verify($channel, $token)) {
            $send($connection, array('type' => 'error', 'message' => '频道密码已失效，请刷新页面'));
            return;
        }
        if (count($clients) >= $maxClients && !isset($clients[$connection->id])) {
            $send($connection, array('type' => 'error', 'message' => '实时连接已满，请稍后再试'));
            return;
        }
        $clients[$connection->id] = array(
            'conn' => $connection,
            'channel' => $channelId,
            'seen' => time(),
        );
        $since = isset($data['since']) ? max(0, (int) $data['since']) : 0;
        $send($connection, array(
            'type' => 'ready',
            'channel_id' => $channelId,
            'last' => fchat_last_id($channelId),
            'server_time' => now(),
        ));
        if ($since > 0) {
            $cursor = $since;
            $count = 0;
            while ($count < 1000) {
                $rows = fchat_after($cursor, 100, $channelId);
                if (!$rows) {
                    break;
                }
                foreach ($rows as $row) {
                    $cursor = max($cursor, (int) $row['id']);
                    $payload = fchat_payload_decorated($row);
                    if ($payload) {
                        $send($connection, array('type' => 'message', 'message' => $payload));
                    }
                    $count++;
                }
                if (count($rows) < 100) {
                    break;
                }
            }
            if ($count >= 1000) {
                $send($connection, array('type' => 'resync'));
            }
        }
        return;
    }
    if ($type === 'ping') {
        if (isset($clients[$connection->id])) {
            $clients[$connection->id]['seen'] = time();
        }
        $send($connection, array('type' => 'pong'));
        return;
    }
    $send($connection, array('type' => 'error', 'message' => 'FSSForum 不接受 WebSocket 直接写入'));
};

$worker->onClose = function ($connection) use (&$clients) {
    unset($clients[$connection->id]);
};

Worker::runAll();
