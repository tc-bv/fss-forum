<?php

require dirname(dirname(__DIR__)) . '/config/config.php';
require ND_APP . '/bootstrap.php';

header('Cache-Control: no-store');
$me = current_user();
if (!$me) {
    json_out(array('ok' => false, 'error' => '请先登录'), 401);
}
$uid = (int) $me['id'];
json_out(array(
    'ok' => true,
    'token' => im_token($uid),
    'ws' => im_ws_url(),
    'user' => array(
        'id' => $uid,
        'name' => im_display($me),
        'username' => (string) $me['username'],
        'initial' => im_initial($me),
        'hue' => im_hue($me),
    ),
));
