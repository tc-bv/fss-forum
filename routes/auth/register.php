<?php

if (current_user()) {
    redirect(url('files'));
}
$inviteToken = trim((string) post('invite', query('invite', '')));
$invite = $inviteToken !== '' ? account_invite_by_token($inviteToken) : null;
$inviteOk = $invite ? account_invite_valid($invite) : false;
if (!cfg_bool('allow_register', true) && !$inviteOk) {
    render_view('error', array(
        'title' => '注册已关闭',
        'code' => 403,
        'message' => '站点暂时关闭了注册，请联系管理员，或使用有效的邀请链接。',
    ), 'guest');
    exit;
}

$error = '';
$username = $invite && $inviteOk ? (string) $invite['username'] : '';
$email = $invite && $inviteOk ? (string) $invite['email'] : '';
$private = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if ($username === '') {
        $username = trim((string) post('username'));
    }
    $private = bool_post('private_account');
    if ($email === '') {
        $email = $private ? '' : trim((string) post('email'));
    }
    if ($inviteOk && (string) $invite['email'] !== '') {
        $private = false;
        $email = (string) $invite['email'];
    }
    $password = (string) post('password');
    $password2 = (string) post('password2');

    if ($inviteToken !== '' && !$inviteOk) {
        $error = '邀请链接已失效，请联系管理员重新生成';
    } elseif (!preg_match('/^[A-Za-z0-9_\x{4e00}-\x{9fa5}]{3,20}$/u', $username)) {
        $error = '用户名需要 3-20 位，只能中英文、数字或下划线';
    } elseif (!$private && !email_check_syntax_only($email)) {
        $error = '邮箱格式不正确';
    } elseif (!pw_strength_ok($password)) {
        $error = '密码需要 8-128 位';
    } elseif ($password !== $password2) {
        $error = '两次输入的密码不一致';
    } elseif (db_val(db('users'), 'SELECT id FROM users WHERE username = ?', array($username), 0)) {
        $error = '用户名已被注册';
    } elseif (!$private && db_val(db('users'), 'SELECT id FROM users WHERE LOWER(email) = LOWER(?)', array($email), 0)) {
        $error = '邮箱已被注册';
    } else {
        if (!$private && !$inviteOk) {
            $check = email_check($email);
            if (!$check[0]) {
                $error = $check[1];
            }
        }
        if ($error === '') {
            if ($private) {
                // 隐私用户不收集邮箱；内部占位地址只用于满足唯一约束，不会展示或用于登录。
                $email = 'private_' . token_hex(12) . '@private.invalid';
            }
            $uid = register_user($username, $email, $password, $private ? 1 : 0);
            if ($inviteOk) {
                account_invite_consume($invite);
                if ((int) $invite['is_admin'] === 1 && $uid !== 1) {
                    db_run(db('users'), 'UPDATE users SET is_admin = 1 WHERE id = ?', array($uid));
                }
                if ((int) $invite['quota_mb'] > 0) {
                    db_run(db('users'), 'UPDATE users SET quota_mb = ? WHERE id = ?', array((int) $invite['quota_mb'], $uid));
                }
                if ((int) $invite['group_id'] > 0 && nd_group_row((int) $invite['group_id'])) {
                    nd_group_add_member((int) $invite['group_id'], $uid, 'member', 0);
                }
            }
            audit('register', 'user', $uid, $username . ' / ' . ($private ? '隐私用户' : $email) . ($inviteOk ? ' / 邀请 #' . (int) $invite['id'] : ''));
            login_user(user_by_id($uid));
            flash('success', $private ? '隐私用户注册成功，欢迎加入' : '注册成功，欢迎加入');
            redirect(url('files'));
        }
    }
}

function email_check_syntax_only($email)
{
    return (bool) filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($email) <= 190;
}

render_view('register', array(
    'title' => '注册',
    'error' => $error,
    'username' => $username,
    'email' => $email,
    'private_account' => $private,
    'invite' => $inviteOk ? $invite : null,
    'invite_token' => $inviteOk ? $inviteToken : '',
), 'guest');
