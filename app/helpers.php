<?php

function edition_oi()
{
    return defined('ND_EDITION') && ND_EDITION === 'oi';
}

function edition_forum()
{
    return defined('ND_EDITION') && ND_EDITION === 'forum';
}

function ed_text($hub, $oi)
{
    return edition_oi() ? $oi : $hub;
}


function e($s)
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function now()
{
    return date('Y-m-d H:i:s');
}

function nd_page_files()
{
    $files = array(
        'home' => 'index.php',
        'files' => 'core/files.php',
        'files/trash' => 'core/trash.php',
        'starred' => 'core/starred.php',
        'recent' => 'core/recent.php',
        'shares' => 'core/shares.php',
        'share' => 'core/share.php',
        'social/share' => 'core/share-social.php',
        'articles' => 'core/articles.php',
        'forum' => 'core/forum.php',
        'forum/post' => 'core/forum-post.php',
        'forum/new' => 'core/forum-new.php',
        'forum/edit' => 'core/forum-edit.php',
        'forum/action' => 'core/forum-action.php',
        'article' => 'core/article.php',
        'article/edit' => 'core/article-edit.php',
        'article/action' => 'core/article-action.php',
        'articles/mine' => 'core/my-articles.php',
        'articles/trash' => 'core/article-trash.php',
        'people' => 'core/people.php',
        'profile' => 'core/profile.php',
        'feed' => 'core/feed.php',
        'notifications' => 'core/notifications.php',
        'messages' => 'messages.php',
        'blocked' => 'core/blocked.php',
        'im-file' => 'core/im-file.php',
        'api/im-token' => 'core/api/im-token.php',
        'api/messages' => 'core/api/messages.php',
        'api/im-send' => 'core/api/im-send.php',
        'api/im-send-file' => 'core/api/im-send-file.php',
        'api/im-discard' => 'core/api/im-discard.php',
        'api/im-upload' => 'core/api/im-upload.php',
        'api/message-draft' => 'core/api/message-draft.php',
        'follow' => 'core/follow.php',
        'files/action' => 'core/action.php',
        'upload' => 'core/upload.php',
        'file/view' => 'core/file.php',
        'file/raw' => 'core/raw.php',
        'file/download' => 'core/file-download.php',
        'file/preview' => 'core/preview.php',
        'preview' => 'core/preview.php',
        'download' => 'core/download.php',
        'file/comment' => 'core/file-comment.php',
        'public' => 'core/public.php',
        'settings' => 'core/settings.php',
        'login' => 'core/login.php',
        'register' => 'core/register.php',
        'logout' => 'core/logout.php',
        'admin' => 'core/admin.php',
        'admin/users' => 'core/admin/users.php',
        'admin/user' => 'core/admin/user.php',
        'admin/files' => 'core/admin/files.php',
        'admin/files/trash' => 'core/admin/files-trash.php',
        'admin/logs' => 'core/admin/logs.php',
        'admin/settings' => 'core/admin/settings.php',
        'admin/notices' => 'core/admin/notices.php',
        'api/theme' => 'core/api/theme.php',
        'api/discuss' => 'core/api/discuss.php',
        'discuss' => 'core/discuss.php',
        'api/folders' => 'core/api/folders.php',
        'api/uploadwait' => 'core/api/uploadwait.php',
        'api/email' => 'core/api/email.php',
        'api/chunk' => 'core/api/chunk.php',
        'api/finish' => 'core/api/finish.php',
        'api/markdown' => 'core/api/markdown.php',
        'fchat/attachment' => 'core/fchat-attachment.php',
        'fchat/download' => 'core/fchat-attachment.php',
        'fchat/thumb' => 'core/fchat-thumb.php',
        'fchat/channel' => 'core/fchat-channel.php',
        'api/fchat/send' => 'core/api/fchat-send.php',
        'api/fchat/poll' => 'core/api/fchat-poll.php',
        'api/fchat/upload' => 'core/api/fchat-upload.php',
        'api/fchat/delete' => 'core/api/fchat-delete.php',
        'api/fchat/search' => 'core/api/fchat-search.php',
        'api/fchat/sidebar' => 'core/api/fchat-sidebar.php',
        'api/fchat/around' => 'core/api/fchat-around.php',
        'api/fchat/profile' => 'core/api/fchat-profile.php',
        'api/fchat/channels' => 'core/api/fchat-channels.php',
        'api/fchat/channel-create' => 'core/api/fchat-channel-create.php',
        'api/fchat/channel-unlock' => 'core/api/fchat-channel-unlock.php',
    );
    if (edition_forum()) {
        $files['admin'] = 'core/fchat-admin.php';
    }
    return $files;
}

