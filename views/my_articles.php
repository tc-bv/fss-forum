<div class="page-head">
  <div>
    <p class="eyebrow"><?= icon('user', 12) ?> 我的空间</p>
    <h1>我的文章</h1>
    <p class="muted">包含公开、登录可见和私有文章；删除的文章会进入回收站。</p>
  </div>
  <div class="page-actions">
    <a class="btn" href="<?= e(url('article/edit')) ?>"><?= icon('feather', 16) ?> 写文章</a>
    <a class="btn ghost" href="<?= e(url('articles/trash')) ?>"><?= icon('trash', 16) ?> 回收站</a>
    <a class="btn ghost" href="<?= e(url('articles')) ?>"><?= icon('book', 16) ?> 文章广场</a>
  </div>
</div>

<?php if (!$items): ?>
  <div class="card empty"><?= icon('feather', 32) ?><p>还没有文章，写一篇吧</p></div>
<?php else: ?>
  <div class="my-article-list">
    <?php foreach ($items as $a): ?>
      <div class="card my-article-row">
        <div class="my-article-main">
          <a class="article-card-title" href="<?= e(url('article', array('t' => (string) $a['token']))) ?>"><h2><?= e($a['title']) ?></h2></a>
          <p class="article-excerpt"><?= e($a['excerpt']) ?></p>
          <div class="muted small">
            <?= e(time_ago($a['updated_at'])) ?> ·
            <?= $a['visibility'] === 'public' ? '公开' : ($a['visibility'] === 'login' ? '登录可见' : '私有') ?> ·
            <?= (int) $a['views'] ?> 阅读 · <?= (int) $a['like_count'] ?> 赞 · <?= (int) $a['reply_count'] ?> 回复
          </div>
        </div>
        <div class="my-article-actions">
          <a class="btn sm ghost" href="<?= e(url('article', array('t' => (string) $a['token']))) ?>"><?= icon('eye', 15) ?> 查看</a>
          <a class="btn sm ghost" href="<?= e(url('article/edit', array('id' => (int) $a['id']))) ?>"><?= icon('edit', 15) ?> 编辑</a>
          <a class="btn sm ghost" href="<?= e(article_share_url($a)) ?>" target="_blank" rel="noopener"><?= icon('share', 15) ?> 分享</a>
          <form method="post" action="<?= e(url('article/action')) ?>" data-confirm="移入文章回收站？">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
            <button class="btn sm ghost danger" type="submit"><?= icon('trash', 15) ?> 删除</button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
