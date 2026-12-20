<?php

$email = trim((string) query('email', ''));
$out = array('ok' => false, 'available' => false, 'status' => 'invalid', 'message' => '');

if ($email === '') {
    $out['message'] = '请输入邮箱';
    json_out($out);
}
if (strlen($email) > 190 || !email_syntax_ok($email)) {
    $out['message'] = '邮箱格式不正确';
    json_out($out);
}
if (db_val(db('users'), 'SELECT id FROM users WHERE LOWER(email) = LOWER(?)', array($email), 0)) {
    $out['message'] = '这个邮箱已被注册';
    json_out($out);
}

$check = email_check($email);
$out['ok'] = (bool) $check[0];
$out['available'] = (bool) $check[0];
$out['status'] = isset($check[2]) ? (string) $check[2] : ($check[0] ? 'ok' : 'invalid');
$out['message'] = $check[0] ? '邮箱可用' : (string) $check[1];
json_out($out);
