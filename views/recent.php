<div class="page-head">
  <div>
    <h1>最近上传</h1>
    <p class="muted">按上传时间列出最近 60 个文件，去重后展示。</p>
  </div>
  <div class="page-actions">
    <a class="btn ghost" href="<?= e(url('files')) ?>"><?= icon('arrow-left', 16) ?> 返回文件</a>
    <a class="btn" href="<?= e(url('upload')) ?>"><?= icon('upload', 16) ?> 上传文件</a>
  </div>
</div>

<?php if (!$items): ?>
  <div class="card"><div class="empty">
    <?= icon('clock', 30) ?>
    <p>还没有上传记录。</p>
    <a class="btn ghost sm" href="<?= e(url('upload')) ?>">上传第一个文件</a>
  </div></div>
<?php else: ?>
  <div class="file-grid">
    <?php foreach ($items as $it): ?>
      <div class="grid-card">
        <a class="grid-thumb" href="<?= e(url('file/view', array('id' => (int) $it['id']))) ?>">
          <span class="file-ico big-ico <?= e($it['kind']) ?>"><?= icon(kind_icon($it['kind']), 30) ?></span>
        </a>
        <div class="grid-info">
          <a class="grid-name" href="<?= e(url('file/view', array('id' => (int) $it['id']))) ?>" title="<?= e($it['name']) ?>"><?= e($it['name']) ?></a>
          <?php if (trim((string) $it['title']) !== ''): ?><span class="grid-title"><?= e($it['title']) ?></span><?php endif; ?>
          <span class="grid-meta"><?= e(fmt_size($it['size'])) ?> · <?= e(time_ago($it['uploaded_at'])) ?></span>
        </div>
        <div class="grid-actions">
          <a class="icon-btn" href="<?= e(fs_direct_url($it)) ?>" title="下载"><?= icon('download', 15) ?></a>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
