<?php

require_admin();
$stats = stats_summary();
$users = db_all(db('users'), 'SELECT * FROM users ORDER BY id DESC LIMIT 6');
$audit = db_all(db('logs'), 'SELECT * FROM audit ORDER BY id DESC LIMIT 8');
$downloads = db_all(db('logs'), 'SELECT * FROM downloads ORDER BY id DESC LIMIT 6');
$topUsers = array();
if (!edition_oi()) {
    $rows = db_all(db('config'), "SELECT owner, COUNT(*) AS files, SUM(size) AS bytes FROM filemap WHERE deleted = 0 AND owner > 0 AND scope IN ('user', 'public') GROUP BY owner ORDER BY bytes DESC LIMIT 6");
    foreach ($rows as $row) {
        $u = user_by_id((int) $row['owner']);
        if (!$u) {
            continue;
        }
        $row['username'] = $u['username'];
        $topUsers[] = $row;
    }
}

render_view('admin_dashboard', array(
    'title' => '管理总览',
    'stats' => $stats,
    'users' => $users,
    'audit' => $audit,
    'downloads' => $downloads,
    'top_users' => $topUsers,
));
