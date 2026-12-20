<div class="page-head">
  <div>
    <p class="eyebrow"><?= icon('users', 12) ?> 关注流</p>
    <h1>关注动态</h1>
    <p class="muted">你关注的人和自己的新文章会出现在这里。去 <a href="<?= e(url('people')) ?>">成员列表</a> 发现更多同好。</p>
  </div>
  <div class="page-actions">
    <a class="btn ghost" href="<?= e(url('articles')) ?>"><?= icon('book', 16) ?> 文章广场</a>
    <a class="btn" href="<?= e(url('article/edit')) ?>"><?= icon('feather', 16) ?> 写文章</a>
  </div>
</div>

<div class="social-layout">
  <div class="social-main">
    <?php if (!$items): ?>
      <div class="card empty"><?= icon('users', 32) ?><p>关注一些成员，或先发布自己的第一篇文章</p><a class="btn sm" href="<?= e(url('people')) ?>">去找人</a></div>
    <?php else: ?>
      <div class="article-grid single">
        <?php foreach ($items as $card): ?>
          <?php $cardAuthor = $card['author']; $cardMine = (int) $me['id'] === (int) $cardAuthor['id']; ?>
          <?php include ND_ROOT . '/views/partials/article_card.php'; ?>
        <?php endforeach; ?>
      </div>
      <?= nd_pager($page, $pages, 'feed', array(), '动态分页') ?>
    <?php endif; ?>
  </div>
  <aside class="social-side">
    <div class="card side-card">
      <h3><?= icon('users', 16) ?> 推荐关注</h3>
      <?php if (!$suggest): ?>
        <p class="muted small">暂时没有更多推荐。</p>
      <?php else: ?>
        <?php foreach ($suggest as $u): ?>
          <?php $name = social_user_display($u); $av = mb_strtoupper(mb_substr($name, 0, 1, 'UTF-8'), 'UTF-8'); ?>
          <div class="suggest-row">
            <a class="mini-user" href="<?= e(url('profile', array('id' => (int) $u['id']))) ?>">
              <span class="avatar sm"><?= e($av) ?></span><span><b><?= e($name) ?></b><small class="muted"><?= (int) $u['stats']['articles'] ?> 篇文章</small></span>
            </a>
            <form method="post" action="<?= e(url('follow')) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="target" value="<?= (int) $u['id'] ?>">
              <input type="hidden" name="back" value="<?= e(url('feed')) ?>">
              <button class="btn sm" type="submit">关注</button>
            </form>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
    <div class="card side-card">
      <h3><?= icon('book', 16) ?> 社区入口</h3>
      <a class="side-link" href="<?= e(url('articles')) ?>">文章广场 <?= icon('chevron', 14) ?></a>
      <a class="side-link" href="<?= e(url('people')) ?>">社区成员 <?= icon('chevron', 14) ?></a>
      <a class="side-link" href="<?= e(url('articles/mine')) ?>">我的文章 <?= icon('chevron', 14) ?></a>
    </div>
  </aside>
</div>
