<?php
$__authorName = social_user_display($author);
$__authorInitial = mb_strtoupper(mb_substr($__authorName, 0, 1, 'UTF-8'), 'UTF-8');
$__canFollow = $me && $author && (int) $me['id'] !== (int) $author['id'] && (int) $author['profile_public'] === 1;
?>
<div class="article-page">
  <nav class="crumbs">
    <a href="<?= e(url('articles')) ?>"><?= icon('book', 13) ?> 文章广场</a>
    <span class="sep">/</span>
    <a href="<?= e(url('profile', array('id' => (int) $author['id']))) ?>"><?= e($__authorName) ?></a>
  </nav>

  <article class="article-full card reading-card">
    <div class="reading-layout" data-reading-layout>
      <div class="reading-main">
        <header class="article-header">
          <div class="article-badges">
            <?php if ($article['visibility'] === 'private'): ?><span class="badge warn"><?= icon('lock', 11) ?> 私有</span><?php endif; ?>
            <?php if ($article['visibility'] === 'login'): ?><span class="badge">登录可见</span><?php endif; ?>
            <?php if ($article['visibility'] === 'public'): ?><span class="badge ok">公开</span><?php endif; ?>
            <?php if ($via_token): ?><span class="badge"><?= icon('share', 11) ?> 分享链接访问</span><?php endif; ?>
          </div>
          <h1><?= e($article['title']) ?></h1>
          <div class="article-byline">
            <a class="byline-author" href="<?= e(url('profile', array('id' => (int) $author['id']))) ?>"><?= icon('user', 14) ?> <?= e($__authorName) ?></a>
            <span class="muted small"><?= e($article['created_at']) ?> 发布<?php if ($article['updated_at'] !== $article['created_at']): ?> · <?= e(time_ago($article['updated_at'])) ?>更新<?php endif; ?></span>
            <span class="muted small"><?= icon('eye', 14) ?> <?= (int) $article['views'] ?></span>
          </div>
        </header>

        <div class="md-body article-body" data-reading-body><?= md_render($article['content']) ?></div>

        <?php include ND_ROOT . '/views/partials/oi_attachment_cards.php'; ?>

        <?php if ($tags): ?>
          <div class="article-tags end"><?php foreach ($tags as $t): ?><a class="tag" href="<?= e(url('articles', array('q' => $t))) ?>">#<?= e($t) ?></a><?php endforeach; ?></div>
        <?php endif; ?>

        <footer class="article-footer">
          <span class="muted small"><?= icon('eye', 14) ?> <?= (int) $article['views'] ?> 次阅读</span>
          <?php if (!empty($article['allow_reply'])): ?>
            <a class="btn sm ghost" href="#replies"><?= icon('comment', 15) ?> <?= (int) $reply_total ?> 条回复</a>
          <?php else: ?>
            <span class="muted small">作者关闭了回复</span>
          <?php endif; ?>
        </footer>
      </div>

      <aside class="reading-rail">
        <div class="rail-author">
          <a class="avatar rail-avatar" href="<?= e(url('profile', array('id' => (int) $author['id']))) ?>"><?= e($__authorInitial) ?></a>
          <div class="rail-author-text">
            <a href="<?= e(url('profile', array('id' => (int) $author['id']))) ?>"><b><?= e($__authorName) ?></b></a>
            <small class="muted">@<?= e($author['username']) ?> · 作者</small>
          </div>
        </div>

        <div class="rail-stats">
          <span><b><?= (int) $author_stats['articles'] ?></b>文章</span>
          <span><b><?= (int) $author_stats['followers'] ?></b>关注者</span>
          <span><b><?= (int) $author_stats['likes'] ?></b>获赞</span>
        </div>

        <div class="rail-actions rail-page-link">
          <button class="btn sm ghost" type="button" data-copy="<?= e(abs_url('article', array('t' => article_token($article)))) ?>" data-copy-label="页面链接已复制"><?= icon('link', 14) ?> 复制页面链接</button>
        </div>

        <?php if ($__canFollow || $can_edit || ($me && $can_interact) || !$me): ?>
          <section class="rail-section">
            <h3><?= icon('settings', 13) ?> 文章工具</h3>
            <div class="rail-actions">
              <?php if ($__canFollow): ?>
                <form method="post" action="<?= e(url('follow')) ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="target" value="<?= (int) $author['id'] ?>">
                  <input type="hidden" name="back" value="<?= e(url('article', array('t' => (string) $article['token']))) ?>">
                  <button class="btn sm<?= $following ? ' ghost' : '' ?>" type="submit"><?= icon('users', 15) ?> <?= $following ? '已关注' : '关注作者' ?></button>
                </form>
              <?php endif; ?>

              <?php if ($can_edit): ?>
                <a class="btn sm ghost" href="<?= e(url('article/edit', array('id' => (int) $article['id']))) ?>"><?= icon('edit', 15) ?> 编辑 / 重命名</a>
                <form method="post" action="<?= e(url('article/action')) ?>" data-confirm="移入文章回收站？">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int) $article['id'] ?>">
                  <button class="btn sm ghost danger" type="submit"><?= icon('trash', 15) ?> 删除</button>
                </form>
              <?php endif; ?>

              <?php if ($me && $can_interact): ?>
                <form method="post" action="<?= e(url('article/action')) ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="like">
                  <input type="hidden" name="id" value="<?= (int) $article['id'] ?>">
                  <button class="btn sm<?= $liked ? '' : ' ghost' ?>" type="submit"><?= icon('heart', 15) ?> <?= $liked ? '已赞' : '点赞' ?> <?= (int) $like_count ?></button>
                </form>
              <?php elseif (!$me): ?>
                <a class="btn sm ghost" href="<?= e(url('login')) ?>"><?= icon('heart', 15) ?> 登录后点赞</a>
              <?php endif; ?>

              <button class="btn sm ghost" type="button" data-copy="<?= e($copy_text) ?>" data-copy-label="全文已复制"><?= icon('copy', 15) ?> 复制全文</button>
            </div>
          </section>
        <?php endif; ?>

        <?php if ($can_edit): ?>
          <?php
          $share_kind = 'article';
          $share_target = (int) $article['id'];
          $share_action = url('article/action');
          include ND_ROOT . '/views/partials/share_rail.php';
          ?>
        <?php endif; ?>

        <?php include ND_ROOT . '/views/partials/reading_toc.php'; ?>

        <?php if (!empty($related)): ?>
          <section class="rail-section rail-related">
            <h3><?= icon('book', 13) ?> 相关阅读</h3>
            <div class="rail-link-list">
              <?php foreach ($related as $__rel): ?>
                <a href="<?= e(url('article', array('t' => article_token($__rel)))) ?>">
                  <b><?= e($__rel['title']) ?></b>
                  <small><?= icon('eye', 11) ?> <?= (int) $__rel['views'] ?> · <?= e(md_plain($__rel['content'], 42)) ?></small>
                </a>
              <?php endforeach; ?>
            </div>
          </section>
        <?php endif; ?>
      </aside>
    </div>
  </article>

  <section class="article-comments card" id="replies">
    <div class="card-head">
      <h2><?= icon('comment', 18) ?> 回复 <span class="muted small"><?= (int) $reply_total ?></span></h2>
      <?php if ($reply_total > 0): ?><span class="muted small"><?= $reply_order === 'stack' ? '最新回复在前' : '最早回复在前' ?></span><?php endif; ?>
    </div>
    <?php if ($reply_total > 0): ?>
      <?= nd_pager($reply_page, $reply_pages, 'article', array('t' => $article['token']), '回复分页') ?>
    <?php endif; ?>

    <?php if ($can_reply): ?>
      <form method="post" action="<?= e(url('article/action')) ?>" class="reply-form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="reply">
        <input type="hidden" name="id" value="<?= (int) $article['id'] ?>">
        <input type="hidden" name="parent_id" value="0">
        <textarea name="content" rows="3" maxlength="2000" placeholder="写下你的回复…" required></textarea>
        <div class="reply-form-foot">
          <span class="muted small">回复会通知作者；文明交流。</span>
          <button class="btn sm" type="submit"><?= icon('send', 15) ?> 发布回复</button>
        </div>
      </form>
    <?php elseif (!$me): ?>
      <div class="reply-login"><a href="<?= e(url('login')) ?>">登录</a> 后可以参与回复。</div>
    <?php elseif (!$can_interact): ?>
      <div class="reply-login muted">通过分享链接访问，回复已关闭。</div>
    <?php else: ?>
      <div class="reply-login muted">作者关闭了这篇文章的回复。</div>
    <?php endif; ?>

    <?php if (!$replies): ?>
      <div class="empty small-empty"><?= icon('comment', 26) ?><p>还没有回复，来说两句吧</p></div>
    <?php else: ?>
      <div class="reply-list">
        <?php foreach ($replies as $r): ?>
          <?php
          $rAuthor = isset($reply_users[(int) $r['user_id']]) ? $reply_users[(int) $r['user_id']] : null;
          $rName = social_user_display($rAuthor);
          $rAvatar = mb_strtoupper(mb_substr($rName, 0, 1, 'UTF-8'), 'UTF-8');
          $parent = (int) $r['parent_id'] > 0 && isset($reply_map[(int) $r['parent_id']]) ? $reply_map[(int) $r['parent_id']] : null;
          $parentName = '';
          if ($parent) {
              $pAuthor = isset($reply_authors[(int) $parent['user_id']]) ? $reply_authors[(int) $parent['user_id']] : null;
              $parentName = social_user_display($pAuthor);
          }
          $canDel = $me && ((int) $me['id'] === (int) $r['user_id'] || $can_edit);
          ?>
          <div class="reply-item<?= $parent ? ' is-child' : '' ?>" id="reply-<?= (int) $r['id'] ?>">
            <span class="avatar sm"><?= e($rAvatar) ?></span>
            <div class="reply-body">
              <div class="reply-meta">
                <a href="<?= e(url('profile', array('id' => (int) $r['user_id']))) ?>"><b><?= e($rName) ?></b></a>
                <span class="muted small"><?= e(time_ago($r['created_at'])) ?></span>
                <?php if ($parent): ?><span class="muted small">回复 @<?= e($parentName) ?></span><?php endif; ?>
              </div>
              <p class="reply-text"><?= nl2br(e($r['content'])) ?></p>
              <div class="reply-actions">
                <?php if ($can_reply): ?>
                  <details class="reply-nest">
                    <summary>回复</summary>
                    <form method="post" action="<?= e(url('article/action')) ?>">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="reply">
                      <input type="hidden" name="id" value="<?= (int) $article['id'] ?>">
                      <input type="hidden" name="parent_id" value="<?= (int) $r['id'] ?>">
                      <textarea name="content" rows="2" maxlength="2000" placeholder="回复 @<?= e($rName) ?>" required></textarea>
                      <button class="btn sm" type="submit">发送</button>
                    </form>
                  </details>
                <?php endif; ?>
                <?php if ($canDel): ?>
                  <form method="post" action="<?= e(url('article/action')) ?>" data-confirm="删除这条回复？">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="reply_delete">
                    <input type="hidden" name="id" value="<?= (int) $article['id'] ?>">
                    <input type="hidden" name="reply_id" value="<?= (int) $r['id'] ?>">
                    <button class="link-btn danger" type="submit">删除</button>
                  </form>
                <?php endif; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      <?= nd_pager($reply_page, $reply_pages, 'article', array('t' => $article['token']), '回复分页') ?>
    <?php endif; ?>
  </section>
</div>
