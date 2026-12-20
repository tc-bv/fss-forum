<div class="page-head">
  <div><p class="eyebrow"><?= icon('bell', 12) ?> 消息</p><h1>通知</h1><p class="muted"><?= e(ed_text('关注、点赞、回复和文件评论都会在这里提醒你。', '关注、点赞和回复都会在这里提醒你。')) ?></p></div>
  <?php if (!edition_oi()): ?><div class="page-actions"><a class="btn ghost" href="<?= e(url('feed')) ?>"><?= icon('users', 16) ?> 关注动态</a></div><?php endif; ?>
</div>

<?php if (!$rows): ?>
  <div class="card empty"><?= icon('bell', 32) ?><p>暂时没有通知</p></div>
<?php else: ?>
  <div class="notice-list card">
    <?php foreach ($rows as $n): ?>
      <?php
      $actor = isset($actors[(int) $n['actor_id']]) ? $actors[(int) $n['actor_id']] : null;
      $actorName = social_user_display($actor);
      $av = mb_strtoupper(mb_substr($actorName, 0, 1, 'UTF-8'), 'UTF-8');
      $isFileComment = $n['kind'] === 'file_comment' && !empty($n['file_id']);
      $url = $n['kind'] === 'follow'
          ? url('profile', array('id' => (int) $n['actor_id']))
          : ($isFileComment
              ? url('file/view', array('id' => (int) $n['file_id'])) . '#comments'
              : url('article', array('t' => (string) (isset($article_tokens[(int) $n['article_id']]) ? $article_tokens[(int) $n['article_id']] : ''), 'id' => (int) $n['article_id'])) . ($n['reply_id'] > 0 ? '#reply-' . (int) $n['reply_id'] : ''));
      $text = $n['kind'] === 'follow'
          ? '关注了你'
          : ($n['kind'] === 'like'
              ? '赞了你的文章'
              : ($isFileComment ? '评论了你的文件' : '回复了你的文章'));
      $label = $isFileComment && isset($file_titles[(int) $n['file_id']])
          ? $file_titles[(int) $n['file_id']]
          : (isset($titles[(int) $n['article_id']]) ? $titles[(int) $n['article_id']] : '');
      ?>
      <a class="notice-row<?= (int) $n['is_read'] === 1 ? '' : ' is-unread' ?>" href="<?= e($url) ?>">
        <span class="avatar sm"><?= e($av) ?></span>
        <span class="notice-body">
          <span><b><?= e($actorName) ?></b> <?= e($text) ?><?php if ($label !== ''): ?>《<?= e($label) ?>》<?php endif; ?></span>
          <small class="muted"><?= e(time_ago($n['created_at'])) ?></small>
        </span>
        <?php if ((int) $n['is_read'] === 0): ?><span class="dot"></span><?php endif; ?>
      </a>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
