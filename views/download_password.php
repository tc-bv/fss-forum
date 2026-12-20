<section class="auth-wrap">
  <div class="auth-card">
    <div class="auth-head">
      <span class="logo lg"><?= icon('lock', 24) ?></span>
      <h1>需要下载密码</h1>
      <p class="muted"><?= e($file['name']) ?></p>
    </div>
    <?php if (!empty($error)): ?>
      <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="post" action="<?= e(!empty($action_url) ? $action_url : url('file/download')) ?>" class="form">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="unlock">
      <input type="hidden" name="fid" value="<?= (int) $file['id'] ?>">
      <input type="hidden" name="id" value="<?= (int) $file['id'] ?>">
      <?php if (!empty($token)): ?>
        <input type="hidden" name="t" value="<?= e($token) ?>">
      <?php endif; ?>
      <label class="field">
        <span>下载密码</span>
        <input type="password" name="pw" placeholder="请输入文件所有者设置的密码" required autofocus>
      </label>
      <button class="btn lg block" type="submit">解锁并下载</button>
    </form>
    <div class="auth-links">
      <a href="<?= e(url('public')) ?>">返回公共文件</a>
    </div>
  </div>
</section>
