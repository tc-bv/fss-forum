<div class="page-head">
  <div>
    <h1><?= e(ed_text('团队空间', '战队空间')) ?></h1>
    <nav class="crumbs"><a href="<?= e(url('files')) ?>"><?= icon('home', 13) ?> 全部文件</a><span class="sep">/</span><span><?= e(ed_text('部门与项目组', '战队与训练小组')) ?></span></nav>
  </div>
  <div class="page-actions">
    <a class="btn ghost" href="<?= e(url('search')) ?>"><?= icon('search', 16) ?> 全站搜索</a>
  </div>
</div>

<div class="team-layout">
  <div class="team-main">
    <?php if (!$groups): ?>
      <div class="card"><div class="empty"><?= icon('users', 30) ?><p><?= e(ed_text('还没有加入任何团队空间', '还没有加入任何战队')) ?></p><?php if ($can_create): ?><p class="muted"><?= e(ed_text('在右侧创建第一个部门或项目组。', '在右侧创建第一个战队或训练小组。')) ?></p><?php endif; ?></div></div>
    <?php else: ?>
      <div class="team-grid">
        <?php foreach ($groups as $g): ?>
          <a class="team-card" href="<?= e(url('team', array('id' => (int) $g['id']))) ?>">
            <div class="team-card-head">
              <span class="team-mark"><?= e(mb_strtoupper(mb_substr($g['name'], 0, 1))) ?></span>
              <span class="badge <?= $g['my_role'] === 'owner' || $g['my_role'] === 'admin' ? 'ok' : '' ?>"><?= $g['my_role'] === 'owner' ? '创建者' : ($g['my_role'] === 'admin' ? '组管理员' : ($g['my_role'] === 'member' ? '成员' : ($g['default_visibility'] === 'site' ? '全站可见' : '未加入'))) ?></span>
            </div>
            <h3><?= e($g['name']) ?></h3>
            <p class="muted"><?= e($g['description'] !== '' ? str_limit($g['description'], 90) : '暂无说明') ?></p>
            <div class="team-stats">
              <span><b><?= (int) $g['members'] ?></b> <?= e(ed_text('成员', '队员')) ?></span>
              <span><b><?= (int) $g['files'] ?></b> <?= e(ed_text('文件', '资料')) ?></span>
              <span><b><?= e(fmt_size($g['used'])) ?></b> 已用</span>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <aside class="card team-aside">
    <div class="card-toolbar"><span class="card-title"><?= e(ed_text('新建团队', '新建战队')) ?></span></div>
    <?php if ($can_create): ?>
      <form method="post" action="<?= e(url('teams')) ?>" class="form">
        <?= csrf_field() ?>
        <label class="field"><span>名称</span><input type="text" name="name" maxlength="60" placeholder="<?= e(ed_text('例如 产品研发组', '例如 2026 集训队')) ?>" required></label>
        <label class="field"><span>说明</span><textarea name="description" rows="3" maxlength="1000" placeholder="<?= e(ed_text('这个空间用来放什么', '这支队伍练什么、有哪些资料')) ?>"></textarea></label>
        <label class="field"><span>默认可见性</span>
          <select name="default_visibility" class="sort-select">
            <option value="group">组内可见</option>
            <option value="site">全站可见（只读）</option>
            <option value="private">私有（仅管理员）</option>
          </select>
        </label>
        <label class="field"><span>团队类型</span>
          <select name="type" class="sort-select" data-team-type>
            <?php foreach (nd_group_types() as $__tk => $__tv): ?><option value="<?= e($__tk) ?>"<?= cfg('group_default_type', 'work') === $__tk ? ' selected' : '' ?>><?= e($__tv) ?></option><?php endforeach; ?>
          </select>
        </label>
        <label class="field"><span>自定义类型名称 <em class="muted">选“自定义”时显示</em></span><input type="text" name="type_label" maxlength="30" placeholder="例如 算法小组"></label>
        <label class="field"><span>空间上限 MB <em class="muted">0 表示不限</em></span><input type="number" name="quota_mb" min="0" value="<?= (int) cfg('group_quota_mb', 0) ?>"></label>
        <button class="btn block" type="submit"><?= icon('plus', 16) ?> 创建团队空间</button>
      </form>
    <?php else: ?>
      <p class="muted"><?= e(ed_text('团队空间由管理员创建。需要新部门或项目组时，请联系站务。', '战队由管理员创建。需要新建训练队时，请联系站务。')) ?></p>
    <?php endif; ?>
    <div class="side-note">
      <b><?= e(ed_text('权限怎么生效', '资料权限怎么生效')) ?></b>
      <p>目录权限从上级继承，可单独覆盖。查看、上传、下载、分享、重命名、删除分开控制。</p>
    </div>
  </aside>
</div>
