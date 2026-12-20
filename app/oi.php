<?php
/**
 * OI 团队：比赛 / 训练题单、题目、提交记录、进度与公告。
 * 每个团队的数据独立保存在 store/groups/g<id>.db，不跨团队泄漏。
 */

function db_schema_oi($db)
{
    $db->exec('CREATE TABLE IF NOT EXISTS oi_contests (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        title TEXT NOT NULL DEFAULT \'\',
        description TEXT NOT NULL DEFAULT \'\',
        kind TEXT NOT NULL DEFAULT \'contest\',
        start_at TEXT NOT NULL DEFAULT \'\',
        end_at TEXT NOT NULL DEFAULT \'\',
        locked INTEGER NOT NULL DEFAULT 0,
        created_by INTEGER NOT NULL DEFAULT 0,
        created_at TEXT NOT NULL DEFAULT \'\',
        updated_at TEXT NOT NULL DEFAULT \'\'
    )');
    $db->exec('CREATE TABLE IF NOT EXISTS oi_problems (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        contest_id INTEGER NOT NULL DEFAULT 0,
        label TEXT NOT NULL DEFAULT \'\',
        title TEXT NOT NULL DEFAULT \'\',
        statement TEXT NOT NULL DEFAULT \'\',
        input_sample TEXT NOT NULL DEFAULT \'\',
        output_sample TEXT NOT NULL DEFAULT \'\',
        source_url TEXT NOT NULL DEFAULT \'\',
        difficulty TEXT NOT NULL DEFAULT \'\',
        tags TEXT NOT NULL DEFAULT \'\',
        time_limit INTEGER NOT NULL DEFAULT 1000,
        memory_limit INTEGER NOT NULL DEFAULT 256,
        sort_order INTEGER NOT NULL DEFAULT 0,
        created_by INTEGER NOT NULL DEFAULT 0,
        created_at TEXT NOT NULL DEFAULT \'\',
        updated_at TEXT NOT NULL DEFAULT \'\'
    )');
    $db->exec('CREATE TABLE IF NOT EXISTS oi_submissions (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        problem_id INTEGER NOT NULL DEFAULT 0,
        user_id INTEGER NOT NULL DEFAULT 0,
        verdict TEXT NOT NULL DEFAULT \'UKE\',
        score INTEGER NOT NULL DEFAULT 0,
        language TEXT NOT NULL DEFAULT \'\',
        url TEXT NOT NULL DEFAULT \'\',
        note TEXT NOT NULL DEFAULT \'\',
        created_at TEXT NOT NULL DEFAULT \'\'
    )');
    $db->exec('CREATE TABLE IF NOT EXISTS oi_progress (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        problem_id INTEGER NOT NULL DEFAULT 0,
        user_id INTEGER NOT NULL DEFAULT 0,
        status TEXT NOT NULL DEFAULT \'todo\',
        note TEXT NOT NULL DEFAULT \'\',
        updated_at TEXT NOT NULL DEFAULT \'\',
        UNIQUE(problem_id, user_id)
    )');
    $db->exec('CREATE TABLE IF NOT EXISTS oi_solutions (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        problem_id INTEGER NOT NULL DEFAULT 0,
        user_id INTEGER NOT NULL DEFAULT 0,
        body TEXT NOT NULL DEFAULT \'\',
        created_at TEXT NOT NULL DEFAULT \'\',
        updated_at TEXT NOT NULL DEFAULT \'\'
    )');
    $db->exec('CREATE TABLE IF NOT EXISTS oi_announcements (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        title TEXT NOT NULL DEFAULT \'\',
        body TEXT NOT NULL DEFAULT \'\',
        pinned INTEGER NOT NULL DEFAULT 0,
        created_by INTEGER NOT NULL DEFAULT 0,
        created_at TEXT NOT NULL DEFAULT \'\',
        updated_at TEXT NOT NULL DEFAULT \'\'
    )');
    db_ensure_col($db, 'oi_problems', 'platform', "TEXT NOT NULL DEFAULT ''");
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_oi_problems_contest ON oi_problems(contest_id, sort_order, id)');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_oi_sub_problem ON oi_submissions(problem_id, user_id)');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_oi_sub_user ON oi_submissions(user_id, created_at)');
    db_try_exec($db, 'CREATE INDEX IF NOT EXISTS idx_oi_solutions_problem ON oi_solutions(problem_id, id)');
}

