<?php
$__logged = (bool) $me;
$__back = url('public', array('dir' => $dir));
?>
<div class="page-head">
  <div>
    <h1>公共文件</h1>
    <nav class="crumbs">
      <a href="<?= e(url('public')) ?>"><?= icon('cloud', 13) ?> 全站公共空间</a>
      <?php foreach ($crumbs as $c): ?>
        <span class="sep">/</span>
        <a href="<?= e(url('public', array('dir' => (int) $c['id']))) ?>"><?= e($c['name']) ?></a>
      <?php endforeach; ?>
    </nav>
  </div>
  <div class="page-actions">
    <?php if ($can_upload_here): ?>
      <a class="btn" href="<?= e(url('upload', array('scope' => 'public', 'dir' => $dir))) ?>"><?= icon('upload', 16) ?> 上传到这里</a>
      <button class="btn ghost" type="button" data-op="mkdir" data-scope="public" data-dir="<?= (int) $dir ?>"><?= icon('plus', 16) ?> 新建文件夹</button>
    <?php elseif (!$__logged): ?>
      <a class="btn ghost" href="<?= e(url('login')) ?>">登录后可上传</a>
    <?php endif; ?>
    <form method="get" action="<?= e(url('public')) ?>" class="search-box inline-search">
      <input type="hidden" name="r" value="public">
      <?= icon('search', 15) ?>
      <input type="text" name="q" value="<?= e($q) ?>" placeholder="搜索文件名">
      <button class="btn sm" type="submit">搜索</button>
    </form>
  </div>
</div>

<div class="stat-strip">
  <div><span class="stat-label">范围</span><b>全站公共空间，不分用户</b></div>
  <div><span class="stat-label">当前</span><b><?= $q !== '' ? '搜索「' . e($q) . '」的结果' : '共 ' . count($items) . ' 个项目' ?></b></div>
  <div class="stat-right"><span class="stat-label">说明</span><b class="muted small">上传者可设置别人能否改名、删除、上传</b></div>
</div>

