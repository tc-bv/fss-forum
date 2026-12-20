<?php
/**
 * 阅读目录与进度：由 app.js 根据正文 h2/h3 生成。
 * 没有足够标题时整段保持 hidden。
 */
?>
<section class="rail-section rail-read" data-reading-toc-section hidden>
  <h3><?= icon('list', 13) ?> 本文目录</h3>
  <div class="reading-progress" aria-hidden="true"><span data-reading-progress-bar></span></div>
  <div class="reading-progress-text"><span data-reading-progress>已读 0%</span><span>随页面滚动</span></div>
  <nav class="rail-toc" data-reading-toc aria-label="本文目录"></nav>
</section>