function oi_platform($url, $name = '')
{
    $name = trim((string) $name);
    if ($name !== '') {
        return mb_substr($name, 0, 20, 'UTF-8');
    }
    $host = strtolower((string) parse_url((string) $url, PHP_URL_HOST));
    if (strpos($host, 'luogu.com.cn') !== false) {
        return '洛谷';
    }
    if (strpos($host, 'codeforces.com') !== false) {
        return 'Codeforces';
    }
    if (strpos($host, 'atcoder.jp') !== false) {
        return 'AtCoder';
    }
    if (strpos($host, 'nowcoder.com') !== false) {
        return '牛客';
    }
    if (strpos($host, 'vjudge.net') !== false) {
        return 'VJudge';
    }
    return $host !== '' ? $host : '外站';
}

function oi_platform_class($name)
{
    $name = strtolower((string) $name);
    if (strpos($name, '洛谷') !== false || strpos($name, 'luogu') !== false) {
        return 'luogu';
    }
    if (strpos($name, 'codeforces') !== false || $name === 'cf') {
        return 'cf';
    }
    if (strpos($name, 'atcoder') !== false || $name === 'at') {
        return 'atcoder';
    }
    return 'other';
}

function oi_can_view($g, $uid = 0)
{
    if (!$g) {
        return false;
    }
    $uid = (int) $uid;
    if ($uid > 0 && nd_group_member((int) $g['id'], $uid)) {
        return true;
    }
    return (string) $g['default_visibility'] === 'site';
}

function oi_can_write($g, $uid = 0)
{
    $uid = (int) $uid;
    return $uid > 0 && nd_group_member((int) $g['id'], $uid);
}

function oi_now()
{
    return now();
}

function oi_dt($value)
{
    $value = trim((string) $value);
    if ($value === '') {
        return '';
    }
    $value = str_replace('T', ' ', $value);
    $ts = strtotime($value);
    return $ts ? date('Y-m-d H:i:s', $ts) : '';
}

function oi_dt_input($value)
{
    $value = trim((string) $value);
    if ($value === '') {
        return '';
    }
    $ts = strtotime($value);
    return $ts ? date('Y-m-d\TH:i', $ts) : '';
}

function oi_contest_row($gid, $cid)
{
    return db_one(nd_group_db($gid), 'SELECT * FROM oi_contests WHERE id = ?', array((int) $cid));
}

function oi_problem_row($gid, $pid)
{
    return db_one(nd_group_db($gid), 'SELECT * FROM oi_problems WHERE id = ?', array((int) $pid));
}

function oi_announcement_row($gid, $id)
{
    return db_one(nd_group_db($gid), 'SELECT * FROM oi_announcements WHERE id = ?', array((int) $id));
}

function oi_contest_status($c, $ts = null)
{
    $ts = $ts ?: time();
    if ((int) $c['locked'] === 1) {
        return array('key' => 'locked', 'label' => '已锁定');
    }
    $start = !empty($c['start_at']) ? strtotime($c['start_at']) : 0;
    $end = !empty($c['end_at']) ? strtotime($c['end_at']) : 0;
    if ($start && $ts < $start) {
        return array('key' => 'scheduled', 'label' => '未开始');
    }
    if ($end && $ts > $end) {
        return array('key' => 'ended', 'label' => '已结束');
    }
    if ($start && $ts >= $start) {
        return array('key' => 'running', 'label' => '进行中');
    }
    return array('key' => 'open', 'label' => '长期开放');
}

function oi_contests($gid, $limit = 0)
{
    $sql = 'SELECT c.*,
        (SELECT COUNT(*) FROM oi_problems p WHERE p.contest_id = c.id) AS problem_count
        FROM oi_contests c ORDER BY c.id DESC';
    if ($limit > 0) {
        $sql .= ' LIMIT ' . (int) $limit;
    }
    return db_all(nd_group_db($gid), $sql);
}

