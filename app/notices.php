<?php

/** 站内公告：多条公告、置顶、定时生效与过期，仅 FSSHub 使用。 */

function notice_levels()
{
    return array(
        'info' => '通知',
        'success' => '进展',
        'warn' => '提醒',
        'danger' => '重要',
    );
}

function notice_row($id)
{
    return db_one(db('config'), 'SELECT * FROM site_notices WHERE id = ?', array((int) $id));
}

function notice_all()
{
    return db_all(db('config'), 'SELECT * FROM site_notices ORDER BY pinned DESC, id DESC');
}

function notice_active($limit = 5)
{
    $limit = max(1, min(20, (int) $limit));
    $now = now();
    return db_all(
        db('config'),
        'SELECT * FROM site_notices
          WHERE active = 1
            AND (starts_at = \'\' OR starts_at <= ?)
            AND (expires_at = \'\' OR expires_at >= ?)
          ORDER BY pinned DESC, id DESC LIMIT ' . $limit,
        array($now, $now)
    );
}

function notice_datetime($value)
{
    $value = trim((string) $value);
    if ($value === '') {
        return '';
    }
    $value = str_replace('T', ' ', $value);
    $ts = strtotime($value);
    return $ts ? date('Y-m-d H:i:s', $ts) : '';
}

function notice_datetime_input($value)
{
    $value = trim((string) $value);
    if ($value === '') {
        return '';
    }
    $ts = strtotime($value);
    return $ts ? date('Y-m-d\TH:i', $ts) : '';
}

function notice_status($row, $ts = null)
{
    if ((int) $row['active'] !== 1) {
        return array('key' => 'off', 'label' => '已停用');
    }
    $ts = $ts ?: time();
    $start = !empty($row['starts_at']) ? strtotime($row['starts_at']) : 0;
    $end = !empty($row['expires_at']) ? strtotime($row['expires_at']) : 0;
    if ($start && $ts < $start) {
        return array('key' => 'scheduled', 'label' => '未生效');
    }
    if ($end && $ts > $end) {
        return array('key' => 'expired', 'label' => '已过期');
    }
    return array('key' => 'live', 'label' => '展示中');
}

function notice_excerpt($text, $limit = 90)
{
    $text = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $text)));
    if (mb_strlen($text, 'UTF-8') > $limit) {
        $text = mb_substr($text, 0, $limit, 'UTF-8') . '…';
    }
    return $text;
}

function notice_save($data, $id, $uid)
{
    $id = (int) $id;
    $title = trim((string) (isset($data['title']) ? $data['title'] : ''));
    $body = trim((string) (isset($data['body']) ? $data['body'] : ''));
    if ($title === '') {
        return 0;
    }
    $title = mb_substr($title, 0, 120, 'UTF-8');
    $body = mb_substr($body, 0, 5000, 'UTF-8');
    $level = (string) (isset($data['level']) ? $data['level'] : 'info');
    if (!isset(notice_levels()[$level])) {
        $level = 'info';
    }
    $pinned = !empty($data['pinned']) ? 1 : 0;
    $active = !empty($data['active']) ? 1 : 0;
    $starts = notice_datetime(isset($data['starts_at']) ? $data['starts_at'] : '');
    $expires = notice_datetime(isset($data['expires_at']) ? $data['expires_at'] : '');
    if ($starts !== '' && $expires !== '' && strtotime($expires) < strtotime($starts)) {
        $expires = $starts;
    }
    $ts = now();
    if ($id > 0) {
        db_run(
            db('config'),
            'UPDATE site_notices SET title = ?, body = ?, level = ?, pinned = ?, active = ?, starts_at = ?, expires_at = ?, updated_at = ? WHERE id = ?',
            array($title, $body, $level, $pinned, $active, $starts, $expires, $ts, $id)
        );
        return $id;
    }
    db_run(
        db('config'),
        'INSERT INTO site_notices(title, body, level, pinned, active, starts_at, expires_at, created_by, created_at, updated_at) VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        array($title, $body, $level, $pinned, $active, $starts, $expires, (int) $uid, $ts, $ts)
    );
    return (int) db('config')->lastInsertRowID();
}

function notice_delete($id)
{
    db_run(db('config'), 'DELETE FROM site_notices WHERE id = ?', array((int) $id));
}
