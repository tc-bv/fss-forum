<?php
$__canPost = $me && forum_can_create($me);
?>
<div class="page-head forum-head">
  <div>
    <p class="eyebrow"><?= icon('comment', 12) ?> <?= e(ed_text('公共讨论', '题解讨论')) ?></p>
    <h1><?= e(ed_text('帖子区', '题解帖')) ?></h1>
    <p class="muted"><?= e(ed_text('公开交流区。帖子可以是公开只读、公开编辑或不公开；置顶量越高越靠前，锁定后不能继续回复。', '队伍题解和经验帖。帖子可以是公开只读、公开编辑或不公开；锁定后不能继续回复，方便赛前整理、赛后复盘。')) ?></p>
  </div>
  <div class="page-actions">
    <?php if ($__canPost): ?>
      <a class="btn" href="<?= e(url('forum/new')) ?>"><?= icon('edit', 16) ?> 发帖</a>
    <?php else: ?>
      <a class="btn" href="<?= e(url('login')) ?>"><?= icon('edit', 16) ?> 登录后发帖</a>
    <?php endif; ?>
  </div>
</div>

<div class="forum-toolbar">
  <div class="forum-tabs">
    <a class="forum-tab is-active" href="<?= e(url('forum')) ?>">最新帖子</a>
    <span class="forum-total"><?= (int) $total ?> 个主题</span>
  </div>
  <form class="inline-search" method="get" action="<?= e(url('forum')) ?>">
    <div class="search-box"><?= icon('search', 15) ?><input type="text" name="q" value="<?= e($q) ?>" placeholder="搜索标题或正文…"></div>
  </form>
</div>

<?php if (!$threads): ?>
  <div class="card empty">
    <?= icon('comment', 32) ?>
    <p><?= $q !== '' ? '没有找到匹配的帖子' : '帖子区还很安静，来开第一帖吧' ?></p>
    <?php if ($__canPost): ?><a class="btn sm" href="<?= e(url('forum/new')) ?>">发第一帖</a><?php endif; ?>
  </div>
<?php else: ?>
  <div class="forum-list card">
    <div class="forum-list-head">
      <span class="forum-col-main">主题</span>
      <span class="forum-col-author">作者</span>
      <span class="forum-col-count">回复 / 浏览</span>
      <span class="forum-col-last">最后回复</span>
    </div>
    <?php foreach ($threads as $t): ?>
      <?php
      $__author = $t['author'];
      $__lastUser = $t['last_user'];
      $__sticky = (int) $t['sticky'];
      $__locked = (int) $t['locked'] === 1;
      $__lastAt = (string) $t['last_reply_at'] !== '' ? $t['last_reply_at'] : $t['created_at'];
      $__vis = forum_visibility($t);
      ?>
      <div class="forum-row<?= $__sticky > 2 ? ' is-sticky' : '' ?><?= $__locked ? ' is-locked' : '' ?>">
        <div class="forum-col-main">
          <a class="forum-title" href="<?= e(url('forum/post', array('id' => (int) $t['id']))) ?>">
            <?php if ($__sticky > 2): ?><span class="forum-badge sticky">置顶 <?= $__sticky ?></span><?php endif; ?>
            <?php if ($__vis === 'private'): ?><span class="forum-badge vis-private"><?= icon('lock', 10) ?> 不公开</span><?php endif; ?>
            <?php if ($__vis === 'edit'): ?><span class="forum-badge vis-edit"><?= icon('users', 10) ?> 公开编辑</span><?php endif; ?>
            <?php if ($__locked): ?><span class="forum-badge lock"><?= icon('lock', 10) ?> 已锁定</span><?php endif; ?>
            <span><?= e($t['title']) ?></span>
          </a>
          <span class="forum-sub"><?= e(time_ago((string) $t['created_at'])) ?> · <?= (int) $t['reply_count'] ?> 回复</span>
        </div>
        <div class="forum-col-author">
          <?php if ($__author): ?>
            <a href="<?= e(url('profile', array('id' => (int) $__author['id']))) ?>"><?= e(social_user_display($__author)) ?></a>
          <?php else: ?>
            <span class="muted">已注销用户</span>
          <?php endif; ?>
        </div>
        <div class="forum-col-count"><b><?= (int) $t['reply_count'] ?></b> / <?= (int) $t['views'] ?></div>
        <div class="forum-col-last">
          <?php if ($__lastUser): ?><b><?= e(social_user_display($__lastUser)) ?></b><?php else: ?><b class="muted">—</b><?php endif; ?>
          <span><?= e(time_ago($__lastAt)) ?></span>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <?php if ($pages > 1): ?>
    <nav class="pager">
      <?php for ($p = 1; $p <= $pages; $p++): ?>
        <a class="pill<?= $p === $page ? ' is-active' : '' ?>" href="<?= e(url('forum', array('q' => $q, 'page' => $p === 1 ? null : $p))) ?>"><?= $p ?></a>
      <?php endfor; ?>
    </nav>
  <?php endif; ?>
<?php endif; ?>
