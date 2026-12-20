<div class="page-head">
  <div>
    <p class="eyebrow"><?= icon('book', 12) ?> <?= e(ed_text('社区', '训练笔记')) ?></p>
    <h1><?= e(ed_text('文章广场', '题解与训练笔记')) ?></h1>
    <p class="muted"><?= e(ed_text('公开文章、经验分享和站内动态。私有文章只会出现在作者自己的空间。', '题解、算法笔记和赛后总结。私有文章只会出现在作者自己的空间。')) ?></p>
  </div>
  <div class="page-actions">
    <?php if ($me): ?>
      <a class="btn" href="<?= e(url('article/edit')) ?>"><?= icon('feather', 16) ?> <?= e(ed_text('写文章', '写题解')) ?></a>
      <a class="btn ghost" href="<?= e(url('articles/mine')) ?>"><?= icon('user', 16) ?> <?= e(ed_text('我的文章', '我的题解')) ?></a>
    <?php else: ?>
      <a class="btn" href="<?= e(url('login')) ?>"><?= icon('feather', 16) ?> 登录后发布</a>
    <?php endif; ?>
  </div>
</div>

<div class="social-tabs">
  <a class="social-tab is-active" href="<?= e(url('articles')) ?>"><?= icon('book', 15) ?> <?= e(ed_text('广场', '全部')) ?></a>
  <?php if ($me && !edition_oi()): ?><a class="social-tab" href="<?= e(url('feed')) ?>"><?= icon('users', 15) ?> 关注动态</a><?php endif; ?>
  <a class="social-tab" href="<?= e(url('people')) ?>"><?= icon('users', 15) ?> <?= e(ed_text('社区成员', '队友')) ?></a>
  <form class="inline-search" method="get" action="<?= e(url('articles')) ?>">
    <div class="search-box"><?= icon('search', 15) ?><input type="text" name="q" value="<?= e($q) ?>" placeholder="搜索标题、正文、标签…"></div>
  </form>
</div>

<?php if (!$posts): ?>
  <div class="card empty">
    <?= icon('book', 32) ?>
    <p><?= $q !== '' ? '没有找到匹配的文章' : '广场还很安静，来写第一篇文章吧' ?></p>
    <?php if ($me): ?><a class="btn sm" href="<?= e(url('article/edit')) ?>"><?= e(ed_text('写文章', '写题解')) ?></a><?php endif; ?>
  </div>
<?php else: ?>
  <div class="article-grid">
    <?php foreach ($posts as $card): ?>
      <?php $cardAuthor = $card['author']; $cardMine = $me && (int) $me['id'] === (int) $cardAuthor['id']; ?>
      <?php include ND_ROOT . '/views/partials/article_card.php'; ?>
    <?php endforeach; ?>
  </div>
  <?php if ($pages > 1): ?>
    <nav class="pager">
      <?php for ($p = 1; $p <= $pages; $p++): ?>
        <a class="pill<?= $p === $page ? ' is-active' : '' ?>" href="<?= e(url('articles', array('q' => $q, 'page' => $p === 1 ? null : $p))) ?>"><?= $p ?></a>
      <?php endfor; ?>
    </nav>
  <?php endif; ?>
<?php endif; ?>
