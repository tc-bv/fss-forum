<?php

require_admin();
if (edition_oi()) {
    redirect(url('admin'));
}

$me = current_user();
$editId = (int) query('id', 0);
$edit = $editId > 0 ? notice_row($editId) : null;
if ($editId > 0 && !$edit) {
    flash('error', '公告不存在');
    redirect(url('admin/notices'));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) post('action');
    if ($action === 'save') {
        $id = (int) post('id', 0);
        $saved = notice_save(array(
            'title' => (string) post('title'),
            'body' => (string) post('body'),
            'level' => (string) post('level', 'info'),
            'pinned' => (string) post('pinned', '0') === '1',
            'active' => (string) post('active', '0') === '1',
            'starts_at' => (string) post('starts_at'),
            'expires_at' => (string) post('expires_at'),
        ), $id, (int) $me['id']);
        if ($saved <= 0) {
            flash('error', '公告标题不能为空');
        } else {
            audit($id > 0 ? 'notice_update' : 'notice_create', 'notice', $saved, (string) post('title'));
            flash('success', $id > 0 ? '公告已更新' : '公告已发布');
            redirect(url('admin/notices'));
        }
    } elseif ($action === 'toggle') {
        $id = (int) post('id', 0);
        $row = notice_row($id);
        if ($row) {
            db_run(db('config'), 'UPDATE site_notices SET active = ?, updated_at = ? WHERE id = ?', array((int) $row['active'] === 1 ? 0 : 1, now(), $id));
            audit('notice_toggle', 'notice', $id, (string) $row['title']);
            flash('success', (int) $row['active'] === 1 ? '公告已停用' : '公告已启用');
        }
        redirect(url('admin/notices'));
    } elseif ($action === 'delete') {
        $id = (int) post('id', 0);
        $row = notice_row($id);
        if ($row) {
            notice_delete($id);
            audit('notice_delete', 'notice', $id, (string) $row['title']);
            flash('success', '公告已删除');
        }
        redirect(url('admin/notices'));
    }
}

render_view('admin_notices', array(
    'title' => '站内公告',
    'rows' => notice_all(),
    'edit' => $edit,
    'levels' => notice_levels(),
));
