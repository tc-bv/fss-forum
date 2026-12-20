<?php $__d = $data; ?>
<div class="page-head">
  <div>
    <h1>运行日志</h1>
    <nav class="crumbs"><span>下载、上传与后台操作全部留痕，共 <?= (int) $__d['total'] ?> 条</span></nav>
  </div>
  <div class="page-actions">
    <?php if (!edition_oi()): ?><a class="btn ghost" href="<?= e(url('admin/logs', array('tab' => $tab, 'q' => $q, 'export' => 'csv'))) ?>"><?= icon('download', 16) ?> 导出 CSV</a><?php endif; ?>
    <form method="get" action="<?= e(url('admin/logs')) ?>" class="search-box inline-search">
      <input type="hidden" name="r" value="admin/logs">
      <input type="hidden" name="tab" value="<?= e($tab) ?>">
      <?= icon('search', 15) ?>
      <input type="text" name="q" value="<?= e($q) ?>" placeholder="搜索用户、文件、IP 或动作">
      <button class="btn sm" type="submit">搜索</button>
    </form>
  </div>
</div>

<?php include ND_ROOT . '/views/admin_nav.php'; ?>

<div class="filter-pills">
  <?php foreach (array('downloads' => '下载记录', 'uploads' => '上传记录', 'audit' => '后台操作') as $k => $t): ?>
    <a class="pill<?= $tab === $k ? ' is-active' : '' ?>" href="<?= e(url('admin/logs', array('tab' => $k))) ?>"><?= e($t) ?></a>
  <?php endforeach; ?>
</div>

<div class="card">
  <?php if (!$__d['rows']): ?>
    <div class="empty"><p>没有记录</p></div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <?php if ($tab === 'downloads'): ?>
          <thead><tr><th>#</th><th>文件</th><th>所有者</th><th>下载者</th><th>IP</th><th>方式</th><th class="col-time">时间</th></tr></thead>
          <tbody>
          <?php foreach ($__d['rows'] as $r): ?>
            <tr>
              <td class="muted"><?= (int) $r['id'] ?></td>
              <td>#<?= (int) $r['file_id'] ?> <?= e($r['file_name']) ?></td>
              <td class="muted">#<?= (int) $r['owner_id'] ?></td>
              <td><?= e($r['username']) ?><?= (int) $r['user_id'] > 0 ? ' #' . (int) $r['user_id'] : '' ?></td>
              <td class="muted"><?= e($r['ip']) ?></td>
              <td><span class="badge"><?= e($r['kind']) ?></span></td>
              <td class="col-time muted"><?= e($r['created_at']) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        <?php elseif ($tab === 'uploads'): ?>
          <thead><tr><th>#</th><th>文件</th><th>上传者</th><th>范围</th><th>大小</th><th>IP</th><th class="col-time">时间</th></tr></thead>
          <tbody>
          <?php foreach ($__d['rows'] as $r): ?>
            <tr>
              <td class="muted"><?= (int) $r['id'] ?></td>
              <td>#<?= (int) $r['file_id'] ?> <?= e($r['file_name']) ?></td>
              <td><?= e($r['username']) ?> #<?= (int) $r['user_id'] ?></td>
              <td><span class="badge<?= $r['scope'] === 'public' ? ' ok' : '' ?>"><?= $r['scope'] === 'public' ? '公共' : '私有' ?></span></td>
              <td class="muted"><?= e(fmt_size($r['size'])) ?></td>
              <td class="muted"><?= e($r['ip']) ?></td>
              <td class="col-time muted"><?= e($r['created_at']) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        <?php else: ?>
          <thead><tr><th>#</th><th>操作者</th><th>动作</th><th>详情</th><th>IP</th><th class="col-time">时间</th></tr></thead>
          <tbody>
          <?php foreach ($__d['rows'] as $r): ?>
            <tr>
              <td class="muted"><?= (int) $r['id'] ?></td>
              <td><?= e($r['actor_name']) ?><?= (int) $r['actor_id'] > 0 ? ' #' . (int) $r['actor_id'] : '' ?></td>
              <td><span class="badge"><?= e($r['action']) ?></span></td>
              <td class="muted"><?= e($r['detail']) ?></td>
              <td class="muted"><?= e($r['ip']) ?></td>
              <td class="col-time muted"><?= e($r['created_at']) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        <?php endif; ?>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php if ($__d['pages'] > 1): ?>
  <nav class="pager">
    <?php for ($i = 1; $i <= $__d['pages']; $i++): ?>
      <a class="pill<?= $i === $__d['page'] ? ' is-active' : '' ?>" href="<?= e(url('admin/logs', array('tab' => $tab, 'page' => $i, 'q' => $q))) ?>"><?= $i ?></a>
    <?php endfor; ?>
  </nav>
<?php endif; ?>
