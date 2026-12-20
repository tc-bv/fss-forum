<section class="auth-wrap">
  <div class="auth-card">
    <div class="auth-head">
      <span class="logo lg"><?= icon(edition_oi() ? 'trophy' : 'user', 24) ?></span>
      <h1><?= e(edition_oi() ? '加入战队' : '创建账号') ?></h1>
      <p class="muted"><?= e(edition_oi() ? '注册后可以加入 OI 战队、参加队内赛、记录训练进度。普通账号绑定邮箱，也可以选择不收集邮箱的隐私用户。' : '普通账号绑定邮箱；也可以选择不收集邮箱的隐私用户') ?></p>
    </div>
    <?php if (!empty($error)): ?>
      <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>
    <?php if (!empty($invite)): ?>
      <div class="alert alert-info">邀请注册 · 剩余 <?= max(0, (int) $invite['max_uses'] - (int) $invite['used_count']) ?> 次<?= (string) $invite['note'] !== '' ? ' · ' . e($invite['note']) : '' ?></div>
    <?php endif; ?>
    <form method="post" action="<?= e(url('register')) ?>" class="form" id="registerForm">
      <?= csrf_field() ?>
      <?php if (!empty($invite_token)): ?><input type="hidden" name="invite" value="<?= e($invite_token) ?>"><?php endif; ?>
      <label class="field">
        <span>用户名</span>
        <input type="text" name="username" value="<?= e($username) ?>" placeholder="3-20 位，中英文 / 数字 / 下划线" required autofocus<?= !empty($invite) && (string) $invite['username'] !== '' ? ' readonly' : '' ?>>
      </label>
      <label class="check privacy-check">
        <input type="checkbox" name="private_account" value="1" id="privateAccount"<?= !empty($private_account) ? ' checked' : '' ?><?= !empty($invite) && (string) $invite['email'] !== '' ? ' disabled' : '' ?>>
        <span>注册为隐私用户 <em class="muted">不绑定邮箱。公共功能可用但有限额：公共空间单文件 64MB / 累计 256MB，公开文章和公开帖子每天各 3 篇，帖子置顶量最高 2。</em></span>
      </label>
      <label class="field" id="emailField">
        <span>邮箱 <em class="muted">用于找回与通知</em></span>
        <input type="email" name="email" id="emailInput" value="<?= e($email) ?>" placeholder="you@example.com" required<?= !empty($invite) && (string) $invite['email'] !== '' ? ' readonly' : '' ?>>
        <small class="hint" id="emailHint"></small>
      </label>
      <label class="field">
        <span>密码</span>
        <input type="password" name="password" placeholder="至少 8 位" required>
      </label>
      <label class="field">
        <span>确认密码</span>
        <input type="password" name="password2" required>
      </label>
      <button class="btn lg block" type="submit"><?= e(edition_oi() ? '注册并加入' : '注册并登录') ?></button>
    </form>
    <div class="auth-links">
      <a href="<?= e(url('login')) ?>">已有账号，去登录</a>
      <a href="<?= e(url(edition_oi() ? 'oi' : 'public')) ?>"><?= e(edition_oi() ? '竞赛与训练' : '公共文件') ?></a>
    </div>
    <script>
    (function () {
      var box = document.getElementById('privateAccount');
      var field = document.getElementById('emailField');
      var input = document.getElementById('emailInput');
      if (!box || !field || !input) { return; }
      function sync() {
        var on = !!box.checked;
        field.hidden = on;
        input.required = !on;
        input.disabled = on;
        if (on) { input.value = ''; }
      }
      box.addEventListener('change', sync);
      sync();
    })();
    </script>
  </div>
</section>
