  </div>
</main>
<footer class="footer">
  <div class="wrap footer-inner">
    <span><?= e(cfg('site_name', ND_DEFAULT_SITE_NAME)) ?> · <?= e(cfg('site_slogan', '')) ?></span>
    <span class="muted">PHP <?= e(PHP_VERSION) ?> · SQLite <?= e(SQLite3::version()['versionString']) ?></span>
  </div>
</footer>
<script>
window.ND = {
  base: <?= json_encode(ND_BASE_URL) ?>,
  csrf: <?= json_encode(csrf_token()) ?>,
  maxBytes: <?= (int) max_upload_bytes() ?>,
  chunkSize: <?= (int) nd_chunk_bytes() ?>,
  bigFile: { mb: <?= (int) cfg('bigfile_wait_mb', 100) ?>, sec: <?= (int) cfg('bigfile_wait_sec', 4) ?> },
  theme: <?= json_encode(isset($ND_UI) ? $ND_UI : ui_theme()) ?>
};
</script>
</body>
</html>
