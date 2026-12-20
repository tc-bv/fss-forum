<?php

require_login();
$me = current_user();
$scope = (string) query('scope', 'user');
$scope = in_array($scope, array('user', 'public', 'group'), true) ? $scope : 'user';
$exclude = (int) query('exclude', 0);

if ($scope === 'group') {
    $gid = (int) query('group', 0);
    if ($gid <= 0 || !nd_group_row($gid) || !nd_group_space_visible($gid, $me)) {
        json_out(array('ok' => false, 'error' => '没有这个团队空间的访问权限'), 403);
    }
    $folders = fs_folder_list('group', $gid, $exclude);
    json_out(array('ok' => true, 'scope' => $scope, 'group' => $gid, 'folders' => $folders));
}

$owner = $scope === 'public' ? 0 : (int) $me['id'];
$folders = fs_folder_list($scope, $owner, $exclude);
json_out(array('ok' => true, 'scope' => $scope, 'folders' => $folders));