<div class="card">
  <?php if (!$items): ?>
    <div class="empty">
      <?= icon('cloud', 30) ?>
      <p><?= $q !== '' ? '没有找到匹配的公共文件' : '公共空间还是空的' ?></p>
      <?php if ($q !== ''): ?>
        <a class="btn ghost sm" href="<?= e(url('public')) ?>">清除搜索</a>
      <?php elseif ($can_upload_here): ?>
        <a class="btn ghost sm" href="<?= e(url('upload', array('scope' => 'public'))) ?>">上传第一个公共文件</a>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>名称</th>
            <th class="col-owner">上传者</th>
            <th class="col-size">大小</th>
            <th class="col-time">时间</th>
            <th class="col-act">操作</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($items as $it): ?>
          <?php $isDir = (int) $it['is_dir'] === 1; ?>
          <tr>
            <td class="cell-name">
              <?php if ($isDir): ?>
                <a class="file-link" href="<?= e(url('public', array('dir' => (int) $it['id']))) ?>">
                  <span class="file-ico folder"><?= icon('folder', 18) ?></span>
                  <span class="file-name"><?= e($it['name']) ?></span>
                </a>
                <?php if ((int) $it['allow_upload'] === 1): ?><span class="badge">可上传</span><?php endif; ?>
                <?php if ((int) $it['allow_rename'] === 1): ?><span class="badge">可重命名</span><?php endif; ?>
                <?php if ((int) $it['allow_delete'] === 1): ?><span class="badge">可删除</span><?php endif; ?>
                <?php if ((int) $it['allow_guest'] !== 1): ?><span class="badge">仅登录可见</span><?php endif; ?>
              <?php else: ?>
                <a class="file-link" href="<?= e(url('file/view', array('id' => (int) $it['id']))) ?>">
                  <span class="file-ico <?= e($it['kind']) ?>"><?= icon(kind_icon($it['kind']), 18) ?></span>
                  <span><span class="file-name"><?= e($it['name']) ?></span><?php if (trim((string) $it['title']) !== ''): ?><span class="file-title-line"><?= e($it['title']) ?></span><?php endif; ?><?php $__tags = isset($it['tags']) && trim((string) $it['tags']) !== '' ? explode(',', $it['tags']) : array(); ?><?php if ($__tags): ?><span class="file-title-line file-tag-line">#<?= e(implode(' #', $__tags)) ?></span><?php endif; ?></span>
                </a>
                <?php if ((int) $it['allow_guest'] !== 1): ?><span class="badge">仅登录可见</span><?php endif; ?>
                <?php if ($it['pw'] !== ''): ?><span class="badge warn"><?= icon('lock', 11) ?> 密码</span><?php endif; ?>
              <?php endif; ?>
            </td>
            <td class="col-owner muted">#<?= (int) $it['owner_id'] ?></td>
            <td class="col-size muted"><?= $isDir ? '文件夹' : e(fmt_size($it['size'])) ?></td>
            <td class="col-time muted"><?= e(time_ago($it['updated_at'])) ?></td>
            <td class="col-act">
              <?php if (!$isDir): ?>
                <a class="icon-btn" href="<?= e(fs_direct_url($it)) ?>" title="下载"><?= icon('download', 16) ?></a>
                <a class="icon-btn" href="<?= e(url('file/view', array('id' => (int) $it['id']))) ?>" title="详情"><?= icon('eye', 16) ?></a>
                <?php $__share = fs_share_url($it); ?>
                <?php if ($__share !== ''): ?>
                  <button class="icon-btn" type="button" data-copy="<?= e($__share) ?>" title="复制分享链接"><?= icon('share', 16) ?></button>
                <?php elseif ($it['can_rename']): ?>
                  <a class="icon-btn" href="<?= e(url('file/view', array('id' => (int) $it['id']))) ?>#share" title="创建分享链接"><?= icon('share', 16) ?></a>
                <?php endif; ?>
                <button class="icon-btn" type="button" data-copy="<?= e(fs_direct_url($it, false, true)) ?>" title="复制文件直链"><?= icon('link', 16) ?></button>
              <?php endif; ?>
              <?php if ($it['can_rename']): ?>
                <button class="icon-btn" type="button" data-op="rename" data-id="<?= (int) $it['id'] ?>" data-name="<?= e($it['name']) ?>" data-scope="public" data-dir="<?= (int) $dir ?>" title="重命名"><?= icon('edit', 16) ?></button>
              <?php endif; ?>
              <?php if ($isDir && $it['can_rename']): ?>
                <button class="icon-btn" type="button" data-op="perm" data-id="<?= (int) $it['id'] ?>" data-scope="public" data-dir="<?= (int) $dir ?>" data-r="<?= (int) $it['allow_rename'] ?>" data-d="<?= (int) $it['allow_delete'] ?>" data-u="<?= (int) $it['allow_upload'] ?>" data-g="<?= (int) $it['allow_guest'] ?>" title="权限设置"><?= icon('shield', 16) ?></button>
              <?php endif; ?>
              <?php if ($it['can_delete']): ?>
                <form method="post" action="<?= e(url('files/action')) ?>" class="act" data-confirm="移入回收站？">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int) $it['id'] ?>">
                  <input type="hidden" name="scope" value="public">
                  <input type="hidden" name="dir" value="<?= (int) $dir ?>">
                  <button class="icon-btn danger" type="submit" title="删除"><?= icon('trash', 16) ?></button>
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

<dialog class="dialog" id="opDialog">
  <form method="post" action="<?= e(url('files/action')) ?>" id="opForm">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="">
    <input type="hidden" name="id" value="">
    <input type="hidden" name="scope" value="public">
    <input type="hidden" name="dir" value="<?= (int) $dir ?>">
    <h3 id="opTitle">操作</h3>
    <div id="opFields" class="dialog-fields"></div>
    <menu class="dialog-actions">
      <button class="btn ghost" type="button" data-close>取消</button>
      <button class="btn" type="submit">确定</button>
    </menu>
  </form>
</dialog>
