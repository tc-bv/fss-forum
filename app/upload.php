<?php

/**
 * 分片上传：把大文件拆成小于 PHP 上限的小块，逐块落盘后再合并。
 * 这样即使 upload_max_filesize 只有 1M/2M，也能上传几百 MB 的文件。
 */

function nd_chunk_bytes()
{
    $php = php_upload_limit();
    $limit = 2 * 1024 * 1024;
    if ($php > 0) {
        $limit = min($limit, (int) ($php * 0.8));
    }
    if ($limit < 131072) {
        $limit = 131072;
    }
    return $limit;
}

function nd_total_upload_bytes()
{
    $cfg = (int) cfg('max_upload_mb', 0) * 1024 * 1024;
    return $cfg > 0 ? $cfg : 0;
}

function nd_chunk_user_dir($uid)
{
    return ND_TMP . '/chunks/u' . (int) $uid;
}

function nd_chunk_dir($uid, $token)
{
    if (!preg_match('/^[a-f0-9]{16,48}$/', (string) $token)) {
        return '';
    }
    return nd_chunk_user_dir($uid) . '/' . $token;
}

function nd_rm_dir($dir)
{
    if (!is_dir($dir)) {
        return;
    }
    $items = @scandir($dir);
    if (!is_array($items)) {
        return;
    }
    foreach ($items as $it) {
        if ($it === '.' || $it === '..') {
            continue;
        }
        $p = $dir . '/' . $it;
        if (is_dir($p)) {
            nd_rm_dir($p);
        } else {
            @unlink($p);
        }
    }
    @rmdir($dir);
}

function nd_chunk_cleanup($maxAge = 86400)
{
    $root = ND_TMP . '/chunks';
    if (!is_dir($root)) {
        return;
    }
    $users = @scandir($root);
    if (!is_array($users)) {
        return;
    }
    $now = time();
    foreach ($users as $u) {
        if ($u === '.' || $u === '..') {
            continue;
        }
        $udir = $root . '/' . $u;
        if (!is_dir($udir)) {
            continue;
        }
        $dirs = @scandir($udir);
        if (!is_array($dirs)) {
            continue;
        }
        foreach ($dirs as $d) {
            if ($d === '.' || $d === '..') {
                continue;
            }
            $dir = $udir . '/' . $d;
            if (!is_dir($dir)) {
                continue;
            }
            $mtime = @filemtime($dir . '/meta.json');
            if ($mtime === false) {
                $mtime = @filemtime($dir);
            }
            if ($mtime !== false && $now - $mtime > $maxAge) {
                nd_rm_dir($dir);
            }
        }
    }
}

function nd_upload_error_text($code)
{
    $map = array(
        UPLOAD_ERR_INI_SIZE => '文件超过服务器单次上传上限（可分片上传）',
        UPLOAD_ERR_FORM_SIZE => '文件超过表单允许的大小',
        UPLOAD_ERR_PARTIAL => '文件只上传了一部分，请重试',
        UPLOAD_ERR_NO_FILE => '没有选择文件',
        UPLOAD_ERR_NO_TMP_DIR => '服务器缺少临时目录',
        UPLOAD_ERR_CANT_WRITE => '服务器写入磁盘失败',
        UPLOAD_ERR_EXTENSION => '上传被服务器扩展中止',
    );
    return isset($map[$code]) ? $map[$code] : ('上传失败（错误码 ' . (int) $code . '）');
}

/**
 * 合并完成后落库：返回 array('id'=>..,'name'=>..) 或 array('error'=>'...')。
 */
