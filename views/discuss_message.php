<?php
$__mine = $me && (int) $m['user_id'] === (int) $me['id'];
$__admin = $me && ((int) $me['id'] === 1 || is_admin($me));
$__name = social_user_display($m['user']);
$__avatar = mb_substr($__name !== '' ? $__name : '?', 0, 1, 'UTF-8');
$__parent = isset($m['parent']) ? $m['parent'] : null;
$__parentName = $__parent ? social_user_display($__parent) : '';
$__excerpt = '';
if ($__parent) {
    $__excerpt = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $__parent['body'])));
    if (mb_strlen($__excerpt, 'UTF-8') > 90) {
        $__excerpt = mb_substr($__excerpt, 0, 90, 'UTF-8') . '…';
    }
}
?>
<article class="pub-msg<?= $__mine ? ' is-mine' : '' ?>" id="m<?= (int) $m['id'] ?>" data-id="<?= (int) $m['id'] ?>" data-user="<?= e($__name) ?>">
  <a class="msg-avatar" href="<?= e(url('profile', array('id' => (int) $m['user_id']))) ?>" title="<?= e($__name) ?>"><?= e($__avatar) ?></a>
  <div class="msg-main">
    <header class="msg-head">
      <a class="msg-name" href="<?= e(url('profile', array('id' => (int) $m['user_id']))) ?>"><?= e($__name) ?></a>
      <?php if ($m['user'] && (int) $m['user']['id'] === 1): ?><span class="msg-role">站务</span><?php elseif ($m['user'] && (int) $m['user']['is_admin'] === 1): ?><span class="msg-role">管理员</span><?php endif; ?>
      <time class="msg-time" datetime="<?= e($m['created_at']) ?>" title="<?= e($m['created_at']) ?>"><?= e(time_ago($m['created_at'])) ?></time>
      <?php if ($__mine || $__admin): ?>
        <button class="msg-del" type="button" data-delete="<?= (int) $m['id'] ?>" title="删除"><?= icon('trash', 14) ?></button>
      <?php endif; ?>
    </header>
    <?php if ($__parent): ?>
      <a class="msg-quote" href="#m<?= (int) $__parent['id'] ?>"><b><?= e($__parentName) ?></b><?= e($__excerpt) ?></a>
    <?php endif; ?>
    <div class="msg-body pub-text"><?= $m['body_html'] ?></div>
  </div>
  <?php if ($me): ?><button class="msg-reply" type="button" data-reply="<?= (int) $m['id'] ?>" data-reply-name="<?= e($__name) ?>" title="回复"><?= icon('reply', 14) ?></button><?php endif; ?>
</article>
