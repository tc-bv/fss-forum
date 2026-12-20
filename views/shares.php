<div class="page-head">
  <div>
    <h1>我的分享</h1>
    <p class="muted">这里只列出你自己创建的文件分享。关闭后只影响你的链接，不会影响其他人的分享。</p>
  </div>
  <div class="page-actions">
    <a class="btn ghost" href="<?= e(url('files')) ?>"><?= icon('arrow-left', 16) ?> 返回文件</a>
  </div>
</div>

<?php if (!$items): ?>
  <div class="card"><div class="empty">
    <?= icon('link', 30) ?>
    <p>还没有分享中的文件。在文件详情页点击「创建分享链接」，设置有效期后生成链接。</p>
    <a class="btn ghost sm" href="<?= e(url('files')) ?>">去我的文件</a>
  </div></div>
<?php else: ?>
  <div class="card">
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>文件</th><th class="col-size">大小</th><th>分享状态</th><th>操作</th></tr></thead>
        <tbody>
        <?php foreach ($items as $it): ?>
          <tr>
            <td>
              <a class="file-link" href="<?= e(url('file/view', array('id' => (int) $it['id']))) ?>">
                <span class="file-ico <?= e($it['kind']) ?>"><?= icon(kind_icon($it['kind']), 16) ?></span>
                <span class="file-name"><?= e($it['name']) ?></span>
              </a>
            </td>
            <td class="col-size muted"><?= e(fmt_size($it['size'])) ?></td>
            <td>
              <?php if ($it['expired']): ?>
                <span class="badge warn">已失效</span>
              <?php elseif ($it['expire_at'] === ''): ?>
                <span class="badge ok">永久有效</span>
              <?php else: ?>
                <span class="muted small"><?= e($it['expire_at']) ?> 到期</span>
              <?php endif; ?>
            </td>
            <td>
              <div class="row-actions">
                <?php if ($it['share_url'] !== '' && !$it['expired']): ?>
                  <button class="btn sm ghost" type="button" data-copy="<?= e($it['share_url']) ?>">复制分享链接</button>
                  <a class="btn sm ghost" href="<?= e($it['share_url']) ?>">打开</a>
                <?php else: ?>
                  <a class="btn sm ghost" href="<?= e(url('file/view', array('id' => (int) $it['id']))) ?>#share">重新分享</a>
                <?php endif; ?>
                <form method="post" action="<?= e(url('files/action')) ?>" data-confirm="只关闭你自己创建的分享链接，确定？">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="unshare">
                  <input type="hidden" name="id" value="<?= (int) $it['id'] ?>">
                  <input type="hidden" name="scope" value="user">
                  <input type="hidden" name="dir" value="<?= (int) $it['parent'] ?>">
                  <button class="btn sm ghost danger" type="submit">关闭分享</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>
