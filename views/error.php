<section class="error-page">
  <div class="error-code"><?= (int) $code ?></div>
  <h1><?= e($title) ?></h1>
  <p class="muted"><?= e($message) ?></p>
  <div class="error-actions">
    <a class="btn" href="<?= e(url('home')) ?>">回到首页</a>
    <a class="btn ghost" href="<?= e(url('public')) ?>">看看公共文件</a>
  </div>
</section>
