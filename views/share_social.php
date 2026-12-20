<?php
$__authorName = social_user_display($author);
$__authorInitial = mb_strtoupper(mb_substr($__authorName, 0, 1, 'UTF-8'), 'UTF-8');
?>
<div class="social-share-page">
  <div class="social-share-bar">
    <span class="badge"><?= icon('share', 12) ?> <?= e($kind_label) ?>分享</span>
    <span class="muted small"><?= icon('clock', 13) ?> <?= (string) $share['expires_at'] === '' ? '永久有效' : '链接有效至 ' . e($expires_at) ?> · <?= e($left_text) ?></span>
  </div>

  <article class="social-share-card card">
    <header class="social-share-head">
      <h1><?= e($item['title']) ?></h1>
      <div class="social-share-byline">
        <a class="mini-user" href="<?= e(url('profile', array('id' => (int) $item['author_id']))) ?>">
          <span class="avatar"><?= e($__authorInitial) ?></span>
          <span><b><?= e($__authorName) ?></b><small class="muted">@<?= e($author ? $author['username'] : 'deleted') ?></small></span>
        </a>
        <span class="muted small"><?= e($created_at) ?></span>
        <span class="muted small"><?= icon('eye', 13) ?> <?= (int) $item['views'] ?></span>
        <span class="muted small"><?= icon('share', 13) ?> <?= (int) $share['hits'] ?> 次链接访问</span>
      </div>
    </header>

    <div class="md-body social-share-body"><?= md_render($content) ?></div>

    <footer class="social-share-foot">
      <span class="muted small">这是一条只读分享链接，<?= (string) $share['expires_at'] === '' ? '不会自动过期。' : '到期后自动失效。' ?></span>
      <?php if ($canonical_visible && $canonical !== ''): ?>
        <a class="btn sm ghost" href="<?= e($canonical) ?>"><?= icon('arrow-left', 14) ?> 打开原页面</a>
      <?php endif; ?>
    </footer>
  </article>
</div>
