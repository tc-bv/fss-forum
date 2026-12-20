<?php

require __DIR__ . '/fchat-common.php';

if (fchat_api_method() !== 'GET') {
    json_out(array('ok' => false, 'error' => '只接受 GET'), 405);
}

json_out(array(
    'ok' => true,
    'items' => fchat_channels(500),
));
