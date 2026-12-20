<?php

require_login();
$me = current_user();
$byId = array();
foreach (fs_shared((int) $me['id']) as $r) {
    $byId[(int) $r['id']] = $r;
}
// 新表中的文件分享按用户独立，优先展示当前用户自己创建的链接。
foreach (fs_shared_social((int) $me['id']) as $r) {
    $byId[(int) $r['id']] = $r;
}
$items = array();
foreach ($byId as $r) {
    $r['kind'] = file_kind($r['name'], $r['mime']);
    if (empty($r['share_url'])) {
        $r['share_url'] = fs_public_link($r);
    }
    if (!isset($r['expired'])) {
        $r['expired'] = !fs_share_active($r);
    }
    $items[] = $r;
}
render_view('shares', array(
    'title' => '我的分享',
    'items' => $items,
    'me' => $me,
));
