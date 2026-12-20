<?php

require_login();
$me = current_user();
$items = fs_recent_uploads((int) $me['id'], 60);
render_view('recent', array(
    'title' => '最近上传',
    'items' => $items,
    'me' => $me,
));
