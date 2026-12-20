<?php $__can = can_manage_user($u, $me); ?>
<div class="page-head">
  <div>
    <h1>#<?= (int) $u['id'] ?> <?= e($u['username']) ?></h1>
    <nav class="crumbs"><a href="<?= e(url('admin/users')) ?>"><?= icon('arrow-left', 13) ?> <?= e(ed_text('用户列表', '选手列表')) ?></a><span class="sep">·</span><span><?= e($u['email']) ?></span></nav>
  </div>
  <div class="page-actions">
    <a class="btn ghost" href="<?= e(url('admin/files', array('scope' => 'user', 'uid' => (int) $u['id']))) ?>"><?= icon('folder', 16) ?> 浏览文件</a>
  </div>
</div>

<?php include ND_ROOT . '/views/admin_nav.php'; ?>

<div class="admin-grid">
  <div class="card">
    <div class="card-toolbar"><span class="card-title"><?= e(ed_text('账号信息', '选手信息')) ?></span>
      <?php if ($u['deleted_at'] !== null): ?><span class="badge danger"><?= e(ed_text('已注销', '已退役')) ?></span>
      <?php elseif ((int) $u['status'] !== 1): ?><span class="badge warn"><?= e(ed_text('已停用', '已暂停')) ?></span>
      <?php else: ?><span class="badge ok">正常</span><?php endif; ?>
    </div>
    <dl class="info-list">
      <div><dt>UserID</dt><dd>#<?= (int) $u['id'] ?></dd></div>
      <div><dt>身份</dt><dd><?= (int) $u['id'] === 1 ? 'InitUser（站务）' : ((int) $u['is_admin'] === 1 ? '管理员' : ed_text('普通用户', '选手')) ?></dd></div>
      <div><dt>邮箱</dt><dd><?= e($u['email']) ?></dd></div>
      <div><dt>注册时间</dt><dd><?= e($u['created_at']) ?></dd></div>
      <div><dt>最近登录</dt><dd><?= e($u['last_login_at'] !== '' ? $u['last_login_at'] : '—') ?> · <?= e($u['last_login_ip'] !== '' ? $u['last_login_ip'] : '—') ?></dd></div>
      <div><dt>文件</dt><dd><?= count($roots) ?> 个顶层项目 · <?= (int) $public_count ?> 个公共文件</dd></div>
      <div><dt>存储</dt><dd><?= e(fmt_size($used)) ?> <?= $quota > 0 ? '/ ' . e(fmt_size($quota)) : '/ 不限' ?></dd></div>
      <div><dt>下载 / 上传</dt><dd><?= (int) $downloads ?> 次 / <?= (int) $uploads ?> 次</dd></div>
    </dl>

    <?php if ($__can): ?>
      <div class="button-row">
        <?php if ($u['deleted_at'] !== null): ?>
          <form method="post" action="<?= e(url('admin/users')) ?>" class="act">
            <?= csrf_field() ?><input type="hidden" name="action" value="restore"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
            <button class="btn sm ghost" type="submit"><?= icon('restore', 15) ?> 恢复账号</button>
          </form>
          <?php if (is_init($me)): ?>
            <form method="post" action="<?= e(url('admin/users')) ?>" class="act" data-confirm="彻底删除该账号与全部文件？">
              <?= csrf_field() ?><input type="hidden" name="action" value="purge"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
              <button class="btn sm danger" type="submit"><?= icon('trash', 15) ?> 彻底删除</button>
            </form>
          <?php endif; ?>
        <?php else: ?>
          <?php if ((int) $u['status'] === 1): ?>
            <form method="post" action="<?= e(url('admin/users')) ?>" class="act">
              <?= csrf_field() ?><input type="hidden" name="action" value="disable"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
              <button class="btn sm ghost" type="submit">停用</button>
            </form>
          <?php else: ?>
            <form method="post" action="<?= e(url('admin/users')) ?>" class="act">
              <?= csrf_field() ?><input type="hidden" name="action" value="enable"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
              <button class="btn sm ghost" type="submit">启用</button>
            </form>
          <?php endif; ?>
          <form method="post" action="<?= e(url('admin/users')) ?>" class="act" data-confirm="<?= e(ed_text('注销该账号？', '注销该选手账号？')) ?>">
            <?= csrf_field() ?><input type="hidden" name="action" value="soft_delete"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
            <button class="btn sm ghost danger" type="submit"><?= e(ed_text('注销账号', '注销选手')) ?></button>
          </form>
          <?php if (is_init($me) && (int) $u['id'] !== 1): ?>
            <?php if ((int) $u['is_admin'] === 1): ?>
              <form method="post" action="<?= e(url('admin/users')) ?>" class="act">
                <?= csrf_field() ?><input type="hidden" name="action" value="revoke"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                <button class="btn sm ghost" type="submit">撤销管理员</button>
              </form>
            <?php else: ?>
              <form method="post" action="<?= e(url('admin/users')) ?>" class="act">
                <?= csrf_field() ?><input type="hidden" name="action" value="grant"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                <button class="btn sm ghost" type="submit">设为管理员</button>
              </form>
            <?php endif; ?>
          <?php endif; ?>
        <?php endif; ?>
      </div>

      <h3 class="sub-title"><?= e(ed_text('团队归属', '战队归属')) ?></h3>
      <?php if (empty($teams)): ?><p class="muted small"><?= e(ed_text('未加入任何团队空间。', '未加入任何战队。')) ?></p><?php else: ?><p class="small"><?php foreach ($teams as $t): $__role = (string) $t['role']; $__url = ($__role === 'owner' || $__role === 'admin') ? url('team/settings', array('id' => (int) $t['id'])) : url('team', array('id' => (int) $t['id'])); ?><a class="badge" href="<?= e($__url) ?>"><?= e($t['name']) ?> · <?= e($__role === 'owner' ? '创建者' : ($__role === 'admin' ? '组管理员' : ed_text('成员', '队员'))) ?></a> <?php endforeach; ?></p><?php endif; ?>

      <h3 class="sub-title"><?= e(ed_text('离职与账号流转', '退役与账号流转')) ?></h3>
      <p class="muted small"><?= e(ed_text('离职会把文件、文章、帖子、私信与分享迁移给接手人；也可以归档到公共空间后锁定账号。', '退役会把资料、文章、讨论、私信与分享迁移给接手人；也可以归档到公共资料后锁定账号。')) ?>操作不可撤销，请先确认目标账号空间足够。</p>
      <form method="post" action="<?= e(url('admin/users')) ?>" class="form" data-confirm="<?= e(ed_text('确认转交并注销原账号？', '确认转交并注销原选手账号？')) ?>">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
        <div class="field-row">
          <label class="field"><span>接手账号</span><select name="target_id" class="sort-select" required><option value="0">选择账号</option><?php foreach ($targets as $t): ?><option value="<?= (int) $t['id'] ?>"><?= e($t['username']) ?> · <?= e($t['email']) ?></option><?php endforeach; ?></select></label>
          <label class="field"><span>&nbsp;</span><button class="btn" type="submit" name="action" value="retire_transfer">转交全部内容并注销</button></label>
        </div>
      </form>
      <div class="button-row">
        <form method="post" action="<?= e(url('admin/users')) ?>" class="act" data-confirm="归档到公共空间并注销？"><?= csrf_field() ?><input type="hidden" name="action" value="retire_public"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>"><button class="btn sm ghost" type="submit"><?= e(ed_text('归档到公共空间后注销', '归档到公共资料后注销')) ?></button></form>
        <form method="post" action="<?= e(url('admin/users')) ?>" class="act" data-confirm="只<?= e(ed_text('注销账号', '注销选手')) ?>，保留文件？"><?= csrf_field() ?><input type="hidden" name="action" value="retire_keep"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>"><button class="btn sm ghost danger" type="submit">仅<?= e(ed_text('注销账号', '注销选手')) ?></button></form>
      </div>
      <form method="post" action="<?= e(url('admin/users')) ?>" class="form inline-form-lg" data-confirm="把源账号合并进目标账号并删除源账号？">
        <?= csrf_field() ?><input type="hidden" name="action" value="merge"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
        <select name="target_id" class="sort-select" required><option value="0">合并到…</option><?php foreach ($targets as $t): ?><option value="<?= (int) $t['id'] ?>"><?= e($t['username']) ?></option><?php endforeach; ?></select>
        <button class="btn sm ghost danger" type="submit">合并账号</button>
      </form>

      <h3 class="sub-title">重置登录密码</h3>
      <form method="post" action="<?= e(url('admin/users')) ?>" class="form inline-form-lg">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="reset_password">
        <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
        <input type="password" name="new_password" placeholder="新密码，8-128 位" required>
        <button class="btn sm" type="submit">重置</button>
      </form>
    <?php endif; ?>
  </div>

  <div class="card">
    <div class="card-toolbar"><span class="card-title">顶层文件</span></div>
    <?php if (!$roots): ?>
      <div class="empty"><p>这个账号还没有文件</p></div>
    <?php else: ?>
      <ul class="file-simple">
        <?php foreach ($roots as $r): ?>
          <li>
            <span class="file-ico <?= (int) $r['is_dir'] === 1 ? 'folder' : file_kind($r['name'], $r['mime']) ?>"><?= icon((int) $r['is_dir'] === 1 ? 'folder' : kind_icon(file_kind($r['name'], $r['mime'])), 16) ?></span>
            <span class="file-name"><?= e($r['name']) ?></span>
            <span class="muted small"><?= (int) $r['is_dir'] === 1 ? '文件夹' : e(fmt_size($r['size'])) ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>

    <div class="card-toolbar"><span class="card-title">最近下载</span></div>
    <?php if (!$recent): ?>
      <div class="empty"><p class="muted">还没有下载记录</p></div>
    <?php else: ?>
      <ul class="timeline">
        <?php foreach ($recent as $d): ?>
          <li><b><?= e($d['username']) ?></b><span><?= e($d['file_name']) ?></span><small class="muted"><?= e($d['ip']) ?> · <?= e(time_ago($d['created_at'])) ?></small></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>
</div>
