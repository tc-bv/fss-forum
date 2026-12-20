<div class="page-head">
  <div>
    <p class="eyebrow"><?= icon('trash', 12) ?> 文章</p>
    <h1>文章回收站</h1>
    <p class="muted">软删除的文章仍保存在数据库中，可以恢复；只有 InitUser 可以彻底删除。</p>
  </div>
  <div class="page-actions"><a class="btn ghost" href="<?= e(url('articles/mine')) ?>"><?= icon('arrow-left', 16) ?> 返回我的文章</a></div>
</div>

<?php if (!$items): ?>
  <div class="card empty"><?= icon('trash', 32) ?><p>回收站是空的</p></div>
<?php else: ?>
  <div class="my-article-list">
    <?php foreach ($items as $a): ?>
      <div class="card my-article-row">
        <div class="my-article-main">
          <h2><?= e($a['title']) ?></h2>
          <p class="article-excerpt"><?= e($a['excerpt']) ?></p>
          <div class="muted small">删除于 <?= e($a['deleted_at']) ?></div>
        </div>
        <div class="my-article-actions">
          <form method="post" action="<?= e(url('article/action')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="restore">
            <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
            <button class="btn sm ghost" type="submit"><?= icon('restore', 15) ?> 恢复</button>
          </form>
          <?php if (is_init($me)): ?>
            <form method="post" action="<?= e(url('article/action')) ?>" data-confirm="彻底删除后无法恢复，确定？">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="purge">
              <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
              <button class="btn sm ghost danger" type="submit"><?= icon('trash', 15) ?> 彻底删除</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
