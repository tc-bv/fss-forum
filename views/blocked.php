<div class="page-head">
  <div>
    <p class="eyebrow"><?= icon('lock', 12) ?> 私信</p>
    <h1>黑名单</h1>
    <p class="muted">被拉黑的成员无法给你发送私信。解除后双方可以继续聊天，历史消息仍会保留。</p>
  </div>
  <div class="page-actions">
    <a class="btn ghost" href="<?= e(url('messages')) ?>"><?= icon('mail', 16) ?> 返回私信</a>
  </div>
</div>

<div class="social-tabs">
  <a class="social-tab" href="<?= e(url('messages')) ?>"><?= icon('mail', 15) ?> 私信</a>
  <a class="social-tab is-active" href="<?= e(url('blocked')) ?>"><?= icon('lock', 15) ?> 黑名单</a>
</div>

<?php if (!$blocked): ?>
  <div class="card empty"><?= icon('lock', 32) ?><p>黑名单是空的。</p></div>
<?php else: ?>
  <div class="people-grid">
    <?php foreach ($blocked as $u): ?>
      <div class="person-card card">
        <a class="person-head" href="<?= e(url('profile', array('id' => (int) $u['id']))) ?>">
          <span class="avatar lg-avatar" style="--h:<?= (int) $u['hue'] ?>"><?= e($u['initial']) ?></span>
          <span><b><?= e($u['display']) ?></b><small class="muted">@<?= e($u['username']) ?></small></span>
        </a>
        <p class="person-bio muted">拉黑于 <?= e((string) $u['created_at']) ?></p>
        <div class="person-actions">
          <a class="btn sm ghost" href="<?= e(url('messages', array('peer' => (int) $u['id']))) ?>">查看会话</a>
          <form method="post" action="<?= e(url('blocked')) ?>" data-confirm="确定解除拉黑？对方可以重新给你发送私信。">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="unblock">
            <input type="hidden" name="peer" value="<?= (int) $u['id'] ?>">
            <button class="btn sm" type="submit">解除拉黑</button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
