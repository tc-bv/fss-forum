<?php
if (!ND_OI_EDITION) {
    return;
}
$__candidates = isset($oi_candidates) ? $oi_candidates : array();
$__selected = isset($oi_selected) ? array_map('intval', (array) $oi_selected) : array();
$__ctx = isset($oi_context) ? (string) $oi_context : 'article';
?>
<section class="oi-attach-picker">
  <div class="oi-attach-picker-head">
    <div>
      <h3><?= icon('code', 15) ?> 附带 OI 资源 <span class="muted small">可选</span></h3>
      <p class="muted small">把已发布的源码或预编译包挂到<?= $__ctx === 'forum' ? '帖子' : '文章' ?>下面，读者不用再翻文件目录。只列出你上传到公共空间、没有下载密码的 OI 资源。</p>
    </div>
    <div class="oi-attach-picker-links">
      <a class="btn sm ghost" href="<?= e(url('upload', array('scope' => 'public', 'oi' => 'source'))) ?>"><?= icon('plus', 13) ?> 发布源码</a>
      <a class="btn sm ghost" href="<?= e(url('upload', array('scope' => 'public', 'oi' => 'binary'))) ?>"><?= icon('plus', 13) ?> 发布预编译包</a>
    </div>
  </div>
  <?php if (!$__candidates): ?>
    <div class="oi-attach-empty"><?= icon('folder', 22) ?><p>还没有可附带的 OI 资源。先上传源码或预编译包到公共空间，再回来勾选。</p></div>
  <?php else: ?>
    <div class="oi-attach-list">
      <?php foreach ($__candidates as $__f): ?>
        <?php $__kind = (string) $__f['oi_kind']; $__checked = in_array((int) $__f['id'], $__selected, true); ?>
        <label class="oi-attach-item<?= $__checked ? ' is-checked' : '' ?>">
          <input type="checkbox" name="oi_files[]" value="<?= (int) $__f['id'] ?>"<?= $__checked ? ' checked' : '' ?>>
          <span class="oi-attach-badge <?= e($__kind) ?>"><?= $__kind === 'source' ? '源码' : '预编译' ?></span>
          <span class="oi-attach-text">
            <b><?= e(trim((string) $__f['title']) !== '' ? $__f['title'] : $__f['name']) ?></b>
            <small class="muted"><?= e($__f['name']) ?> · <?= e(fmt_size((int) $__f['size'])) ?><?php if ((string) $__f['oi_lang'] !== ''): ?> · <?= e($__f['oi_lang']) ?><?php endif; ?><?php if ((string) $__f['oi_platform'] !== ''): ?> · <?= e($__f['oi_platform']) ?><?php endif; ?></small>
          </span>
        </label>
      <?php endforeach; ?>
    </div>
    <p class="muted small oi-attach-hint">最多附带 20 个；附件按公开文件下载，换版本时可回到这里重新勾选。</p>
  <?php endif; ?>
</section>
