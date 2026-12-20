<?php

function cfg($key, $default = '')
{
    if (!isset($GLOBALS['__cfg']) || !is_array($GLOBALS['__cfg'])) {
        $GLOBALS['__cfg'] = array();
        try {
            foreach (db_all(db('config'), 'SELECT name, value FROM settings') as $row) {
                $GLOBALS['__cfg'][$row['name']] = $row['value'];
            }
        } catch (Throwable $e) {
            // 首次安装或直接启动 messages.php 时 settings 表可能还不存在，按默认值继续。
            $GLOBALS['__cfg'] = array();
        }
    }
    return isset($GLOBALS['__cfg'][$key]) ? $GLOBALS['__cfg'][$key] : $default;
}

function cfg_bool($key, $default = false)
{
    $v = cfg($key, $default ? '1' : '0');
    return $v === '1' || $v === 'on' || $v === 'true';
}

function cfg_int($key, $default = 0, $min = null, $max = null)
{
    $v = (int) cfg($key, (string) $default);
    if ($min !== null && $v < (int) $min) {
        $v = (int) $min;
    }
    if ($max !== null && $v > (int) $max) {
        $v = (int) $max;
    }
    return $v;
}

function cfg_choice($key, $default, $allowed)
{
    $v = (string) cfg($key, (string) $default);
    return in_array($v, (array) $allowed, true) ? $v : (string) $default;
}


function cfg_defaults()
{
    return array(
        'forum_thread_page_size' => 20,
        'article_page_size' => 10,
        'people_page_size' => 18,
        'feed_page_size' => 15,
        'reply_page_size' => 10,
        'reply_order' => 'stack',
        'admin_user_page_size' => 20,
        'log_page_size' => 30,
        'home_public_limit' => 6,
        'group_page_size' => 20,
        'group_quota_mb' => 0,
        'group_default_visibility' => 'group',
        'group_default_type' => ND_DEFAULT_TEAM_TYPE,
        'allow_user_create_group' => 0,
        'overwrite_mode' => 'version',
        'search_content_kb' => 512,
        'invite_expire_hours' => 72,
    );
}

function cfg_default($key)
{
    $defaults = cfg_defaults();
    return isset($defaults[$key]) ? $defaults[$key] : '';
}

function cfg_set($key, $value)
{
    db_run(db('config'), 'INSERT OR REPLACE INTO settings(name, value) VALUES(?, ?)', array($key, (string) $value));
    if (!isset($GLOBALS['__cfg']) || !is_array($GLOBALS['__cfg'])) {
        $GLOBALS['__cfg'] = array();
    }
    $GLOBALS['__cfg'][$key] = (string) $value;
}

function cfg_admin_keys()
{
    return array('site_name', 'site_slogan', 'site_notice', 'public_guest');
}

function cfg_init_keys()
{
    return array(
        'site_name', 'site_slogan', 'site_notice', 'allow_register', 'email_check', 'email_unknown_pass',
        'max_upload_mb', 'default_quota_mb', 'bigfile_wait_mb', 'bigfile_wait_sec',
        'public_guest', 'default_theme_style', 'default_theme_mode',
        'im_ws_port', 'im_ws_url', 'im_file_max_mb',
        'forum_thread_page_size', 'article_page_size', 'people_page_size', 'feed_page_size',
        'reply_page_size', 'reply_order', 'admin_user_page_size', 'log_page_size', 'home_public_limit',
        'group_page_size', 'group_quota_mb', 'group_default_visibility', 'group_default_type', 'allow_user_create_group',
        'overwrite_mode', 'search_content_kb', 'invite_expire_hours',
        'admin_password',
    );
}
