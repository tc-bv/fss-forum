<?php

require_admin();
$me = current_user();
$isInit = is_init($me);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) post('action');

    if ($action === 'site') {
        $keys = $isInit ? cfg_init_keys() : cfg_admin_keys();
        foreach ($keys as $key) {
            if ($key === 'admin_password') {
                continue;
            }
            if (!isset($_POST[$key])) {
                continue;
            }
            $value = trim((string) $_POST[$key]);
            if ($key === 'max_upload_mb' || $key === 'default_quota_mb' || $key === 'bigfile_wait_mb' || $key === 'bigfile_wait_sec') {
                $value = (string) max(0, (int) $value);
            }
            if ($key === 'im_file_max_mb') {
                $value = (string) max(1, min(2048, (int) $value));
            }
            if ($key === 'im_ws_port') {
                $value = (string) max(1, min(65535, (int) $value));
            }
            $pageKeys = array(
                'forum_thread_page_size' => array(5, 100),
                'article_page_size' => array(5, 50),
                'people_page_size' => array(6, 100),
                'feed_page_size' => array(5, 100),
                'reply_page_size' => array(5, 100),
                'admin_user_page_size' => array(10, 100),
                'log_page_size' => array(10, 200),
                'home_public_limit' => array(1, 24),
                'group_page_size' => array(5, 100),
                'group_quota_mb' => array(0, 1000000),
                'search_content_kb' => array(0, 8192),
                'invite_expire_hours' => array(0, 8760),
            );
            if (isset($pageKeys[$key])) {
                $value = (string) max($pageKeys[$key][0], min($pageKeys[$key][1], (int) $value));
            }
            if ($key === 'reply_order' && !in_array($value, array('stack', 'queue'), true)) {
                $value = 'stack';
            }
            if ($key === 'im_ws_url' && $value !== '' && !preg_match('#^wss?://#i', $value)) {
                $value = '';
            }
            if ($key === 'default_theme_style' && !in_array($value, ui_styles(), true)) {
                $value = 'balanced';
            }
            if ($key === 'default_theme_mode' && !in_array($value, array('auto', 'light', 'dark'), true)) {
                $value = 'auto';
            }
            if ($key === 'email_check' && !in_array($value, array('off', 'dns', 'dns_smtp'), true)) {
                $value = 'dns_smtp';
            }
            if ($key === 'group_default_visibility' && !in_array($value, array('private', 'group', 'site'), true)) {
                $value = 'group';
            }
            if ($key === 'group_default_type' && !in_array($value, array('work', 'oi', 'custom'), true)) {
                $value = 'work';
            }
            if ($key === 'overwrite_mode' && !in_array($value, array('version', 'rename', 'reject'), true)) {
                $value = 'version';
            }
            cfg_set($key, $value);
        }
        if ($isInit) {
            cfg_set('allow_register', isset($_POST['allow_register']) ? '1' : '0');
            cfg_set('email_unknown_pass', isset($_POST['email_unknown_pass']) ? '1' : '0');
            cfg_set('allow_user_create_group', isset($_POST['allow_user_create_group']) ? '1' : '0');
        }
        cfg_set('public_guest', isset($_POST['public_guest']) ? '1' : '0');
        audit('settings_update', 'site', 0, '更新站点配置');
        flash('success', '站点配置已保存');
        redirect(url('admin/settings'));
    }

    if ($action === 'rebuild_search') {
        if (!$isInit) {
            flash('error', '只有 InitUser 可以重建搜索索引');
        } else {
            $n = nd_search_rebuild();
            flash('success', '已重建 ' . (int) $n . ' 个文件的搜索索引');
        }
        redirect(url('admin/settings'));
    }

    if ($action === 'admin_password') {
        if (!$isInit) {
            flash('error', '只有 InitUser 可以修改管理员密码');
            redirect(url('admin/settings'));
        }
        $old = (string) post('old_password');
        $new = (string) post('new_password');
        $new2 = (string) post('new_password2');
        if (!pw_verify($old, cfg('admin_password', ''))) {
            flash('error', '当前管理员密码不正确');
        } elseif (!pw_strength_ok($new)) {
            flash('error', '新密码需要 8-128 位');
        } elseif ($new !== $new2) {
            flash('error', '两次输入的新密码不一致');
        } else {
            cfg_set('admin_password', pw_hash($new));
            audit('admin_password', 'site', 0, '修改管理员密码');
            flash('success', '管理员密码已更新');
        }
        redirect(url('admin/settings'));
    }
}

$config = array();
foreach (cfg_init_keys() as $key) {
    if ($key === 'admin_password') {
        continue;
    }
    $config[$key] = cfg($key, cfg_default($key));
}

render_view('admin_settings', array(
    'title' => '站点设置',
    'config' => $config,
    'is_init' => $isInit,
    'admin_keys' => cfg_admin_keys(),
));
