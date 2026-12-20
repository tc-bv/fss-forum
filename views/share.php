<?php
$__ownerName = $uploader ? (trim((string) $uploader['display_name']) !== '' ? $uploader['display_name'] : $uploader['username']) : '已注销用户';
?>
<div class="share-page">
  <div class="share-card card">
    <div class="share-head">
      <span class="share-ico file-ico <?= e($kind) ?>"><?= icon(kind_icon($kind), 28) ?></span>
      <div>
        <p class="eyebrow"><?= icon('share', 12) ?> 文件分享</p>
        <h1><?= e($file_title) ?></h1>
        <?php if (trim((string) $file['title']) !== ''): ?><p class="muted small"><?= e($file['name']) ?></p><?php endif; ?>
        <p class="muted small">
          <?= e($__ownerName) ?> 分享 · <?= e(fmt_size($file['size'])) ?> ·
          <?= (int) $dl_count ?> 次下载
          <?php if ($expired): ?><span class="badge danger">已失效</span><?php endif; ?>
          <?php if ($need_pw): ?><span class="badge warn"><?= icon('lock', 11) ?> 需要密码</span><?php endif; ?>
        </p>
      </div>
    </div>

    <?php if (trim((string) $file['description']) !== ''): ?>
      <p class="share-desc"><?= nl2br(e($file['description'])) ?></p>
    <?php endif; ?>

    <?php if ($need_pw): ?>
      <div class="share-lock">
        <h2><?= icon('lock', 18) ?> 这个文件受密码保护</h2>
        <p class="muted small">密码只在服务器端校验，不会写入链接，也不能通过改参数跳过。</p>
        <form method="post" action="<?= e(url('share', array('t' => $token))) ?>" class="form">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="unlock">
          <label class="field"><span>下载密码</span><input type="password" name="pw" required autofocus autocomplete="off"></label>
          <?php if (!empty($unlock_error)): ?><div class="alert alert-error"><?= e($unlock_error) ?></div><?php endif; ?>
          <button class="btn block" type="submit"><?= icon('key', 16) ?> 验证并查看文件</button>
        </form>
      </div>
    <?php else: ?>
      <?php if ($kind === 'image'): ?>
        <div class="share-preview"><img src="<?= e($preview_url) ?>" alt="<?= e($file['name']) ?>" loading="lazy"></div>
      <?php endif; ?>
      <div class="share-actions">
        <a class="btn lg" href="<?= e($download_url) ?>"><?= icon('download', 18) ?> 下载文件</a>
        <?php if ($is_owner): ?><a class="btn ghost" href="<?= e(url('file/view', array('id' => (int) $file['id']))) ?>"><?= icon('eye', 16) ?> 文件详情</a><?php endif; ?>
      </div>
      <p class="muted small center">下载会记录访问者的账号与 IP。文件内容与权限由服务端实时校验。</p>
    <?php endif; ?>
  </div>
</div>
