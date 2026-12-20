<?php
$__code = strtoupper(substr((string) $m['guest'], 0, 4));
$__name = isset($m['name']) && (string) $m['name'] !== '' ? (string) $m['name'] : (function_exists('fchat_ip_name') ? fchat_ip_name((string) $m['ip']) : $__code);
$__signature = isset($m['signature']) ? trim((string) $m['signature']) : '';
$__shortName = mb_substr($__name, 0, 4, 'UTF-8');
$__mine = isset($guest_code) && $__code === strtoupper((string) $guest_code);
$__att = isset($m['attachment']) ? $m['attachment'] : (isset($m['attachment_payload']) ? $m['attachment_payload'] : null);
$__reply = isset($m['reply']) ? $m['reply'] : (isset($m['reply_payload']) ? $m['reply_payload'] : null);
$__replyId = isset($m['reply_id']) ? (int) $m['reply_id'] : (isset($m['reply_to']) ? (int) $m['reply_to'] : ($__reply ? (int) $__reply['id'] : 0));
$__ago = isset($m['created_ago']) ? (string) $m['created_ago'] : time_ago((string) $m['created_at']);
$__hue = isset($m['avatar_hue']) ? (int) $m['avatar_hue'] : (int) (hexdec(substr((string) $m['guest'], 0, 4)) % 360);
$__ip = trim((string) $m['ip']);
if ($__ip === '') {
    $__ip = '未知';
}
$__replyText = '';
if ($__reply) {
    $__replyText = trim((string) $__reply['body']);
    if ($__replyText === '') {
        $__replyText = (int) $__reply['attachment'] === 1 ? '[附件]' : '';
    }
    if (mb_strlen($__replyText, 'UTF-8') > 80) {
        $__replyText = mb_substr($__replyText, 0, 80, 'UTF-8') . '…';
    }
}
?>
<article class="fc-msg<?= $__mine ? ' is-mine' : '' ?>" id="m<?= (int) $m['id'] ?>" data-id="<?= (int) $m['id'] ?>" data-guest="<?= e($__code) ?>">
  <div class="fc-avatar" style="--fc-hue:<?= $__hue ?>" aria-hidden="true"><span><?= e($__shortName) ?></span></div>
  <div class="fc-msg-main">
    <header class="fc-msg-head">
      <span class="fc-guest" title="用户名"><?= e($__name) ?></span>
      <?php if ($__mine): ?><span class="fc-you">我</span><?php endif; ?>
      <span class="fc-ip" title="发送来源 IP">IP <?= e($__ip) ?></span>
      <time datetime="<?= e($m['created_at']) ?>" title="<?= e($m['created_at']) ?>"><?= e($__ago) ?></time>
      <div class="fc-msg-tools">
        <button class="fc-msg-tool" type="button" data-fc-reply="<?= (int) $m['id'] ?>" title="回复这条消息" aria-label="回复这条消息"><?= icon('reply', 15) ?></button>
        <button class="fc-msg-tool" type="button" data-fc-copy="<?= (int) $m['id'] ?>" title="复制全文" aria-label="复制全文"><?= icon('copy', 15) ?></button>
        <?php if ($__mine): ?>
          <button class="fc-msg-tool is-danger" type="button" data-delete="<?= (int) $m['id'] ?>" title="删除这条消息" aria-label="删除这条消息"><?= icon('trash', 15) ?></button>
        <?php endif; ?>
      </div>
    </header>
    <?php if ($__signature !== ''): ?><p class="fc-sign"><?= e($__signature) ?></p><?php endif; ?>
    <?php if ($__replyId > 0): ?>
      <button class="fc-quote" type="button" data-fc-goto="<?= $__replyId ?>" title="跳到原消息">
        <span class="fc-quote-line" aria-hidden="true"></span>
        <span class="fc-quote-copy">
          <b><?= $__reply ? e(isset($__reply['name']) && (string) $__reply['name'] !== '' ? $__reply['name'] : $__reply['guest']) : '原消息' ?></b>
          <span><?= $__reply ? ($__replyText !== '' ? e($__replyText) : '[附件]') : '原消息已删除' ?></span>
        </span>
      </button>
    <?php endif; ?>
    <?php if ((string) $m['body'] !== ''): ?>
      <div class="fc-text"><?= $m['body_html'] ?></div>
      <div class="fc-raw" hidden><?= e((string) $m['body']) ?></div>
    <?php endif; ?>
    <?php if ($__att): ?>
      <?php if ((int) $__att['is_image'] === 1): ?>
        <button class="fc-image" type="button" data-fc-lightbox="<?= e($__att['url']) ?>" data-fc-goto="<?= (int) $m['id'] ?>" title="<?= e($__att['name']) ?>">
          <img src="<?= e($__att['thumb'] !== '' ? $__att['thumb'] : $__att['url']) ?>" alt="<?= e($__att['name']) ?>"<?= (int) $__att['width'] > 0 ? ' width="' . (int) $__att['width'] . '" height="' . (int) $__att['height'] . '"' : '' ?> loading="lazy" decoding="async">
        </button>
      <?php endif; ?>
      <a class="fc-file" href="<?= e($__att['download']) ?>" rel="noopener">
        <span class="fc-file-icon"><?= icon((int) $__att['is_image'] === 1 ? 'image' : 'file', 19) ?></span>
        <span class="fc-file-copy"><b><?= e($__att['name']) ?></b><span><?= e($__att['size_text']) ?><?= (int) $__att['is_image'] === 1 && (int) $__att['width'] > 0 ? ' · ' . (int) $__att['width'] . ' × ' . (int) $__att['height'] : '' ?></span></span>
        <span class="fc-file-down"><?= icon('download', 17) ?></span>
      </a>
    <?php endif; ?>
  </div>
</article>