function url($r, $params = array())
{
    $params = is_array($params) ? $params : array();
    $path = nd_route_path($r, $params);
    if ($path !== null) {
        $u = ND_BASE_URL . ltrim($path, '/');
        if ($path === '/') {
            $u = ND_BASE_URL;
        }
        $sep = '?';
        foreach ($params as $k => $v) {
            if ($v === null || $v === '') {
                continue;
            }
            $u .= $sep . rawurlencode((string) $k) . '=' . rawurlencode((string) $v);
            $sep = '&';
        }
        return $u;
    }
    $map = nd_page_files();
    $file = isset($map[$r]) ? $map[$r] : 'index.php';
    $u = ND_BASE_URL . $file;
    $sep = '?';
    foreach ($params as $k => $v) {
        if ($v === null || $v === '') {
            continue;
        }
        $u .= $sep . rawurlencode((string) $k) . '=' . rawurlencode((string) $v);
        $sep = '&';
    }
    return $u;
}

function abs_url($r, $params = array())
{
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
    return ($https ? 'https://' : 'http://') . $host . url($r, $params);
}

function redirect($to)
{
    header('Location: ' . $to);
    exit;
}

function flash($type, $msg)
{
    if (!isset($_SESSION['_flash'])) {
        $_SESSION['_flash'] = array();
    }
    $_SESSION['_flash'][] = array($type, $msg);
}

function take_flashes()
{
    $out = isset($_SESSION['_flash']) ? $_SESSION['_flash'] : array();
    unset($_SESSION['_flash']);
    return $out;
}

function csrf_token()
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['_csrf'];
}

function csrf_field()
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check()
{
    $token = '';
    if (isset($_POST['_csrf'])) {
        $token = (string) $_POST['_csrf'];
    } elseif (isset($_SERVER['HTTP_X_CSRF'])) {
        $token = (string) $_SERVER['HTTP_X_CSRF'];
    }
    $known = isset($_SESSION['_csrf']) ? (string) $_SESSION['_csrf'] : '';
    if ($known === '' || $token === '' || !hash_equals($known, $token)) {
        http_response_code(419);
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><meta charset="utf-8"><title>会话已过期</title>'
            . '<body style="font:15px/1.7 system-ui,sans-serif;padding:48px;color:#333">'
            . '<h1 style="font-size:20px">会话已过期</h1><p>请刷新页面后重试。</p></body>';
        exit;
    }
}

function client_ip()
{
    if (ND_TRUST_PROXY) {
        $keys = array('HTTP_CF_CONNECTING_IP', 'HTTP_X_REAL_IP', 'HTTP_X_FORWARDED_FOR');
        foreach ($keys as $k) {
            if (!empty($_SERVER[$k])) {
                $parts = explode(',', (string) $_SERVER[$k]);
                $ip = trim($parts[0]);
                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    return $ip;
                }
            }
        }
    }
    return isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '0.0.0.0';
}

function user_agent()
{
    $ua = isset($_SERVER['HTTP_USER_AGENT']) ? (string) $_SERVER['HTTP_USER_AGENT'] : '';
    return mb_substr($ua, 0, 255);
}

function fmt_size($bytes)
{
    $bytes = (float) $bytes;
    $units = array('B', 'KB', 'MB', 'GB', 'TB', 'PB');
    $i = 0;
    while ($bytes >= 1024 && $i < 5) {
        $bytes = $bytes / 1024;
        $i++;
    }
    if ($i === 0) {
        return (int) $bytes . ' B';
    }
    $num = number_format($bytes, $bytes >= 100 ? 0 : 1, '.', '');
    if (strpos($num, '.') !== false) {
        $num = rtrim(rtrim($num, '0'), '.');
    }
    return $num . ' ' . $units[$i];
}

