<?php

/**
 * 文章与帖子的只读分享链接，支持限时或永久。
 * 链接只授予只读访问，不改变文章/帖子的原可见性，也不参与评论、编辑等互动。
 */
function social_share_kind_ok($kind)
{
    return in_array((string) $kind, array('article', 'forum', 'file'), true);
}

function social_share_days_options()
{
    return array(1, 3, 7, 30, 90, 0);
}

function social_share_normalize_days($days)
{
    $days = (int) $days;
    if (!in_array($days, social_share_days_options(), true)) {
        $days = 7;
    }
    return $days;
}

function social_share_by_token($token)
{
    $token = trim((string) $token);
    if ($token === '' || !preg_match('/^[a-f0-9]{16,64}$/', $token)) {
        return null;
    }
    return db_one(social_db(), 'SELECT * FROM social_shares WHERE token = ? AND revoked = 0', array($token));
}

function social_share_current($kind, $targetId, $userId = 0)
{
    if (!social_share_kind_ok($kind)) {
        return null;
    }
    $targetId = (int) $targetId;
    $userId = (int) $userId;
    if ($targetId <= 0) {
        return null;
    }
    $sql = 'SELECT * FROM social_shares WHERE kind = ? AND target_id = ? AND revoked = 0';
    $params = array((string) $kind, $targetId);
    if ($userId > 0) {
        $sql .= ' AND created_by = ?';
        $params[] = $userId;
    }
    $sql .= ' ORDER BY id DESC LIMIT 1';
    return db_one(social_db(), $sql, $params);
}

function social_share_expired($row)
{
    // expires_at 为空表示永久有效。
    if (!$row || (string) $row['expires_at'] === '') {
        return false;
    }
    $ts = strtotime((string) $row['expires_at']);
    return $ts === false || $ts <= time();
}

function social_share_active($row)
{
    return $row && (int) $row['revoked'] === 0 && !social_share_expired($row);
}

function social_share_create($kind, $targetId, $days, $userId)
{
    if (!social_share_kind_ok($kind)) {
        return null;
    }
    $targetId = (int) $targetId;
    $userId = (int) $userId;
    if ($targetId <= 0 || $userId <= 0) {
        return null;
    }
    $days = social_share_normalize_days($days);
    $token = token_hex(20);
    $expires = $days > 0 ? date('Y-m-d H:i:s', time() + $days * 86400) : '';
    $created = now();

    db_run(
        social_db(),
        'UPDATE social_shares SET revoked = 1 WHERE kind = ? AND target_id = ? AND created_by = ? AND revoked = 0',
        array((string) $kind, $targetId, $userId)
    );
    db_run(
        social_db(),
        'INSERT INTO social_shares(kind, target_id, token, created_by, expires_at, revoked, created_at) VALUES(?, ?, ?, ?, ?, 0, ?)',
        array((string) $kind, $targetId, $token, $userId, $expires, $created)
    );
    return social_share_current($kind, $targetId, $userId);
}

function social_share_revoke($kind, $targetId, $userId)
{
    if (!social_share_kind_ok($kind)) {
        return false;
    }
    $targetId = (int) $targetId;
    $userId = (int) $userId;
    if ($targetId <= 0 || $userId <= 0) {
        return false;
    }
    db_run(
        social_db(),
        'UPDATE social_shares SET revoked = 1 WHERE kind = ? AND target_id = ? AND created_by = ? AND revoked = 0',
        array((string) $kind, $targetId, $userId)
    );
    return true;
}

function social_share_url($row, $absolute = true)
{
    if (!social_share_active($row)) {
        return '';
    }
    $rel = url('social/share', array('t' => (string) $row['token']));
    return $absolute ? abs_url('social/share', array('t' => (string) $row['token'])) : $rel;
}

function social_share_hit($row)
{
    if (!$row || empty($row['id'])) {
        return;
    }
    db_run(
        social_db(),
        'UPDATE social_shares SET hits = hits + 1, last_hit_at = ? WHERE id = ?',
        array(now(), (int) $row['id'])
    );
}

function social_share_hits_text($row)
{
    if (!$row || empty($row['id'])) {
        return '还没有访问';
    }
    $hits = isset($row['hits']) ? (int) $row['hits'] : 0;
    if ($hits <= 0) {
        return '还没有访问';
    }
    $last = !empty($row['last_hit_at']) ? time_ago((string) $row['last_hit_at']) : '';
    return $hits . ' 次访问' . ($last !== '' ? ' · 最近 ' . $last : '');
}

function social_share_expires_text($row)
{
    if (!$row) {
        return '';
    }
    if ((string) $row['expires_at'] === '') {
        return '永久有效';
    }
    $ts = strtotime((string) $row['expires_at']);
    return $ts === false ? '' : date('Y-m-d H:i', $ts);
}

function social_share_left_text($row)
{
    if (!$row) {
        return '已失效';
    }
    if ((string) $row['expires_at'] === '') {
        return '不过期';
    }
    $ts = strtotime((string) $row['expires_at']);
    if ($ts === false) {
        return '已失效';
    }
    $left = $ts - time();
    if ($left <= 0) {
        return '已过期';
    }
    if ($left < 3600) {
        return '剩 ' . max(1, (int) floor($left / 60)) . ' 分钟';
    }
    if ($left < 86400) {
        return '剩 ' . (int) floor($left / 3600) . ' 小时';
    }
    return '剩 ' . (int) floor($left / 86400) . ' 天';
}
