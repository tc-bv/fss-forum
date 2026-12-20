<div class="page-head">
  <div><h1><?= e($g['name']) ?> · <?= e(ed_text('成员与设置', '队员与设置')) ?></h1><nav class="crumbs"><a href="<?= e(url('team', array('id' => (int) $g['id']))) ?>"><?= icon('arrow-left', 13) ?> <?= e(ed_text('返回团队空间', '返回战队空间')) ?></a><span class="sep">/</span><span>设置</span></nav></div>
</div>

<div class="admin-grid">
  <div class="card">
    <div class="card-toolbar"><span class="card-title"><?= e(ed_text('团队信息', '战队信息')) ?></span><span class="badge"><?= e($g['default_visibility'] === 'site' ? '全站可见' : ($g['default_visibility'] === 'private' ? '私有' : '组内可见')) ?></span></div>
    <form method="post" action="<?= e(url('team/settings', array('id' => (int) $g['id']))) ?>" class="form">
      <?= csrf_field() ?><input type="hidden" name="action" value="update">
      <label class="field"><span>名称</span><input type="text" name="name" value="<?= e($g['name']) ?>" maxlength="60" required></label>
      <label class="field"><span>说明</span><textarea name="description" rows="3" maxlength="1000"><?= e($g['description']) ?></textarea></label>
      <label class="field"><span>团队类型</span><select name="type" class="sort-select"><?php foreach (nd_group_types() as $__tk => $__tv): ?><option value="<?= e($__tk) ?>"<?= $g['type'] === $__tk ? ' selected' : '' ?>><?= e($__tv) ?></option><?php endforeach; ?></select></label>
      <label class="field"><span>自定义类型名称</span><input type="text" name="type_label" maxlength="30" value="<?= e($g['type_label']) ?>" placeholder="例如 算法小组"></label>
      <label class="field"><span>默认可见性</span><select name="default_visibility" class="sort-select"><option value="group"<?= $g['default_visibility'] === 'group' ? ' selected' : '' ?>>组内可见</option><option value="site"<?= $g['default_visibility'] === 'site' ? ' selected' : '' ?>>全站可见（只读）</option><option value="private"<?= $g['default_visibility'] === 'private' ? ' selected' : '' ?>>私有（仅管理员）</option></select></label>
      <label class="field"><span>空间上限 MB <em class="muted">0 表示不限</em></span><input type="number" name="quota_mb" min="0" value="<?= (int) $g['quota_mb'] ?>"></label>
      <label class="field"><span>状态</span><select name="status" class="sort-select"><option value="1"<?= (int) $g['status'] === 1 ? ' selected' : '' ?>>启用</option><option value="0"<?= (int) $g['status'] !== 1 ? ' selected' : '' ?>>归档</option></select></label>
      <div class="acl-form">
        <p class="muted small">根目录权限：留“继承”则按上面的默认可见性；可单独覆盖查看、下载、上传、分享、重命名、删除。</p>
        <?php $__permNames = array('view' => '查看', 'download' => '下载', 'upload' => '上传', 'share' => '分享', 'rename' => '重命名', 'delete' => '删除'); $__permLabels = array(-1 => '继承', 1 => '允许', 0 => '禁止'); ?>
        <?php foreach ($__permNames as $k => $label): $v = isset($g['perm_' . $k]) ? (int) $g['perm_' . $k] : -1; ?>
          <label class="field"><span><?= e($label) ?></span><select name="perm[<?= e($k) ?>]" class="sort-select"><?php foreach ($__permLabels as $pv => $pl): ?><option value="<?= (int) $pv ?>"<?= $v === (int) $pv ? ' selected' : '' ?>><?= e($pl) ?></option><?php endforeach; ?></select></label>
        <?php endforeach; ?>
      </div>
      <button class="btn" type="submit">保存设置</button>
    </form>
  </div>

  <div class="card">
    <div class="card-toolbar"><span class="card-title"><?= e(ed_text('成员', '队员')) ?></span><span class="muted"><?= count($members) ?> 人</span></div>
    <form method="post" action="<?= e(url('team/settings', array('id' => (int) $g['id']))) ?>" class="form inline-form-lg team-add-member">
      <?= csrf_field() ?><input type="hidden" name="action" value="add_member">
      <input type="text" name="username" placeholder="用户名或邮箱" required>
      <select name="role" class="sort-select"><option value="member"><?= e(ed_text('成员', '队员')) ?></option><option value="admin">组管理员</option></select>
      <button class="btn sm" type="submit">加入</button>
    </form>
    <div class="table-wrap">
      <table class="table"><thead><tr><th><?= e(ed_text('成员', '队员')) ?></th><th>角色</th><th>操作</th></tr></thead><tbody>
      <?php foreach ($members as $m): ?>
        <tr>
          <td><a href="<?= e(url('profile', array('id' => (int) $m['user_id']))) ?>"><?= e($m['username']) ?></a><span class="muted small"> <?= e($m['email']) ?></span></td>
          <td>
            <?php if ((int) $m['user_id'] === (int) $g['created_by']): ?><span class="badge ok">创建者</span>
            <?php else: ?>
              <form method="post" action="<?= e(url('team/settings', array('id' => (int) $g['id']))) ?>" class="inline-form">
                <?= csrf_field() ?><input type="hidden" name="action" value="role"><input type="hidden" name="user_id" value="<?= (int) $m['user_id'] ?>">
                <select name="role" class="sort-select" onchange="this.form.submit()"><option value="member"<?= $m['role'] === 'member' ? ' selected' : '' ?>><?= e(ed_text('成员', '队员')) ?></option><option value="admin"<?= $m['role'] === 'admin' ? ' selected' : '' ?>>组管理员</option></select>
              </form>
            <?php endif; ?>
          </td>
          <td>
            <?php if ((int) $m['user_id'] !== (int) $g['created_by']): ?>
              <form method="post" action="<?= e(url('team/settings', array('id' => (int) $g['id']))) ?>" data-confirm="<?= e(ed_text('移出这个成员？', '移出这位队员？')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="remove_member"><input type="hidden" name="user_id" value="<?= (int) $m['user_id'] ?>"><button class="btn sm ghost danger" type="submit">移出</button></form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody></table>
    </div>
  </div>
</div>
