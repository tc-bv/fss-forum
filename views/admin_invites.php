<div class="page-head">
  <div><h1><?= e(ed_text('邀请与批量开户', '邀请选手与批量建号')) ?></h1><nav class="crumbs"><a href="<?= e(url('admin')) ?>"><?= icon('arrow-left', 13) ?> 管理</a><span class="sep">/</span><span><?= e(ed_text('邀请与批量开户', '邀请选手与批量建号')) ?></span></nav></div>
  <div class="page-actions"><a class="btn ghost" href="<?= e(url('admin/users')) ?>"><?= icon(edition_oi() ? 'trophy' : 'users', 16) ?> <?= e(ed_text('用户管理', '选手管理')) ?></a></div>
</div>
<?php include ND_ROOT . '/views/admin_nav.php'; ?>

<div class="admin-grid">
  <div class="card">
    <div class="card-toolbar"><span class="card-title"><?= e(ed_text('创建邀请', '邀请选手')) ?></span></div>
    <form method="post" action="<?= e(url('admin/invites')) ?>" class="form">
      <?= csrf_field() ?><input type="hidden" name="action" value="create">
      <div class="field-row">
        <label class="field"><span>预设用户名 <em class="muted">可留空</em></span><input type="text" name="username" maxlength="20"></label>
        <label class="field"><span>预设邮箱 <em class="muted">可留空</em></span><input type="email" name="email"></label>
      </div>
      <div class="field-row">
        <label class="field"><span>加入团队</span><select name="group_id" class="sort-select"><option value="0">不加入</option><?php foreach ($groups as $g): ?><option value="<?= (int) $g['id'] ?>"><?= e($g['name']) ?></option><?php endforeach; ?></select></label>
        <label class="field"><span>可用次数</span><input type="number" name="max_uses" min="1" max="500" value="1"></label>
        <label class="field"><span>有效期小时 <em class="muted">0 永久</em></span><input type="number" name="expires_hours" min="0" max="8760" value="<?= (int) cfg('invite_expire_hours', 72) ?>"></label>
      </div>
      <div class="field-row">
        <label class="field"><span>空间上限 MB</span><input type="number" name="quota_mb" min="0" value="0"></label>
        <label class="check"><input type="checkbox" name="is_admin" value="1"> <?= e(ed_text('注册后成为管理员', '加入后成为管理员')) ?></label>
      </div>
      <label class="field"><span>备注</span><input type="text" name="note" maxlength="200" placeholder="<?= e(ed_text('给谁的邀请，便于以后查找', '邀请哪位选手，便于以后查找')) ?>"></label>
      <button class="btn" type="submit">生成邀请链接</button>
    </form>
  </div>

  <div class="card">
    <div class="card-toolbar"><span class="card-title"><?= e(ed_text('批量开户', '批量建选手号')) ?></span></div>
    <form method="post" action="<?= e(url('admin/invites')) ?>" class="form">
      <?= csrf_field() ?><input type="hidden" name="action" value="batch">
      <label class="field"><span>每行一个账号：<code>用户名,邮箱[,密码]</code></span><textarea name="lines" rows="8" placeholder="zhangsan,zhangsan@example.com&#10;lisi,lisi@example.com,Passw0rd!x"></textarea></label>
      <div class="field-row">
        <label class="field"><span>加入团队</span><select name="group_id" class="sort-select"><option value="0">不加入</option><?php foreach ($groups as $g): ?><option value="<?= (int) $g['id'] ?>"><?= e($g['name']) ?></option><?php endforeach; ?></select></label>
        <label class="field"><span>空间上限 MB</span><input type="number" name="quota_mb" min="0" value="0"></label>
      </div>
      <button class="btn" type="submit">创建账号</button>
      <p class="muted small">不填密码会生成随机密码，只在这里显示一次。</p>
    </form>
    <?php if (is_array($batch)): ?>
      <div class="batch-result">
        <?php if ($batch['created']): ?>
          <h3>已创建 <?= count($batch['created']) ?> 个账号</h3>
          <div class="table-wrap"><table class="table"><thead><tr><th>用户名</th><th>邮箱</th><th>初始密码</th></tr></thead><tbody>
          <?php foreach ($batch['created'] as $b): ?><tr><td><?= e($b['username']) ?></td><td><?= e($b['email']) ?></td><td><code><?= e($b['password']) ?></code></td></tr><?php endforeach; ?>
          </tbody></table></div>
        <?php endif; ?>
        <?php foreach ($batch['errors'] as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<div class="card">
  <div class="card-toolbar"><span class="card-title">最近邀请</span><span class="badge"><?= count($invites) ?></span></div>
  <?php if (!$invites): ?><div class="empty"><p class="muted">还没有邀请</p></div><?php else: ?>
    <div class="table-wrap"><table class="table"><thead><tr><th>链接</th><th>预设</th><th>次数</th><th>有效期</th><th>创建人</th><th>状态</th><th>操作</th></tr></thead><tbody>
    <?php foreach ($invites as $iv): $url = account_invite_url($iv['token']); $valid = account_invite_valid($iv); ?>
      <tr>
        <td><button class="btn sm ghost" type="button" data-copy="<?= e($url) ?>">复制邀请链接</button><div class="muted small"><?= e($url) ?></div></td>
        <td><?= e($iv['username'] !== '' ? $iv['username'] : '任意用户名') ?><div class="muted small"><?= e($iv['email'] !== '' ? $iv['email'] : '任意邮箱') ?></div></td>
        <td><?= (int) $iv['used_count'] ?> / <?= (int) $iv['max_uses'] ?></td>
        <td><?= e($iv['expires_at'] !== '' ? $iv['expires_at'] : '永久') ?></td>
        <td><?= e($iv['creator_name'] !== null ? $iv['creator_name'] : '—') ?></td>
        <td><span class="badge <?= $valid ? 'ok' : '' ?>"><?= $valid ? '可用' : '失效' ?></span></td>
        <td><?php if ((int) $iv['status'] === 1): ?><form method="post" action="<?= e(url('admin/invites')) ?>" data-confirm="停用这个邀请？"><?= csrf_field() ?><input type="hidden" name="action" value="revoke"><input type="hidden" name="id" value="<?= (int) $iv['id'] ?>"><button class="btn sm ghost danger" type="submit">停用</button></form><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
  <?php endif; ?>
</div>

<div class="card">
  <div class="card-toolbar"><span class="card-title">账号流转记录</span></div>
  <?php if (!$ops): ?><div class="empty"><p class="muted">还没有合并或离职记录</p></div><?php else: ?>
    <ul class="timeline"><?php foreach ($ops as $op): ?><li><b><?= e($op['kind']) ?></b><span>#<?= (int) $op['source_id'] ?> → #<?= (int) $op['target_id'] ?></span><small class="muted"><?= e($op['detail']) ?> · <?= e(time_ago($op['created_at'])) ?></small></li><?php endforeach; ?></ul>
  <?php endif; ?>
</div>
