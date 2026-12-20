<?php
$__gid = (int) $g['id'];
$__back = url('team', array('id' => $__gid, 'dir' => $dir ? $dir : null));
$__base = url('team', array('id' => $__gid));
$__visLabels = array('inherit' => '继承上级', 'private' => '私有', 'group' => '组内', 'site' => '全站');
$__permLabels = array(-1 => '继承', 1 => '允许', 0 => '禁止');
$__permNames = array('view' => '查看', 'download' => '下载', 'upload' => '上传', 'share' => '分享', 'rename' => '重命名', 'delete' => '删除');
?>
<div class="page-head team-head">
  <div>
    <div class="team-title-row"><span class="team-mark lg"><?= e(mb_strtoupper(mb_substr($g['name'], 0, 1))) ?></span><div><h1><?= e($g['name']) ?> <span class="badge team-type-badge type-<?= e($g['type']) ?>"><?= e(nd_group_type_label($g)) ?></span></h1><p class="muted"><?= e($g['description'] !== '' ? $g['description'] : ed_text('部门 / 项目组空间', '战队训练空间')) ?></p></div></div>
    <nav class="crumbs">
      <a href="<?= e(url('teams')) ?>"><?= e(ed_text('团队空间', '战队空间')) ?></a>
      <span class="sep">/</span>
      <a href="<?= e($__base) ?>"><?= e($g['name']) ?></a>
      <?php foreach ($crumbs as $c): ?>
        <span class="sep">/</span><a href="<?= e(url('team', array('id' => $__gid, 'dir' => (int) $c['id']))) ?>"><?= e($c['name']) ?></a>
      <?php endforeach; ?>
    </nav>
  </div>
  <div class="page-actions">
    <a class="btn ghost" href="<?= e(url('teams')) ?>"><?= icon('arrow-left', 16) ?> <?= e(ed_text('全部团队', '全部战队')) ?></a>
    <?php if (edition_oi() && (string) $g['type'] === 'oi'): ?><a class="btn ghost" href="<?= e(url('team/oi', array('id' => $__gid))) ?>"><?= icon('trophy', 16) ?> 竞赛与训练</a><?php endif; ?>
    <?php if ($can_manage): ?><a class="btn ghost" href="<?= e(url('team/settings', array('id' => $__gid))) ?>"><?= icon('shield', 16) ?> <?= e(ed_text('成员与设置', '队员与设置')) ?></a><?php endif; ?>
    <?php if ($can_upload_here): ?><a class="btn" href="<?= e(url('team/upload', array('id' => $__gid, 'dir' => $dir ? $dir : null))) ?>"><?= icon('upload', 16) ?> <?= e(ed_text('上传到当前目录', '上传资料到当前目录')) ?></a><?php endif; ?>
  </div>
</div>

<div class="stat-strip">
  <div><span class="stat-label">当前目录</span><b><?= count($items) ?> 项<?= $q !== '' ? ' · 搜索' : '' ?></b></div>
  <div><span class="stat-label">空间占用</span><b><?= e(fmt_size($used)) ?> <span class="muted">/ <?= $quota > 0 ? e(fmt_size($quota)) : '不限' ?></span></b></div>
  <div><span class="stat-label"><?= e(ed_text('成员', '队员')) ?></span><b><?= (int) $member_count ?> 人</b></div>
  <div class="stat-right"><span class="stat-label">我的角色</span><b><?= $role === 'owner' ? '创建者' : ($role === 'admin' ? '组管理员' : ($role === 'member' ? ed_text('成员', '队员') : '全站访客')) ?></b></div>
</div>