function nd_upload_finalize($me, $meta, $tmpPath)
{
    $uid = (int) $me['id'];
    $scope = isset($meta['scope']) ? (string) $meta['scope'] : 'user';
    $scope = in_array($scope, array('public', 'group'), true) ? $scope : 'user';
    $groupId = isset($meta['group']) ? (int) $meta['group'] : 0;
    $team = $scope === 'group' ? nd_group_row($groupId) : null;
    if ($scope === 'group' && (!$team || !nd_group_member($groupId, $uid) || (int) $team['status'] !== 1)) {
        return array('error' => '团队空间不存在或你不是该组成员');
    }
    $ownerId = $scope === 'group' ? $groupId : $uid;
    $dir = isset($meta['dir']) ? (int) $meta['dir'] : 0;
    $name = clean_name(isset($meta['name']) ? (string) $meta['name'] : '');
    $size = isset($meta['size']) ? (int) $meta['size'] : 0;
    $pw = isset($meta['pw']) ? (string) $meta['pw'] : '';
    $rel = isset($meta['path']) ? (string) $meta['path'] : '';

    if ($name === '' || $size <= 0) {
        return array('error' => '上传信息不完整');
    }
    $total = nd_total_upload_bytes();
    if ($total > 0 && $size > $total) {
        return array('error' => $name . '：超过单文件上限 ' . fmt_size($total));
    }

    if ($scope === 'group') {
        if ($dir > 0) {
            $p = fs_row($dir);
            if (!$p || $p['scope'] !== 'group' || (int) $p['owner_id'] !== $groupId || (int) $p['is_dir'] !== 1 || !fs_can_upload_into($p, $me)) {
                return array('error' => '没有这个团队目录的上传权限');
            }
        } elseif (!nd_group_can_manage($groupId, $uid) && (string) $team['default_visibility'] === 'private') {
            return array('error' => '这个团队的根目录只允许管理员上传');
        }
    } elseif ($scope === 'public') {
        if (!cfg_bool('public_guest', true) && !current_user()) {
            return array('error' => '无权上传到公共空间');
        }
        if ($dir > 0) {
            $p = fs_row($dir);
            if (!$p || $p['scope'] !== 'public' || (int) $p['is_dir'] !== 1 || !fs_can_upload_into($p, $me)) {
                return array('error' => '没有这个公共目录的上传权限');
            }
        }
    } else {
        if ($dir > 0) {
            $p = fs_row($dir);
            if (!$p || $p['scope'] !== 'user' || (int) $p['owner_id'] !== $uid || (int) $p['is_dir'] !== 1) {
                return array('error' => '目录不存在');
            }
        }
    }

    $waitMb = max(0, (int) cfg('bigfile_wait_mb', 100));
    $waitSec = max(0, (int) cfg('bigfile_wait_sec', 4));
    if ($waitSec > 0 && $waitMb > 0 && $size > $waitMb * 1048576) {
        $token = isset($meta['wait_token']) ? (string) $meta['wait_token'] : '';
        $pass = false;
        if ($token !== '' && isset($_SESSION['upwait'][$token])) {
            $w = $_SESSION['upwait'][$token];
            $pass = (int) $w['size'] === $size && (time() - (int) $w['at']) >= $waitSec;
        }
        if (!$pass) {
            return array('error' => $name . '：大文件需要稍等片刻再上传');
        }
    }

    if ($scope === 'group') {
        if (!nd_group_quota_ok($groupId, $size)) {
            return array('error' => $name . '：团队空间不足');
        }
    } elseif (!fs_quota_ok($uid, $size)) {
        return array('error' => $name . '：空间不足');
    }

    if ($scope === 'public' && (int) $me['is_private'] === 1) {
        $privacyError = privacy_public_upload_check($uid, $size);
        if ($privacyError !== '') {
            return array('error' => $name . '：' . $privacyError);
        }
    }

    $segments = array();
    if ($rel !== '') {
        foreach (explode('/', str_replace('\\', '/', $rel)) as $seg) {
            $seg = clean_name($seg);
            if ($seg !== '') {
                $segments[] = $seg;
            }
        }
        if ($segments) {
            array_pop($segments);
        }
    }

    $parent = $dir;
    foreach ($segments as $seg) {
        $found = db_one(
            fs_db($scope, $ownerId),
            'SELECT * FROM files WHERE parent = ? AND name = ? AND is_dir = 1 AND deleted = 0 LIMIT 1',
            array((int) $parent, $seg)
        );
        if ($found) {
            $parent = (int) $found['id'];
            continue;
        }
        $newId = fs_mkdir($scope, $ownerId, $parent, $seg);
        if (!$newId) {
            return array('error' => $name . '：无法创建目录');
        }
        $parent = $newId;
    }

    $mime = mime_of($tmpPath, $name);
    $id = fs_store_upload($scope, $ownerId, $parent, $tmpPath, $name, $size, $mime);
    if (!$id) {
        return array('error' => $name . '：' . (!empty($GLOBALS['__fs_upload_error']) ? $GLOBALS['__fs_upload_error'] : '保存失败'));
    }
    if ($pw !== '') {
        fs_set_pw($id, $pw);
    }
    if (ND_OI_EDITION) {
        $oiKind = isset($meta['oi_kind']) ? (string) $meta['oi_kind'] : '';
        if (in_array($oiKind, array('source', 'binary'), true)) {
            fs_oi_set_meta($id, $oiKind, isset($meta['oi_lang']) ? (string) $meta['oi_lang'] : '', isset($meta['oi_platform']) ? (string) $meta['oi_platform'] : '', isset($meta['oi_version']) ? (string) $meta['oi_version'] : '', isset($meta['oi_build']) ? (string) $meta['oi_build'] : '');
        }
    }
    log_upload($id, $ownerId, $name, $scope, $size);
    audit('upload', 'file', $id, $name . ' (' . $scope . ($scope === 'group' ? ' #' . $groupId : '') . ')');
    return array('id' => $id, 'name' => $name, 'scope' => $scope, 'group' => $groupId);
}