function oi_problems($gid, $cid)
{
    return db_all(
        nd_group_db($gid),
        'SELECT * FROM oi_problems WHERE contest_id = ? ORDER BY sort_order ASC, id ASC',
        array((int) $cid)
    );
}

function oi_contest_problem_count($gid, $cid)
{
    return (int) db_val(nd_group_db($gid), 'SELECT COUNT(*) FROM oi_problems WHERE contest_id = ?', array((int) $cid), 0);
}

function oi_problem_labels($problems)
{
    $out = array();
    $i = 0;
    foreach ($problems as $p) {
        $label = trim((string) $p['label']);
        if ($label === '') {
            $label = chr(65 + ($i % 26));
        }
        $out[(int) $p['id']] = $label;
        $i++;
    }
    return $out;
}

function oi_progress_map($gid, $uid, $cid = 0)
{
    $uid = (int) $uid;
    if ($uid <= 0) {
        return array();
    }
    $sql = 'SELECT * FROM oi_progress WHERE user_id = ?';
    $args = array($uid);
    if ($cid > 0) {
        $sql .= ' AND problem_id IN (SELECT id FROM oi_problems WHERE contest_id = ?)';
        $args[] = (int) $cid;
    }
    $out = array();
    foreach (db_all(nd_group_db($gid), $sql, $args) as $row) {
        $out[(int) $row['problem_id']] = $row;
    }
    return $out;
}

function oi_submissions_for_user($gid, $uid, $cid = 0)
{
    $uid = (int) $uid;
    if ($uid <= 0) {
        return array();
    }
    $sql = 'SELECT s.*, p.label, p.title, p.contest_id FROM oi_submissions s JOIN oi_problems p ON p.id = s.problem_id WHERE s.user_id = ?';
    $args = array($uid);
    if ($cid > 0) {
        $sql .= ' AND p.contest_id = ?';
        $args[] = (int) $cid;
    }
    $sql .= ' ORDER BY s.id DESC';
    return db_all(nd_group_db($gid), $sql, $args);
}

function oi_best_scores($gid, $cid, $uid = 0)
{
    $sql = 'SELECT s.problem_id, MAX(s.score) AS best FROM oi_submissions s JOIN oi_problems p ON p.id = s.problem_id WHERE p.contest_id = ?';
    $args = array((int) $cid);
    if ($uid > 0) {
        $sql .= ' AND s.user_id = ?';
        $args[] = (int) $uid;
    }
    $sql .= ' GROUP BY s.problem_id';
    $out = array();
    foreach (db_all(nd_group_db($gid), $sql, $args) as $row) {
        $out[(int) $row['problem_id']] = (int) $row['best'];
    }
    return $out;
}

