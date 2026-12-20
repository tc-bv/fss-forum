<?php

require dirname(dirname(__DIR__)) . '/config/config.php';
require ND_APP . '/bootstrap.php';

if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}
header('Cache-Control: no-store, no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');

function fchat_api_input()
{
    static $input = null;
    if ($input !== null) {
        return $input;
    }
    $input = is_array($_POST) ? $_POST : array();
    $raw = file_get_contents('php://input');
    if (is_string($raw) && $raw !== '') {
        $json = json_decode($raw, true);
        if (is_array($json)) {
            $input = array_merge($input, $json);
        }
    }
    return $input;
}

function fchat_api_channel_token($input = null)
{
    foreach (array('HTTP_X_FCHANNEL_TOKEN', 'HTTP_X_FC_CHANNEL_TOKEN') as $key) {
        if (!empty($_SERVER[$key])) {
            return trim((string) $_SERVER[$key]);
        }
    }
    if (is_array($input) && !empty($input['channel_token'])) {
        return trim((string) $input['channel_token']);
    }
    if (isset($_GET['fct'])) {
        return trim((string) $_GET['fct']);
    }
    return '';
}

function fchat_api_channel($input = null)
{
    $id = 0;
    if (is_array($input) && isset($input['channel'])) {
        $id = (int) $input['channel'];
    }
    if ($id <= 0) {
        $id = (int) query('channel', 1);
    }
    if ($id <= 0) {
        $id = 1;
    }
    $channel = fchat_channel_row($id);
    if (!$channel) {
        json_out(array('ok' => false, 'error' => '频道不存在'), 404);
    }
    $token = fchat_api_channel_token($input);
    if (!fchat_channel_has_access($channel, $token)) {
        json_out(array('ok' => false, 'error' => '频道需要密码', 'locked' => true), 403);
    }
    return $channel;
}

function fchat_api_method()
{
    return isset($_SERVER['REQUEST_METHOD']) ? strtoupper((string) $_SERVER['REQUEST_METHOD']) : 'GET';
}

function fchat_api_guest($input)
{
    $guest = isset($input['guest']) ? fchat_valid_guest((string) $input['guest']) : '';
    if ($guest === '' && isset($_COOKIE[fchat_cookie_name()])) {
        $guest = fchat_valid_guest((string) $_COOKIE[fchat_cookie_name()]);
    }
    if ($guest === '') {
        $guest = fchat_guest();
    }
    return $guest;
}

function fchat_api_token($input)
{
    if (isset($input['csrf']) && is_string($input['csrf'])) {
        return (string) $input['csrf'];
    }
    foreach (array('HTTP_X_FC_CSRF', 'HTTP_X_FORUM_CSRF', 'HTTP_X_CSRF') as $key) {
        if (!empty($_SERVER[$key])) {
            return (string) $_SERVER[$key];
        }
    }
    return '';
}

function fchat_api_require_csrf($input)
{
    $guest = fchat_api_guest($input);
    if (!fchat_verify_csrf(fchat_api_token($input), $guest)) {
        json_out(array('ok' => false, 'error' => '页面已过期，请刷新后重试'), 419);
    }
    return $guest;
}
