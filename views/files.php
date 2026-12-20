<?php
$__isTrash = !empty($is_trash);
$__isStar = !empty($is_star);
$__back = url('files', array('dir' => $dir, 'trash' => $__isTrash ? 1 : null));
$__view = isset($view) && $view === 'grid' ? 'grid' : 'list';
$__types = array(
    'all' => '全部',
    'image' => '图片',
    'video' => '视频',
    'audio' => '音频',
    'doc' => '文档',
    'archive' => '压缩包',
);

$renderMore = function ($it, $isDir, $dir, $isTrash) {
    ?>
    <details class="row-menu">
      <summary class="icon-btn menu-dots" title="更多操作">···</summary>
      <div class="menu-panel">
        <?php if ($isTrash): ?>
          <form method="post" action="<?= e(url('files/action')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="restore">
            <input type="hidden" name="id" value="<?= (int) $it['id'] ?>">
            <input type="hidden" name="scope" value="user">
            <input type="hidden" name="dir" value="0">
            <button class="menu-item" type="submit"><?= icon('restore', 15) ?> 恢复</button>
          </form>
          <?php if (!empty($it['can_purge'])): ?>
            <form method="post" action="<?= e(url('files/action')) ?>" data-confirm="彻底删除后无法恢复，确定要删除吗？">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="purge">
              <input type="hidden" name="id" value="<?= (int) $it['id'] ?>">
              <input type="hidden" name="scope" value="user">
              <input type="hidden" name="dir" value="0">
              <button class="menu-item danger" type="submit"><?= icon('trash', 15) ?> 彻底删除</button>
            </form>
          <?php endif; ?>
        <?php else: ?>
          <?php if ($isDir): ?>
            <a class="menu-item" href="<?= e(url('files', array('dir' => (int) $it['id']))) ?>"><?= icon('folder', 15) ?> 打开</a>
          <?php else: ?>
            <a class="menu-item" href="<?= e(url('file/view', array('id' => (int) $it['id']))) ?>"><?= icon('eye', 15) ?> 详情</a>
            <a class="menu-item" href="<?= e(fs_direct_url($it)) ?>"><?= icon('download', 15) ?> 下载</a>
            <?php $__share = fs_share_url($it); ?>
            <?php if ($__share !== ''): ?>
              <button class="menu-item" type="button" data-copy="<?= e($__share) ?>"><?= icon('share', 15) ?> 复制分享链接</button>
            <?php elseif (!empty($it['can_rename'])): ?>
              <a class="menu-item" href="<?= e(url('file/view', array('id' => (int) $it['id']))) ?>#share"><?= icon('share', 15) ?> 创建分享链接</a>
            <?php endif; ?>
            <button class="menu-item" type="button" data-copy="<?= e(fs_direct_url($it, false, true)) ?>"><?= icon('link', 15) ?> 复制文件直链</button>
            <?php if (!empty($it['can_rename'])): ?>
              <form method="post" action="<?= e(url('files/action')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="star">
                <input type="hidden" name="id" value="<?= (int) $it['id'] ?>">
                <input type="hidden" name="scope" value="user">
                <input type="hidden" name="dir" value="<?= (int) $dir ?>">
                <button class="menu-item" type="submit"><?= icon('star', 15) ?> <?= !empty($it['starred']) ? '取消收藏' : '收藏' ?></button>
              </form>
            <?php endif; ?>
          <?php endif; ?>
          <?php if (!empty($it['can_rename'])): ?>
            <button class="menu-item" type="button" data-op="rename" data-id="<?= (int) $it['id'] ?>" data-name="<?= e($it['name']) ?>" data-scope="user" data-dir="<?= (int) $dir ?>"><?= icon('edit', 15) ?> 重命名</button>
            <?php if ($isDir): ?>
              <button class="menu-item" type="button" data-op="perm" data-id="<?= (int) $it['id'] ?>" data-scope="user" data-dir="<?= (int) $dir ?>" data-r="<?= (int) $it['allow_rename'] ?>" data-d="<?= (int) $it['allow_delete'] ?>" data-u="<?= (int) $it['allow_upload'] ?>" data-g="<?= (int) $it['allow_guest'] ?>"><?= icon('shield', 15) ?> 权限设置</button>
            <?php else: ?>
              <button class="menu-item" type="button" data-op="pw" data-id="<?= (int) $it['id'] ?>" data-scope="user" data-dir="<?= (int) $dir ?>"><?= icon('lock', 15) ?> 下载密码</button>
            <?php endif; ?>
            <button class="menu-item" type="button" data-dest="move" data-id="<?= (int) $it['id'] ?>" data-scope="user"><?= icon('folder', 15) ?> 移动到</button>
            <button class="menu-item" type="button" data-dest="copy" data-id="<?= (int) $it['id'] ?>" data-scope="user"><?= icon('plus', 15) ?> 复制到</button>
          <?php endif; ?>
          <?php if (!empty($it['can_delete'])): ?>
            <form method="post" action="<?= e(url('files/action')) ?>" data-confirm="移入回收站？可以之后恢复">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int) $it['id'] ?>">
              <input type="hidden" name="scope" value="user">
              <input type="hidden" name="dir" value="<?= (int) $dir ?>">
              <button class="menu-item danger" type="submit"><?= icon('trash', 15) ?> 删除</button>
            </form>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </details>
    <?php
};
?>
<div class="file-shell">
  <aside class="file-rail">
    <div class="rail-label">文件</div>
    <a class="rail-link<?= (!$__isTrash && !$__isStar) ? ' is-on' : '' ?>" href="<?= e(url('files')) ?>"><?= icon('folder', 16) ?> 全部文件</a>
    <a class="rail-link" href="<?= e(url('recent')) ?>"><?= icon('clock', 16) ?> 最近</a>
    <a class="rail-link<?= $__isStar ? ' is-on' : '' ?>" href="<?= e(url('starred')) ?>"><?= icon('star', 16) ?> 收藏</a>
    <a class="rail-link" href="<?= e(url('shares')) ?>"><?= icon('share', 16) ?> 分享</a>
    <div class="rail-label rail-gap">工具</div>
    <a class="rail-link" href="<?= e(url('upload', array('dir' => $dir))) ?>"><?= icon('upload', 16) ?> 上传文件</a>
    <a class="rail-link<?= $__isTrash ? ' is-on' : '' ?>" href="<?= e(url('files', array('trash' => 1))) ?>"><?= icon('trash', 16) ?> 回收站</a>
  </aside>
  <div class="file-main">
