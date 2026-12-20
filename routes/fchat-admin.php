<?php

$GLOBALS['nd_page_key'] = 'forum_admin';
$error = '';
$notice = '';
if (!empty($_SESSION['fchat_admin_flash'])) {
    $notice = (string) $_SESSION['fchat_admin_flash'];
    unset($_SESSION['fchat_admin_flash']);
}

$settings = fchat_settings();
$action = isset($_POST['action']) ? (string) $_POST['action'] : '';
if ($action !== '') {
    csrf_check();
    if ($action === 'login') {
        if (!fchat_rate('admin-login:' . client_ip(), 8, 300)) {
            $error = '尝试次数太多，请五分钟后再试。';
        } else {
            $password = isset($_POST['password']) ? (string) $_POST['password'] : '';
            if (fchat_admin_login($password)) {
                redirect(url('admin'));
            }
            $error = '管理密码不正确。';
        }
    } elseif ($action === 'logout') {
        fchat_admin_logout();
        redirect(url('admin'));
    } elseif ($action === 'save') {
        fchat_admin_require();
        $data = fchat_settings_from_input($_POST);
        $wsUrl = trim((string) $data['ws_url']);
        if ($wsUrl !== '' && fchat_ws_url_normalize($wsUrl) === '') {
            $error = 'WebSocket 地址必须以 ws:// 或 wss:// 开头，且不能包含空格。';
        } else {
            $data['ws_url'] = $wsUrl;
            fchat_settings_save($data);
            $_SESSION['fchat_admin_flash'] = '设置已保存。';
            redirect(url('admin'));
        }
    } elseif ($action === 'save_channels') {
        fchat_admin_require();
        $items = isset($_POST['channel_settings']) && is_array($_POST['channel_settings']) ? $_POST['channel_settings'] : array();
        if (!$items && isset($_POST['channel_limits']) && is_array($_POST['channel_limits'])) {
            $items = $_POST['channel_limits'];
        }
        $db = social_db();
        $rows = db_all($db, 'SELECT id, limits_json FROM forum_chat_channels ORDER BY id ASC');
        $allowed = array();
        foreach ($rows as $row) {
            $allowed[(int) $row['id']] = $row;
        }
        $saved = 0;
        if ($items && $allowed) {
            $saved = (int) db_tx($db, function () use ($db, $items, $allowed, $settings) {
                $count = 0;
                foreach ($items as $id => $item) {
                    $id = (int) $id;
                    if (!isset($allowed[$id]) || !is_array($item)) {
                        continue;
                    }
                    if (!empty($item['use_global'])) {
                        $json = '';
                    } else {
                        $input = fchat_settings_from_input($item);
                        unset($input['ws_url']);
                        $input['use_global'] = 0;
                        $input['rate_enabled'] = empty($item['rate_enabled']) ? 0 : 1;
                        $override = fchat_channel_settings_normalize($input, $settings);
                        $json = json_encode($override, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    }
                    db_run($db, 'UPDATE forum_chat_channels SET limits_json = ? WHERE id = ?', array((string) $json, $id));
                    $count++;
                }
                return $count;
            });
        }
        if ($saved > 0) {
            $_SESSION['fchat_admin_flash'] = '分频道设置已保存，共 ' . $saved . ' 个频道。';
            redirect(url('admin') . '#tab-channels');
        }
        $error = '没有可保存的频道设置。';
    } elseif ($action === 'channels_defaults') {
        fchat_admin_require();
        $db = social_db();
        db_run($db, "UPDATE forum_chat_channels SET limits_json = ''", array());
        $_SESSION['fchat_admin_flash'] = '所有频道已改为使用全局设置。';
        redirect(url('admin') . '#tab-channels');
    } elseif ($action === 'defaults') {
        fchat_admin_require();
        fchat_settings_save(fchat_settings_defaults());
        $_SESSION['fchat_admin_flash'] = '已恢复默认设置（分频道设置未变）。';
        redirect(url('admin'));
    } elseif ($action === 'password') {
        fchat_admin_require();
        $new = isset($_POST['new_password']) ? (string) $_POST['new_password'] : '';
        $confirm = isset($_POST['confirm_password']) ? (string) $_POST['confirm_password'] : '';
        if (strlen($new) < 8) {
            $error = '新密码至少 8 位。';
        } elseif ($new !== $confirm) {
            $error = '两次输入的新密码不一致。';
        } else {
            cfg_set('admin_password', pw_hash($new));
            $_SESSION['fchat_admin_flash'] = '管理密码已更新。';
            redirect(url('admin'));
        }
    }
}

$logged = fchat_admin_logged_in();
$stats = fchat_admin_stats();
$channels = array();
if ($logged) {
    $db = social_db();
    $channels = db_all($db, 'SELECT id, slug, name, secure, limits_json FROM forum_chat_channels ORDER BY id ASC');
    $messageCounts = array();
    foreach (db_all($db, 'SELECT channel_id, COUNT(*) AS messages FROM forum_chat_messages WHERE deleted = 0 GROUP BY channel_id') as $stat) {
        $messageCounts[(int) $stat['channel_id']] = (int) $stat['messages'];
    }
    foreach ($channels as $i => $channel) {
        $channels[$i]['settings'] = fchat_channel_settings_raw($channel, $settings);
        $channels[$i]['stats'] = array('messages' => isset($messageCounts[(int) $channel['id']]) ? $messageCounts[(int) $channel['id']] : 0);
    }
    unset($i, $channel, $stat);
}

render_view('forum_admin', array(
    'title' => ND_PRODUCT . ' 管理',
    'logged' => $logged,
    'error' => $error,
    'notice' => $notice,
    'settings' => $settings,
    'channels' => $channels,
    'stats' => $stats,
    'stats_bytes' => fmt_size((int) $stats['bytes']),
    'admin_url' => url('admin'),
    'home_url' => url('home'),
), 'none');
