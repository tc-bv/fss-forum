<?php

require_admin();
$tab = (string) query('tab', 'downloads');
if (!in_array($tab, array('downloads', 'uploads', 'audit'), true)) {
    $tab = 'downloads';
}
$page = max(1, (int) query('page', 1));
$q = trim((string) query('q', ''));

$where = '1 = 1';
$params = array();
if ($q !== '') {
    if ($tab === 'audit') {
        $where .= ' AND (actor_name LIKE ? OR action LIKE ? OR detail LIKE ?)';
    } elseif ($tab === 'uploads') {
        $where .= ' AND (username LIKE ? OR file_name LIKE ? OR ip LIKE ?)';
    } else {
        $where .= ' AND (username LIKE ? OR file_name LIKE ? OR ip LIKE ?)';
    }
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}

if (query('export', '') === 'csv' && !edition_oi()) {
    $table = in_array($tab, array('downloads', 'uploads', 'audit'), true) ? $tab : 'downloads';
    $rows = db_all(
        db('logs'),
        'SELECT * FROM ' . $table . ' WHERE ' . $where . ' ORDER BY id DESC LIMIT 50000',
        $params
    );
    $columns = array(
        'downloads' => array('id' => 'ID', 'file_id' => 'FileID', 'file_name' => '文件', 'owner_id' => '所有者ID', 'user_id' => '下载者ID', 'username' => '下载者', 'ip' => 'IP', 'ua' => 'UA', 'kind' => '方式', 'created_at' => '时间'),
        'uploads' => array('id' => 'ID', 'file_id' => 'FileID', 'file_name' => '文件', 'user_id' => '上传者ID', 'username' => '上传者', 'scope' => '范围', 'size' => '大小', 'ip' => 'IP', 'created_at' => '时间'),
        'audit' => array('id' => 'ID', 'actor_id' => '操作者ID', 'actor_name' => '操作者', 'action' => '动作', 'target_type' => '对象类型', 'target_id' => '对象ID', 'detail' => '详情', 'ip' => 'IP', 'created_at' => '时间'),
    );
    $map = $columns[$table];
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="logs-' . $table . '-' . date('Ymd-Hi') . '.csv"');
    header('Cache-Control: no-store');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, array_values($map));
    foreach ($rows as $row) {
        $line = array();
        foreach ($map as $key => $label) {
            $value = isset($row[$key]) ? (string) $row[$key] : '';
            if ($value !== '' && preg_match('/^[=+\-@]/', $value)) {
                $value = "'" . $value;
            }
            $line[] = $value;
        }
        fputcsv($out, $line);
    }
    fclose($out);
    exit;
}

$data = log_page($tab, $page, cfg_int('log_page_size', 30, 10, 200), $where, $params);

render_view('admin_logs', array(
    'title' => '运行日志',
    'tab' => $tab,
    'data' => $data,
    'q' => $q,
));