<div class="card">
  <div class="card-toolbar">
    <div class="toolbar-left">
      <span class="card-title"><?= $q !== '' ? '搜索结果' : ($dir > 0 ? '目录内容' : '根目录') ?></span>
      <span class="badge">默认 <?= e($__visLabels[(string) $g['default_visibility']] ?? '组内') ?></span>
    </div>
    <form class="list-tools" method="get" action="<?= e($__base) ?>">
      <input type="hidden" name="dir" value="<?= (int) $dir ?>">
      <input type="hidden" name="type" value="<?= e($type) ?>">
      <div class="search-box"><?= icon('search', 15) ?><input type="text" name="q" value="<?= e($q) ?>" placeholder="<?= e(ed_text('在团队里搜索文件名与正文…', '在战队里搜索资料名与正文…')) ?>" autocomplete="off"></div>
      <select name="sort" class="sort-select" onchange="this.form.submit()">
        <?php foreach (array('name' => '按名称', 'time_desc' => '最近修改', 'time_asc' => '最早修改', 'size_desc' => '从大到小', 'size_asc' => '从小到大', 'type' => '按类型') as $k => $label): ?>
          <option value="<?= e($k) ?>"<?= $sort === $k ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn sm ghost" type="submit">搜索</button>
    </form>
  </div>

  <?php if (!$items): ?>
    <div class="empty"><?= icon('folder', 30) ?><p><?= $q !== '' ? '没有匹配的文件' : '这个目录还没有内容' ?></p><?php if ($can_upload_here): ?><a class="btn ghost sm" href="<?= e(url('team/upload', array('id' => $__gid, 'dir' => $dir ? $dir : null))) ?>">上传第一个文件</a><?php endif; ?></div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table team-table">
        <thead><tr><th>名称</th><th class="col-size">大小</th><th class="col-time">修改时间</th><th>可见性</th><th class="col-act">操作</th></tr></thead>
        <tbody>
        <?php foreach ($items as $it): ?>
          <?php $isDir = (int) $it['is_dir'] === 1; $href = $isDir ? url('team', array('id' => $__gid, 'dir' => (int) $it['id'])) : url('file/view', array('id' => (int) $it['id'])); ?>
          <tr data-name="<?= e($it['name']) ?>">
            <td class="cell-name">
              <a class="file-link" href="<?= e($href) ?>">
                <span class="file-ico <?= $isDir ? 'folder' : e($it['kind']) ?>"><?= icon($isDir ? 'folder' : kind_icon($it['kind']), 18) ?></span>
                <span><span class="file-name"><?= e($it['name']) ?></span><?php if (!$isDir && trim((string) $it['title']) !== ''): ?><span class="file-title-line"><?= e($it['title']) ?></span><?php endif; ?><?php if ($q !== '' && !empty($it['search_snippet'])): ?><span class="file-title-line"><?= e($it['search_snippet']) ?></span><?php endif; ?></span>
              </a>
            </td>
            <td class="col-size"><?= $isDir ? '文件夹' : e(fmt_size($it['size'])) ?></td>
            <td class="col-time"><?= e(time_ago($it['updated_at'])) ?></td>
            <td><span class="badge <?= (string) $it['visibility'] === 'private' ? 'danger' : ((string) $it['visibility'] === 'site' ? 'ok' : '') ?>"><?= e($__visLabels[(string) $it['visibility']] ?? '继承') ?></span></td>
            <td class="col-act">
              <div class="row-actions">
                <?php if (!$isDir && $it['can_download']): ?><a class="icon-btn" href="<?= e(fs_direct_url($it)) ?>" title="下载"><?= icon('download', 15) ?></a><?php endif; ?>
                <?php if ($it['can_rename']): ?><button class="icon-btn" type="button" data-op="rename" data-id="<?= (int) $it['id'] ?>" data-name="<?= e($it['name']) ?>" data-scope="group" data-group="<?= $__gid ?>" data-dir="<?= (int) $dir ?>" title="重命名"><?= icon('edit', 15) ?></button><?php endif; ?>
                <?php if ($it['can_rename']): ?><a class="icon-btn" href="#acl-<?= (int) $it['id'] ?>" title="目录权限"><?= icon('shield', 15) ?></a><?php endif; ?>
                <?php if ($it['can_rename']): ?><button class="icon-btn" type="button" data-dest="move" data-id="<?= (int) $it['id'] ?>" data-scope="group" data-group="<?= $__gid ?>" title="移动"><?= icon('folder', 15) ?></button><?php endif; ?>
                <?php if ($it['can_rename']): ?><button class="icon-btn" type="button" data-dest="copy" data-id="<?= (int) $it['id'] ?>" data-scope="group" data-group="<?= $__gid ?>" title="复制"><?= icon('plus', 15) ?></button><?php endif; ?>
                <?php if ($it['can_delete']): ?>
                  <form method="post" action="<?= e(url('files/action')) ?>" data-confirm="移入团队回收站？">
                    <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $it['id'] ?>"><input type="hidden" name="scope" value="group"><input type="hidden" name="group" value="<?= $__gid ?>"><input type="hidden" name="dir" value="<?= (int) $dir ?>">
                    <button class="icon-btn danger" type="submit" title="删除"><?= icon('trash', 15) ?></button>
                  </form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>

  <?php if ($can_upload_here): ?>
    <div class="card-foot team-new-folder">
      <button class="btn ghost sm" type="button" data-op="mkdir" data-scope="group" data-group="<?= $__gid ?>" data-dir="<?= (int) $dir ?>"><?= icon('plus', 15) ?> 新建文件夹</button>
      <span class="muted">根目录与下级目录分别继承权限，可在每一行右侧调整。</span>
    </div>
  <?php endif; ?>
