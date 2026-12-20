<?php

require_login();
$me = current_user();
$dir = (int) query('dir', 0);
$isTrash = (string) query('trash', '') === '1';
$isStar = !$isTrash && (string) query('star', '') === '1';
$q = trim((string) query('q', ''));
$sort = (string) query('sort', '');
if ($sort === '') {
    $sort = (string) pref_get((int) $me['id'], 'sort', 'name');
}
if (!in_array($sort, array('name', 'size_desc', 'size_asc', 'time_desc', 'time_asc', 'type'), true)) {
    $sort = 'name';
}
if ((string) query('sort', '') !== '') {
    pref_set((int) $me['id'], 'sort', $sort);
}

$type = (string) query('type', 'all');
if (!in_array($type, array('all', 'image', 'video', 'audio', 'doc', 'archive'), true)) {
    $type = 'all';
}

$view = (string) query('view', '');
if (in_array($view, array('list', 'grid'), true)) {
    pref_set((int) $me['id'], 'view_mode', $view);
    redirect(url('files', array('dir' => $dir, 'trash' => $isTrash ? 1 : null, 'type' => $type === 'all' ? null : $type, 'q' => $q === '' ? null : $q, 'sort' => $sort)));
} elseif ($view !== '') {
    $view = 'list';
} else {
    $view = pref_get((int) $me['id'], 'view_mode', 'list') === 'grid' ? 'grid' : 'list';
}

if ($isTrash) {
    $items = fs_trash('user', (int) $me['id']);
    $crumbs = array();
} elseif ($isStar) {
    $items = fs_starred((int) $me['id']);
    $crumbs = array();
    $dir = 0;
    $q = '';
    $type = 'all';
} else {
    if ($dir > 0) {
        $d = fs_row($dir);
        if (!$d || $d['scope'] !== 'user' || (int) $d['owner_id'] !== (int) $me['id'] || (int) $d['is_dir'] !== 1) {
            flash('error', '目录不存在');
            redirect(url('files'));
        }
    }
    if ($q !== '') {
        $items = fs_user_search((int) $me['id'], $q);
    } else {
        $items = fs_children('user', (int) $me['id'], $dir, false, $sort, $type);
    }
    $crumbs = fs_breadcrumb('user', (int) $me['id'], $dir);
}

$list = array();
foreach ($items as $it) {
    $it['kind'] = (int) $it['is_dir'] === 1 ? 'folder' : file_kind($it['name'], $it['mime']);
    $it['can_rename'] = fs_can_rename($it, $me);
    $it['can_delete'] = fs_can_delete($it, $me);
    $it['can_purge'] = fs_can_purge($me);
    $list[] = $it;
}

render_view('files', array(
    'title' => $isTrash ? '回收站' : ($isStar ? '我的收藏' : '我的文件'),
    'items' => $list,
    'dir' => $dir,
    'crumbs' => $crumbs,
    'is_trash' => $isTrash,
    'is_star' => $isStar,
    'q' => $q,
    'sort' => $sort,
    'type' => $type,
    'view' => $view,
    'can_purge' => fs_can_purge($me),
    'used' => fs_used_bytes((int) $me['id']),
    'quota' => fs_quota_bytes((int) $me['id']),
    'me' => $me,
));
