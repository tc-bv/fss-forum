<?php

require dirname(__DIR__) . '/config/config.php';
require ND_APP . '/bootstrap.php';

if (!edition_oi()) {
    http_response_code(404);
    render_view('error', array('title' => '页面不存在', 'message' => '这个页面只存在于 FSSOI 版本。', 'code' => 404));
    exit;
}

require_login();
$me = current_user();
$isAdmin = (int) $me['id'] === 1 || is_admin($me);

$groups = db_all(db('users'), "SELECT * FROM groups WHERE status = 1 AND type = 'oi' ORDER BY name COLLATE NOCASE ASC");
$teams = array();
foreach ($groups as $g) {
    if (!$isAdmin && !oi_can_view($g, (int) $me['id'])) {
        continue;
    }
    $gid = (int) $g['id'];
    $contests = oi_contests($gid);
    $problemCount = 0;
    foreach ($contests as $c) {
        $problemCount += (int) $c['problem_count'];
    }
    $live = array();
    foreach ($contests as $c) {
        $st = oi_contest_status($c);
        if (in_array($st['key'], array('running', 'scheduled', 'open'), true)) {
            $c['status'] = $st;
            $live[] = $c;
        }
    }
    $teams[] = array(
        'g' => $g,
        'contests' => $contests,
        'live' => array_slice($live, 0, 3),
        'problems' => $problemCount,
        'stats' => oi_user_stats($gid, (int) $me['id']),
        'member' => nd_group_member($gid, (int) $me['id']),
    );
}

render_view('oi', array(
    'title' => '竞赛与训练',
    'me' => $me,
    'teams' => $teams,
    'is_admin' => $isAdmin,
));