<div class="page-head">
  <div>
    <h1><?= $__isTrash ? '回收站' : ($__isStar ? '我的收藏' : '我的文件') ?></h1>
    <nav class="crumbs">
      <?php if ($__isTrash): ?>
        <a href="<?= e(url('files')) ?>">我的文件</a>
        <span class="sep">/</span>
        <span>回收站</span>
      <?php elseif ($__isStar): ?>
        <a href="<?= e(url('files')) ?>">我的文件</a>
        <span class="sep">/</span>
        <span>我的收藏</span>
      <?php else: ?>
        <a href="<?= e(url('files')) ?>"><?= icon('home', 13) ?> 全部文件</a>
        <?php foreach ($crumbs as $c): ?>
          <span class="sep">/</span>
          <a href="<?= e(url('files', array('dir' => (int) $c['id']))) ?>"><?= e($c['name']) ?></a>
        <?php endforeach; ?>
      <?php endif; ?>
    </nav>
  </div>
  <div class="page-actions">
    <?php if ($__isTrash): ?>
      <?php if (!empty($can_purge) && $items): ?>
        <form method="post" action="<?= e(url('files/action')) ?>" data-confirm="清空回收站后无法恢复，确定？">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="empty_trash">
          <input type="hidden" name="scope" value="user">
          <input type="hidden" name="dir" value="0">
          <button class="btn ghost danger" type="submit"><?= icon('trash', 16) ?> 清空回收站</button>
        </form>
      <?php endif; ?>
      <a class="btn ghost" href="<?= e(url('files')) ?>"><?= icon('arrow-left', 16) ?> 返回文件</a>
    <?php elseif ($__isStar): ?>
      <a class="btn ghost" href="<?= e(url('files')) ?>"><?= icon('arrow-left', 16) ?> 返回文件</a>
    <?php else: ?>
      <a class="btn" href="<?= e(url('upload', array('dir' => $dir, 'scope' => 'user'))) ?>"><?= icon('upload', 16) ?> 上传文件</a>
      <button class="btn ghost" type="button" data-op="mkdir" data-dir="<?= (int) $dir ?>" data-scope="user"><?= icon('plus', 16) ?> 新建文件夹</button>
      <a class="btn ghost" href="<?= e(url('files', array('trash' => 1))) ?>"><?= icon('trash', 16) ?> 回收站</a>
    <?php endif; ?>
  </div>