</div>

<?php if ($can_manage): ?>
  <?php foreach ($items as $it): if (!$it['can_rename']) { continue; } ?>
    <details class="card acl-card" id="acl-<?= (int) $it['id'] ?>">
      <summary><b><?= icon('shield', 16) ?> <?= e($it['name']) ?> · 目录权限</b><span class="muted">继承或覆盖</span></summary>
      <form method="post" action="<?= e(url('files/action')) ?>" class="form acl-form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="perm"><input type="hidden" name="id" value="<?= (int) $it['id'] ?>"><input type="hidden" name="scope" value="group"><input type="hidden" name="group" value="<?= $__gid ?>"><input type="hidden" name="dir" value="<?= (int) $dir ?>">
        <label class="field"><span>可见性</span><select name="visibility" class="sort-select"><?php foreach ($__visLabels as $k => $label): ?><option value="<?= e($k) ?>"<?= (string) $it['visibility'] === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
        <?php foreach ($__permNames as $k => $label): $v = isset($it['perm_' . $k]) ? (int) $it['perm_' . $k] : -1; ?>
          <label class="field"><span><?= e($label) ?></span><select name="perm[<?= e($k) ?>]" class="sort-select"><?php foreach ($__permLabels as $pv => $pl): ?><option value="<?= (int) $pv ?>"<?= $v === (int) $pv ? ' selected' : '' ?>><?= e($pl) ?></option><?php endforeach; ?></select></label>
        <?php endforeach; ?>
        <div class="acl-actions"><button class="btn sm" type="submit">保存权限</button><span class="muted">“继承”表示沿用上级目录。</span></div>
      </form>
    </details>
  <?php endforeach; ?>
<?php endif; ?>

<?php if ($pages > 1): ?>
  <nav class="pager">
    <?php for ($p = 1; $p <= $pages; $p++): ?>
      <a class="page<?= $p === $page ? ' is-on' : '' ?>" href="<?= e(url('team', array('id' => $__gid, 'dir' => $dir ? $dir : null, 'page' => $p, 'q' => $q !== '' ? $q : null))) ?>"><?= $p ?></a>
    <?php endfor; ?>
  </nav>
<?php endif; ?>

<dialog class="dialog" id="opDialog"><form method="post" action="<?= e(url('files/action')) ?>" id="opForm"><?= csrf_field() ?><input type="hidden" name="action" value=""><input type="hidden" name="id" value=""><input type="hidden" name="scope" value="group"><input type="hidden" name="group" value="<?= $__gid ?>"><input type="hidden" name="dir" value="<?= (int) $dir ?>"><h3 id="opTitle">操作</h3><div id="opFields" class="dialog-fields"></div><menu class="dialog-actions"><button class="btn ghost" type="button" data-close>取消</button><button class="btn" type="submit">确定</button></menu></form></dialog>
