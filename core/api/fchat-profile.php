<?php

require __DIR__ . '/fchat-common.php';

$input = fchat_api_input();
$method = fchat_api_method();

if ($method === 'GET') {
    $guest = fchat_api_guest(array());
    $profile = fchat_profile(fchat_guest_hash($guest));
    $ip = client_ip();
    json_out(array(
        'ok' => true,
        'profile' => array(
            'name' => $profile['name'] !== '' ? $profile['name'] : fchat_ip_name($ip),
            'signature' => $profile['signature'],
            'default_name' => fchat_ip_name($ip),
            'custom_name' => $profile['name'],
            'custom_signature' => $profile['signature'],
        ),
    ));
}

if ($method !== 'POST') {
    json_out(array('ok' => false, 'error' => '只接受 GET 或 POST'), 405);
}

$guest = fchat_api_require_csrf($input);
$ip = client_ip();
if (!fchat_rate('profile:' . $ip, 12, 60)) {
    json_out(array('ok' => false, 'error' => '资料改得太频繁，稍后再试'), 429);
}

$name = isset($input['name']) ? (string) $input['name'] : '';
$signature = isset($input['signature']) ? (string) $input['signature'] : '';
$saved = fchat_profile_save($guest, $name, $signature);
$default = fchat_ip_name($ip);

json_out(array(
    'ok' => true,
    'profile' => array(
        'name' => $saved['name'] !== '' ? $saved['name'] : $default,
        'signature' => $saved['signature'],
        'default_name' => $default,
        'custom_name' => $saved['name'],
        'custom_signature' => $saved['signature'],
    ),
));
