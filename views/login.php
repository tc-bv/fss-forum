<section class="auth-wrap">
  <div class="auth-card">
    <div class="auth-head">
      <span class="logo lg"><?= icon(edition_oi() ? 'trophy' : 'cloud', 24) ?></span>
      <h1>登录 <?= e(cfg('site_name', ND_DEFAULT_SITE_NAME)) ?></h1>
      <p class="muted"><?= e(edition_oi() ? '登录后进入战队、题单和队内排名。' : cfg('site_slogan', '')) ?></p>
    </div>
    <?php if (!empty($error)): ?>
      <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="post" action="<?= e(url('login')) ?>" class="form">
      <?= csrf_field() ?>
      <label class="field">
        <span>用户名或邮箱</span>
        <input type="text" name="username" value="<?= e($username) ?>" autocomplete="username" required autofocus>
      </label>
      <label class="field">
        <span>密码</span>
        <input type="password" name="password" autocomplete="current-password" required>
      </label>
      <button class="btn lg block" type="submit">登录</button>
    </form>
    <div class="auth-links">
      <a href="<?= e(url('register')) ?>">还没有账号？立即注册</a>
      <a href="<?= e(url(edition_oi() ? 'oi' : 'public')) ?>"><?= e(edition_oi() ? '先看看竞赛' : '先逛逛公共文件') ?></a>
    </div>
  </div>
</section>