function time_ago($ts)
{
    if (!$ts) {
        return '—';
    }
    $t = strtotime($ts);
    if (!$t) {
        return (string) $ts;
    }
    $diff = time() - $t;
    if ($diff < 0) {
        return date('Y-m-d H:i', $t);
    }
    if ($diff < 60) {
        return '刚刚';
    }
    if ($diff < 3600) {
        return floor($diff / 60) . ' 分钟前';
    }
    if ($diff < 86400) {
        return floor($diff / 3600) . ' 小时前';
    }
    if ($diff < 86400 * 30) {
        return floor($diff / 86400) . ' 天前';
    }
    return date('Y-m-d', $t);
}

function json_out($data, $code = 200)
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function post($key, $default = '')
{
    return isset($_POST[$key]) ? $_POST[$key] : $default;
}

function query($key, $default = '')
{
    return isset($_GET[$key]) ? $_GET[$key] : $default;
}

function clean_name($name)
{
    $name = str_replace(array('\\', '/', "\0"), array('_', '_', ''), (string) $name);
    $name = preg_replace('/[\x00-\x1F\x7F]/u', '', $name);
    $name = trim($name);
    $name = trim($name, '. ');
    if ($name === '' || $name === '.' || $name === '..') {
        return '';
    }
    if (mb_strlen($name, 'UTF-8') > 160) {
        $name = mb_substr($name, 0, 160, 'UTF-8');
    }
    return $name;
}

function split_ext($name)
{
    $pos = strrpos($name, '.');
    if ($pos === false || $pos === 0) {
        return array($name, '');
    }
    return array(substr($name, 0, $pos), substr($name, $pos));
}