function oi_standings($gid, $cid)
{
    $problems = oi_problems($gid, $cid);
    $pids = array();
    foreach ($problems as $p) {
        $pids[] = (int) $p['id'];
    }
    if (!$pids) {
        return array();
    }
    $in = implode(',', $pids);
    $rows = db_all(
        nd_group_db($gid),
        'SELECT s.user_id, s.problem_id, MAX(s.score) AS best, MAX(s.created_at) AS last_at
         FROM oi_submissions s WHERE s.problem_id IN (' . $in . ') GROUP BY s.user_id, s.problem_id'
    );
    $map = array();
    foreach ($rows as $row) {
        $uid = (int) $row['user_id'];
        if (!isset($map[$uid])) {
            $map[$uid] = array('scores' => array(), 'last_at' => '');
        }
        $map[$uid]['scores'][(int) $row['problem_id']] = (int) $row['best'];
        if ((string) $row['last_at'] > $map[$uid]['last_at']) {
            $map[$uid]['last_at'] = (string) $row['last_at'];
        }
    }
    $members = nd_group_members($gid);
    $names = array();
    foreach ($members as $m) {
        $names[(int) $m['user_id']] = $m;
    }
    foreach ($names as $uid => $u) {
        if ($u && !isset($u['id'])) {
            $names[$uid]['id'] = $uid;
        }
    }
    // 有提交但已离开团队的人也要出现在榜上。
    foreach (array_keys($map) as $uid) {
        if (!isset($names[$uid])) {
            $names[$uid] = user_by_id($uid);
        }
        if ($names[$uid] && !isset($names[$uid]['id'])) {
            $names[$uid]['id'] = $uid;
        }
    }
    $out = array();
    foreach ($names as $uid => $user) {
        if (!$user) {
            continue;
        }
        $scores = isset($map[$uid]['scores']) ? $map[$uid]['scores'] : array();
        $total = 0;
        $ac = 0;
        foreach ($pids as $pid) {
            $v = isset($scores[$pid]) ? (int) $scores[$pid] : 0;
            $total += $v;
            if ($v >= 100) {
                $ac++;
            }
        }
        if (!$scores && !isset($names[$uid]['group_id'])) {
            continue;
        }
        $out[] = array(
            'user' => $user,
            'scores' => $scores,
            'total' => $total,
            'ac' => $ac,
            'last_at' => isset($map[$uid]['last_at']) ? $map[$uid]['last_at'] : '',
        );
    }
    usort($out, function ($a, $b) {
        if ($a['total'] === $b['total']) {
            if ($a['ac'] === $b['ac']) {
                return strcmp((string) $b['last_at'], (string) $a['last_at']);
            }
            return $b['ac'] - $a['ac'];
        }
        return $b['total'] - $a['total'];
    });
    $rank = 0;
    $last = null;
    foreach ($out as $i => $row) {
        if ($last === null || $row['total'] !== $last) {
            $rank = $i + 1;
            $last = $row['total'];
        }
        $out[$i]['rank'] = $rank;
    }
    return $out;
}

function oi_user_stats($gid, $uid)
{
    $uid = (int) $uid;
    $db = nd_group_db($gid);
    $total = (int) db_val($db, 'SELECT COUNT(*) FROM oi_problems', array(), 0);
    $done = (int) db_val($db, 'SELECT COUNT(*) FROM oi_progress WHERE user_id = ? AND status = ?', array($uid, 'done'), 0);
    $doing = (int) db_val($db, 'SELECT COUNT(*) FROM oi_progress WHERE user_id = ? AND status = ?', array($uid, 'doing'), 0);
    return array('total' => $total, 'done' => $done, 'doing' => $doing, 'ac' => $done, 'subs' => 0);
}

/** 外站题目模式下的完成榜：按已完成题数、进行中题数排名。 */
function oi_completion_standings($gid, $cid)
{
    $problems = oi_problems($gid, $cid);
    $pids = array();
    $labels = array();
    foreach ($problems as $p) {
        $pids[] = (int) $p['id'];
        $labels[(int) $p['id']] = (string) $p['label'];
    }
    if (!$pids) {
        return array();
    }
    $in = implode(',', $pids);
    $rows = db_all(
        nd_group_db($gid),
        'SELECT user_id, problem_id, status, updated_at FROM oi_progress WHERE problem_id IN (' . $in . ')'
    );
    $map = array();
    foreach ($rows as $row) {
        $uid = (int) $row['user_id'];
        if (!isset($map[$uid])) {
            $map[$uid] = array('status' => array(), 'last_at' => '');
        }
        $map[$uid]['status'][(int) $row['problem_id']] = (string) $row['status'];
        if ((string) $row['updated_at'] > $map[$uid]['last_at']) {
            $map[$uid]['last_at'] = (string) $row['updated_at'];
        }
    }
    $names = array();
    foreach (nd_group_members($gid) as $m) {
        $uid = (int) $m['user_id'];
        if (!isset($m['id'])) {
            $m['id'] = $uid;
        }
        $names[$uid] = $m;
    }
    foreach (array_keys($map) as $uid) {
        if (!isset($names[$uid])) {
            $u = user_by_id($uid);
            if ($u) {
                $u['id'] = $uid;
                $names[$uid] = $u;
            }
        }
    }
    $out = array();
    foreach ($names as $uid => $user) {
        if (!$user) {
            continue;
        }
        $statuses = isset($map[$uid]['status']) ? $map[$uid]['status'] : array();
        $done = 0;
        $doing = 0;
        foreach ($statuses as $st) {
            if ($st === 'done') {
                $done++;
            } elseif ($st === 'doing') {
                $doing++;
            }
        }
        $out[] = array(
            'user' => $user,
            'statuses' => $statuses,
            'done' => $done,
            'doing' => $doing,
            'total' => count($pids),
            'last_at' => isset($map[$uid]['last_at']) ? $map[$uid]['last_at'] : '',
        );
    }
    usort($out, function ($a, $b) {
        if ($a['done'] !== $b['done']) {
            return $b['done'] - $a['done'];
        }
        if ($a['doing'] !== $b['doing']) {
            return $b['doing'] - $a['doing'];
        }
        if ($a['last_at'] !== $b['last_at']) {
            return strcmp((string) $b['last_at'], (string) $a['last_at']);
        }
        return strcmp(social_user_display($a['user']), social_user_display($b['user']));
    });
    $rank = 0;
    $last = null;
    foreach ($out as $i => $row) {
        $key = $row['done'] . ':' . $row['doing'];
        if ($last === null || $key !== $last) {
            $rank = $i + 1;
            $last = $key;
        }
        $out[$i]['rank'] = $rank;
    }
    return $out;
}

