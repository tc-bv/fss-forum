<div class="page-head">
  <div>
    <h1><?= e(ed_text('管理总览', '战队总览')) ?></h1>
    <nav class="crumbs"><span><?= is_init() ? 'InitUser · 站务最高权限' : '管理员' ?></span></nav>
  </div>
  <div class="page-actions">
    <a class="btn ghost" href="<?= e(url('settings')) ?>"><?= icon('settings', 16) ?> 我的设置</a>
  </div>
</div>

<?php include ND_ROOT . '/views/admin_nav.php'; ?>

<div class="stat-cards">
  <div class="stat-card"><span class="stat-ico"><?= icon('users', 20) ?></span><b><?= (int) $stats['users'] ?></b><span><?= e(ed_text('注册用户', '注册选手')) ?></span></div>
  <div class="stat-card"><span class="stat-ico"><?= icon('file', 20) ?></span><b><?= (int) $stats['files'] + (int) $stats['public'] ?></b><span><?= e(ed_text('文件总数', '资料总数')) ?></span></div>
  <div class="stat-card"><span class="stat-ico"><?= icon('database', 20) ?></span><b><?= e(fmt_size($stats['bytes'])) ?></b><span>占用空间</span></div>
  <div class="stat-card"><span class="stat-ico"><?= icon('download', 20) ?></span><b><?= (int) $stats['downloads'] ?></b><span><?= e(ed_text('累计下载', '累计下载资料')) ?></span></div>
</div>

<?php if (!edition_oi() && !empty($top_users)): ?>
  <?php $__max = 1; foreach ($top_users as $__u) { $__max = max($__max, (int) $__u['bytes']); } ?>
  <div class="card">
    <div class="card-toolbar"><span class="card-title">存储占用排行</span><span class="muted small">个人与公共空间，不含团队</span></div>
    <ul class="rank-list">
      <?php foreach ($top_users as $__i => $__u): ?>
        <li>
          <span class="rank-no"><?= $__i + 1 ?></span>
          <div class="rank-main">
            <div class="rank-top"><a class="link" href="<?= e(url('admin/user', array('id' => (int) $__u['owner']))) ?>"><?= e($__u['username']) ?></a><span class="muted"><?= (int) $__u['files'] ?> 个文件</span></div>
            <div class="rank-bar"><i style="width:<?= max(2, round((int) $__u['bytes'] * 100 / $__max, 1)) ?>%"></i></div>
          </div>
          <span class="rank-size"><?= e(fmt_size($__u['bytes'])) ?></span>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<div class="admin-grid">
  <div class="card">
    <div class="card-toolbar"><span class="card-title"><?= e(ed_text('最新用户', '最新选手')) ?></span><a class="link" href="<?= e(url('admin/users')) ?>">全部</a></div>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>ID</th><th><?= e(ed_text('用户', '选手')) ?></th><th>状态</th><th>注册</th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
          <tr>
            <td>#<?= (int) $u['id'] ?></td>
            <td><a class="link" href="<?= e(url('admin/user', array('id' => (int) $u['id']))) ?>"><?= e($u['username']) ?></a>
              <?php if ((int) $u['is_admin'] === 1): ?><span class="badge">管理员</span><?php endif; ?>
            </td>
            <td>
              <?php if ($u['deleted_at'] !== null): ?><span class="badge danger"><?= e(ed_text('已注销', '已退役')) ?></span>
              <?php elseif ((int) $u['status'] !== 1): ?><span class="badge warn"><?= e(ed_text('停用', '暂停')) ?></span>
              <?php else: ?><span class="badge ok">正常</span><?php endif; ?>
            </td>
            <td class="muted"><?= e(substr($u['created_at'], 0, 16)) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-toolbar"><span class="card-title">最近操作</span><a class="link" href="<?= e(url('admin/logs', array('tab' => 'audit'))) ?>">全部</a></div>
    <ul class="timeline">
      <?php foreach ($audit as $a): ?>
        <li>
          <b><?= e($a['actor_name'] !== '' ? $a['actor_name'] : 'system') ?></b>
          <span><?= e($a['action']) ?><?= $a['detail'] !== '' ? ' · ' . e($a['detail']) : '' ?></span>
          <small class="muted"><?= e(time_ago($a['created_at'])) ?> · <?= e($a['ip']) ?></small>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</div>

<div class="card">
  <div class="card-toolbar"><span class="card-title"><?= e(ed_text('最近下载', '最近下载资料')) ?></span><a class="link" href="<?= e(url('admin/logs')) ?>">全部</a></div>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>文件</th><th>下载者</th><th>IP</th><th>时间</th></tr></thead>
      <tbody>
      <?php foreach ($downloads as $d): ?>
        <tr>
          <td>#<?= (int) $d['file_id'] ?> <?= e($d['file_name']) ?></td>
          <td><?= e($d['username']) ?> <?= (int) $d['user_id'] > 0 ? '#' . (int) $d['user_id'] : '' ?></td>
          <td class="muted"><?= e($d['ip']) ?></td>
          <td class="muted"><?= e(time_ago($d['created_at'])) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
