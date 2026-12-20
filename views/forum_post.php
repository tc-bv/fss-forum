<?php
$__author = $author;
$__authorName = $__author ? social_user_display($__author) : '已注销用户';
$__authorInitial = mb_strtoupper(mb_substr($__authorName, 0, 1, 'UTF-8'), 'UTF-8');
$__locked = (int) $thread['locked'] === 1;
$__vis = forum_visibility($thread);
$__ownerless = $__vis === 'edit';
?>
<nav class="crumbs">
  <a href="<?= e(url('forum')) ?>"><?= icon('comment', 13) ?> 帖子区</a>
  <span class="sep">/</span>
  <span><?= e($thread['title']) ?></span>
</nav>

<article class="forum-thread card">
  <div class="reading-layout" data-reading-layout>
    <div class="reading-main forum-thread-main">
      <header class="forum-thread-head">
        <div class="forum-thread-badges">
          <?php if ((int) $thread['sticky'] > 2): ?><span class="forum-badge sticky">置顶 <?= (int) $thread['sticky'] ?></span><?php endif; ?>
          <?php if ($__vis === 'private'): ?><span class="forum-badge vis-private"><?= icon('lock', 10) ?> 不公开</span><?php endif; ?>
          <?php if ($__vis === 'edit'): ?><span class="forum-badge vis-edit"><?= icon('users', 10) ?> 公开编辑 · 无所有者</span><?php endif; ?>
          <?php if ($__vis === 'read'): ?><span class="forum-badge vis-read"><?= icon('eye', 10) ?> 公开只读</span><?php endif; ?>
          <?php if ($__locked): ?><span class="forum-badge lock"><?= icon('lock', 10) ?> 已锁定</span><?php endif; ?>
        </div>
        <h1><?= e($thread['title']) ?></h1>
        <p class="forum-thread-meta">
          <span><?= icon('eye', 13) ?> <?= (int) $thread['views'] ?></span>
          <span><?= icon('comment', 13) ?> <?= (int) $thread['reply_count'] ?></span>
          <span>发布于 <?= e($thread['created_at']) ?></span>
        </p>
      </header>

      <?php if ($__ownerless): ?>
        <div class="forum-edit-note"><?= icon('users', 15) ?> 这是公开编辑帖：任何登录成员都能修改标题和正文，帖主不保留所有者权限；锁定、置顶和删除只由管理员处理。</div>
      <?php endif; ?>

      <section class="forum-thread-body" id="post-1">
        <div class="forum-post-meta">
          <span class="forum-floor">#1</span>
          <time><?= e($thread['created_at']) ?></time>
        </div>
        <div class="md-body forum-md" data-reading-body><?= md_render($thread['content']) ?></div>
        <?php include ND_ROOT . '/views/partials/oi_attachment_cards.php'; ?>
      </section>
    </div>

    <aside class="reading-rail forum-rail">
      <div class="rail-author">
        <a class="avatar rail-avatar" href="<?= e(url('profile', array('id' => (int) $thread['author_id']))) ?>"><?= e($__authorInitial) ?></a>
        <div class="rail-author-text">
          <a href="<?= e(url('profile', array('id' => (int) $thread['author_id']))) ?>"><b><?= e($__authorName) ?></b></a>
          <small class="muted"><?= $__ownerless ? '发起人 · 无所有者' : '楼主' ?></small>
        </div>
      </div>

      <section class="rail-section rail-meta">
        <div class="rail-facts">
          <span><b><?= (int) $thread['views'] ?></b>浏览</span>
          <span><b><?= (int) $thread['reply_count'] ?></b>回复</span>
          <span><b><?= (int) $thread['sticky'] ?></b>置顶量</span>
        </div>
        <p class="rail-note">发布于 <?= e($thread['created_at']) ?> · <?= e(forum_visibility_label($__vis)) ?></p>
        <div class="rail-actions">
          <button class="btn sm ghost" type="button" data-copy="<?= e(abs_url('forum/post', array('id' => (int) $thread['id']))) ?>" data-copy-label="页面链接已复制"><?= icon('link', 14) ?> 复制页面链接</button>
        </div>
      </section>

      <?php if (!empty($can_edit) || $can_manage): ?>
        <section class="rail-section">
          <h3><?= icon('settings', 13) ?> 帖子工具</h3>
          <div class="rail-actions">
            <?php if (!empty($can_edit)): ?>
              <a class="btn sm ghost" href="<?= e(url('forum/edit', array('id' => (int) $thread['id']))) ?>"><?= icon('edit', 14) ?> 编辑帖子</a>
            <?php endif; ?>
            <button class="btn sm ghost" type="button" data-copy="<?= e($copy_text) ?>" data-copy-label="全文已复制"><?= icon('copy', 14) ?> 复制全文</button>

            <?php if ($can_manage): ?>
              <form method="post" action="<?= e(url('forum/action')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="lock">
                <input type="hidden" name="id" value="<?= (int) $thread['id'] ?>">
                <button class="btn sm ghost" type="submit"><?= icon('lock', 14) ?> <?= $__locked ? '解除锁定' : '锁定帖子' ?></button>
              </form>
            <?php endif; ?>
          </div>

          <?php if ($can_manage): ?>
            <form method="post" action="<?= e(url('forum/action')) ?>" class="rail-sticky-form">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="sticky">
              <input type="hidden" name="id" value="<?= (int) $thread['id'] ?>">
              <label>置顶量
                <input type="number" name="sticky" min="1" max="<?= (int) $sticky_max ?>" value="<?= (int) $thread['sticky'] ?>">
              </label>
              <button class="btn sm ghost" type="submit">保存</button>
              <small class="muted">1-<?= (int) $sticky_max ?></small>
            </form>
            <form method="post" action="<?= e(url('forum/action')) ?>" class="rail-delete-form" data-confirm="删除后帖子将从列表消失，回复也会一并隐藏。继续？">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int) $thread['id'] ?>">
              <button class="btn sm ghost danger" type="submit"><?= icon('trash', 14) ?> 删除帖子</button>
            </form>
          <?php endif; ?>
        </section>
      <?php endif; ?>

      <?php if ($can_manage): ?>
        <?php
        $share_kind = 'forum';
        $share_target = (int) $thread['id'];
        $share_action = url('forum/action');
        include ND_ROOT . '/views/partials/share_rail.php';
        ?>
      <?php endif; ?>

      <?php include ND_ROOT . '/views/partials/reading_toc.php'; ?>

      <?php
      $__railThreads = !empty($author_threads) ? $author_threads : (isset($latest_threads) ? $latest_threads : array());
      $__railThreads = array_values(array_filter($__railThreads, function ($__t) use ($thread) {
          return (int) $__t['id'] !== (int) $thread['id'];
      }));
      ?>
      <?php if ($__railThreads): ?>
        <section class="rail-section rail-related">
          <h3><?= icon('comment', 13) ?> <?= !empty($author_threads) ? '同作者帖子' : '继续逛帖子' ?></h3>
          <div class="rail-link-list">
            <?php foreach (array_slice($__railThreads, 0, 4) as $__at): ?>
              <a href="<?= e(url('forum/post', array('id' => (int) $__at['id']))) ?>">
                <b><?= e($__at['title']) ?></b>
                <small><?= icon('comment', 11) ?> <?= (int) $__at['reply_count'] ?> · <?= e(time_ago($__at['created_at'])) ?></small>
              </a>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endif; ?>
    </aside>
  </div>

  <?php if ($replies): ?>
    <div class="forum-reply-summary">
      <span>共 <b><?= (int) $reply_total ?></b> 条回复</span>
      <span class="muted"><?= $reply_order === 'stack' ? '最新回复在前' : '最早回复在前' ?></span>
    </div>
    <?= nd_pager($reply_page, $reply_pages, 'forum/post', array('id' => (int) $thread['id']), '回复分页') ?>
    <div class="forum-replies">
      <?php foreach ($replies as $r): ?>
        <?php
        $__ru = $r['user'];
        $__ruName = $__ru ? social_user_display($__ru) : '已注销用户';
        $__ruInitial = mb_strtoupper(mb_substr($__ruName, 0, 1, 'UTF-8'), 'UTF-8');
        $__deleted = (int) $r['deleted'] === 1;
        ?>
        <section class="forum-post<?= $__deleted ? ' is-deleted' : '' ?>" id="reply-<?= (int) $r['id'] ?>">
          <aside class="forum-post-side">
            <a class="forum-post-author" href="<?= e(url('profile', array('id' => (int) $r['user_id']))) ?>">
              <span class="avatar"><?= e($__ruInitial) ?></span>
              <b><?= e($__ruName) ?></b>
            </a>
          </aside>
          <div class="forum-post-main">
            <div class="forum-post-meta">
              <span class="forum-floor">#<?= (int) $r['floor'] ?></span>
              <time><?= e($r['created_at']) ?></time>
              <a class="forum-floor-link" href="#reply-<?= (int) $r['id'] ?>">本楼</a>
            </div>
            <?php if ($__deleted): ?>
              <p class="muted">该楼层已被删除。</p>
            <?php else: ?>
              <div class="md-body forum-md"><?= md_render($r['content']) ?></div>
            <?php endif; ?>
          </div>
        </section>
      <?php endforeach; ?>
    </div>
    <?= nd_pager($reply_page, $reply_pages, 'forum/post', array('id' => (int) $thread['id']), '回复分页') ?>
  <?php endif; ?>

  <div class="forum-reply-box" id="reply">
    <?php if ($__locked): ?>
      <div class="forum-locked-note"><?= icon('lock', 16) ?> 帖子已锁定，不能再回复。<?= $can_manage ? '你和管理员可以解除锁定。' : '' ?></div>
    <?php elseif (!$me): ?>
      <div class="forum-locked-note"><a href="<?= e(url('login')) ?>">登录</a> 后参与回复。</div>
    <?php else: ?>
      <form method="post" action="<?= e(url('forum/action')) ?>" class="forum-reply-form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="reply">
        <input type="hidden" name="id" value="<?= (int) $thread['id'] ?>">
        <label class="field">
          <span>回复帖子 <em class="muted">支持 Markdown 和 $...$ 数学公式</em></span>
          <textarea name="content" rows="6" required placeholder="写下你的回复…"></textarea>
        </label>
        <div class="forum-reply-foot">
          <span class="muted small">请保持友善和具体。</span>
          <button class="btn" type="submit"><?= icon('send', 15) ?> 发表回复</button>
        </div>
      </form>
    <?php endif; ?>
  </div>
</article>
