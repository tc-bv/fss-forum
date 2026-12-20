<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Not Found';
    exit;
}

require __DIR__ . '/config/config.php';
date_default_timezone_set(defined('ND_TIMEZONE') ? ND_TIMEZONE : 'Asia/Shanghai');
require_once ND_APP . '/helpers.php';
require ND_APP . '/crypto.php';
require ND_APP . '/db.php';
db_init();
require ND_APP . '/social.php';
require ND_APP . '/forum_chat.php';
require ND_APP . '/forum_chat_server.php';
