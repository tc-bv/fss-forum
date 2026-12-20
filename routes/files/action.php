<?php

require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(url('files'));
}
csrf_check();

$me = current_user();
$action = (string) post('action');
$id = (int) post('id');
$scope = (string) post('scope', 'user');
$scope = in_array($scope, array('public', 'group'), true) ? $scope : 'user';
$groupId = (int) post('group', 0);
if ($scope === 'group' && (!nd_group_row($groupId) || !nd_group_member($groupId, (int) $me['id']))) {
    flash('error', '团队空间不存在或你不是该组成员');
    redirect(url('teams'));
}
$ownerId = $scope === 'group' ? $groupId : (int) $me['id'];
$dir = (int) post('dir', 0);

if ($scope === 'group') {
    $back = url('team', array('id' => $groupId, 'dir' => $dir ? $dir : null));
} elseif ($scope === 'public') {
    $back = url('public', array('dir' => $dir));
} else {
    $back = url('files', array('dir' => $dir));
}

if ($action === 'meta') {
    $row = fs_row($id);
    if (!$row || !fs_can_rename($row, $me)) {
        flash('error', '没有权限修改文件信息');
        redirect($back);
    }
    fs_set_meta($id, (string) post('title'), (string) post('description'), (string) post('tags'), false);
    if (ND_OI_EDITION) {
        $oiKind = (string) post('oi_kind', '');
        if (in_array($oiKind, array('source', 'binary'), true)) {
            fs_oi_set_meta($id, $oiKind, (string) post('oi_lang', ''), (string) post('oi_platform', ''), (string) post('oi_version', ''), (string) post('oi_build', ''));
        } else {
            fs_oi_set_meta($id, '');
        }
    }
    audit('meta', 'file', $id, ND_OI_EDITION ? '更新标题、描述、标签与 OI 资源信息' : '更新标题、描述与标签');
    flash('success', '文件信息已保存');
    redirect(url('file/view', array('id' => $id)));
}

if ($action === 'star') {
    $row = fs_row($id);
    if (!$row || (int) $row['is_dir'] === 1 || ($row['scope'] === 'group' ? !fs_can_view($row, $me) : !fs_is_owner($row, $me))) {
        flash('error', '没有权限收藏这个文件');
        redirect($back);
    }
    fs_set_star($id, empty($row['starred']));
    audit('star', 'file', $id, (empty($row['starred']) ? '收藏 ' : '取消收藏 ') . $row['name']);
    redirect($back);
}

if ($action === 'empty_trash') {
    if (!fs_can_purge($me)) {
        flash('error', '只有 InitUser 可以清空回收站');
        redirect(url('files', array('trash' => 1)));
    }
    $n = 0;
    foreach (fs_trash('user', (int) $me['id']) as $t) {
        fs_purge((int) $t['id']);
        $n++;
    }
    audit('purge', 'file', 0, '清空回收站 ' . $n . ' 项');
    flash('success', '回收站已清空');
    redirect(url('files', array('trash' => 1)));
}

if ($action === 'mkdir') {
    $name = clean_name((string) post('name'));
    if ($name === '') {
        flash('error', '文件夹名不能为空');
        redirect($back);
    }
    if ($dir > 0) {
        $p = fs_row($dir);
        if (!$p || (int) $p['is_dir'] !== 1 || !fs_can_upload_into($p, $me)) {
            flash('error', '没有权限在这里创建文件夹');
            redirect($back);
        }
    } elseif ($scope === 'user' && !$me) {
        flash('error', '请先登录');
        redirect(url('login'));
    }
    if ($scope === 'group' && $dir === 0 && !nd_group_can_upload_root($groupId, $me)) {
        flash('error', '这个团队的根目录不允许你创建文件夹');
        redirect($back);
    }
    $newId = fs_mkdir($scope, $ownerId, $dir, $name);
    if ($newId) {
        audit('mkdir', 'file', $newId, $name);
        flash('success', '文件夹已创建');
    } else {
        flash('error', '创建失败');
    }
    redirect($back);
}

