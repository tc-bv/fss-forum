<?php

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
}
$u = current_user();
if ($u) {
    audit('logout', 'user', (int) $u['id'], '退出登录');
}
logout_user();
flash('success', '已退出登录');
redirect(url('home'));
