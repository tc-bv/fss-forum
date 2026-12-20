<?php
if (defined('ND_ROOT')) {
    return;
}

define('ND_ROOT', dirname(__DIR__));
define('ND_APP', ND_ROOT . '/app');
define('ND_STORE', ND_ROOT . '/store');

define('ND_CFG_DB', ND_STORE . '/config.db');
define('ND_USERS_DB', ND_STORE . '/users.db');
define('ND_LOGS_DB', ND_STORE . '/logs.db');
define('ND_PUBLIC_DB', ND_STORE . '/public.db');
define('ND_SOCIAL_DB', ND_STORE . '/social.db');
define('ND_UDIR', ND_STORE . '/users');
define('ND_GROUPS_DB_DIR', ND_STORE . '/groups');
define('ND_VERSIONS', ND_STORE . '/versions');
define('ND_UPLOADS', ND_STORE . '/uploads');
define('ND_IMDIR', ND_STORE . '/im');
define('ND_TMP', ND_STORE . '/tmp');
define('ND_LOGS', ND_STORE . '/logs');

$__base = '';
$__docroot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
$__root = realpath(ND_ROOT);
if ($__docroot !== false && $__root !== false && strpos($__root, $__docroot) === 0) {
    $__rel = str_replace('\\', '/', substr($__root, strlen($__docroot)));
    $__base = rtrim($__rel, '/') . '/';
} else {
    $__script = isset($_SERVER['SCRIPT_NAME']) ? str_replace('\\', '/', $_SERVER['SCRIPT_NAME']) : '/index.php';
    $__dir = rtrim(str_replace('\\', '/', dirname($__script)), '/');
    $__base = ($__dir === '' || $__dir === '.') ? '/' : $__dir . '/';
}
define('ND_BASE_URL', $__base === '' ? '/' : $__base);
unset($__base, $__docroot, $__root, $__rel, $__script, $__dir);

define('ND_EDITION', 'forum');
define('ND_PRODUCT', 'FSSForum');
define('ND_PRODUCT_SHORT', 'FSS');
define('ND_PRODUCT_TAGLINE', '匿名公共聊天 · 打开即说');
define('ND_DEFAULT_SITE_NAME', ND_PRODUCT);
define('ND_DEFAULT_SLOGAN', '不用注册，打开就能聊');
define('ND_DEFAULT_TEAM_TYPE', 'work');
define('ND_DEFAULT_THEME_STYLE', 'forum');
define('ND_DEFAULT_THEME_MODE', 'auto');
define('ND_OI_EDITION', ND_EDITION === 'oi');

/* FSSForum */
define('ND_FORUM_FILE_MB', 64);
define('ND_FORUM_WS_PORT', 8283);
define('ND_FORUM_WS_URL', '');
define('ND_FORUM_WS_WORKERS', 2);
define('ND_FORUM_WS_MAX', 2000);
define('ND_FORUM_MAX_BODY', 5000);

define('ND_TIMEZONE', 'Asia/Shanghai');
define('ND_TEXT_PREVIEW_LIMIT', 262144);
define('ND_MAX_DEPTH', 48);
define('ND_TRUST_PROXY', false);
define('ND_DEBUG', false);