/**
 * 合并分片并落库。任何异常都返回数组，由入口转成 JSON，避免 500 白屏。
 */
function nd_finish_chunks($me, $token)
{
    $dir = nd_chunk_dir((int) $me['id'], $token);
    if ($dir === '' || !is_dir($dir)) {
        return array('ok' => false, 'error' => '上传会话已失效，请重新上传');
    }
    $raw = @file_get_contents($dir . '/meta.json');
    $meta = $raw === false ? null : json_decode($raw, true);
    if (!is_array($meta) || (int) $meta['owner'] !== (int) $me['id']) {
        nd_rm_dir($dir);
        return array('ok' => false, 'error' => '上传会话已失效，请重新上传');
    }

    $total = (int) $meta['total'];
    $size = (int) $meta['size'];
    clearstatcache();
    for ($i = 0; $i < $total; $i++) {
        $part = $dir . '/' . $i . '.part';
        if (!is_file($part) || @filesize($part) <= 0) {
            return array('ok' => false, 'error' => '还有分片没有上传完成，请重试');
        }
    }

    $assembled = $dir . '/assembled.bin';
    $out = @fopen($assembled, 'wb');
    if (!$out) {
        return array('ok' => false, 'error' => '无法写入临时文件');
    }
    $written = 0;
    for ($i = 0; $i < $total; $i++) {
        $in = @fopen($dir . '/' . $i . '.part', 'rb');
        if (!$in) {
            fclose($out);
            nd_rm_dir($dir);
            return array('ok' => false, 'error' => '分片读取失败，请重试');
        }
        $copied = @stream_copy_to_stream($in, $out);
        fclose($in);
        if ($copied === false) {
            fclose($out);
            nd_rm_dir($dir);
            return array('ok' => false, 'error' => '合并分片失败，请重试');
        }
        $written += (int) $copied;
    }
    fclose($out);
    clearstatcache();

    if ($written !== $size || @filesize($assembled) !== $size) {
        nd_rm_dir($dir);
        return array('ok' => false, 'error' => '文件不完整，请重新上传');
    }

    $result = nd_upload_finalize($me, $meta, $assembled);
    nd_rm_dir($dir);

    if (isset($result['error'])) {
        return array('ok' => false, 'errors' => array($result['error']));
    }
    return array('ok' => true, 'items' => array($result), 'errors' => array());
}
