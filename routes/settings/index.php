<?php

require_login();
$me = current_user();
$tab = (string) query('tab', 'profile');
if (!in_array($tab, array('profile', 'security', 'appearance', 'admin', 'danger'), true)) {
    $tab = 'profile';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) post('action');

    if ($action === 'profile') {
        $isPrivate = (int) $me['is_private'] === 1;
        $username = trim((string) post('username'));
        $email = $isPrivate ? (string) $me['email'] : trim((string) post('email'));
        $displayName = trim((string) post('display_name'));
        $bio = trim((string) post('bio'));
        $website = trim((string) post('website'));
        $location = trim((string) post('location'));
        $profilePublic = $isPrivate ? 0 : (bool_post('profile_public') ? 1 : 0);
        if (mb_strlen($displayName, 'UTF-8') > 30) {
            $displayName = mb_substr($displayName, 0, 30, 'UTF-8');
        }
        if (mb_strlen($bio, 'UTF-8') > 300) {
            $bio = mb_substr($bio, 0, 300, 'UTF-8');
        }
        if (mb_strlen($location, 'UTF-8') > 60) {
            $location = mb_substr($location, 0, 60, 'UTF-8');
        }
        if ($website !== '' && !preg_match('#^https?://#i', $website)) {
            $website = 'https://' . $website;
        }

        $err = '';
        if ($website !== '' && (!filter_var($website, FILTER_VALIDATE_URL) || strlen($website) > 190)) {
            $err = '个人主页链接格式不正确';
        } elseif (!preg_match('/^[A-Za-z0-9_\x{4e00}-\x{9fa5}]{3,20}$/u', $username)) {
            $err = '用户名需要 3-20 位，只能中英文、数字或下划线';
        } elseif (db_val(db('users'), 'SELECT id FROM users WHERE username = ? AND id <> ?', array($username, (int) $me['id']), 0)) {
            $err = '用户名已被占用';
        } elseif (!$isPrivate && (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190)) {
            $err = '邮箱格式不正确';
        } elseif (!$isPrivate && strcasecmp($email, (string) $me['email']) !== 0) {
            $check = email_check($email);
            if (!$check[0]) {
                $err = $check[1];
            } elseif (db_val(db('users'), 'SELECT id FROM users WHERE LOWER(email) = LOWER(?) AND id <> ?', array($email, (int) $me['id']), 0)) {
                $err = '这个邮箱已绑定其他账号';
            }
        }

        if ($err !== '') {
            flash('error', $err);
        } else {
            db_run(
                db('users'),
                'UPDATE users SET username = ?, email = ?, display_name = ?, bio = ?, website = ?, location = ?, profile_public = ? WHERE id = ?',
                array($username, $email, $displayName, $bio, $website, $location, $profilePublic, (int) $me['id'])
            );
            audit('profile', 'user', (int) $me['id'], $username . ' / ' . $email);
            flash('success', '资料已更新');
        }
        redirect(url('settings', array('tab' => 'profile')));
    }

    if ($action === 'password') {
        $old = (string) post('old_password');
        $new = (string) post('new_password');
        $new2 = (string) post('new_password2');
        if ((int) $me['id'] === 1) {
            flash('error', 'InitUser 的密码是内置固定的，不能修改');
        } elseif (!pw_verify($old, (string) $me['password'])) {
            flash('error', '当前密码不正确');
        } elseif (!pw_strength_ok($new)) {
            flash('error', '新密码需要 8-128 位');
        } elseif ($new !== $new2) {
            flash('error', '两次输入的新密码不一致');
        } else {
            db_run(db('users'), 'UPDATE users SET password = ? WHERE id = ?', array(pw_hash($new), (int) $me['id']));
            audit('password_change', 'user', (int) $me['id'], '修改登录密码');
            flash('success', '密码已更新');
        }
        redirect(url('settings', array('tab' => 'security')));
    }

    if ($action === 'appearance') {
        $style = (string) post('theme_style');
        $mode = (string) post('theme_mode');
        if (!in_array($style, ui_styles(), true)) {
            $style = 'balanced';
        }
        if (!in_array($mode, array('auto', 'light', 'dark'), true)) {
            $mode = 'auto';
        }
        pref_set((int) $me['id'], 'theme_style', $style);
        pref_set((int) $me['id'], 'theme_mode', $mode);
        $pw = trim((string) post('default_pw'));
        if ($pw !== '' && (strlen($pw) < 3 || strlen($pw) > 32)) {
            flash('error', '默认下载密码需要 3-32 位');
        } else {
            pref_set((int) $me['id'], 'default_pw', $pw);
        }
        pref_set((int) $me['id'], 'default_public', bool_post('default_public') ? '1' : '0');
        $density = (string) post('density');
        pref_set((int) $me['id'], 'density', $density === 'compact' ? 'compact' : 'comfortable');
        pref_set((int) $me['id'], 'view_mode', (string) post('view_mode') === 'grid' ? 'grid' : 'list');
        pref_set((int) $me['id'], 'im_enter_send', bool_post('im_enter_send') ? '1' : '0');
        pref_set((int) $me['id'], 'im_show_online', bool_post('im_show_online') ? '1' : '0');
        pref_set((int) $me['id'], 'im_show_read', bool_post('im_show_read') ? '1' : '0');
        pref_set((int) $me['id'], 'im_sound', bool_post('im_sound') ? '1' : '0');
        pref_set((int) $me['id'], 'im_file_mode', (string) post('im_file_mode') === 'direct' ? 'direct' : 'link');
        flash('success', '外观与默认设置已保存');
        redirect(url('settings', array('tab' => 'appearance')));
    }

    if ($action === 'admin_enter') {
        if (enter_admin_mode((string) post('admin_password'))) {
            audit('admin_enter', 'user', (int) $me['id'], '进入管理模式');
            flash('success', '已进入管理模式');
            redirect(url('admin'));
        }
        flash('error', '管理员密码不正确');
        redirect(url('settings', array('tab' => 'admin')));
    }

    if ($action === 'admin_exit') {
        exit_admin_mode();
        audit('admin_exit', 'user', (int) $me['id'], '退出管理模式');
        flash('success', '已退出管理模式');
        redirect(url('settings', array('tab' => 'admin')));
    }

    if ($action === 'delete_account') {
        if ((int) $me['id'] === 1) {
            flash('error', '站务账号不能注销');
            redirect(url('settings', array('tab' => 'danger')));
        }
        $step = (int) post('step', 1);
        if ($step === 1) {
            if (!pw_verify((string) post('password'), (string) $me['password'])) {
                flash('error', '密码不正确');
                redirect(url('settings', array('tab' => 'danger')));
            }
            $_SESSION['del_confirm'] = array('id' => (int) $me['id'], 'at' => time());
            redirect(url('settings', array('tab' => 'danger', 'confirm' => 1)));
        }
        $c = isset($_SESSION['del_confirm']) ? $_SESSION['del_confirm'] : null;
        if (!$c || (int) $c['id'] !== (int) $me['id'] || time() - (int) $c['at'] > 600) {
            unset($_SESSION['del_confirm']);
            flash('error', '确认已过期，请重新验证密码');
            redirect(url('settings', array('tab' => 'danger')));
        }
        if (strcasecmp(trim((string) post('confirm_name')), (string) $me['username']) !== 0) {
            flash('error', '用户名不匹配，注销已取消');
            redirect(url('settings', array('tab' => 'danger', 'confirm' => 1)));
        }
        unset($_SESSION['del_confirm']);
        soft_delete_user((int) $me['id'], $me);
        logout_user();
        flash('success', '账号已注销');
        redirect(url('home'));
    }
}

$themes = ui_theme();
render_view('settings', array(
    'title' => '账号设置',
    'tab' => $tab,
    'me' => $me,
    'theme' => $themes,
    'pref_public' => pref_get((int) $me['id'], 'default_public', '0'),
    'pref_pw' => pref_get((int) $me['id'], 'default_pw', ''),
    'pref_density' => pref_get((int) $me['id'], 'density', 'comfortable'),
    'pref_view' => pref_get((int) $me['id'], 'view_mode', 'list'),
    'pref_im_enter' => pref_get((int) $me['id'], 'im_enter_send', '1'),
    'pref_im_online' => pref_get((int) $me['id'], 'im_show_online', '1'),
    'pref_im_read' => pref_get((int) $me['id'], 'im_show_read', '1'),
    'pref_im_sound' => pref_get((int) $me['id'], 'im_sound', '1'),
    'pref_im_file_mode' => pref_get((int) $me['id'], 'im_file_mode', 'link'),
    'del_confirm' => isset($_SESSION['del_confirm']) && (int) $_SESSION['del_confirm']['id'] === (int) $me['id'],
    'used' => fs_used_bytes((int) $me['id']),
    'quota' => fs_quota_bytes((int) $me['id']),
    'admin_mode' => in_admin_mode(),
));
