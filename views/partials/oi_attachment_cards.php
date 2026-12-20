<?php
if (!ND_OI_EDITION || empty($oi_attachments)) {
    return;
}
?>
<section class="oi-attach-cards">
  <div class="oi-attach-cards-head">
    <h2><?= icon('code', 17) ?> 附带资源 <span class="muted small"><?= count($oi_attachments) ?></span></h2>
    <span class="muted small">源码与预编译包由作者发布，下载前请核对版本和校验值。</span>
  </div>
  <div class="oi-attach-card-grid">
    <?php foreach ($oi_attachments as $__f): ?>
      <?php $__kind = (string) $__f['oi_kind']; $__sha = (string) $__f['oi_sha256']; ?>
      <article class="oi-attach-card">
        <div class="oi-attach-card-top">
          <span class="oi-attach-badge <?= e($__kind) ?>"><?= $__kind === 'source' ? '源码' : '预编译包' ?></span>
          <?php if ((string) $__f['oi_version'] !== ''): ?><span class="oi-attach-version"><?= e($__f['oi_version']) ?></span><?php endif; ?>
        </div>
        <h3><a href="<?= e(url('file/view', array('id' => (int) $__f['id']))) ?>"><?= e(trim((string) $__f['title']) !== '' ? $__f['title'] : $__f['name']) ?></a></h3>
        <p class="oi-attach-file muted small"><?= e($__f['name']) ?> · <?= e(fmt_size((int) $__f['size'])) ?></p>
        <div class="oi-attach-meta">
          <?php if ((string) $__f['oi_lang'] !== ''): ?><span><?= e($__f['oi_lang']) ?></span><?php endif; ?>
          <?php if ((string) $__f['oi_platform'] !== ''): ?><span><?= e($__f['oi_platform']) ?></span><?php endif; ?>
          <?php if ((string) $__f['oi_version'] !== ''): ?><span>v<?= e($__f['oi_version']) ?></span><?php endif; ?>
        </div>
        <?php if ($__sha !== ''): ?><p class="oi-attach-sha"><code><?= e(substr($__sha, 0, 24)) ?>…</code></p><?php endif; ?>
        <div class="oi-attach-card-actions">
          <a class="btn sm ghost" href="<?= e(url('file/view', array('id' => (int) $__f['id']))) ?>"><?= $__kind === 'source' ? '查看源码' : '查看详情' ?></a>
          <a class="btn sm" href="<?= e(fs_direct_url($__f)) ?>"><?= icon('download', 13) ?> 下载</a>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>
