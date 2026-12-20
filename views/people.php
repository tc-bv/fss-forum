<div class="page-head">
  <div>
    <p class="eyebrow"><?= icon('users', 12) ?> 社区</p>
    <h1><?= e(ed_text('社区成员', '选手社区')) ?></h1>
    <p class="muted"><?= e(ed_text('找到同好，关注后可以在「关注动态」里看到他们的新文章。', '找到同队选手，关注后他们的新文章和题解会进入通知。')) ?> 共 <?= (int) $total ?> 位<?= e(ed_text('公开成员', '公开选手')) ?>。</p>
  </div>
  <div class="page-actions">
    <a class="btn ghost" href="<?= e(url('articles')) ?>"><?= icon('book', 16) ?> 文章广场</a>
    <?php if ($me && !edition_oi()): ?><a class="btn ghost" href="<?= e(url('feed')) ?>"><?= icon('users', 16) ?> 关注动态</a><?php endif; ?>
  </div>
</div>

<div class="social-tabs">
  <a class="social-tab" href="<?= e(url('articles')) ?>"><?= icon('book', 15) ?> 广场</a>
  <?php if ($me && !edition_oi()): ?><a class="social-tab" href="<?= e(url('feed')) ?>"><?= icon('users', 15) ?> 关注动态</a><?php endif; ?>
  <a class="social-tab is-active" href="<?= e(url('people')) ?>"><?= icon('users', 15) ?> <?= e(ed_text('成员', '选手')) ?></a>
  <form class="inline-search" method="get" action="<?= e(url('people')) ?>">
    <div class="search-box"><?= icon('search', 15) ?><input type="text" name="q" value="<?= e($q) ?>" placeholder="<?= e(ed_text('搜索成员、简介…', '搜索选手、简介…')) ?>"></div>
  </form>
</div>

<?php if (!$people): ?>
  <div class="card empty"><?= icon('users', 32) ?><p><?= e($q !== '' ? ed_text('没有找到匹配的成员', '没有找到匹配的选手') : ed_text('还没有公开主页的成员', '还没有公开主页的选手')) ?></p></div>
<?php else: ?>
  <div class="people-grid">
    <?php foreach ($people as $u): ?>
      <?php $name = social_user_display($u); $av = mb_strtoupper(mb_substr($name, 0, 1, 'UTF-8'), 'UTF-8'); ?>
      <div class="person-card card">
        <a class="person-head" href="<?= e(url('profile', array('id' => (int) $u['id']))) ?>">
          <span class="avatar lg-avatar"><?= e($av) ?></span>
          <span><b><?= e($name) ?></b><small class="muted">@<?= e($u['username']) ?></small></span>
        </a>
        <?php if (trim((string) $u['bio']) !== ''): ?><p class="person-bio muted"><?= e(mb_substr($u['bio'], 0, 90, 'UTF-8')) ?></p><?php elseif (trim((string) $u['location']) !== ''): ?><p class="person-bio muted"><?= icon('globe', 13) ?> <?= e($u['location']) ?></p><?php endif; ?>
        <div class="person-stats">
          <span><b><?= (int) $u['stats']['articles'] ?></b> 文章</span>
          <span><b><?= (int) $u['stats']['followers'] ?></b> 关注者</span>
          <span><b><?= (int) $u['stats']['following'] ?></b> 关注</span>
        </div>
        <div class="person-actions">
          <a class="btn sm ghost" href="<?= e(url('profile', array('id' => (int) $u['id']))) ?>">主页</a>
          <?php if ($me && !$u['is_self']): ?>
            <form method="post" action="<?= e(url('follow')) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="target" value="<?= (int) $u['id'] ?>">
              <input type="hidden" name="back" value="<?= e(url('people')) ?>">
              <button class="btn sm<?= $u['following'] ? ' ghost' : '' ?>" type="submit"><?= icon('users', 14) ?> <?= $u['following'] ? '已关注' : '关注' ?></button>
            </form>
          <?php elseif ($u['is_self']): ?>
            <a class="btn sm ghost" href="<?= e(url('settings')) ?>">编辑资料</a>
          <?php else: ?>
            <a class="btn sm ghost" href="<?= e(url('login')) ?>">登录关注</a>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <?php if ($pages > 1): ?>
    <nav class="pager">
      <?php for ($p = 1; $p <= $pages; $p++): ?>
        <a class="pill<?= $p === $page ? ' is-active' : '' ?>" href="<?= e(url('people', array('q' => $q, 'page' => $p === 1 ? null : $p))) ?>"><?= $p ?></a>
      <?php endfor; ?>
    </nav>
  <?php endif; ?>
<?php endif; ?>
