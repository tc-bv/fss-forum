<?php
$__cur = isset($GLOBALS['nd_admin_key']) ? (string) $GLOBALS['nd_admin_key'] : (isset($_GET['r']) ? (string) $_GET['r'] : 'admin');
$__items = array(
    'admin' => array('概览', 'grid'),
    'admin/users' => array(ed_text('用户', '选手'), edition_oi() ? 'trophy' : 'users'),
    'admin/files' => array(ed_text('文件', '资料'), edition_oi() ? 'archive' : 'folder'),
    'admin/invites' => array(ed_text('邀请与开户', '邀请选手'), 'mail'),
    'admin/notices' => array('站内公告', 'bell'),
    'admin/logs' => array(ed_text('日志', '记录'), 'clock'),
    'admin/settings' => array(ed_text('站点设置', '站务设置'), 'settings'),
);
if (edition_oi()) {
    unset($__items['admin/notices']);
}
?>
<nav class="admin-nav card">
  <?php foreach ($__items as $r => $it): ?>
    <a class="admin-tab<?= $__cur === $r ? ' is-active' : '' ?>" href="<?= e(url($r)) ?>"><?= icon($it[1], 16) ?> <?= e($it[0]) ?></a>
  <?php endforeach; ?>
</nav>
