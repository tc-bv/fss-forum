<?php

require_login();
csrf_check();
$me = current_user();
$target = (int) post('target', 0);
$back = (string) post('back', url('people'));
$okBack = strpos($back, ND_BASE_URL) === 0 && strpos($back, '//') === false;
if (!$okBack) {
    $back = url('people');
}
$user = user_by_id($target);
if (!$user || $user['deleted_at'] !== null || (int) $user['id'] === (int) $me['id']) {
    flash('error', '不能关注这个用户');
    redirect($back);
}
if ((int) $user['profile_public'] !== 1 && !is_init($me)) {
    flash('error', '这个用户没有公开主页');
    redirect($back);
}
$state = social_follow_toggle((int) $me['id'], $target);
audit($state ? 'follow' : 'unfollow', 'user', $target, $user['username']);
flash('success', $state ? '已关注 ' . social_user_display($user) : '已取消关注');
redirect($back);
