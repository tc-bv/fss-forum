<?php

if (current_user()) {
    redirect(url('files'));
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = trim((string) post('username'));
    $password = (string) post('password');
    if (!isset($_SESSION['login_fail'])) {
        $_SESSION['login_fail'] = 0;
    }
    if ($_SESSION['login_fail'] >= 5) {
        usleep(600000);
    }
    if ($username === '' || $password === '') {
        $error = '请填写用户名和密码';
    } else {
        $user = user_by_login($username);
        if (!$user || !pw_verify($password, (string) $user['password'])) {
            $_SESSION['login_fail'] = (int) $_SESSION['login_fail'] + 1;
            $error = '用户名或密码不正确';
            audit('login_failed', 'user', $user ? (int) $user['id'] : 0, '账号 ' . $username);
        } elseif ($user['deleted_at'] !== null) {
            $error = '这个账号已注销';
        } elseif ((int) $user['status'] !== 1) {
            $error = '这个账号已被管理员停用';
        } else {
            $_SESSION['login_fail'] = 0;
            login_user($user);
            audit('login', 'user', (int) $user['id'], '登录');
            $target = isset($_SESSION['_after_login']) ? (string) $_SESSION['_after_login'] : '';
            unset($_SESSION['_after_login']);
            if ($target !== '' && preg_match('#^[A-Za-z0-9_./?=&%+\-]+$#', $target)
                && strpos($target, '//') === false && strpos($target, ':') === false) {
                redirect(ND_BASE_URL . ltrim($target, '/'));
            }
            redirect(url('files'));
        }
    }
}

render_view('login', array(
    'title' => '登录',
    'error' => $error,
    'username' => $username,
), 'guest');