</div>

<div class="stat-strip">
  <div><span class="stat-label">当前目录</span><b><?= $__isTrash ? '已删除项目' : (count($items) === 0 ? '空' : count($items) . ' 个项目') ?></b></div>
  <div><span class="stat-label">存储占用</span><b><?= e(fmt_size($used)) ?> <span class="muted">/ <?= $quota > 0 ? e(fmt_size($quota)) : '不限' ?></span></b></div>
  <div class="stat-right"><span class="stat-label">用户</span><b>#<?= (int) $me['id'] ?> <?= e($me['username']) ?></b></div>
</div>

<div class="card">
  <div class="card-toolbar">
    <div class="toolbar-left">
      <span class="card-title"><?= $__isTrash ? '回收站' : ($q !== '' ? '搜索结果' : ($dir > 0 ? '目录内容' : '根目录')) ?></span>
      <?php if (!$__isTrash): ?>
        <div class="type-chips">
          <?php foreach ($__types as $k => $label): ?>
            <a class="chip<?= $type === $k ? ' is-on' : '' ?>" href="<?= e(url('files', array('dir' => $dir, 'type' => $k === 'all' ? null : $k, 'sort' => $sort))) ?>"><?= e($label) ?></a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
    <?php if (!$__isTrash): ?>
      <form class="list-tools" method="get" action="<?= e(url('files')) ?>">
        <input type="hidden" name="r" value="files">
        <input type="hidden" name="dir" value="<?= (int) $dir ?>">
        <input type="hidden" name="type" value="<?= e($type) ?>">
        <div class="search-box">
          <?= icon('search', 15) ?>
          <input type="text" name="q" value="<?= e($q) ?>" placeholder="搜索全部文件…" autocomplete="off">
        </div>
        <select name="sort" class="sort-select" onchange="this.form.submit()">
          <?php foreach (array('name' => '按名称', 'time_desc' => '最近修改', 'time_asc' => '最早修改', 'size_desc' => '从大到小', 'size_asc' => '从小到大', 'type' => '按类型') as $k => $label): ?>
            <option value="<?= e($k) ?>"<?= $sort === $k ? ' selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
        <div class="view-toggle">
          <a class="view-btn<?= $__view === 'list' ? ' is-on' : '' ?>" href="<?= e(url('files', array('dir' => $dir, 'type' => $type === 'all' ? null : $type, 'sort' => $sort, 'view' => 'list'))) ?>" title="列表"><?= icon('list', 16) ?></a>
          <a class="view-btn<?= $__view === 'grid' ? ' is-on' : '' ?>" href="<?= e(url('files', array('dir' => $dir, 'type' => $type === 'all' ? null : $type, 'sort' => $sort, 'view' => 'grid'))) ?>" title="网格"><?= icon('grid', 16) ?></a>
        </div>
      </form>
    <?php endif; ?>
  </div>

  <?php if (!$items): ?>
    <div class="empty">
      <?= icon($__isTrash ? 'trash' : 'folder', 30) ?>
      <p><?= $__isTrash ? '回收站是空的' : ($__isStar ? '还没有收藏文件，在文件菜单里点“收藏”即可' : ($type !== 'all' ? '这个分类下还没有文件' : '这里还没有文件')) ?></p>
      <?php if (!$__isTrash): ?>
        <a class="btn ghost sm" href="<?= e(url('upload', array('dir' => $dir))) ?>">上传第一个文件</a>
      <?php endif; ?>
    </div>
  <?php elseif ($__view === 'grid'): ?>
    <div class="file-grid" id="fileGrid">
      <?php foreach ($items as $it): ?>
        <?php $isDir = (int) $it['is_dir'] === 1; ?>
        <?php $href = $isDir ? url('files', array('dir' => (int) $it['id'])) : url('file/view', array('id' => (int) $it['id'])); ?>
        <div class="grid-card">
          <?php if ($it['can_delete']): ?>
            <label class="grid-pick"><input type="checkbox" class="pick" value="<?= (int) $it['id'] ?>"></label>
          <?php endif; ?>
          <a class="grid-thumb" href="<?= e($href) ?>">
            <span class="file-ico big-ico <?= e($it['kind']) ?>"><?= icon($isDir ? 'folder' : kind_icon($it['kind']), 30) ?></span>
            <?php if (!$isDir && !empty($it['starred'])): ?>
              <span class="thumb-star"><?= icon('star', 12) ?></span>
            <?php endif; ?>
            <?php if (!$isDir && ((int) $it['has_pw'] === 1 || $it['pw'] !== '')): ?>
              <span class="thumb-lock"><?= icon('lock', 12) ?></span>
            <?php endif; ?>
          </a>
          <div class="grid-info">
            <a class="grid-name" href="<?= e($href) ?>" title="<?= e($it['name']) ?>"><?= e($it['name']) ?></a>
            <?php if (!$isDir && trim((string) $it['title']) !== ''): ?><span class="grid-title"><?= e($it['title']) ?></span><?php endif; ?>
            <span class="grid-meta"><?= $isDir ? '文件夹' : e(fmt_size($it['size'])) ?> · <?= e(time_ago($it['updated_at'])) ?></span>
          </div>
          <div class="grid-actions">
            <?php if (!$isDir): ?>
              <a class="icon-btn" href="<?= e(fs_direct_url($it)) ?>" title="下载"><?= icon('download', 15) ?></a>
            <?php endif; ?>
            <?php $renderMore($it, $isDir, $dir, $__isTrash); ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table" id="fileRows">
        <thead>
          <tr>
            <th class="col-pick"><input type="checkbox" id="pickAll" title="全选"></th>
            <th>名称</th>
            <th class="col-size">大小</th>
            <th class="col-time"><?= $__isTrash ? '删除时间' : '修改时间' ?></th>
            <th class="col-dl">下载</th>
            <th class="col-act">操作</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($items as $it): ?>
          <?php $isDir = (int) $it['is_dir'] === 1; ?>
          <tr data-name="<?= e($it['name']) ?>">
            <td class="col-pick"><?php if ($it['can_delete']): ?><input type="checkbox" class="pick" value="<?= (int) $it['id'] ?>"><?php endif; ?></td>
            <td class="cell-name">
              <?php if ($isDir): ?>
                <a class="file-link" href="<?= e(url('files', array('dir' => (int) $it['id']))) ?>">
                  <span class="file-ico folder"><?= icon('folder', 18) ?></span>
                  <span class="file-name"><?= e($it['name']) ?></span>
                </a>
              <?php else: ?>
                <a class="file-link" href="<?= e(url('file/view', array('id' => (int) $it['id']))) ?>">
                  <span class="file-ico <?= e($it['kind']) ?>"><?= icon(kind_icon($it['kind']), 18) ?></span>
                  <span><span class="file-name"><?= e($it['name']) ?></span><?php if (trim((string) $it['title']) !== ''): ?><span class="file-title-line"><?= e($it['title']) ?></span><?php endif; ?><?php $__tags = isset($it['tags']) && trim((string) $it['tags']) !== '' ? explode(',', $it['tags']) : array(); ?><?php if ($__tags): ?><span class="file-title-line file-tag-line">#<?= e(implode(' #', $__tags)) ?></span><?php endif; ?></span>
                </a>
                <?php if (ND_OI_EDITION && !empty($it['oi_kind'])): ?>
                  <span class="badge <?= $it['oi_kind'] === 'binary' ? 'ok' : '' ?> oi-list-badge"><?= icon($it['oi_kind'] === 'source' ? 'code' : 'download', 11) ?> <?= e(fs_oi_kind_label($it['oi_kind'])) ?></span>
                <?php endif; ?>
                <?php if ((int) $it['is_public'] === 1 || $it['scope'] === 'public'): ?>
                  <span class="badge ok">公共</span>
                <?php endif; ?>
                <?php if ((int) $it['has_pw'] === 1 || $it['pw'] !== ''): ?>
                  <span class="badge warn"><?= icon('lock', 11) ?> 密码</span>
                <?php endif; ?>
              <?php endif; ?>
            </td>
            <td class="col-size muted"><?= $isDir ? '文件夹' : e(fmt_size($it['size'])) ?></td>
            <td class="col-time muted"><?= e(time_ago($__isTrash ? $it['deleted_at'] : $it['updated_at'])) ?></td>
            <td class="col-dl muted"><?= $isDir ? '—' : (int) db_val(db('logs'), 'SELECT COUNT(*) FROM downloads WHERE file_id = ?', array((int) $it['id']), 0) ?></td>
            <td class="col-act">
              <div class="row-actions">
                <?php if (!$__isTrash && !$isDir): ?>
                  <a class="icon-btn" href="<?= e(fs_direct_url($it)) ?>" title="下载"><?= icon('download', 16) ?></a>
                <?php endif; ?>
                <?php $renderMore($it, $isDir, $dir, $__isTrash); ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

  <div class="bulk-bar" id="bulkBar" hidden>
    <span class="bulk-count" id="bulkCount">已选 0 项</span>
    <?php if ($__isTrash): ?>
      <button class="btn sm" type="button" data-bulk="bulk_restore"><?= icon('restore', 15) ?> 批量恢复</button>
    <?php else: ?>
      <button class="btn sm ghost" type="button" data-bulk-zip><?= icon('download', 15) ?> 下载</button>
      <button class="btn sm ghost" type="button" data-dest="move" data-scope="user"><?= icon('folder', 15) ?> 移动到</button>
      <button class="btn sm ghost" type="button" data-dest="copy" data-scope="user"><?= icon('plus', 15) ?> 复制到</button>
      <button class="btn sm danger" type="button" data-bulk="bulk_delete"><?= icon('trash', 15) ?> 批量删除</button>
    <?php endif; ?>
    <button class="btn sm ghost" type="button" data-bulk-cancel>取消</button>
  </div>
  <form id="bulkForm" method="post" action="<?= e(url('files/action')) ?>" hidden>
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="">
    <input type="hidden" name="scope" value="user">
    <input type="hidden" name="dir" value="<?= (int) $dir ?>">
    <div id="bulkIds"></div>
  </form>
  </div>
</div>

<dialog class="dialog" id="opDialog">
  <form method="post" action="<?= e(url('files/action')) ?>" id="opForm">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="">
    <input type="hidden" name="id" value="">
    <input type="hidden" name="scope" value="user">
    <input type="hidden" name="dir" value="<?= (int) $dir ?>">
    <h3 id="opTitle">操作</h3>
    <div id="opFields" class="dialog-fields"></div>
    <menu class="dialog-actions">
      <button class="btn ghost" type="button" data-close>取消</button>
      <button class="btn" type="submit">确定</button>
    </menu>
  </form>
</dialog>
