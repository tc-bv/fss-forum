<?php
$__shareActive = social_share_active($share_link);
$__shareUrl = $__shareActive ? social_share_url($share_link) : '';
$__shareExpires = $share_link ? social_share_expires_text($share_link) : '';
$__shareLeft = $share_link ? social_share_left_text($share_link) : '';
$__shareDays = $share_link && (string) $share_link['expires_at'] === '' ? 0 : 7;
if ($share_link && (string) $share_link['expires_at'] !== '') {
    $__totalSec = strtotime((string) $share_link['expires_at']) - strtotime((string) $share_link['created_at']);
    $__best = 7;
    $__bestDiff = null;
    foreach (social_share_days_options() as $__d) {
        if ($__d > 0) {
            $__diff = abs($__totalSec - $__d * 86400);
            if ($__bestDiff === null || $__diff < $__bestDiff) {
                $__best = $__d;
                $__bestDiff = $__diff;
            }
        }
    }
    $__shareDays = $__best;
}
$__shareDaysLabel = array(1 => '1 天', 3 => '3 天', 7 => '7 天', 30 => '30 天', 90 => '90 天', 0 => '永久');
?>
<section class="rail-section rail-share">
  <h3><?= icon('share', 13) ?> 分享链接</h3>
  <p class="rail-note">只读链接，不改变原文权限；只停用你自己生成的链接，重新生成不会影响其他人的分享。</p>

  <?php if ($share_link): ?>
    <div class="rail-share-status<?= $__shareActive ? '' : ' is-expired' ?>">
      <span><?= $__shareActive ? ($__shareDays === 0 ? icon('clock', 12) . ' 永久有效' : icon('clock', 12) . ' 有效至 ' . e($__shareExpires)) : '上一条链接已过期' ?></span>
      <b><?= e($__shareLeft) ?></b>
    </div>
    <div class="rail-share-meta">
      <span><?= icon('eye', 12) ?> <?= e(social_share_hits_text($share_link)) ?></span>
      <span><?= $__shareDays === 0 ? '永久链接' : e($__shareDaysLabel[$__shareDays]) . '有效期' ?></span>
    </div>
    <?php if ($__shareActive): ?>
      <div class="rail-link-box">
        <input id="share-url-<?= e($share_kind) ?>-<?= (int) $share_target ?>" type="text" readonly value="<?= e($__shareUrl) ?>" onclick="this.select()">
        <button class="btn sm ghost" type="button" data-copy="<?= e($__shareUrl) ?>" data-copy-label="分享链接已复制"><?= icon('copy', 14) ?> 复制</button>
      </div>
      <a class="rail-share-open" href="<?= e($__shareUrl) ?>" target="_blank" rel="noopener"><?= icon('globe', 13) ?> 预览分享页 <span>↗</span></a>
    <?php endif; ?>
  <?php endif; ?>

  <form method="post" action="<?= e($share_action) ?>" class="share-create-form">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="share_create">
    <input type="hidden" name="id" value="<?= (int) $share_target ?>">
    <label>有效期
      <select name="days">
        <?php foreach (social_share_days_options() as $__days): ?>
          <option value="<?= (int) $__days ?>"<?= (int) $__days === (int) $__shareDays ? ' selected' : '' ?>><?= e($__shareDaysLabel[$__days]) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <button class="btn sm" type="submit"><?= icon('link', 14) ?> <?= $__shareActive ? '重新生成' : '生成链接' ?></button>
  </form>

  <?php if ($__shareActive): ?>
    <form method="post" action="<?= e($share_action) ?>" class="share-revoke-form">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="share_revoke">
      <input type="hidden" name="id" value="<?= (int) $share_target ?>">
      <button class="link-btn danger" type="submit">停用这条链接</button>
    </form>
  <?php endif; ?>
</section>
