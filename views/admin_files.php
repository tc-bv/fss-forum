<?php
$__isPublic = $scope === 'public';
$__list = $trash ? $trash : $items;
?>
<div class="page-head">
  <div>
    <h1>文件管理</h1>
    <nav class="crumbs">
      <?php if ($__isPublic): ?>
        <a href="<?= e(url('admin/files', array('scope' => 'public'))) ?>"><?= icon('cloud', 13) ?> 公共空间</a>
      <?php else: ?>
        <a href="<?= e(url('admin/files', array('scope' => 'user', 'uid' => $uid))) ?>"><?= icon('user', 13) ?> #<?= $uid ?> <?= e($owner['username']) ?></a>
      <?php endif; ?>
      <?php foreach ($crumbs as $c): ?>
        <span class="sep">/</span><span><?= e($c['name']) ?></span>
      <?php endforeach; ?>
      <?php if ($trash): ?><span class="sep">·</span><span>回收站</span><?php endif; ?>
    </nav>
  </div>
  <div class="page-actions">
    <form method="get" action="<?= e(url('admin/files')) ?>" class="scope-switch">
      <input type="hidden" name="r" value="admin/files">
      <select name="scope" onchange="this.form.submit()">
        <option value="public"<?= $__isPublic ? ' selected' : '' ?>>公共空间</option>
        <option value="user"<?= !$__isPublic ? ' selected' : '' ?>>用户私有空间</option>
      </select>
      <?php if (!$__isPublic): ?>
        <select name="uid" onchange="this.form.submit()">
          <?php foreach ($userlist as $u): ?>
            <option value="<?= (int) $u['id'] ?>"<?= (int) $u['id'] === $uid ? ' selected' : '' ?>>#<?= (int) $u['id'] ?> <?= e($u['username']) ?><?= $u['deleted_at'] !== null ? '（已注销）' : '' ?></option>
          <?php endforeach; ?>
        </select>
      <?php endif; ?>
    </form>
    <a class="btn ghost sm" href="<?= e(url('admin/files', array('scope' => $scope, 'uid' => $uid, 'dir' => $dir, 'trash' => $trash ? null : 1))) ?>"><?= icon('trash', 15) ?> <?= $trash ? '返回文件' : '回收站' ?></a>
  </div>
</div>

<?php include ND_ROOT . '/views/admin_nav.php'; ?>

<div class="card">
  <?php if (!$__list): ?>
    <div class="empty"><p><?= $trash ? '回收站为空' : '这个目录是空的' ?></p></div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr><th>名称</th><th class="col-owner">所有者</th><th class="col-size">大小</th><th class="col-time">时间</th><th class="col-act">操作</th></tr>
        </thead>
        <tbody>
        <?php foreach ($__list as $it): ?>
          <?php $isDir = (int) $it['is_dir'] === 1; ?>
          <tr>
            <td class="cell-name">
              <?php if ($isDir && !$trash): ?>
                <a class="file-link" href="<?= e(url('admin/files', array('scope' => $scope, 'uid' => $uid, 'dir' => (int) $it['id']))) ?>">
                  <span class="file-ico folder"><?= icon('folder', 18) ?></span><span class="file-name"><?= e($it['name']) ?></span>
                </a>
              <?php else: ?>
                <a class="file-link" href="<?= e(url('file/view', array('id' => (int) $it['id']))) ?>">
                  <span class="file-ico <?= $isDir ? 'folder' : file_kind($it['name'], $it['mime']) ?>"><?= icon($isDir ? 'folder' : kind_icon(file_kind($it['name'], $it['mime'])), 18) ?></span>
                  <span class="file-name"><?= e($it['name']) ?></span>
                </a>
              <?php endif; ?>
              <?php if (!empty($it['deleted'])): ?><span class="badge danger">已删除</span><?php endif; ?>
              <?php if ($it['scope'] === 'public'): ?><span class="badge">公共</span><?php endif; ?>
              <?php if (($it['pw'] !== '' && $it['pw'] !== null)): ?><span class="badge warn"><?= icon('lock', 11) ?></span><?php endif; ?>
            </td>
            <td class="col-owner muted">#<?= (int) (isset($it['owner_id']) ? $it['owner_id'] : $it['owner']) ?></td>
            <td class="col-size muted"><?= $isDir ? '文件夹' : e(fmt_size($it['size'])) ?></td>
            <td class="col-time muted"><?= e(time_ago(!empty($it['deleted']) ? $it['deleted_at'] : $it['updated_at'])) ?></td>
            <td class="col-act">
              <?php if ($trash): ?>
                <form method="post" action="<?= e(url('files/action')) ?>" class="act">
                  <?= csrf_field() ?><input type="hidden" name="action" value="restore"><input type="hidden" name="id" value="<?= (int) $it['id'] ?>">
                  <input type="hidden" name="scope" value="<?= e($scope) ?>"><input type="hidden" name="dir" value="<?= (int) $it['parent'] ?>">
                  <button class="icon-btn" type="submit" title="恢复"><?= icon('restore', 16) ?></button>
                </form>
              <?php endif; ?>
              <?php if ($it['can_purge']): ?>
                <form method="post" action="<?= e(url('files/action')) ?>" class="act" data-confirm="彻底删除后无法恢复，确定？">
                  <?= csrf_field() ?><input type="hidden" name="action" value="purge"><input type="hidden" name="id" value="<?= (int) $it['id'] ?>">
                  <input type="hidden" name="scope" value="<?= e($scope) ?>"><input type="hidden" name="dir" value="<?= (int) $dir ?>">
                  <button class="icon-btn danger" type="submit" title="彻底删除"><?= icon('trash', 16) ?></button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
