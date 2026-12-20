<?php
$__edit = $edit;
$__editing = $__edit ? true : false;
$__starts = $__edit && !empty($__edit['starts_at']) ? notice_datetime_input($__edit['starts_at']) : '';
$__expires = $__edit && !empty($__edit['expires_at']) ? notice_datetime_input($__edit['expires_at']) : '';
$__active = $__editing ? (int) $__edit['active'] === 1 : true;
$__pinned = $__editing ? (int) $__edit['pinned'] === 1 : false;
?>
<div class="page-head">
  <div>
    <h1>站内公告</h1>
    <nav class="crumbs"><span>多条公告、置顶、定时生效与自动过期；首页只显示当前有效的公告。</span></nav>
  </div>
</div>

<?php include ND_ROOT . '/views/admin_nav.php'; ?>

<div class="notice-admin-grid">
  <section class="card">
    <div class="card-toolbar"><span class="card-title"><?= $__editing ? '编辑公告' : '发布公告' ?></span><?php if ($__editing): ?><a class="link" href="<?= e(url('admin/notices')) ?>">取消编辑</a><?php endif; ?></div>
    <form method="post" action="<?= e(url('admin/notices')) ?>" class="stack-form">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= $__editing ? (int) $__edit['id'] : 0 ?>">
      <label class="field"><span>标题</span><input type="text" name="title" maxlength="120" value="<?= e($__editing ? $__edit['title'] : '') ?>" placeholder="例如：周五晚系统维护" required></label>
      <label class="field"><span>正文 <em class="muted">支持换行，不解析 Markdown</em></span><textarea name="body" rows="6" maxlength="5000" placeholder="说明影响范围、时间与需要成员做什么。"><?= e($__editing ? $__edit['body'] : '') ?></textarea></label>
      <div class="field-row">
        <label class="field"><span>级别</span><select name="level"><?php foreach ($levels as $k => $label): ?><option value="<?= e($k) ?>"<?= $__editing && $__edit['level'] === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
        <label class="field"><span>开始时间 <em class="muted">留空立即生效</em></span><input type="datetime-local" name="starts_at" value="<?= e($__starts) ?>"></label>
        <label class="field"><span>过期时间 <em class="muted">留空永久</em></span><input type="datetime-local" name="expires_at" value="<?= e($__expires) ?>"></label>
      </div>
      <div class="check-row">
        <label class="check"><input type="checkbox" name="pinned" value="1"<?= $__pinned ? ' checked' : '' ?>> 置顶</label>
        <label class="check"><input type="checkbox" name="active" value="1"<?= $__active ? ' checked' : '' ?>> 启用</label>
      </div>
      <div class="form-actions"><button class="btn" type="submit"><?= icon('send', 16) ?> <?= $__editing ? '保存公告' : '发布公告' ?></button></div>
    </form>
  </section>

  <section class="card">
    <div class="card-toolbar"><span class="card-title">全部公告</span><span class="muted small"><?= count($rows) ?> 条</span></div>
    <?php if (!$rows): ?>
      <div class="empty"><p>还没有公告。</p></div>
    <?php else: ?>
      <ul class="notice-admin-list">
        <?php foreach ($rows as $r): ?>
          <?php $__st = notice_status($r); ?>
          <li>
            <div class="notice-admin-main">
              <div class="notice-admin-title">
                <?php if ((int) $r['pinned'] === 1): ?><span class="badge warn">置顶</span><?php endif; ?>
                <span class="notice-level-dot level-<?= e($r['level']) ?>"></span>
                <b><?= e($r['title']) ?></b>
                <span class="badge<?= $__st['key'] === 'live' ? ' ok' : ($__st['key'] === 'expired' ? ' danger' : '') ?>"><?= e($__st['label']) ?></span>
              </div>
              <?php if (trim((string) $r['body']) !== ''): ?><p class="muted small"><?= e(notice_excerpt($r['body'])) ?></p><?php endif; ?>
              <small class="muted">#<?= (int) $r['id'] ?> · <?= e($r['created_at']) ?><?php if ($r['starts_at'] !== ''): ?> · 开始 <?= e($r['starts_at']) ?><?php endif; ?><?php if ($r['expires_at'] !== ''): ?> · 过期 <?= e($r['expires_at']) ?><?php endif; ?></small>
            </div>
            <div class="notice-admin-actions">
              <a class="btn sm ghost" href="<?= e(url('admin/notices', array('id' => (int) $r['id']))) ?>">编辑</a>
              <form method="post" action="<?= e(url('admin/notices')) ?>">
                <?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                <button class="btn sm ghost" type="submit"><?= (int) $r['active'] === 1 ? '停用' : '启用' ?></button>
              </form>
              <form method="post" action="<?= e(url('admin/notices')) ?>" data-confirm="删除这条公告？">
                <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                <button class="btn sm ghost danger" type="submit">删除</button>
              </form>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
</div>