if ($action === 'bulk_delete' || $action === 'bulk_restore') {
    $ids = isset($_POST['ids']) && is_array($_POST['ids']) ? $_POST['ids'] : array();
    $done = 0;
    $isRestore = $action === 'bulk_restore';
    foreach ($ids as $one) {
        $one = (int) $one;
        $r = fs_row($one, $isRestore);
        if (!$r || !fs_can_delete($r, $me)) {
            continue;
        }
        if ($isRestore) {
            if (fs_restore($one)) {
                $done++;
            }
        } else {
            fs_soft_delete($one);
            $done++;
        }
    }
    audit($isRestore ? 'restore' : 'delete_soft', 'file', 0, '批量' . ($done) . ' 项');
    flash($done > 0 ? 'success' : 'error', $done > 0 ? ('已处理 ' . $done . ' 项') : '没有可处理的文件');
    redirect($isRestore ? url('files', array('trash' => 1)) : $back);
}

if ($action === 'move' || $action === 'copy') {
    $ids = isset($_POST['ids']) && is_array($_POST['ids']) ? $_POST['ids'] : array($id);
    $target = (int) post('target', 0);
    $done = 0;
    $failed = 0;
    foreach ($ids as $one) {
        $one = (int) $one;
        $r = fs_row($one);
        if (!$r) {
            $failed++;
            continue;
        }
        $okPerm = $action === 'move' ? fs_can_rename($r, $me) : fs_can_view($r, $me);
        if (!$okPerm) {
            $failed++;
            continue;
        }
        if ($target > 0) {
            $dst = fs_row($target);
            if (!$dst || (int) $dst['is_dir'] !== 1 || $dst['scope'] !== $r['scope'] || ($r['scope'] !== 'public' && (int) $dst['owner_id'] !== (int) $r['owner_id']) || !fs_can_upload_into($dst, $me)) {
                $failed++;
                continue;
            }
        } elseif ($r['scope'] === 'group' && !nd_group_can_upload_root($groupId, $me)) {
            $failed++;
            continue;
        } elseif ($r['scope'] === 'public' && !$me) {
            $failed++;
            continue;
        }
        if ($action === 'move') {
            if (fs_move($one, $target)) {
                $done++;
            } else {
                $failed++;
            }
        } else {
            if (fs_copy($one, $target) > 0) {
                $done++;
            } else {
                $failed++;
            }
        }
    }
    audit($action === 'move' ? 'move' : 'copy', 'file', 0, ($action === 'move' ? '移动' : '复制') . ' ' . $done . ' 项');
    if ($done > 0) {
        flash('success', ($action === 'move' ? '已移动 ' : '已复制 ') . $done . ' 项' . ($failed > 0 ? ('，' . $failed . ' 项未处理') : ''));
    } else {
        flash('error', '没有可处理的文件，或目标位置不可用');
    }
    redirect($back);
}

$row = fs_row($id, $action === 'restore' || $action === 'purge');
if (!$row) {
    flash('error', '文件不存在或已被删除');
    redirect($back);
}

if ($action === 'restore_version') {
    if (edition_oi()) {
        flash('error', 'FSSOI 不提供历史版本恢复');
        redirect($back);
    }
    if (!fs_can_rename($row, $me)) {
        flash('error', '没有恢复历史版本的权限');
        redirect($back);
    }
    $ver = (int) post('v', 0);
    if (fs_restore_version($id, $ver, (int) $me['id'])) {
        audit('version_restore', 'file', $id, $row['name'] . ' 恢复到 v' . $ver);
        flash('success', '已恢复到 v' . $ver . '，当前内容已保存为新版本');
        redirect(url('file/view', array('id' => $id)));
    }
    flash('error', '历史版本不存在或实体文件已清理');
    redirect(url('file/view', array('id' => $id)));
}

if ($action === 'rename') {
    if (!fs_can_rename($row, $me)) {
        flash('error', '没有重命名权限');
        redirect($back);
    }
    $name = (string) post('name');
    if (!fs_rename($id, $name)) {
        flash('error', '重命名失败');
    } else {
        audit('rename', 'file', $id, $row['name'] . ' -> ' . clean_name($name));
        flash('success', '已重命名');
    }
    redirect($back);
}

