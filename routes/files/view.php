<?php

require ND_APP . '/stream.php';

require_login();
$me = current_user();
$id = (int) query('id', 0);
$row = fs_row($id);
if (!$row) {
    render_view('error', array('title' => '文件不存在', 'code' => 404, 'message' => '文件不存在或已被删除。'));
    exit;
}
if (!fs_can_view($row, $me)) {
    render_view('error', array('title' => '无权访问', 'code' => 403, 'message' => '这个文件是私有的。'));
    exit;
}

$kind = file_kind($row['name'], $row['mime']);
$text = '';
$needPw = nd_stream_needs_pw($row, $me);
if ($kind === 'text' && !$needPw) {
    $path = fs_blob_dir($row['scope'], (int) $row['owner_id']) . '/' . (int) $row['id'];
    if (is_file($path)) {
        $fp = fopen($path, 'rb');
        if ($fp) {
            $text = (string) fread($fp, ND_TEXT_PREVIEW_LIMIT);
            fclose($fp);
        }
    }
}

$owner = (int) $row['owner_id'];
$isOwner = fs_is_owner($row, $me);
$canSeeLogs = $isOwner || is_init($me) || in_admin_mode();
$uploader = null;
$group = null;
if ($row['scope'] === 'group') {
    $group = nd_group_row($owner);
    $uploader = array('id' => 0, 'username' => $group ? ('团队 · ' . $group['name']) : '团队空间');
} elseif ($owner > 0) {
    $uploader = db_one(db('users'), 'SELECT id, username FROM users WHERE id = ?', array($owner));
}

$dirUrl = $row['scope'] === 'public'
    ? url('public', array('dir' => (int) $row['parent']))
    : ($row['scope'] === 'group'
        ? url('team', array('id' => $owner, 'dir' => (int) $row['parent']))
        : url('files', array('dir' => (int) $row['parent'])));

$comments = ((int) $row['is_dir'] === 1 || edition_oi()) ? array() : file_comments((int) $row['id']);
$commentUserIds = array();
foreach ($comments as $c) {
    $commentUserIds[] = (int) $c['user_id'];
}
$commentUsers = social_users_map($commentUserIds);
$commentCanDelete = array();
foreach ($comments as $c) {
    $commentCanDelete[(int) $c['id']] = file_comment_can_delete($c, $row, $me);
}
$canComment = !edition_oi() && !$needPw && (int) $row['is_dir'] !== 1;

$displayTitle = isset($row['title']) && trim((string) $row['title']) !== '' ? (string) $row['title'] : (string) $row['name'];
render_view('preview', array(
    'title' => $displayTitle,
    'file' => $row,
    'kind' => $kind,
    'text' => $text,
    'need_pw' => $needPw,
    'dir_url' => $dirUrl,
    'crumbs' => fs_breadcrumb($row['scope'], $owner, (int) $row['parent']),
    'link' => fs_share_url($row),
    'share_row' => fs_share_current((int) $row['id'], (int) $me['id']),
    'direct_link' => fs_direct_url($row, false, true),
    'download_href' => fs_direct_url($row),
    'preview_href' => fs_direct_url($row, true),
    'me' => $me,
    'uploader' => $uploader,
    'upload_log' => fs_upload_log((int) $row['id']),
    'dl_count' => fs_download_count((int) $row['id']),
    'recent' => $canSeeLogs ? fs_recent_downloads((int) $row['id'], 12) : array(),
    'can_see_logs' => $canSeeLogs,
    'guest_visible' => $row['scope'] === 'public' && fs_guest_visible($row),
    'can_rename' => fs_can_rename($row, $me),
    'can_delete' => fs_can_delete($row, $me),
    'can_purge' => fs_can_purge($me),
    'can_download' => fs_can_download($row, $me),
    'can_share' => fs_can_share($row, $me),
    'group' => $group,
    'versions' => nd_file_versions((int) $row['id']),
    'can_move' => fs_can_rename($row, $me),
    'comments' => $comments,
    'comment_users' => $commentUsers,
    'comment_can_delete' => $commentCanDelete,
    'can_comment' => $canComment,
));
