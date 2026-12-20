<?php
$__name = social_user_display($user);
$__av = mb_strtoupper(mb_substr($__name, 0, 1, 'UTF-8'), 'UTF-8');
$__canFollow = $me && !$is_self && (int) $user['profile_public'] === 1;
?>
<div class="profile-hero card">
  <div class="profile-main">
    <span class="avatar xl-avatar"><?= e($__av) ?></span>
    <div class="profile-text">
      <h1><?= e($__name) ?></h1>
      <p class="muted">@<?= e($user['username']) ?> · UserID #<?= (int) $user['id'] ?> · 加入于 <?= e(substr($user['created_at'], 0, 10)) ?></p>
      <?php if (!$limited && trim((string) $user['bio']) !== ''): ?><p class="profile-bio"><?= nl2br(e($user['bio'])) ?></p><?php endif; ?>
      <div class="profile-meta">
        <?php if (!$limited && trim((string) $user['location']) !== ''): ?><span><?= icon('globe', 14) ?> <?= e($user['location']) ?></span><?php endif; ?>
        <?php if (!$limited && trim((string) $user['website']) !== ''): ?><a href="<?= e($user['website']) ?>" target="_blank" rel="noopener nofollow"><?= icon('link', 14) ?> 个人主页</a><?php endif; ?>
        <?php if ((int) $user['is_admin'] === 1 || (int) $user['id'] === 1): ?><span class="badge"><?= icon('shield', 11) ?> 管理员</span><?php endif; ?>
        <?php if ((int) $user['is_private'] === 1): ?><span class="badge"><?= icon('lock', 11) ?> 隐私用户</span><?php endif; ?>
      </div>
    </div>
  </div>
  <div class="profile-actions">
    <?php if ($__canFollow): ?>
      <form method="post" action="<?= e(url('follow')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="target" value="<?= (int) $user['id'] ?>">
        <input type="hidden" name="back" value="<?= e(url('profile', array('id' => (int) $user['id']))) ?>">
        <button class="btn<?= $following ? ' ghost' : '' ?>" type="submit"><?= icon('users', 16) ?> <?= $following ? '已关注' : '关注' ?></button>
      </form>
    <?php elseif ($is_self): ?>
      <a class="btn ghost" href="<?= e(url('settings')) ?>"><?= icon('edit', 16) ?> 编辑资料</a>
      <a class="btn" href="<?= e(url('article/edit')) ?>"><?= icon('feather', 16) ?> <?= e(ed_text('写文章', '写题解')) ?></a>
    <?php endif; ?>
  </div>
</div>

<?php if ($limited): ?>
  <div class="card empty"><?= icon('lock', 32) ?><p>这个成员没有公开主页</p><span class="muted small"><?= e(ed_text('关注和文章列表已隐藏。', '关注和题解列表已隐藏。')) ?></span></div>
<?php else: ?>
  <div class="profile-stats card">
    <a href="<?= e(url('profile', array('id' => (int) $user['id'], 'tab' => 'articles'))) ?>" class="<?= $tab === 'articles' ? 'is-active' : '' ?>"><b><?= (int) $stats['articles'] ?></b><span><?= e(ed_text('公开文章', '公开题解')) ?></span></a>
    <a href="<?= e(url('profile', array('id' => (int) $user['id'], 'tab' => 'followers'))) ?>" class="<?= $tab === 'followers' ? 'is-active' : '' ?>"><b><?= (int) $stats['followers'] ?></b><span>关注者</span></a>
    <a href="<?= e(url('profile', array('id' => (int) $user['id'], 'tab' => 'following'))) ?>" class="<?= $tab === 'following' ? 'is-active' : '' ?>"><b><?= (int) $stats['following'] ?></b><span>关注</span></a>
    <a href="<?= e(url('profile', array('id' => (int) $user['id'], 'tab' => 'files'))) ?>" class="<?= $tab === 'files' ? 'is-active' : '' ?>"><b><?= (int) $file_count ?></b><span><?= e(ed_text('公开文件', '公开资料')) ?></span></a>
  </div>

  <?php if ($tab === 'articles'): ?>
    <?php if (!$articles): ?>
      <div class="card empty"><?= icon('book', 32) ?><p><?= e(ed_text('还没有公开文章', '还没有公开题解')) ?></p><?php if ($is_self): ?><a class="btn sm" href="<?= e(url('article/edit')) ?>"><?= e(ed_text('写第一篇', '写第一篇题解')) ?></a><?php endif; ?></div>
    <?php else: ?>
      <div class="article-grid">
        <?php foreach ($articles as $card): ?>
          <?php $cardAuthor = $user; $cardMine = $is_self; ?>
          <?php include ND_ROOT . '/views/partials/article_card.php'; ?>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  <?php elseif ($tab === 'followers' || $tab === 'following'): ?>
    <?php if (!$people): ?>
      <div class="card empty"><?= icon('users', 32) ?><p>这里还没有人</p></div>
    <?php else: ?>
      <div class="people-grid">
        <?php foreach ($people as $u): ?>
          <?php $name = social_user_display($u); $av = mb_strtoupper(mb_substr($name, 0, 1, 'UTF-8'), 'UTF-8'); ?>
          <div class="person-card card">
            <a class="person-head" href="<?= e(url('profile', array('id' => (int) $u['id']))) ?>"><span class="avatar"><?= e($av) ?></span><span><b><?= e($name) ?></b><small class="muted">@<?= e($u['username']) ?></small></span></a>
            <div class="person-stats"><span><b><?= (int) $u['stats']['articles'] ?></b> <?= e(ed_text('文章', '题解')) ?></span><span><b><?= (int) $u['stats']['followers'] ?></b> 关注者</span></div>
            <div class="person-actions"><a class="btn sm ghost" href="<?= e(url('profile', array('id' => (int) $u['id']))) ?>">主页</a></div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  <?php else: ?>
    <?php if (!$files): ?>
      <div class="card empty"><?= icon('folder', 32) ?><p><?= e(ed_text('还没有公开文件', '还没有公开资料')) ?></p></div>
    <?php else: ?>
      <div class="profile-files">
        <?php foreach ($files as $f): ?>
          <a class="profile-file card" href="<?= e(url('share', array('t' => $f['token']))) ?>">
            <span class="file-ico <?= e($f['kind']) ?>"><?= icon(kind_icon($f['kind']), 18) ?></span>
            <span class="profile-file-name"><?= e(trim((string) $f['title']) !== '' ? $f['title'] : $f['name']) ?><small class="muted"><?= e(fmt_size($f['size'])) ?></small></span>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>
<?php endif; ?>