function oi_recent_progress($gid, $limit = 8)
{
    $rows = db_all(
        nd_group_db($gid),
        'SELECT p.*, q.label, q.title, q.contest_id FROM oi_progress p JOIN oi_problems q ON q.id = p.problem_id ORDER BY p.updated_at DESC, p.id DESC LIMIT ' . (int) $limit
    );
    foreach ($rows as $i => $row) {
        $u = user_by_id((int) $row['user_id']);
        $rows[$i]['username'] = $u ? $u['username'] : '已注销用户';
        $rows[$i]['display_name'] = $u ? $u['display_name'] : '';
        $rows[$i]['user'] = $u;
    }
    return $rows;
}

function oi_announcements($gid, $limit = 0)
{
    $sql = 'SELECT * FROM oi_announcements ORDER BY pinned DESC, id DESC';
    if ($limit > 0) {
        $sql .= ' LIMIT ' . (int) $limit;
    }
    return db_all(nd_group_db($gid), $sql);
}

function oi_status_label($status)
{
    $map = array('todo' => '未开始', 'doing' => '进行中', 'done' => '已完成');
    return isset($map[$status]) ? $map[$status] : '未开始';
}

function oi_verdicts()
{
    return array('AC' => '通过', 'WA' => '答案错误', 'TLE' => '超时', 'MLE' => '内存超限', 'RE' => '运行错误', 'CE' => '编译错误', 'PC' => '部分分', 'UKE' => '未知');
}

function oi_problem_submissions($gid, $pid, $limit = 50)
{
    $rows = db_all(
        nd_group_db($gid),
        'SELECT * FROM oi_submissions WHERE problem_id = ? ORDER BY id DESC LIMIT ' . (int) $limit,
        array((int) $pid)
    );
    foreach ($rows as $i => $row) {
        $u = user_by_id((int) $row['user_id']);
        $rows[$i]['username'] = $u ? $u['username'] : '已注销用户';
        $rows[$i]['display_name'] = $u ? $u['display_name'] : '';
    }
    return $rows;
}


function oi_solutions($gid, $pid, $limit = 30)
{
    $rows = db_all(
        nd_group_db($gid),
        'SELECT * FROM oi_solutions WHERE problem_id = ? ORDER BY id DESC LIMIT ' . (int) $limit,
        array((int) $pid)
    );
    foreach ($rows as $i => $row) {
        $u = user_by_id((int) $row['user_id']);
        $rows[$i]['username'] = $u ? $u['username'] : '已注销用户';
        $rows[$i]['display_name'] = $u ? $u['display_name'] : '';
    }
    return $rows;
}