if ($action === 'delete') {
    if (!fs_can_delete($row, $me)) {
        flash('error', '没有删除权限');
        redirect($back);
    }
    fs_soft_delete($id);
    audit('delete_soft', 'file', $id, $row['name']);
    flash('success', '已移入回收站');
    redirect($back);
}

if ($action === 'restore') {
    if (!fs_can_delete($row, $me)) {
        flash('error', '没有权限');
        redirect($back);
    }
    if (fs_restore($id)) {
        audit('restore', 'file', $id, $row['name']);
        flash('success', '已恢复到原位置');
    } else {
        flash('error', '恢复失败');
    }
    redirect(url('files', array('trash' => 1)));
}

if ($action === 'purge') {
    $canPurge = fs_can_purge($me) || ($row['scope'] === 'group' && nd_group_can_manage((int) $row['owner_id'], (int) $me['id']));
    if (!$canPurge) {
        flash('error', '没有彻底删除权限');
        redirect($back);
    }
    $owner = (int) $row['owner_id'];
    $name = (string) $row['name'];
    $isPublic = $row['scope'] === 'public';
    fs_purge($id);
    audit('purge', 'file', $id, $name . ' (owner ' . $owner . ')');
    flash('success', '文件已彻底删除');
    if ($row['scope'] === 'group') {
        redirect($back);
    }
    redirect($isPublic ? url('admin/files', array('scope' => 'public', 'dir' => $dir)) : url('admin/files', array('uid' => $owner, 'dir' => $dir)));
}

if ($action === 'share' || $action === 'unshare') {
    if (!fs_can_share($row, $me)) {
        flash('error', '没有权限修改分享设置');
        redirect($back);
    }
    if ($action === 'unshare') {
        fs_share_off($id);
        audit('share', 'file', $id, '关闭分享 ' . $row['name']);
        flash('success', '分享链接已关闭');
        redirect(url('file/view', array('id' => $id)));
    } else {
        $days = (int) post('days', 0);
        if (!in_array($days, array(0, 1, 7, 30), true)) {
            $days = 0;
        }
        fs_share_set($id, $days, (string) post('regen', '') === '1');
        audit('share', 'file', $id, '分享 ' . $row['name'] . ' ' . ($days > 0 ? $days . ' 天' : '永久'));
        flash('success', $days > 0 ? ('分享已更新，' . $days . ' 天内有效') : '分享已设为永久有效');
    }
    redirect(url('file/view', array('id' => $id)));
}

if ($action === 'perm') {
    if ($row['scope'] === 'group') {
        if (!nd_acl_can($row, 'rename', $me) && !nd_group_can_manage((int) $row['owner_id'], (int) $me['id'])) {
            flash('error', '没有修改权限设置的权限');
            redirect($back);
        }
        $perms = array();
        $raw = isset($_POST['perm']) && is_array($_POST['perm']) ? $_POST['perm'] : array();
        foreach (nd_acl_keys() as $k) {
            $v = isset($raw[$k]) ? (int) $raw[$k] : -1;
            $perms[$k] = ($v === 0 || $v === 1) ? $v : -1;
        }
        nd_acl_set($id, (string) post('visibility', 'inherit'), $perms, (int) $me['id']);
        flash('success', '目录权限已更新');
        redirect($back);
    }
    if (!fs_can_rename($row, $me)) {
        flash('error', '没有修改权限设置的权限');
        redirect($back);
    }
    fs_set_perms($id, bool_post('allow_rename'), bool_post('allow_delete'), bool_post('allow_upload'), bool_post('allow_guest'));
    audit('perm', 'file', $id, $row['name']);
    flash('success', '权限已更新');
    redirect($back);
}

if ($action === 'pw') {
    if (!fs_can_rename($row, $me)) {
        flash('error', '没有权限');
        redirect($back);
    }
    $pw = (string) post('pw');
    if ($pw !== '' && !fs_set_pw($id, $pw)) {
        flash('error', '下载密码需要 3-32 位');
    } else {
        if ($pw === '') {
            fs_set_pw($id, '');
        }
        audit('password', 'file', $id, $row['name']);
        flash('success', $pw === '' ? '已清除下载密码' : '下载密码已更新');
    }
    redirect($back);
}

flash('error', '未知操作');
redirect($back);