function is_ajax()
{
    return isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower((string) $_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

function mime_of($path, $name = '')
{
    $mime = '';
    if (function_exists('finfo_open') && $name !== '' && is_file($path)) {
        try {
            $fi = finfo_open(FILEINFO_MIME_TYPE);
            if ($fi) {
                $mime = (string) finfo_file($fi, $path);
                // PHP 8.5 起 finfo_close() 已弃用，finfo 对象会自动释放
                if (PHP_VERSION_ID < 80500) {
                    @finfo_close($fi);
                }
                unset($fi);
            }
        } catch (Exception $ex) {
            $mime = '';
        } catch (Error $ex) {
            $mime = '';
        }
    }
    if ($mime === '' && $name !== '') {
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $map = array(
            'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif',
            'webp' => 'image/webp', 'svg' => 'image/svg+xml', 'bmp' => 'image/bmp', 'ico' => 'image/x-icon',
            'txt' => 'text/plain', 'md' => 'text/markdown', 'log' => 'text/plain', 'csv' => 'text/csv',
            'json' => 'application/json', 'xml' => 'application/xml', 'html' => 'text/html', 'css' => 'text/css',
            'js' => 'application/javascript', 'php' => 'text/plain', 'ini' => 'text/plain', 'yml' => 'text/plain',
            'yaml' => 'text/plain', 'sh' => 'text/plain', 'py' => 'text/plain', 'c' => 'text/plain', 'cpp' => 'text/plain',
            'h' => 'text/plain', 'sql' => 'text/plain', 'pdf' => 'application/pdf', 'zip' => 'application/zip',
            'rar' => 'application/vnd.rar', '7z' => 'application/x-7z-compressed', 'gz' => 'application/gzip',
            'tar' => 'application/x-tar', 'mp3' => 'audio/mpeg', 'wav' => 'audio/wav', 'flac' => 'audio/flac',
            'mp4' => 'video/mp4', 'webm' => 'video/webm', 'mkv' => 'video/x-matroska', 'mov' => 'video/quicktime',
            'doc' => 'application/msword', 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xls' => 'application/vnd.ms-excel', 'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'ppt' => 'application/vnd.ms-powerpoint', 'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        );
        if (isset($map[$ext])) {
            $mime = $map[$ext];
        }
    }
    return $mime !== '' ? $mime : 'application/octet-stream';
}

function file_kind($name, $mime)
{
    if (strpos($mime, 'image/') === 0) {
        return 'image';
    }
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $text = array('txt', 'md', 'markdown', 'log', 'csv', 'json', 'xml', 'ini', 'yml', 'yaml', 'php', 'js', 'css', 'html', 'sql', 'py', 'sh', 'c', 'cpp', 'h', 'java', 'go', 'rs', 'rb', 'ts');
    if (in_array($ext, $text, true)) {
        return 'text';
    }
    if (in_array($ext, array('zip', 'rar', '7z', 'gz', 'tar', 'bz2', 'xz'), true)) {
        return 'archive';
    }
    if (strpos($mime, 'video/') === 0) {
        return 'video';
    }
    if (strpos($mime, 'audio/') === 0) {
        return 'audio';
    }
    if ($ext === 'pdf') {
        return 'pdf';
    }
    return 'file';
}

function php_upload_limit()
{
    $to_bytes = function ($v) {
        $v = trim((string) $v);
        if ($v === '') {
            return 0;
        }
        $unit = strtolower(substr($v, -1));
        $num = (float) $v;
        if ($unit === 'g') {
            $num *= 1024 * 1024 * 1024;
        } elseif ($unit === 'm') {
            $num *= 1024 * 1024;
        } elseif ($unit === 'k') {
            $num *= 1024;
        }
        return (int) $num;
    };
    $a = $to_bytes(ini_get('upload_max_filesize'));
    $b = $to_bytes(ini_get('post_max_size'));
    $limits = array();
    if ($a > 0) {
        $limits[] = $a;
    }
    if ($b > 0) {
        $limits[] = $b;
    }
    if (!$limits) {
        return 0;
    }
    return (int) min($limits);
}

function max_upload_bytes()
{
    $cfg = (int) cfg('max_upload_mb', 0) * 1024 * 1024;
    if ($cfg > 0) {
        return $cfg;
    }
    $php = php_upload_limit();
    return $php > 0 ? $php : 0;
}

function bool_post($key)
{
    $v = strtolower((string) post($key, ''));
    return $v === '1' || $v === 'on' || $v === 'true' || $v === 'yes';
}

function str_limit($s, $len)
{
    return mb_substr((string) $s, 0, $len, 'UTF-8');
}

/**
 * 干净 URL 路径表。返回 null 表示没有专用路径，走旧的 xxx.php 形式。
 * 路径参数会被从 $params 中移除，剩余参数作为查询串。
 */

/**
 * 统一分页条。route 使用 url() 的干净路由，page=1 时省略参数。
 */
function nd_pager($page, $pages, $route, $params = array(), $aria = '分页')
{
    $page = max(1, (int) $page);
    $pages = max(1, (int) $pages);
    if ($pages <= 1) {
        return '';
    }
    $page = min($page, $pages);
    $make = function ($p) use ($route, $params) {
        $args = is_array($params) ? $params : array();
        if ((int) $p > 1) {
            $args['page'] = (int) $p;
        } else {
            unset($args['page']);
        }
        return url($route, $args);
    };
    $out = '<nav class="pager" aria-label="' . e($aria) . '">';
    if ($page > 1) {
        $out .= '<a class="pill pager-step" href="' . e($make($page - 1)) . '" rel="prev">上一页</a>';
    } else {
        $out .= '<span class="pill pager-step is-disabled">上一页</span>';
    }
    $window = 2;
    $last = 0;
    for ($p = 1; $p <= $pages; $p++) {
        $show = $p === 1 || $p === $pages || ($p >= $page - $window && $p <= $page + $window);
        if (!$show) {
            continue;
        }
        if ($last > 0 && $p - $last > 1) {
            $out .= '<span class="pager-gap">…</span>';
        }
        if ($p === $page) {
            $out .= '<span class="pill is-active" aria-current="page">' . $p . '</span>';
        } else {
            $out .= '<a class="pill" href="' . e($make($p)) . '">' . $p . '</a>';
        }
        $last = $p;
    }
    if ($page < $pages) {
        $out .= '<a class="pill pager-step" href="' . e($make($page + 1)) . '" rel="next">下一页</a>';
    } else {
        $out .= '<span class="pill pager-step is-disabled">下一页</span>';
    }
    $out .= '<span class="pager-info">第 ' . $page . ' / ' . $pages . ' 页</span>';
    return $out . '</nav>';
}

function nd_route_path($r, &$params)
{
    if (!is_array($params)) {
        $params = array();
    }
    $p = &$params;
    $id = function ($key) use (&$p) {
        $v = isset($p[$key]) ? (int) $p[$key] : 0;
        unset($p[$key]);
        return $v;
    };
    $raw = function ($key) use (&$p) {
        $v = isset($p[$key]) ? (string) $p[$key] : '';
        unset($p[$key]);
        return $v;
    };

    if ($r === 'home') {
        return '/';
    }
    if ($r === 'teams') {
        return '/teams';
    }
    if ($r === 'oi') {
        return '/oi';
    }
    if ($r === 'discuss') {
        return '/discuss';
    }
    if ($r === 'fchat/attachment') {
        $fid = $id('id');
        return $fid > 0 ? '/forum/att/' . $fid : '/';
    }
    if ($r === 'fchat/download') {
        $fid = $id('id');
        return $fid > 0 ? '/forum/att/' . $fid . '/download' : '/';
    }
    if ($r === 'fchat/thumb') {
        $fid = $id('id');
        return $fid > 0 ? '/forum/thumb/' . $fid : '/';
    }
    if ($r === 'fchat/channel') {
        $slug = strtolower($raw('slug'));
        return preg_match('/^[a-z0-9]{4,32}$/', $slug) ? '/c/' . $slug : '/';
    }
    if (strpos($r, 'api/fchat/') === 0) {
        return '/' . $r;
    }
    if ($r === 'team/oi' || $r === 'team/oi/contest' || $r === 'team/oi/problem' || $r === 'team/oi/announcements') {
        $gid = $id('id');
        if ($gid <= 0) {
            return '/teams';
        }
        if ($r === 'team/oi/contest') {
            $cid = $id('cid');
            return $cid > 0 ? '/team/' . $gid . '/oi/contest/' . $cid : '/team/' . $gid . '/oi';
        }
        if ($r === 'team/oi/problem') {
            $pid = $id('pid');
            return $pid > 0 ? '/team/' . $gid . '/oi/problem/' . $pid : '/team/' . $gid . '/oi';
        }
        if ($r === 'team/oi/announcements') {
            return '/team/' . $gid . '/oi/announcements';
        }
        return '/team/' . $gid . '/oi';
    }
    if ($r === 'team' || $r === 'team/settings' || $r === 'team/upload') {
        $gid = $id('id');
        $dir = $id('dir');
        $page = $id('page');
        if ($gid <= 0) {
            return '/teams';
        }
        if ($r === 'team/settings') {
            return '/team/' . $gid . '/settings';
        }
        if ($r === 'team/upload') {
            return '/team/' . $gid . '/upload';
        }
        if ($dir > 0) {
            return '/team/' . $gid . '/dir/' . $dir . ($page > 1 ? '/page/' . $page : '');
        }
        return '/team/' . $gid . ($page > 1 ? '/page/' . $page : '');
    }
    if ($r === 'file/version') {
        $fid = $id('id');
        $v = $id('v');
        return $fid > 0 && $v > 0 ? '/file/' . $fid . '/version/' . $v : '/files';
    }
    if ($r === 'search') {
        return '/search';
    }
    if ($r === 'admin/invites') {
        return '/admin/invites';
    }
    if ($r === 'files' && isset($p['trash']) && (string) $p['trash'] === '1') {
        $r = 'files/trash';
        unset($p['trash']);
    }
    if ($r === 'admin/files' && isset($p['trash']) && (string) $p['trash'] === '1') {
        $r = 'admin/files/trash';
        unset($p['trash']);
    }

    switch ($r) {
        case 'article':
            $token = $raw('t');
            $page = $id('page');
            if ($token !== '') {
                unset($p['id']);
                return '/article/' . rawurlencode($token) . ($page > 1 ? '/page/' . $page : '');
            }
            $articleId = $id('id');
            return $articleId > 0 ? '/article/' . $articleId . ($page > 1 ? '/page/' . $page : '') : '/article';

        case 'article/edit':
            $articleId = $id('id');
            return $articleId > 0 ? '/article/edit/' . $articleId : '/article/edit';

        case 'forum/post':
            $threadId = $id('id');
            $page = $id('page');
            return $threadId > 0 ? '/forum/' . $threadId . ($page > 1 ? '/page/' . $page : '') : '/forum';

        case 'forum/edit':
            $threadId = $id('id');
            return $threadId > 0 ? '/forum/edit/' . $threadId : '/forum/edit';

        case 'profile':
            $uid = $id('id');
            $tab = $raw('tab');
            if ($uid <= 0) {
                return '/u';
            }
            $allowed = array('articles', 'followers', 'following', 'files');
            if ($tab !== '' && in_array($tab, $allowed, true) && $tab !== 'articles') {
                return '/u/' . $uid . '/' . $tab;
            }
            return '/u/' . $uid;

        case 'messages':
            $peer = $id('peer');
            return $peer > 0 ? '/messages/' . $peer : '/messages';

        case 'share':
            $token = $raw('t');
            return $token !== '' ? '/s/' . rawurlencode($token) : '/shares';

        case 'social/share':
            $token = $raw('t');
            return $token !== '' ? '/share/' . rawurlencode($token) : '/share';

        case 'file/view':
            $fileId = $id('id');
            return $fileId > 0 ? '/file/' . $fileId : '/files';

        case 'file/raw':
            $token = $raw('t');
            if ($token !== '') {
                unset($p['id']);
                return '/f/' . rawurlencode($token);
            }
            $fileId = $id('id');
            return $fileId > 0 ? '/file/' . $fileId . '/raw' : '/files';

        case 'file/download':
            $token = $raw('t');
            if ($token !== '') {
                unset($p['id']);
                return '/d/' . rawurlencode($token);
            }
            $fileId = $id('id');
            if ($fileId <= 0) {
                $fileId = $id('fid');
            }
            return $fileId > 0 ? '/file/' . $fileId . '/download' : '/download';

        case 'file/preview':
            $token = $raw('t');
            if ($token !== '') {
                unset($p['id'], $p['fid']);
                return '/p/' . rawurlencode($token);
            }
            $fileId = $id('id');
            if ($fileId <= 0) {
                $fileId = $id('fid');
            }
            return $fileId > 0 ? '/file/' . $fileId . '/preview' : '/preview';

        case 'file/comment':
            $fileId = $id('id');
            return $fileId > 0 ? '/file/' . $fileId . '/comment' : '/file/comment';

        case 'im-file':
            $attId = $id('id');
            return $attId > 0 ? '/im/file/' . $attId : '/messages';

        case 'admin/user':
            $uid = $id('id');
            return $uid > 0 ? '/admin/user/' . $uid : '/admin/users';
    }

    $paged = array(
        'articles' => '/articles',
        'forum' => '/forum',
        'people' => '/people',
        'feed' => '/feed',
        'admin/users' => '/admin/users',
        'admin/logs' => '/admin/logs',
    );
    if (isset($paged[$r])) {
        $path = $paged[$r];
        $page = $id('page');
        if ($page > 1) {
            $path .= '/page/' . $page;
        }
        return $path;
    }

    $flat = array(
        'files' => '/files',
        'files/trash' => '/files/trash',
        'starred' => '/starred',
        'recent' => '/recent',
        'shares' => '/shares',
        'articles/mine' => '/articles/mine',
        'articles/trash' => '/articles/trash',
        'forum' => '/forum',
        'forum/new' => '/forum/new',
        'forum/action' => '/forum/action',
        'article/action' => '/article/action',
        'people' => '/people',
        'feed' => '/feed',
        'notifications' => '/notifications',
        'discuss' => '/discuss',
        'blocked' => '/blocked',
        'follow' => '/follow',
        'files/action' => '/files/action',
        'upload' => '/upload',
        'public' => '/public',
        'settings' => '/settings',
        'login' => '/login',
        'register' => '/register',
        'logout' => '/logout',
        'admin' => '/admin',
        'admin/users' => '/admin/users',
        'admin/files' => '/admin/files',
        'admin/files/trash' => '/admin/files/trash',
        'admin/logs' => '/admin/logs',
        'admin/settings' => '/admin/settings',
        'admin/notices' => '/admin/notices',
        'download' => '/download',
        'preview' => '/preview',
    );
    if (isset($flat[$r])) {
        return $flat[$r];
    }

    if (strpos($r, 'api/') === 0) {
        return '/' . $r;
    }
    return null;
}

/** 把 REQUEST_URI 解析成页面文件与参数；供 router.php 和测试使用。 */
function nd_route_match($uri)
{
    $path = parse_url((string) $uri, PHP_URL_PATH);
    $path = is_string($path) ? trim($path, '/') : '';
    $rules = array(
        array('~^$~', 'home', 'index.php', array()),
        array('~^oi$~', 'oi', 'core/oi.php', array()),
        array('~^discuss$~', 'discuss', 'core/discuss.php', array()),
        array('~^forum/att/(\d+)$~', 'fchat/attachment', 'core/fchat-attachment.php', array('id')),
        array('~^forum/att/(\d+)/download$~', 'fchat/download', 'core/fchat-attachment.php', array('id')),
        array('~^forum/thumb/(\d+)$~', 'fchat/thumb', 'core/fchat-thumb.php', array('id')),
        array('~^c/([a-z0-9]{4,32})$~', 'fchat/channel', 'core/fchat-channel.php', array('slug')),
        array('~^api/fchat/(send|poll|upload|delete|search|sidebar|around|profile|channels|channel-create|channel-unlock)$~', 'api/fchat', 'core/api/fchat-$1.php', array()),
        array('~^teams$~', 'teams', 'core/teams.php', array()),
        array('~^team/(\d+)/oi/contest/(\d+)$~', 'team/oi/contest', 'core/team-oi.php', array('id', 'cid')),
        array('~^team/(\d+)/oi/problem/(\d+)$~', 'team/oi/problem', 'core/team-oi.php', array('id', 'pid')),
        array('~^team/(\d+)/oi/(announcements)$~', 'team/oi/announcements', 'core/team-oi.php', array('id', 'view')),
        array('~^team/(\d+)/oi$~', 'team/oi', 'core/team-oi.php', array('id')),
        array('~^team/(\d+)/settings$~', 'team/settings', 'core/team-settings.php', array('id')),
        array('~^team/(\d+)/upload$~', 'team/upload', 'core/team-upload.php', array('id')),
        array('~^team/(\d+)/dir/(\d+)/page/(\d+)$~', 'team', 'core/team.php', array('id', 'dir', 'page')),
        array('~^team/(\d+)/dir/(\d+)$~', 'team', 'core/team.php', array('id', 'dir')),
        array('~^team/(\d+)/page/(\d+)$~', 'team', 'core/team.php', array('id', 'page')),
        array('~^team/(\d+)$~', 'team', 'core/team.php', array('id')),
        array('~^file/(\d+)/version/(\d+)$~', 'file/version', 'routes/files/version.php', array('id', 'v')),
        array('~^files/trash$~', 'files/trash', 'core/trash.php', array()),
        array('~^files/action$~', 'files/action', 'core/action.php', array()),
        array('~^files$~', 'files', 'core/files.php', array()),
        array('~^starred$~', 'starred', 'core/starred.php', array()),
        array('~^recent$~', 'recent', 'core/recent.php', array()),
        array('~^shares$~', 'shares', 'core/shares.php', array()),
        array('~^articles/mine$~', 'articles/mine', 'core/my-articles.php', array()),
        array('~^articles/trash$~', 'articles/trash', 'core/article-trash.php', array()),
        array('~^articles/page/(\d+)$~', 'articles', 'core/articles.php', array('page')),
        array('~^articles$~', 'articles', 'core/articles.php', array()),
        array('~^article/edit/(\d+)$~', 'article/edit', 'core/article-edit.php', array('id')),
        array('~^article/edit$~', 'article/edit', 'core/article-edit.php', array()),
        array('~^article/action$~', 'article/action', 'core/article-action.php', array()),
        array('~^article/([A-Za-z0-9_-]{1,64})/page/(\d+)$~', 'article', 'core/article.php', array('t', 'page')),
        array('~^article/([A-Za-z0-9_-]{1,64})$~', 'article', 'core/article.php', array('t')),
        array('~^article$~', 'article', 'core/article.php', array()),
        array('~^forum/edit/(\d+)$~', 'forum/edit', 'core/forum-edit.php', array('id')),
        array('~^forum/new$~', 'forum/new', 'core/forum-new.php', array()),
        array('~^forum/action$~', 'forum/action', 'core/forum-action.php', array()),
        array('~^forum/page/(\d+)$~', 'forum', 'core/forum.php', array('page')),
        array('~^forum/(\d+)/page/(\d+)$~', 'forum/post', 'core/forum-post.php', array('id', 'page')),
        array('~^forum/(\d+)$~', 'forum/post', 'core/forum-post.php', array('id')),
        array('~^forum$~', 'forum', 'core/forum.php', array()),
        array('~^people/page/(\d+)$~', 'people', 'core/people.php', array('page')),
        array('~^people$~', 'people', 'core/people.php', array()),
        array('~^u/(\d+)/(articles|followers|following|files)$~', 'profile', 'core/profile.php', array('id', 'tab')),
        array('~^u/(\d+)$~', 'profile', 'core/profile.php', array('id')),
        array('~^feed/page/(\d+)$~', 'feed', 'core/feed.php', array('page')),
        array('~^feed$~', 'feed', 'core/feed.php', array()),
        array('~^notifications$~', 'notifications', 'core/notifications.php', array()),
        array('~^messages/(\d+)$~', 'messages', 'messages.php', array('peer')),
        array('~^messages$~', 'messages', 'messages.php', array()),
        array('~^blocked$~', 'blocked', 'core/blocked.php', array()),
        array('~^im/file/(\d+)$~', 'im-file', 'core/im-file.php', array('id')),
        array('~^follow$~', 'follow', 'core/follow.php', array()),
        array('~^upload$~', 'upload', 'core/upload.php', array()),
        array('~^file/(\d+)/comment$~', 'file/comment', 'core/file-comment.php', array('id')),
        array('~^file/comment$~', 'file/comment', 'core/file-comment.php', array()),
        array('~^file/(\d+)/raw$~', 'file/raw', 'core/raw.php', array('id')),
        array('~^file/(\d+)/download$~', 'file/download', 'core/file-download.php', array('id')),
        array('~^file/(\d+)/preview$~', 'file/preview', 'core/preview.php', array('fid')),
        array('~^file/(\d+)$~', 'file/view', 'core/file.php', array('id')),
        array('~^preview$~', 'preview', 'core/preview.php', array()),
        array('~^download$~', 'download', 'core/download.php', array()),
        array('~^public$~', 'public', 'core/public.php', array()),
        array('~^search$~', 'search', 'core/search.php', array()),
        array('~^settings$~', 'settings', 'core/settings.php', array()),
        array('~^login$~', 'login', 'core/login.php', array()),
        array('~^register$~', 'register', 'core/register.php', array()),
        array('~^logout$~', 'logout', 'core/logout.php', array()),
        array('~^admin/users/page/(\d+)$~', 'admin/users', 'core/admin/users.php', array('page')),
        array('~^admin/users$~', 'admin/users', 'core/admin/users.php', array()),
        array('~^admin/user/(\d+)$~', 'admin/user', 'core/admin/user.php', array('id')),
        array('~^admin/files/trash$~', 'admin/files/trash', 'core/admin/files-trash.php', array()),
        array('~^admin/files$~', 'admin/files', 'core/admin/files.php', array()),
        array('~^admin/logs/page/(\d+)$~', 'admin/logs', 'core/admin/logs.php', array('page')),
        array('~^admin/logs$~', 'admin/logs', 'core/admin/logs.php', array()),
        array('~^admin/invites$~', 'admin/invites', 'core/admin/invites.php', array()),
        array('~^admin/notices$~', 'admin/notices', 'core/admin/notices.php', array()),
        array('~^admin/settings$~', 'admin/settings', 'core/admin/settings.php', array()),
        array('~^admin$~', 'admin', edition_forum() ? 'core/fchat-admin.php' : 'core/admin.php', array()),
        array('~^share/([A-Za-z0-9]{16,64})$~', 'social/share', 'core/share-social.php', array('t')),
        array('~^s/([A-Za-z0-9]{16,64})$~', 'share', 'core/share.php', array('t')),
        array('~^d/([A-Za-z0-9]{16,64})$~', 'file/download', 'core/download.php', array('t')),
        array('~^f/([A-Za-z0-9]{16,64})$~', 'file/raw', 'core/raw.php', array('t')),
        array('~^p/([A-Za-z0-9]{16,64})$~', 'file/preview', 'core/preview.php', array('t')),
        array('~^api/(theme|folders|uploadwait|email|chunk|finish|markdown|discuss|im-token|messages|im-send|im-send-file|im-discard|im-upload|message-draft)$~', 'api', 'core/api/$1.php', array()),
    );
    foreach ($rules as $rule) {
        if (preg_match($rule[0], $path, $m)) {
            $params = array();
            foreach ($rule[3] as $i => $key) {
                $params[$key] = isset($m[$i + 1]) ? $m[$i + 1] : '';
            }
            if ($rule[1] === 'article' && isset($params['t']) && ctype_digit((string) $params['t'])) {
                $params['id'] = $params['t'];
            }
            $file = str_replace('$1', isset($m[1]) ? $m[1] : '', $rule[2]);
            return array('key' => $rule[1], 'file' => $file, 'params' => $params);
        }
    }
    return null;
}
