<?php

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(array('ok' => false), 405);
}
if (!current_user()) {
    json_out(array('ok' => false, 'error' => '未登录'), 401);
}
csrf_check();
$style = (string) post('theme_style');
$mode = (string) post('theme_mode');
if (!in_array($style, ui_styles(), true)) {
    $style = 'balanced';
}
if (!in_array($mode, array('auto', 'light', 'dark'), true)) {
    $mode = 'auto';
}
pref_set((int) current_user()['id'], 'theme_style', $style);
pref_set((int) current_user()['id'], 'theme_mode', $mode);
json_out(array('ok' => true, 'style' => $style, 'mode' => $mode));
