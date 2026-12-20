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
$gid = (int) query('id', 0);
$g = nd_group_row($gid);
if (!$g) {
    flash('error', '团队空间不存在');
    redirect(url('teams'));
}
if (!oi_can_view($g, (int) $me['id'])) {
    http_response_code(403);
    render_view('error', array('title' => '无权访问', 'message' => '这个团队没有向你开放。', 'code' => 403));
    exit;
}

$cid = (int) query('cid', 0);
$pid = (int) query('pid', 0);
$view = (string) query('view', '');
$canWrite = oi_can_write($g, (int) $me['id']);
$canManage = nd_group_can_manage($gid, (int) $me['id']);
$db = nd_group_db($gid);

function oi_go($gid, $cid = 0, $pid = 0, $view = '')
{
    if ($pid > 0) {
        redirect(url('team/oi/problem', array('id' => $gid, 'pid' => $pid)));
    }
    if ($cid > 0) {
        redirect(url('team/oi/contest', array('id' => $gid, 'cid' => $cid)));
    }
    if ($view !== '') {
        redirect(url('team/oi/announcements', array('id' => $gid)));
    }
    redirect(url('team/oi', array('id' => $gid)));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) post('action');

    if ($action === 'create_contest') {
        if (!$canManage) {
            flash('error', '只有团队管理员可以创建比赛');
            oi_go($gid);
        }
        $title = trim((string) post('title'));
        $desc = trim((string) post('description'));
        $kind = (string) post('kind', 'contest');
        if (!in_array($kind, array('contest', 'training'), true)) {
            $kind = 'contest';
        }
        $start = oi_dt(post('start_at'));
        $end = oi_dt(post('end_at'));
        if ($title === '' || mb_strlen($title, 'UTF-8') > 120) {
            flash('error', '比赛名称需要 1-120 个字');
        } elseif ($start !== '' && $end !== '' && strtotime($start) > strtotime($end)) {
            flash('error', '结束时间不能早于开始时间');
        } else {
            db_run(
                $db,
                'INSERT INTO oi_contests(title, description, kind, start_at, end_at, created_by, created_at, updated_at) VALUES(?, ?, ?, ?, ?, ?, ?, ?)',
                array($title, $desc, $kind, $start, $end, (int) $me['id'], now(), now())
            );
            $newId = (int) $db->lastInsertRowID();
            flash('success', '比赛已创建');
            oi_go($gid, $newId);
        }
        oi_go($gid);
    }

    if ($action === 'update_contest') {
        if (!$canManage) {
            flash('error', '没有权限');
            oi_go($gid, $cid);
        }
        $c = oi_contest_row($gid, $cid);
        if (!$c) {
            flash('error', '比赛不存在');
            oi_go($gid);
        }
        $title = trim((string) post('title'));
        $desc = trim((string) post('description'));
        $kind = (string) post('kind', (string) $c['kind']);
        if (!in_array($kind, array('contest', 'training'), true)) {
            $kind = 'contest';
        }
        $start = oi_dt(post('start_at'));
        $end = oi_dt(post('end_at'));
        $locked = (int) post('locked', 0) === 1 ? 1 : 0;
        if ($title === '' || mb_strlen($title, 'UTF-8') > 120) {
            flash('error', '比赛名称需要 1-120 个字');
        } elseif ($start !== '' && $end !== '' && strtotime($start) > strtotime($end)) {
            flash('error', '结束时间不能早于开始时间');
        } else {
            db_run(
                $db,
                'UPDATE oi_contests SET title = ?, description = ?, kind = ?, start_at = ?, end_at = ?, locked = ?, updated_at = ? WHERE id = ?',
                array($title, $desc, $kind, $start, $end, $locked, now(), $cid)
            );
            flash('success', '比赛信息已保存');
        }
        oi_go($gid, $cid);
    }

    if ($action === 'delete_contest') {
        if (!$canManage) {
            flash('error', '没有权限');
            oi_go($gid);
        }
        $c = oi_contest_row($gid, $cid);
        if ($c) {
            $pids = array();
            foreach (oi_problems($gid, $cid) as $p) {
                $pids[] = (int) $p['id'];
            }
            if ($pids) {
                $in = implode(',', $pids);
                db_run($db, 'DELETE FROM oi_submissions WHERE problem_id IN (' . $in . ')');
                db_run($db, 'DELETE FROM oi_progress WHERE problem_id IN (' . $in . ')');
                db_run($db, 'DELETE FROM oi_solutions WHERE problem_id IN (' . $in . ')');
            }
            db_run($db, 'DELETE FROM oi_problems WHERE contest_id = ?', array($cid));
            db_run($db, 'DELETE FROM oi_contests WHERE id = ?', array($cid));
            flash('success', '比赛及其题目已删除');
        }
        oi_go($gid);
    }

    if ($action === 'import_problems') {
        if (!$canManage) {
            flash('error', '只有团队管理员可以导入题目');
            oi_go($gid, $cid);
        }
        $c = oi_contest_row($gid, $cid);
        if (!$c) {
            flash('error', '比赛不存在');
            oi_go($gid);
        }
        $lines = preg_split('/\r\n|\r|\n/', (string) post('urls'));
        $labels = array();
        foreach (oi_problems($gid, $cid) as $row) {
            $labels[(string) $row['label']] = true;
        }
        $count = count($labels);
        $maxSort = (int) db_val($db, 'SELECT MAX(sort_order) FROM oi_problems WHERE contest_id = ?', array($cid), 0);
        $added = 0;
        $skipped = 0;
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if (!preg_match('~https?://[^\s<>"\']+~i', $line, $m)) {
                $skipped++;
                continue;
            }
            $url = $m[0];
            $rest = trim(str_replace($m[0], '', $line), " \t|—-");
            $label = '';
            if (preg_match('/^([A-Za-z]|\d{1,3})\s*[.、:：\-]?\s+/u', $rest, $lm)) {
                $label = strtoupper($lm[1]);
                $rest = trim(substr($rest, strlen($lm[0])), " \t|—-");
            }
            $title = $rest !== '' ? $rest : oi_platform($url) . ' 题目';
            $title = mb_substr($title, 0, 160, 'UTF-8');
            if ($label === '') {
                do {
                    $label = $count < 26 ? chr(65 + $count) : (string) ($count + 1);
                    $count++;
                } while (isset($labels[$label]));
            }
            $labels[$label] = true;
            $exists = db_val($db, 'SELECT id FROM oi_problems WHERE contest_id = ? AND source_url = ?', array($cid, $url), 0);
            if ($exists) {
                $skipped++;
                continue;
            }
            $maxSort++;
            db_run(
                $db,
                'INSERT INTO oi_problems(contest_id, label, title, source_url, platform, difficulty, tags, sort_order, created_by, created_at, updated_at)
                 VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                array($cid, $label, $title, $url, oi_platform($url), '', '', $maxSort, (int) $me['id'], now(), now())
            );
            $added++;
        }
        flash($added > 0 ? 'success' : 'error', '导入完成：新增 ' . $added . ' 道，跳过 ' . $skipped . ' 行');
        oi_go($gid, $cid);
    }

    if ($action === 'create_problem') {
        if (!$canManage) {
            flash('error', '只有团队管理员可以添加题目');
            oi_go($gid, $cid);
        }
        $c = oi_contest_row($gid, $cid);
        if (!$c) {
            flash('error', '比赛不存在');
            oi_go($gid);
        }
        $title = trim((string) post('title'));
        $url = trim((string) post('source_url'));
        $label = trim((string) post('label'));
        if ($title === '' || mb_strlen($title, 'UTF-8') > 160) {
            flash('error', '题目名称需要 1-160 个字');
        } elseif (!preg_match('~^https?://~i', $url)) {
            flash('error', '请填写外站题目的完整链接（http:// 或 https://）');
        } else {
            $count = oi_contest_problem_count($gid, $cid);
            if ($label === '') {
                $label = $count < 26 ? chr(65 + $count) : (string) ($count + 1);
            }
            $maxSort = (int) db_val($db, 'SELECT MAX(sort_order) FROM oi_problems WHERE contest_id = ?', array($cid), 0);
            db_run(
                $db,
                'INSERT INTO oi_problems(contest_id, label, title, source_url, platform, difficulty, tags, sort_order, created_by, created_at, updated_at)
                 VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                array(
                    $cid, $label, $title, $url,
                    oi_platform($url, (string) post('platform')),
                    trim((string) post('difficulty')), trim((string) post('tags')),
                    $maxSort + 1, (int) $me['id'], now(), now()
                )
            );
            flash('success', '题目已加入题单');
        }
        oi_go($gid, $cid);
    }

    if ($action === 'update_problem') {
        if (!$canManage) {
            flash('error', '没有权限');
            oi_go($gid, $cid, $pid);
        }
        $p = oi_problem_row($gid, $pid);
        if (!$p) {
            flash('error', '题目不存在');
            oi_go($gid, $cid);
        }
        $title = trim((string) post('title'));
        $url = trim((string) post('source_url'));
        if ($title === '' || mb_strlen($title, 'UTF-8') > 160) {
            flash('error', '题目名称需要 1-160 个字');
        } elseif (!preg_match('~^https?://~i', $url)) {
            flash('error', '请填写外站题目的完整链接（http:// 或 https://）');
        } else {
            db_run(
                $db,
                'UPDATE oi_problems SET label = ?, title = ?, source_url = ?, platform = ?, difficulty = ?, tags = ?, updated_at = ? WHERE id = ?',
                array(
                    trim((string) post('label', (string) $p['label'])), $title, $url,
                    oi_platform($url, (string) post('platform')),
                    trim((string) post('difficulty')), trim((string) post('tags')),
                    now(), $pid
                )
            );
            flash('success', '题目已保存');
        }
        oi_go($gid, $cid, $pid);
    }

    if ($action === 'delete_problem') {
        if (!$canManage) {
            flash('error', '没有权限');
            oi_go($gid, $cid, $pid);
        }
        $p = oi_problem_row($gid, $pid);
        if ($p) {
            db_run($db, 'DELETE FROM oi_submissions WHERE problem_id = ?', array($pid));
            db_run($db, 'DELETE FROM oi_progress WHERE problem_id = ?', array($pid));
            db_run($db, 'DELETE FROM oi_solutions WHERE problem_id = ?', array($pid));
            db_run($db, 'DELETE FROM oi_problems WHERE id = ?', array($pid));
            flash('success', '题目已删除');
        }
        oi_go($gid, $p ? (int) $p['contest_id'] : $cid);
    }

    if ($action === 'save_progress') {
        if (!$canWrite) {
            flash('error', '加入团队后才能记录进度');
            oi_go($gid, $cid, $pid);
        }
        $p = oi_problem_row($gid, $pid);
        if (!$p) {
            flash('error', '题目不存在');
            oi_go($gid, $cid);
        }
        $status = (string) post('status', 'todo');
        if (!in_array($status, array('todo', 'doing', 'done'), true)) {
            $status = 'todo';
        }
        $note = (string) post('note');
        $exists = db_val($db, 'SELECT id FROM oi_progress WHERE problem_id = ? AND user_id = ?', array($pid, (int) $me['id']), 0);
        if ($exists) {
            db_run($db, 'UPDATE oi_progress SET status = ?, note = ?, updated_at = ? WHERE id = ?', array($status, $note, now(), (int) $exists));
        } else {
            db_run($db, 'INSERT INTO oi_progress(problem_id, user_id, status, note, updated_at) VALUES(?, ?, ?, ?, ?)', array($pid, (int) $me['id'], $status, $note, now()));
        }
        flash('success', '进度已更新');
        oi_go($gid, (int) $p['contest_id'], $pid);
    }

    if ($action === 'add_submission') {
        if (!$canWrite) {
            flash('error', '加入团队后才能提交记录');
            oi_go($gid, $cid, $pid);
        }
        $p = oi_problem_row($gid, $pid);
        if (!$p) {
            flash('error', '题目不存在');
            oi_go($gid, $cid);
        }
        $contest = oi_contest_row($gid, (int) $p['contest_id']);
        if ($contest && (int) $contest['locked'] === 1) {
            flash('error', '比赛已锁定，停止新增提交');
            oi_go($gid, (int) $p['contest_id'], $pid);
        }
        $uid = $canManage && (int) post('user_id', 0) > 0 ? (int) post('user_id') : (int) $me['id'];
        $verdict = (string) post('verdict', 'UKE');
        if (!array_key_exists($verdict, oi_verdicts())) {
            $verdict = 'UKE';
        }
        $score = (int) post('score', 0);
        $score = max(0, min(100, $score));
        $url = trim((string) post('url'));
        if ($url !== '' && !preg_match('~^https?://~i', $url)) {
            $url = '';
        }
        db_run(
            $db,
            'INSERT INTO oi_submissions(problem_id, user_id, verdict, score, language, url, note, created_at) VALUES(?, ?, ?, ?, ?, ?, ?, ?)',
            array($pid, $uid, $verdict, $score, trim((string) post('language')), $url, (string) post('note'), now())
        );
        flash('success', '提交记录已保存');
        oi_go($gid, (int) $p['contest_id'], $pid);
    }

    if ($action === 'add_solution') {
        if (!$canWrite) {
            flash('error', '加入团队后才能写题解');
            oi_go($gid, $cid, $pid);
        }
        $p = oi_problem_row($gid, $pid);
        if (!$p) {
            flash('error', '题目不存在');
            oi_go($gid, $cid);
        }
        $body = trim((string) post('body'));
        if ($body === '') {
            flash('error', '题解内容不能为空');
        } else {
            db_run($db, 'INSERT INTO oi_solutions(problem_id, user_id, body, created_at, updated_at) VALUES(?, ?, ?, ?, ?)', array($pid, (int) $me['id'], $body, now(), now()));
            flash('success', '题解已发布');
        }
        oi_go($gid, (int) $p['contest_id'], $pid);
    }

    if ($action === 'delete_solution') {
        $sid = (int) post('sid');
        $row = db_one($db, 'SELECT * FROM oi_solutions WHERE id = ? AND problem_id = ?', array($sid, $pid));
        if (!$row) {
            flash('error', '题解不存在');
        } elseif (!$canManage && (int) $row['user_id'] !== (int) $me['id']) {
            flash('error', '只能删除自己的题解');
        } else {
            db_run($db, 'DELETE FROM oi_solutions WHERE id = ?', array($sid));
            flash('success', '题解已删除');
        }
        oi_go($gid, $cid, $pid);
    }

    if ($action === 'create_announcement') {
        if (!$canManage) {
            flash('error', '只有团队管理员可以发公告');
            oi_go($gid, 0, 0, 'announcements');
        }
        $title = trim((string) post('title'));
        $body = (string) post('body');
        if ($title === '' || mb_strlen($title, 'UTF-8') > 120) {
            flash('error', '公告标题需要 1-120 个字');
        } else {
            db_run($db, 'INSERT INTO oi_announcements(title, body, pinned, created_by, created_at, updated_at) VALUES(?, ?, ?, ?, ?, ?)', array($title, $body, (int) post('pinned', 0) === 1 ? 1 : 0, (int) $me['id'], now(), now()));
            flash('success', '公告已发布');
        }
        oi_go($gid, 0, 0, 'announcements');
    }

    if ($action === 'toggle_announcement') {
        if (!$canManage) {
            flash('error', '没有权限');
            oi_go($gid, 0, 0, 'announcements');
        }
        $aid = (int) post('aid');
        $a = oi_announcement_row($gid, $aid);
        if ($a) {
            db_run($db, 'UPDATE oi_announcements SET pinned = ?, updated_at = ? WHERE id = ?', array((int) $a['pinned'] === 1 ? 0 : 1, now(), $aid));
            flash('success', '公告状态已更新');
        }
        oi_go($gid, 0, 0, 'announcements');
    }

    if ($action === 'delete_announcement') {
        if (!$canManage) {
            flash('error', '没有权限');
            oi_go($gid, 0, 0, 'announcements');
        }
        db_run($db, 'DELETE FROM oi_announcements WHERE id = ?', array((int) post('aid')));
        flash('success', '公告已删除');
        oi_go($gid, 0, 0, 'announcements');
    }

    oi_go($gid, $cid, $pid);
}