function oi_global_stats()
{
    $stats = array('teams' => 0, 'contests' => 0, 'problems' => 0, 'submissions' => 0, 'done' => 0, 'solutions' => 0);
    $groups = db_all(db('users'), "SELECT id FROM groups WHERE status = 1 AND type = 'oi'");
    foreach ($groups as $g) {
        $stats['teams']++;
        $odb = nd_group_db((int) $g['id']);
        $stats['contests'] += (int) db_val($odb, 'SELECT COUNT(*) FROM oi_contests', array(), 0);
        $stats['problems'] += (int) db_val($odb, 'SELECT COUNT(*) FROM oi_problems', array(), 0);
        $stats['submissions'] += (int) db_val($odb, 'SELECT COUNT(*) FROM oi_submissions', array(), 0);
        $stats['done'] += (int) db_val($odb, 'SELECT COUNT(*) FROM oi_progress WHERE status = ?', array('done'), 0);
        $stats['solutions'] += (int) db_val($odb, 'SELECT COUNT(*) FROM oi_solutions', array(), 0);
    }
    return $stats;
}

/**
 * 文章 / 帖子里的 OI 资源附件。只接受当前用户上传到公共空间的源码或预编译包，
 * 这样公开文章的读者也能直接下载，不会出现附件 403。
 */
function oi_attachment_target_ok($kind)
{
    return in_array((string) $kind, array('article', 'forum'), true);
}

function oi_attachment_ids($kind, $targetId)
{
    if (!oi_attachment_target_ok($kind)) {
        return array();
    }
    $rows = db_all(
        social_db(),
        'SELECT file_id FROM oi_attachments WHERE kind = ? AND target_id = ? ORDER BY file_id ASC',
        array((string) $kind, (int) $targetId)
    );
    $ids = array();
    foreach ($rows as $r) {
        $ids[] = (int) $r['file_id'];
    }
    return $ids;
}

function oi_attachment_rows($kind, $targetId)
{
    $ids = oi_attachment_ids($kind, $targetId);
    $out = array();
    foreach ($ids as $id) {
        $row = fs_row($id);
        if (!$row || (int) $row['is_dir'] === 1 || (string) $row['oi_kind'] === '') {
            continue;
        }
        if ($row['scope'] !== 'public') {
            continue;
        }
        $out[] = $row;
    }
    return $out;
}

function oi_attachment_candidates($uid, $limit = 100)
{
    $uid = (int) $uid;
    if ($uid <= 0) {
        return array();
    }
    return db_all(
        db('config'),
        'SELECT id, title, name, size, oi_kind, oi_lang, oi_platform, oi_version, oi_sha256
           FROM filemap
          WHERE owner = ? AND deleted = 0 AND is_dir = 0 AND is_public = 1 AND has_pw = 0
            AND oi_kind IN (\'source\', \'binary\')
          ORDER BY id DESC LIMIT ' . max(1, (int) $limit),
        array($uid)
    );
}

function oi_attachment_save($kind, $targetId, $fileIds, $uid)
{
    if (!oi_attachment_target_ok($kind)) {
        return 0;
    }
    $targetId = (int) $targetId;
    $uid = (int) $uid;
    if ($targetId <= 0 || $uid <= 0) {
        return 0;
    }
    $clean = array();
    foreach ((array) $fileIds as $one) {
        $one = (int) $one;
        if ($one <= 0 || isset($clean[$one])) {
            continue;
        }
        $row = fs_row($one);
        if (!$row || (int) $row['is_dir'] === 1 || $row['scope'] !== 'public' || (int) $row['owner_id'] !== $uid) {
            continue;
        }
        if (!in_array((string) $row['oi_kind'], array('source', 'binary'), true)) {
            continue;
        }
        if ((string) $row['pw'] !== '') {
            continue;
        }
        $clean[$one] = $one;
        if (count($clean) >= 20) {
            break;
        }
    }
    db_tx(social_db(), function () use ($kind, $targetId, $clean) {
        db_run(social_db(), 'DELETE FROM oi_attachments WHERE kind = ? AND target_id = ?', array((string) $kind, (int) $targetId));
        $ts = now();
        foreach ($clean as $fileId) {
            db_run(
                social_db(),
                'INSERT OR IGNORE INTO oi_attachments(kind, target_id, file_id, created_at) VALUES(?, ?, ?, ?)',
                array((string) $kind, (int) $targetId, (int) $fileId, $ts)
            );
        }
    });
    return count($clean);
}
