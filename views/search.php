<div class="page-head">
  <div><h1>搜索</h1><nav class="crumbs"><a href="<?= e(url('home')) ?>"><?= icon('home', 13) ?> 首页</a><span class="sep">/</span><span>全站搜索</span></nav></div>
</div>

<div class="card search-card">
  <form method="get" action="<?= e(url('search')) ?>" class="search-page-form">
    <div class="search-box big-search"><?= icon('search', 18) ?><input type="text" name="q" value="<?= e($q) ?>" placeholder="<?= e(ed_text('搜索文件名、目录、正文、文章和帖子…', '搜索文件名、目录、正文、题解和帖子…')) ?>" autofocus autocomplete="off"></div>
    <select name="tab" class="sort-select">
      <option value="all"<?= $tab === 'all' ? ' selected' : '' ?>>全部</option>
      <option value="files"<?= $tab === 'files' ? ' selected' : '' ?>><?= e(ed_text('文件', '资料')) ?></option>
      <option value="articles"<?= $tab === 'articles' ? ' selected' : '' ?>><?= e(ed_text('文章', '题解')) ?></option>
      <option value="forum"<?= $tab === 'forum' ? ' selected' : '' ?>><?= e(ed_text('帖子', '题解帖')) ?></option>
    </select>
    <button class="btn" type="submit">搜索</button>
  </form>
  <p class="muted small"><?= e(ed_text('文件正文会按站务设置的上限抽取文本；PDF 仅在服务器装有 pdftotext 时索引。不会显示没有权限查看的团队文件。', '资料正文会按站务设置的上限抽取文本；PDF 仅在服务器装有 pdftotext 时索引。不会显示没有权限查看的战队资料。')) ?></p>
</div>

<?php if ($q === ''): ?>
  <div class="empty card"><?= icon('search', 30) ?><p>输入关键词开始搜索</p></div>
<?php else: ?>
  <?php if ($tab === 'all' || $tab === 'files'): ?>
    <div class="card">
      <div class="card-toolbar"><span class="card-title"><?= e(ed_text('文件与目录', '资料与目录')) ?></span><span class="badge"><?= count($files) ?></span></div>
      <?php if (!$files): ?><div class="empty"><p class="muted"><?= e(ed_text('没有匹配的文件', '没有匹配的资料')) ?></p></div><?php else: ?>
        <div class="table-wrap"><table class="table"><thead><tr><th>名称</th><th>位置</th><th class="col-size">大小</th><th class="col-time">修改时间</th></tr></thead><tbody>
        <?php foreach ($files as $f): $isDir = (int) $f['is_dir'] === 1; ?>
          <tr>
            <?php $__href = !$isDir ? url('file/view', array('id' => (int) $f['id'])) : ($f['scope'] === 'group' ? url('team', array('id' => (int) $f['owner_id'], 'dir' => (int) $f['id'])) : ($f['scope'] === 'public' ? url('public', array('dir' => (int) $f['id'])) : url('files', array('dir' => (int) $f['id'])))); ?>
            <td class="cell-name"><a class="file-link" href="<?= e($__href) ?>"><span class="file-ico <?= $isDir ? 'folder' : e(file_kind($f['name'], $f['mime'])) ?>"><?= icon($isDir ? 'folder' : kind_icon(file_kind($f['name'], $f['mime'])), 18) ?></span><span><span class="file-name"><?= e($f['name']) ?></span><?php if (!empty($f['search_snippet'])): ?><span class="file-title-line"><?= e($f['search_snippet']) ?></span><?php endif; ?></span></a></td>
            <td><span class="badge"><?= e($f['scope_label']) ?></span></td>
            <td class="col-size"><?= $isDir ? '文件夹' : e(fmt_size($f['size'])) ?></td>
            <td class="col-time"><?= e(time_ago($f['updated_at'])) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody></table></div>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <?php if (($tab === 'all' || $tab === 'articles') && $articles): ?>
    <div class="card"><div class="card-toolbar"><span class="card-title"><?= e(ed_text('文章', '题解')) ?></span><span class="badge"><?= count($articles) ?></span></div><ul class="search-list">
      <?php foreach ($articles as $a): ?><li><a href="<?= e(url('article', array('id' => (int) $a['id']))) ?>"><?= e($a['title']) ?></a><span class="muted small"><?= e(time_ago($a['updated_at'])) ?></span></li><?php endforeach; ?>
    </ul></div>
  <?php endif; ?>

  <?php if (($tab === 'all' || $tab === 'forum') && $threads): ?>
    <div class="card"><div class="card-toolbar"><span class="card-title"><?= e(ed_text('帖子', '题解帖')) ?></span><span class="badge"><?= count($threads) ?></span></div><ul class="search-list">
      <?php foreach ($threads as $t): ?><li><a href="<?= e(url('forum/post', array('id' => (int) $t['id']))) ?>"><?= e($t['title']) ?></a><span class="muted small"><?= e(time_ago($t['updated_at'])) ?></span></li><?php endforeach; ?>
    </ul></div>
  <?php endif; ?>

  <?php if (($tab === 'all') && !$files && !$articles && !$threads): ?>
    <div class="empty card"><?= icon('search', 30) ?><p>没有找到与「<?= e($q) ?>」相关的内容</p></div>
  <?php endif; ?>
<?php endif; ?>
