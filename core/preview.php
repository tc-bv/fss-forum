<?php
/**
 * FSS Hub - 在线预览（图片 / 文本 / 音视频）
 * 用法：/file/<id>/preview 与 /share/<token>
 */

require dirname(__DIR__) . '/config/config.php';
require ND_APP . '/bootstrap.php';
require ND_APP . '/stream.php';

$fid = isset($_GET['fid']) ? (int) $_GET['fid'] : 0;
$token = isset($_GET['t']) ? trim((string) $_GET['t']) : '';
$embed = (string) query('embed', '') === '1';

$row = $fid > 0 ? fs_row($fid) : null;
$viaToken = false;
if ($token !== '') {
    $resolved = fs_share_token_lookup($token);
    if (!$resolved) {
        $row = null;
    } else {
        $row = $resolved['row'];
        if (!$resolved['active']) {
            http_response_code(410);
            header('Content-Type: text/plain; charset=utf-8');
            echo '分享已关闭或过期';
            exit;
        }
        $viaToken = true;
    }
}

if (!$row || (int) $row['is_dir'] === 1) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo '文件不存在';
    exit;
}

$me = current_user();

if (nd_share_blocked($row, $me, $viaToken) || !nd_stream_allowed($row, $me, $viaToken) || nd_stream_needs_pw($row, $me)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo '没有预览权限';
    exit;
}

nd_send_file($row, false, !$embed);