$base = array('id' => $gid);
$nav = array(
    'files' => url('team', $base),
    'oi' => url('team/oi', $base),
    'announcements' => url('team/oi/announcements', $base),
);

if ($pid > 0) {
    $p = oi_problem_row($gid, $pid);
    if (!$p) {
        flash('error', '题目不存在');
        oi_go($gid);
    }
    $c = oi_contest_row($gid, (int) $p['contest_id']);
    if (!$c) {
        flash('error', '题目所属比赛不存在');
        oi_go($gid);
    }
    $solutions = oi_solutions($gid, $pid, 30);
    $progress = db_one($db, 'SELECT * FROM oi_progress WHERE problem_id = ? AND user_id = ?', array($pid, (int) $me['id']));
    $members = nd_group_members($gid);
    render_view('team_oi_problem', array(
        'title' => $p['title'] . ' · ' . $g['name'],
        'need_math' => true,
        'g' => $g,
        'me' => $me,
        'c' => $c,
        'p' => $p,
        'nav' => $nav,
        'solutions' => $solutions,
        'progress' => $progress,
        'members' => $members,
        'can_write' => $canWrite,
        'can_manage' => $canManage,
        'status' => oi_contest_status($c),
    ));
    exit;
}

if ($cid > 0) {
    $c = oi_contest_row($gid, $cid);
    if (!$c) {
        flash('error', '比赛不存在');
        oi_go($gid);
    }
    $problems = oi_problems($gid, $cid);
    $progress = oi_progress_map($gid, (int) $me['id'], $cid);
    $standings = oi_completion_standings($gid, $cid);
    render_view('team_oi_contest', array(
        'title' => $c['title'] . ' · ' . $g['name'],
        'need_math' => true,
        'g' => $g,
        'me' => $me,
        'c' => $c,
        'nav' => $nav,
        'problems' => $problems,
        'labels' => oi_problem_labels($problems),
        'progress' => $progress,
        'standings' => $standings,
        'can_write' => $canWrite,
        'can_manage' => $canManage,
        'status' => oi_contest_status($c),
    ));
    exit;
}

if ($view === 'announcements') {
    render_view('team_oi_announcements', array(
        'title' => '公告 · ' . $g['name'],
        'g' => $g,
        'me' => $me,
        'nav' => $nav,
        'announcements' => oi_announcements($gid),
        'can_manage' => $canManage,
    ));
    exit;
}

$contests = oi_contests($gid);
$stats = oi_user_stats($gid, (int) $me['id']);
$recent = oi_recent_progress($gid, 8);
$members = nd_group_members($gid);
$memberCount = count($members);
$announcements = oi_announcements($gid, 3);
render_view('team_oi', array(
    'title' => '竞赛与训练 · ' . $g['name'],
    'g' => $g,
    'me' => $me,
    'nav' => $nav,
    'contests' => $contests,
    'stats' => $stats,
    'recent' => $recent,
    'members' => $members,
    'member_count' => $memberCount,
    'announcements' => $announcements,
    'can_write' => $canWrite,
    'can_manage' => $canManage,
));
