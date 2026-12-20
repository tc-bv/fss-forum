<?php

mb_internal_encoding('UTF-8');
error_reporting(E_ALL);
ini_set('display_errors', ND_DEBUG ? '1' : '0');
ini_set('log_errors', '1');
date_default_timezone_set(ND_TIMEZONE);

require_once ND_APP . '/helpers.php';
require ND_APP . '/crypto.php';
require ND_APP . '/db.php';
require ND_APP . '/settings.php';
require ND_APP . '/logs.php';
require ND_APP . '/auth.php';
require ND_APP . '/store.php';
require ND_APP . '/groups.php';
require ND_APP . '/oi.php';
require ND_APP . '/accounts.php';
require ND_APP . '/search.php';
require ND_APP . '/markdown.php';
require ND_APP . '/social.php';
require ND_APP . '/discuss.php';
require ND_APP . '/im.php';
require ND_APP . '/forum.php';
require ND_APP . '/forum_chat.php';
require ND_APP . '/social_share.php';
if (!edition_oi()) {
    require ND_APP . '/notices.php';
}
require ND_APP . '/upload.php';
require ND_APP . '/mailcheck.php';
require ND_APP . '/view.php';

foreach (array(ND_STORE, ND_UPLOADS, ND_IMDIR, ND_TMP, ND_LOGS, ND_UDIR, ND_GROUPS_DB_DIR, ND_VERSIONS) as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
}

ini_set('error_log', ND_LOGS . '/php-error.log');

set_error_handler(function ($no, $str, $file, $line) {
    if (!(error_reporting() & $no)) {
        return false;
    }
    // 弃用/提示不应当中断请求（PHP 8.5 起 finfo_close 等会发 E_DEPRECATED）
    if ($no === E_DEPRECATED || $no === E_USER_DEPRECATED || $no === E_NOTICE || $no === E_USER_NOTICE) {
        return true;
    }
    throw new ErrorException($str, 0, $no, $file, $line);
});

set_exception_handler(function ($ex) {
    error_log('[ND] ' . $ex->getMessage() . ' @ ' . $ex->getFile() . ':' . $ex->getLine());
    if (ND_DEBUG) {
        echo '<pre>' . htmlspecialchars((string) $ex, ENT_QUOTES, 'UTF-8') . '</pre>';
    } else {
        http_response_code(500);
        echo '服务器开小差了，请稍后再试。';
    }
});

session_name('NDSESSID');
@ini_set('session.use_strict_mode', '1');
@ini_set('session.cookie_httponly', '1');
@ini_set('session.cookie_samesite', 'Lax');
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
    @ini_set('session.cookie_secure', '1');
}
session_set_cookie_params(0, ND_BASE_URL);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

db_init();
