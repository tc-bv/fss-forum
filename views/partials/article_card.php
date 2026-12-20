<?php
$__authorName = social_user_display($cardAuthor);
$__avatar = mb_strtoupper(mb_substr($__authorName, 0, 1, 'UTF-8'), 'UTF-8');
$__url = url('article', array('t' => (string) $card['token']));
$__tags = article_tags($card['tags']);
?>
<article class="article-card card">
  <div class="article-card-top">
    <a class="mini-user" href="<?= e(url('profile', array('id' => (int) $cardAuthor['id']))) ?>">
      <span class="avatar sm"><?= e($__avatar) ?></span>
      <span><?= e($__authorName) ?></span>
    </a>
    <span class="muted small"><?= e(time_ago($card['created_at'])) ?></span>
    <?php if ($card['visibility'] === 'private'): ?><span class="badge warn"><?= icon('lock', 11) ?> 私有</span><?php endif; ?>
    <?php if ($card['visibility'] === 'login'): ?><span class="badge">登录可见</span><?php endif; ?>
  </div>
  <a class="article-card-title" href="<?= e($__url) ?>"><h2><?= e($card['title']) ?></h2></a>
  <p class="article-excerpt"><?= e($card['excerpt']) ?></p>
  <?php if ($__tags): ?>
    <div class="article-tags"><?php foreach ($__tags as $t): ?><span class="tag">#<?= e($t) ?></span><?php endforeach; ?></div>
  <?php endif; ?>
  <div class="article-card-foot">
    <span class="muted small"><?= icon('eye', 14) ?> <?= (int) $card['views'] ?></span>
    <span class="muted small"><?= icon('heart', 14) ?> <?= (int) $card['like_count'] ?></span>
    <span class="muted small"><?= icon('comment', 14) ?> <?= (int) $card['reply_count'] ?></span>
    <a class="article-read" href="<?= e($__url) ?>">阅读全文 <?= icon('chevron', 14) ?></a>
  </div>
</article>
