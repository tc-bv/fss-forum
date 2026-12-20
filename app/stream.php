<?php

function nd_share_blocked($row, $user, $viaToken)
{
    if ($viaToken) {
        return false;
    }
    if (fs_share_active($row)) {
        return false;
    }
    if (fs_is_owner($row, $user) || is_init($user) || in_admin_mode()) {
        return false;
    }
    return true;
}

function nd_unlock_key($row, $user)
{
    return (int) $row['id'] . ':' . ($user ? (int) $user['id'] : 0);
}

function nd_stream_needs_pw($row, $user)
{
    if (!$row || $row['pw'] === '') {
        return false;
    }
    if (fs_is_owner($row, $user) || is_init($user)) {
        return false;
    }
    return empty($_SESSION['unlock'][nd_unlock_key($row, $user)]);
}

function nd_stream_allowed($row, $user, $viaToken = false)
{
    if (!$row) {
        return false;
    }
    $public = $row['scope'] === 'public' || (int) $row['is_public'] === 1;
    if ($public) {
        if ($user) {
            return true;
        }
        if (fs_guest_visible($row)) {
            return true;
        }
        return $viaToken;
    }
    if ($row['scope'] === 'group') {
        if (fs_can_view($row, $user)) {
            return true;
        }
        return $viaToken;
    }
    if (fs_can_view($row, $user)) {
        return true;
    }
    return $viaToken;
}

function nd_send_file($row, $attach, $logIt)
{
    @set_time_limit(0);
    @ini_set('zlib.output_compression', 'Off');
    @ini_set('output_buffering', 'Off');
    @ini_set('implicit_flush', '1');
    $path = fs_blob_dir($row['scope'], (int) $row['owner_id']) . '/' . (int) $row['id'];
    if (!is_file($path)) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        echo '文件数据不存在';
        exit;
    }
    $name = (string) $row['name'];
    $mime = (string) $row['mime'];
    $kind = file_kind($name, $mime);
    $inlineMime = $mime;
    if ($kind === 'text') {
        $inlineMime = 'text/plain; charset=utf-8';
    } elseif ($kind === 'image' && strpos($mime, 'svg') !== false) {
        $inlineMime = 'image/svg+xml';
    }
    $size = (int) filesize($path);

    if ($logIt) {
        log_download((int) $row['id'], (int) $row['owner_id'], $name, $attach ? 'download' : 'preview');
    }

    /* 释放会话锁：大文件传输期间不再阻塞同一用户的其它请求 */
    if (function_exists('session_status') && session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }

    $mtime = (int) filemtime($path);
    $etag = '"' . dechex((int) $row['id']) . '-' . dechex($size) . '-' . dechex($mtime) . '"';
    header('Accept-Ranges: bytes');
    header('ETag: ' . $etag);
    header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');
    header('X-Accel-Buffering: no');
    if (!isset($_SERVER['HTTP_RANGE']) && isset($_SERVER['HTTP_IF_NONE_MATCH'])
        && trim((string) $_SERVER['HTTP_IF_NONE_MATCH']) === $etag) {
        http_response_code(304);
        exit;
    }
    header('Cache-Control: private, max-age=0, must-revalidate');
    header_remove('Pragma');
    header_remove('Expires');
    header('X-Content-Type-Options: nosniff');
    if (!$attach) {
        header('Content-Security-Policy: default-src \'none\'; style-src \'unsafe-inline\'; img-src data:');
    }

    $disposition = $attach ? 'attachment' : 'inline';
    $fallback = preg_replace('/[^A-Za-z0-9._-]/', '_', $name);
    header('Content-Disposition: ' . $disposition . '; filename="' . $fallback . '"; filename*=UTF-8\'\'' . rawurlencode($name));
    header('Content-Type: ' . ($attach ? ($mime !== '' ? $mime : 'application/octet-stream') : $inlineMime));

    $start = 0;
    $end = $size - 1;
    $range = isset($_SERVER['HTTP_RANGE']) ? (string) $_SERVER['HTTP_RANGE'] : '';
    if ($range !== '' && preg_match('/bytes=(\d*)-(\d*)/i', $range, $m)) {
        if ($m[1] === '' && $m[2] !== '') {
            $suffix = (int) $m[2];
            $start = max(0, $size - $suffix);
        } elseif ($m[1] !== '') {
            $start = (int) $m[1];
            if ($m[2] !== '') {
                $end = min($size - 1, (int) $m[2]);
            }
        }
        if ($start > $end || $start >= $size) {
            http_response_code(416);
            header('Content-Range: bytes */' . $size);
            exit;
        }
        http_response_code(206);
        header('Content-Range: bytes ' . $start . '-' . $end . '/' . $size);
    }
    header('Content-Length: ' . ($end - $start + 1));

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    if (isset($_SERVER['REQUEST_METHOD']) && strtoupper((string) $_SERVER['REQUEST_METHOD']) === 'HEAD') {
        exit;
    }

    $fp = fopen($path, 'rb');
    if (!$fp) {
        exit;
    }
    fseek($fp, $start);
    $left = $end - $start + 1;
    while ($left > 0 && !feof($fp)) {
        if (connection_aborted()) {
            break;
        }
        /* 固定 128KB 缓冲区：内存占用与文件大小无关 */
        $chunk = fread($fp, min(131072, $left));
        if ($chunk === false || $chunk === '') {
            break;
        }
        echo $chunk;
        $left -= strlen($chunk);
        flush();
    }
    fclose($fp);
    exit;
}
