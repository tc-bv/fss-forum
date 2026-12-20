<?php

require_login();
$me = current_user();
$uid = (int) $me['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) post('action', '');
    $target = (int) post('peer', 0);
    if ($action === 'unblock' && $target > 0) {
        im_unblock($uid, $target);
        flash('ok', '已解除拉黑');
    }
    redirect(url('blocked'));
}

$blocked = im_blocked_list($uid);
foreach ($blocked as $i => $u) {
    $blocked[$i]['display'] = im_display($u);
    $blocked[$i]['initial'] = im_initial($u);
    $blocked[$i]['hue'] = im_hue($u);
}
render_view('blocked', array(
    'title' => '私信黑名单',
    'me' => $me,
    'blocked' => $blocked,
));
