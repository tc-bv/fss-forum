<div class="page-head">
  <div>
    <h1><?= e(ed_text('用户管理', '选手管理')) ?></h1>
    <nav class="crumbs"><span>共 <?= (int) $total ?> 个<?= e(ed_text('账号', '选手账号')) ?></span></nav>
  </div>
  <div class="page-actions">
    <form method="get" action="<?= e(url('admin/users')) ?>" class="search-box inline-search">
      <input type="hidden" name="r" value="admin/users">
      <input type="hidden" name="filter" value="<?= e($filter) ?>">
      <?= icon('search', 15) ?>
      <input type="text" name="q" value="<?= e($q) ?>" placeholder="<?= e(ed_text('搜索用户名或邮箱', '搜索选手名或邮箱')) ?>">
      <button class="btn sm" type="submit">搜索</button>
    </form>
  </div>
</div>

<?php include ND_ROOT . '/views/admin_nav.php'; ?>

<div class="filter-pills">
  <?php foreach (array('all' => ed_text('全部', '全部选手'), 'active' => '正常', 'disabled' => ed_text('停用', '暂停'), 'deleted' => ed_text('已注销', '已退役'), 'admin' => '管理员') as $k => $t): ?>
    <a class="pill<?= $filter === $k ? ' is-active' : '' ?>" href="<?= e(url('admin/users', array('filter' => $k, 'q' => $q))) ?>"><?= e($t) ?></a>
  <?php endforeach; ?>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr><th>ID</th><th><?= e(ed_text('用户', '选手')) ?></th><th>邮箱</th><th class="col-size"><?= e(ed_text('文件', '资料')) ?></th><th class="col-size">存储</th><th>状态</th><th class="col-time">注册 / 最近登录</th><th class="col-act">操作</th></tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $u): ?>
        <tr>
          <td>#<?= (int) $u['id'] ?></td>
          <td>
            <a class="link" href="<?= e(url('admin/user', array('id' => (int) $u['id']))) ?>"><?= e($u['username']) ?></a>
            <?php if ((int) $u['id'] === 1): ?><span class="badge">InitUser</span>
            <?php elseif ((int) $u['is_admin'] === 1): ?><span class="badge">管理员</span><?php endif; ?>
          </td>
          <td class="muted"><?= e($u['email']) ?></td>
          <td class="col-size muted"><?= (int) $u['files'] ?></td>
          <td class="col-size muted"><?= e(fmt_size($u['bytes'])) ?></td>
          <td>
            <?php if ($u['deleted_at'] !== null): ?><span class="badge danger"><?= e(ed_text('已注销', '已退役')) ?></span>
            <?php elseif ((int) $u['status'] !== 1): ?><span class="badge warn"><?= e(ed_text('停用', '暂停')) ?></span>
            <?php else: ?><span class="badge ok">正常</span><?php endif; ?>
          </td>
          <td class="col-time muted"><?= e(substr($u['created_at'], 0, 16)) ?><br><?= e($u['last_login_at'] !== '' ? time_ago($u['last_login_at']) : '从未登录') ?></td>
          <td class="col-act">
            <?php if ((int) $u['id'] !== 1 && can_manage_user($u, $me)): ?>
              <?php if ($u['deleted_at'] !== null): ?>
                <form method="post" action="<?= e(url('admin/users')) ?>" class="act">
                  <?= csrf_field() ?><input type="hidden" name="action" value="restore"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                  <button class="icon-btn" type="submit" title="恢复"><?= icon('restore', 16) ?></button>
                </form>
                <?php if (is_init($me)): ?>
                  <form method="post" action="<?= e(url('admin/users')) ?>" class="act" data-confirm="彻底删除账号与他的全部文件？不可恢复">
                    <?= csrf_field() ?><input type="hidden" name="action" value="purge"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                    <button class="icon-btn danger" type="submit" title="彻底删除"><?= icon('trash', 16) ?></button>
                  </form>
                <?php endif; ?>
              <?php else: ?>
                <?php if ((int) $u['status'] === 1): ?>
                  <form method="post" action="<?= e(url('admin/users')) ?>" class="act" data-confirm="停用后该用户无法登录">
                    <?= csrf_field() ?><input type="hidden" name="action" value="disable"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                    <button class="icon-btn" type="submit" title="停用"><?= icon('lock', 16) ?></button>
                  </form>
                <?php else: ?>
                  <form method="post" action="<?= e(url('admin/users')) ?>" class="act">
                    <?= csrf_field() ?><input type="hidden" name="action" value="enable"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                    <button class="icon-btn" type="submit" title="启用"><?= icon('check', 16) ?></button>
                  </form>
                <?php endif; ?>
                <form method="post" action="<?= e(url('admin/users')) ?>" class="act" data-confirm="注销后该用户无法登录，文件隐藏，可恢复">
                  <?= csrf_field() ?><input type="hidden" name="action" value="soft_delete"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                  <button class="icon-btn danger" type="submit" title="注销"><?= icon('trash', 16) ?></button>
                </form>
              <?php endif; ?>
            <?php endif; ?>
            <a class="icon-btn" href="<?= e(url('admin/user', array('id' => (int) $u['id']))) ?>" title="详情"><?= icon('chevron', 16) ?></a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($pages > 1): ?>
  <nav class="pager">
    <?php for ($i = 1; $i <= $pages; $i++): ?>
      <a class="pill<?= $i === $page ? ' is-active' : '' ?>" href="<?= e(url('admin/users', array('page' => $i, 'q' => $q, 'filter' => $filter))) ?>"><?= $i ?></a>
    <?php endfor; ?>
  </nav>
<?php endif; ?>
