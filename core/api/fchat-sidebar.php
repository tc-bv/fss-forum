<?php

require __DIR__ . '/fchat-common.php';

if (fchat_api_method() !== 'GET') {
    json_out(array('ok' => false, 'error' => '只接受 GET'), 405);
}

$channel = fchat_api_channel();
$data = fchat_sidebar(18, (int) $channel['id']);
$data['stats']['bytes_text'] = fmt_size((int) $data['stats']['bytes']);
json_out(array('ok' => true, 'sidebar' => $data, 'channel' => fchat_channel_public($channel)));
