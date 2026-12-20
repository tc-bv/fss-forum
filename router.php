<?php
/**
 * FSS Hub 干净 URL 路由器。
 * PHP 内置服务器：php -S localhost:5000 router.php
 * Apache：.htaccess 会把不存在的路径交给本文件。
 */

require_once __DIR__ . '/config/config.php';
require_once ND_APP . '/helpers.php';

$uri = parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/', PHP_URL_PATH);
if (!is_string($uri) || $uri === '') {
    $uri = '/';
}

// 部署在子目录时，去掉 /subdir 前缀。
$base = rtrim(ND_BASE_URL, '/');
if ($base !== '' && ($uri === $base || strpos($uri, $base . '/') === 0)) {
    $uri = substr($uri, strlen($base));
    if ($uri === '') {
        $uri = '/';
    }
}

$first = strtolower(explode('/', ltrim($uri, '/'))[0]);
if (preg_match('#(^|/)\.#', $uri)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Not Found';
    return true;
}
if (in_array($first, array('store', 'app', 'config', 'views', 'routes', 'vendor', 'core'), true)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Not Found';
    return true;
}

// CLI 实时服务入口不能被 Web 直接执行。
if (strtolower(basename($uri)) === 'forum-server.php') {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Not Found';
    return true;
}

// FSSForum 只有主站一页；旧的 .php 入口（如 messages.php）也不能绕过路由。
if (edition_forum() && preg_match('/\.php$/i', $uri) && strtolower(basename($uri)) !== 'index.php') {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Not Found';
    return true;
}

// 真实静态文件直接交给服务器；.php 入口也保留，兼容旧链接和后台脚本。
if ($uri !== '/') {
    $file = realpath(__DIR__ . $uri);
    if ($file !== false
        && strpos($file, __DIR__ . DIRECTORY_SEPARATOR) === 0
        && is_file($file)
        && !preg_match('/\.(db|sqlite|sqlite3|log|ini|md)$/i', $uri)
    ) {
        return false;
    }
}

$match = nd_route_match($uri);

// FSSForum 只有一页公共聊天，以及聊天自身的上传、附件和轮询接口。
if (edition_forum()) {
    $forumAllowed = array('home', 'admin', 'fchat/attachment', 'fchat/download', 'fchat/thumb', 'fchat/channel', 'api/fchat');
    if (!$match || !in_array($match['key'], $forumAllowed, true)) {
        http_response_code(404);
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><meta charset="utf-8"><title>404</title><h1>404</h1><p>页面不存在。</p>';
        return true;
    }
}

// FSSOI 精简掉非核心模块，直接访问时返回 404，避免落到已移除的入口文件。
if ($match && edition_oi() && in_array($match['key'], array('feed', 'file/comment', 'admin/notices'), true)) {
    http_response_code(404);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><meta charset="utf-8"><title>404</title><h1>404</h1><p>页面不存在。</p>';
    return true;
}

// 兼容迁入 core/ 之前的旧 .php 入口（不改变对外生成的新地址）。
if (!$match && preg_match('#^(?:admin/|api/)?[A-Za-z0-9_-]+\.php$#', ltrim($uri, '/'), $__legacy)) {
    $__legacyFile = 'core/' . ltrim($uri, '/');
    if (is_file(__DIR__ . '/' . $__legacyFile)) {
        $match = array(
            'key' => basename($__legacyFile, '.php'),
            'file' => $__legacyFile,
            'params' => array(),
        );
    }
    unset($__legacy, $__legacyFile);
}

if (!$match) {
    http_response_code(404);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><meta charset="utf-8"><title>404</title><h1>404</h1><p>页面不存在。</p>';
    return true;
}

foreach ($match['params'] as $key => $value) {
    $_GET[$key] = $value;
}
$GLOBALS['nd_page_key'] = basename($match['file'], '.php');
$__pageDir = dirname($match['file']);
$GLOBALS['nd_page_dir'] = ($__pageDir === 'core/admin') ? 'admin' : '';
unset($__pageDir);
$__adminKey = $match['key'];
if ($__adminKey === 'admin/user') { $__adminKey = 'admin/users'; }
if ($__adminKey === 'admin/files/trash') { $__adminKey = 'admin/files'; }
$GLOBALS['nd_admin_key'] = $__adminKey;
unset($__adminKey);
$_SERVER['ND_ROUTE_KEY'] = $match['key'];

require __DIR__ . '/' . $match['file'];
return true;
