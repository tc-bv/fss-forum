<?php
$s = isset($settings) && is_array($settings) ? $settings : fchat_settings_defaults();
$channels = isset($channels) && is_array($channels) ? $channels : array();
$mode = 'auto';
if (isset($ND_UI['mode']) && in_array($ND_UI['mode'], array('auto', 'light', 'dark'), true)) {
    $mode = (string) $ND_UI['mode'];
}
?>
<!doctype html>
<html lang="zh-CN" class="fc-admin-html" data-theme="forum" data-mode="<?= e($mode) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="color-scheme" content="light dark">
<title><?= e($title) ?></title>
<meta name="description" content="FSSForum 频道管理">
<link rel="icon" href="<?= e(ND_BASE_URL) ?>static/img/favicon-forum.svg" type="image/svg+xml">
<script>
(function () {
  try {
    var m = localStorage.getItem('fssforum-mode');
    if (m === 'light' || m === 'dark') document.documentElement.setAttribute('data-mode', m);
  } catch (e) {}
})();
</script>
<link rel="stylesheet" href="<?= e(ND_BASE_URL) ?>static/css/base.css?v=20261222">
<link rel="stylesheet" href="<?= e(ND_BASE_URL) ?>static/css/theme-forum.css?v=20261225a">
</head>
<body class="fc-body fc-admin-body">
<div class="fc-admin">
  <header class="fc-admin-top">
    <a class="fc-admin-brand" href="<?= e($home_url) ?>">
      <span class="fc-mark" aria-hidden="true">F</span>
      <span><b><?= e(ND_PRODUCT) ?></b><small>频道管理</small></span>
    </a>
    <div class="fc-admin-top-actions">
      <a href="<?= e($home_url) ?>">返回频道</a>
      <button type="button" id="adminMode" class="fc-admin-mode" title="切换明暗">明暗</button>
    </div>
  </header>

  <main class="fc-admin-main">
    <?php if ($error !== ''): ?><div class="fc-admin-alert is-error"><?= e($error) ?></div><?php endif; ?>
    <?php if ($notice !== ''): ?><div class="fc-admin-alert is-ok"><?= e($notice) ?></div><?php endif; ?>

    <?php if (!$logged): ?>
      <section class="fc-admin-login">
        <p class="fc-admin-kicker">仅站务可见</p>
        <h1>进入频道管理</h1>
        <p>输入站点管理密码。默认密码是 InitUser 的初始密码，登录后请在下方修改。</p>
        <form method="post" action="<?= e($admin_url) ?>" autocomplete="off">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="login">
          <label class="fc-admin-field">
            <span>管理密码</span>
            <input type="password" name="password" required autofocus autocomplete="current-password">
          </label>
          <button class="fc-admin-primary" type="submit">进入管理</button>
        </form>
      </section>
    <?php else: ?>
      <section class="fc-admin-head">
        <div>
          <p class="fc-admin-kicker">站务设置</p>
          <h1>频道管理</h1>
          <p>这些设置只影响 FSSForum 匿名频道，不会改动 FSSHub / FSSOI 的账号与网盘配置。</p>
        </div>
        <form method="post" action="<?= e($admin_url) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="logout">
          <button class="fc-admin-ghost" type="submit">退出管理</button>
        </form>
      </section>

      <section class="fc-admin-stats" aria-label="频道统计">
        <div><b><?= (int) $stats['messages'] ?></b><span>现存消息</span></div>
        <div><b><?= (int) $stats['deleted'] ?></b><span>已删除</span></div>
        <div><b><?= (int) $stats['attachments'] ?></b><span>附件</span></div>
        <div><b><?= e($stats_bytes) ?></b><span>附件占用</span></div>
      </section>

      <form id="fcGlobalForm" method="post" action="<?= e($admin_url) ?>" hidden>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
      </form>
      <form id="fcChannelsForm" method="post" action="<?= e($admin_url) ?>" data-global-rate="<?= empty($s['rate_enabled']) ? '0' : '1' ?>" hidden>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_channels">
      </form>

      <nav class="fc-admin-tabs" role="tablist" aria-label="管理分类">
        <button class="fc-admin-tab is-active" type="button" role="tab" aria-selected="true" data-admin-tab="basic">基础</button>
        <button class="fc-admin-tab" type="button" role="tab" aria-selected="false" data-admin-tab="filter">过滤与上传</button>
        <button class="fc-admin-tab" type="button" role="tab" aria-selected="false" data-admin-tab="rate">全局限流</button>
        <button class="fc-admin-tab" type="button" role="tab" aria-selected="false" data-admin-tab="channels">分频道</button>
      </nav>

      <div class="fc-admin-layout">
        <div class="fc-admin-main-col">

      <section class="fc-admin-panel is-active" data-admin-panel="basic">
        <div class="fc-admin-card">
          <div class="fc-admin-card-head">
            <h2>发言与上传</h2>
            <span>保存后对所有新请求立即生效</span>
          </div>
          <div class="fc-admin-grid">
            <label class="fc-admin-field">
              <span>单条消息上限（字）</span>
              <input form="fcGlobalForm" type="number" name="max_body" min="20" max="50000" value="<?= (int) $s['max_body'] ?>" required>
              <small>含空格和换行，默认 5000。分频道可单独覆盖。</small>
            </label>
            <label class="fc-admin-field">
              <span>单文件上限（MB）</span>
              <input form="fcGlobalForm" type="number" name="max_file_mb" min="1" max="2048" value="<?= (int) $s['max_file_mb'] ?>" required>
              <small>客户端按服务器限制自动分片（4 KB–4 MB），单请求不会超过 php.ini 限制；临时分片超过 1 小时自动清理。</small>
            </label>
          </div>

          <div class="fc-admin-card-head is-sub">
            <h2>实时通道</h2>
            <span>保存后刷新聊天页生效</span>
          </div>
          <label class="fc-admin-field fc-admin-field-wide">
            <span>对外 WebSocket 地址</span>
            <input form="fcGlobalForm" type="text" name="ws_url" value="<?= e($s['ws_url']) ?>" placeholder="wss://forum.example.com/ws">
            <small>留空时自动使用“当前域名 + 8283”。本机可填 <code>ws://127.0.0.1:8283</code>；Cloudflare 快速隧道填第二条隧道的 <code>wss://...</code>；同一域名反代可填 <code>wss://域名/ws</code>。</small>
          </label>
          <div class="fc-admin-actions">
            <button class="fc-admin-primary" type="submit" form="fcGlobalForm">保存设置</button>
          </div>
        </div>
        <form class="fc-admin-inline" method="post" action="<?= e($admin_url) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="defaults">
          <button class="fc-admin-ghost" type="submit">恢复默认设置</button>
        </form>
      </section>

      <section class="fc-admin-panel" data-admin-panel="filter" hidden>
        <div class="fc-admin-card">
          <div class="fc-admin-card-head">
            <h2>过滤与上传</h2>
            <span>保存后对所有新请求立即生效</span>
          </div>
          <div class="fc-admin-grid">
            <label class="fc-admin-field">
              <span>违禁词过滤方式</span>
              <select form="fcGlobalForm" name="filter_mode">
                <option value="off"<?= $s['filter_mode'] === 'off' ? ' selected' : '' ?>>关闭过滤</option>
                <option value="mask"<?= $s['filter_mode'] === 'mask' ? ' selected' : '' ?>>替换为全角＊</option>
                <option value="block"<?= $s['filter_mode'] === 'block' ? ' selected' : '' ?>>直接拒绝发送</option>
              </select>
              <small>只对正文生效，不影响附件内容。</small>
            </label>
            <label class="fc-admin-field">
              <span>是否允许上传附件</span>
              <span class="fc-admin-switch"><input form="fcGlobalForm" type="checkbox" name="block_uploads" value="1"<?= empty($s['block_uploads']) ? '' : ' checked' ?>> 关闭上传</span>
              <small>勾选后保留已有附件下载，但不能再上传新文件。</small>
            </label>
          </div>

          <label class="fc-admin-field">
            <span>违禁词（每行一个）</span>
            <textarea form="fcGlobalForm" name="bad_words" rows="7" spellcheck="false" placeholder="一行一个词，区分大小写不敏感"><?= e(implode("\n", $s['bad_words'])) ?></textarea>
            <small>替换模式会把命中的词替换为同样长度的＊；拒绝模式会直接返回错误。</small>
          </label>

          <label class="fc-admin-field">
            <span>危险扩展名（每行一个，或逗号 / 空格分隔）</span>
            <textarea form="fcGlobalForm" name="blocked_ext" rows="6" spellcheck="false" placeholder="留空表示不按扩展名拦截。例如：php phtml html svg js exe"><?= e(implode("\n", $s['blocked_ext'])) ?></textarea>
            <small>默认留空，不拒绝危险扩展名。附件始终以下载方式返回，不会当页面执行；如果你要更严格，再在这里填写。</small>
          </label>
          <div class="fc-admin-actions">
            <button class="fc-admin-primary" type="submit" form="fcGlobalForm">保存设置</button>
          </div>
        </div>
      </section>

      <section class="fc-admin-panel" data-admin-panel="rate" hidden>
        <div class="fc-admin-card">
          <div class="fc-admin-card-head">
            <h2>全局限流</h2>
            <span>按来源 IP 计数，每个频道独立计数</span>
          </div>
          <label class="fc-admin-switch fc-admin-rate-master">
            <input form="fcGlobalForm" type="checkbox" name="rate_enabled" value="1"<?= empty($s['rate_enabled']) ? '' : ' checked' ?>>
            启用全局限流（取消勾选即全站不限流）
          </label>
          <div class="fc-admin-grid is-three">
            <label class="fc-admin-field"><span>短时发送次数</span><input form="fcGlobalForm" type="number" name="send_count" min="0" max="1000" value="<?= (int) $s['send_count'] ?>"><small>0 = 不限。</small></label>
            <label class="fc-admin-field"><span>短时窗口（秒）</span><input form="fcGlobalForm" type="number" name="send_window" min="1" max="1000" value="<?= (int) $s['send_window'] ?>"></label>
            <span class="fc-admin-note">例如 8 次 / 10 秒</span>
            <label class="fc-admin-field"><span>每分钟发送次数</span><input form="fcGlobalForm" type="number" name="minute_count" min="0" max="1000" value="<?= (int) $s['minute_count'] ?>"><small>0 = 不限。</small></label>
            <label class="fc-admin-field"><span>分钟窗口（秒）</span><input form="fcGlobalForm" type="number" name="minute_window" min="1" max="1000" value="<?= (int) $s['minute_window'] ?>"></label>
            <span class="fc-admin-note">例如 60 次 / 60 秒</span>
            <label class="fc-admin-field"><span>上传次数</span><input form="fcGlobalForm" type="number" name="upload_count" min="0" max="1000" value="<?= (int) $s['upload_count'] ?>"><small>0 = 不限。</small></label>
            <label class="fc-admin-field"><span>上传窗口（秒）</span><input form="fcGlobalForm" type="number" name="upload_window" min="1" max="1000" value="<?= (int) $s['upload_window'] ?>"></label>
            <span class="fc-admin-note">例如 12 次 / 60 秒</span>
          </div>
          <div class="fc-admin-actions">
            <button class="fc-admin-primary" type="submit" form="fcGlobalForm">保存设置</button>
          </div>
        </div>
      </section>

      <section class="fc-admin-panel" data-admin-panel="channels" hidden>
        <div class="fc-admin-card">
          <div class="fc-admin-card-head">
            <h2>分频道设置</h2>
            <span>默认全部继承全局；取消“使用全局设置”后才单独生效</span>
          </div>
          <p class="fc-admin-help">每个频道可以单独覆盖消息长度、文件大小、过滤词、危险扩展名、上传开关和限流。计数按“频道 + IP”独立，某个频道用满不会影响另一个频道。</p>
          <?php if (!$channels): ?>
            <p class="fc-admin-help">还没有频道。</p>
          <?php else: ?>
            <?php foreach ($channels as $channel): ?>
              <?php
                $cid = (int) $channel['id'];
                $cfg = isset($channel['settings']) && is_array($channel['settings']) ? $channel['settings'] : fchat_channel_settings_raw($channel, $s);
                $useGlobal = !empty($cfg['use_global']);
                $stateLabel = $useGlobal ? '使用全局' : '单独设置';
                $msgCount = isset($channel['stats']['messages']) ? (int) $channel['stats']['messages'] : 0;
              ?>
              <details class="fc-admin-channel"<?= $useGlobal ? '' : ' open' ?>>
                <summary>
                  <span class="fc-admin-channel-name">
                    <b>#<?= e($channel['name']) ?></b>
                    <small><?= e($channel['slug']) ?> · <?= $msgCount ?> 条消息<?= empty($channel['secure']) ? '' : ' · 安全频道' ?></small>
                  </span>
                  <span class="fc-admin-channel-state"><?= e($stateLabel) ?></span>
                </summary>
                <div class="fc-admin-channel-body">
                  <div class="fc-admin-grid">
                    <label class="fc-admin-field">
                      <span>继承方式</span>
                      <span class="fc-admin-switch"><input form="fcChannelsForm" type="checkbox" class="fc-use-global" name="channel_settings[<?= $cid ?>][use_global]" value="1"<?= $useGlobal ? ' checked' : '' ?>> 使用全局设置</span>
                    </label>
                    <label class="fc-admin-field">
                      <span>本频道限流</span>
                      <span class="fc-admin-switch"><input form="fcChannelsForm" type="checkbox" class="fc-channel-enabled" name="channel_settings[<?= $cid ?>][rate_enabled]" value="1"<?= empty($cfg['rate_enabled']) ? '' : ' checked' ?><?= $useGlobal ? ' disabled' : '' ?>> 启用（取消勾选 = 不限流）</span>
                    </label>
                  </div>
                  <div class="fc-channel-fields<?= $useGlobal ? ' is-disabled' : '' ?>">
                    <div class="fc-admin-grid">
                      <label class="fc-admin-field"><span>单条消息上限（字）</span><input form="fcChannelsForm" type="number" name="channel_settings[<?= $cid ?>][max_body]" min="20" max="50000" value="<?= (int) $cfg['max_body'] ?>"<?= $useGlobal ? ' disabled' : '' ?>></label>
                      <label class="fc-admin-field"><span>单文件上限（MB）</span><input form="fcChannelsForm" type="number" name="channel_settings[<?= $cid ?>][max_file_mb]" min="1" max="2048" value="<?= (int) $cfg['max_file_mb'] ?>"<?= $useGlobal ? ' disabled' : '' ?>></label>
                      <label class="fc-admin-field">
                        <span>过滤方式</span>
                        <select form="fcChannelsForm" name="channel_settings[<?= $cid ?>][filter_mode]"<?= $useGlobal ? ' disabled' : '' ?>>
                          <option value="off"<?= $cfg['filter_mode'] === 'off' ? ' selected' : '' ?>>关闭过滤</option>
                          <option value="mask"<?= $cfg['filter_mode'] === 'mask' ? ' selected' : '' ?>>替换为全角＊</option>
                          <option value="block"<?= $cfg['filter_mode'] === 'block' ? ' selected' : '' ?>>直接拒绝发送</option>
                        </select>
                      </label>
                      <label class="fc-admin-field">
                        <span>上传开关</span>
                        <span class="fc-admin-switch"><input form="fcChannelsForm" type="checkbox" name="channel_settings[<?= $cid ?>][block_uploads]" value="1"<?= empty($cfg['block_uploads']) ? '' : ' checked' ?><?= $useGlobal ? ' disabled' : '' ?>> 关闭上传</span>
                      </label>
                    </div>
                    <label class="fc-admin-field">
                      <span>违禁词（每行一个）</span>
                      <textarea form="fcChannelsForm" name="channel_settings[<?= $cid ?>][bad_words]" rows="4" spellcheck="false"<?= $useGlobal ? ' disabled' : '' ?>><?= e(implode("\n", $cfg['bad_words'])) ?></textarea>
                    </label>
                    <label class="fc-admin-field">
                      <span>危险扩展名</span>
                      <textarea form="fcChannelsForm" name="channel_settings[<?= $cid ?>][blocked_ext]" rows="3" spellcheck="false" placeholder="留空表示不拦截"<?= $useGlobal ? ' disabled' : '' ?>><?= e(implode("\n", $cfg['blocked_ext'])) ?></textarea>
                    </label>
                    <div class="fc-admin-grid is-three fc-channel-rate">
                      <label class="fc-admin-field"><span>短时发送次数</span><input form="fcChannelsForm" type="number" name="channel_settings[<?= $cid ?>][send_count]" min="0" max="1000" value="<?= (int) $cfg['send_count'] ?>"<?= $useGlobal ? ' disabled' : '' ?>></label>
                      <label class="fc-admin-field"><span>短时窗口（秒）</span><input form="fcChannelsForm" type="number" name="channel_settings[<?= $cid ?>][send_window]" min="1" max="1000" value="<?= (int) $cfg['send_window'] ?>"<?= $useGlobal ? ' disabled' : '' ?>></label>
                      <span class="fc-admin-note">0 次 = 不限</span>
                      <label class="fc-admin-field"><span>每分钟发送次数</span><input form="fcChannelsForm" type="number" name="channel_settings[<?= $cid ?>][minute_count]" min="0" max="1000" value="<?= (int) $cfg['minute_count'] ?>"<?= $useGlobal ? ' disabled' : '' ?>></label>
                      <label class="fc-admin-field"><span>分钟窗口（秒）</span><input form="fcChannelsForm" type="number" name="channel_settings[<?= $cid ?>][minute_window]" min="1" max="1000" value="<?= (int) $cfg['minute_window'] ?>"<?= $useGlobal ? ' disabled' : '' ?>></label>
                      <span class="fc-admin-note">0 次 = 不限</span>
                      <label class="fc-admin-field"><span>上传次数</span><input form="fcChannelsForm" type="number" name="channel_settings[<?= $cid ?>][upload_count]" min="0" max="1000" value="<?= (int) $cfg['upload_count'] ?>"<?= $useGlobal ? ' disabled' : '' ?>></label>
                      <label class="fc-admin-field"><span>上传窗口（秒）</span><input form="fcChannelsForm" type="number" name="channel_settings[<?= $cid ?>][upload_window]" min="1" max="1000" value="<?= (int) $cfg['upload_window'] ?>"<?= $useGlobal ? ' disabled' : '' ?>></label>
                      <span class="fc-admin-note">0 次 = 不限</span>
                    </div>
                  </div>
                </div>
              </details>
            <?php endforeach; ?>
          <?php endif; ?>
          <div class="fc-admin-actions">
            <button class="fc-admin-primary" type="submit" form="fcChannelsForm">保存分频道设置</button>
          </div>
        </div>
        <form class="fc-admin-inline" method="post" action="<?= e($admin_url) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="channels_defaults">
          <button class="fc-admin-ghost" type="submit">全部频道改为使用全局</button>
        </form>
      </section>

        </div>
        <aside class="fc-admin-side-col">
      <form class="fc-admin-card" method="post" action="<?= e($admin_url) ?>" autocomplete="off">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="password">
        <div class="fc-admin-card-head">
          <h2>修改管理密码</h2>
          <span>至少 8 位，修改后立即生效</span>
        </div>
        <div class="fc-admin-grid">
          <label class="fc-admin-field"><span>新密码</span><input type="password" name="new_password" minlength="8" required autocomplete="new-password"></label>
          <label class="fc-admin-field"><span>确认新密码</span><input type="password" name="confirm_password" minlength="8" required autocomplete="new-password"></label>
        </div>
        <div class="fc-admin-actions"><button class="fc-admin-primary" type="submit">更新密码</button></div>
      </form>

          <section class="fc-admin-card fc-admin-note-card">
            <div class="fc-admin-card-head"><h2>运行说明</h2></div>
            <p>设置保存在 <code>store/forum/settings.json</code>，不会写入 FSSHub / FSSOI 的配置库。分频道覆盖保存在频道表里，恢复全局时只清空覆盖。</p>
            <p>附件按下载方式返回；危险扩展名留空表示不拦截。上传采用临时分片，单个文件上限由这里控制，不再受 php.ini 的 <code>upload_max_filesize</code> 整文件限制；分片合并完成后会删除临时目录。</p>
            <p>管理密码与登录版 InitUser 共用，修改后请同步记录。</p>
          </section>
        </aside>
      </div>
        <?php endif; ?>
  </main>
</div>
<script>
(function () {
  var btn = document.getElementById('adminMode');
  if (!btn) return;
  btn.addEventListener('click', function () {
    var cur = document.documentElement.getAttribute('data-mode') || 'auto';
    var dark = cur === 'dark';
    if (cur === 'auto' && window.matchMedia) dark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    var next = dark ? 'light' : 'dark';
    document.documentElement.setAttribute('data-mode', next);
    try { localStorage.setItem('fssforum-mode', next); } catch (e) {}
  });
})();
(function () {
  var tabs = document.querySelectorAll('[data-admin-tab]');
  var panels = document.querySelectorAll('[data-admin-panel]');
  function show(name, remember) {
    var found = false;
    for (var i = 0; i < tabs.length; i++) {
      var on = tabs[i].getAttribute('data-admin-tab') === name;
      tabs[i].classList.toggle('is-active', on);
      tabs[i].setAttribute('aria-selected', on ? 'true' : 'false');
      if (on) found = true;
    }
    if (!found) return;
    for (var j = 0; j < panels.length; j++) {
      var active = panels[j].getAttribute('data-admin-panel') === name;
      panels[j].classList.toggle('is-active', active);
      panels[j].hidden = !active;
    }
    if (remember && history.replaceState) history.replaceState(null, '', '#tab-' + name);
  }
  for (var i = 0; i < tabs.length; i++) {
    (function (tab) {
      tab.addEventListener('click', function () { show(tab.getAttribute('data-admin-tab'), true); });
    })(tabs[i]);
  }
  var hash = (location.hash || '').replace(/^#tab-/, '');
  if (hash && document.querySelector('[data-admin-tab="' + hash + '"]')) show(hash, false);
})();
(function () {
  var form = document.getElementById('fcChannelsForm');
  if (!form) return;
  function sync(box) {
    var use = box.querySelector('.fc-use-global');
    var enabled = box.querySelector('.fc-channel-enabled');
    var fields = box.querySelector('.fc-channel-fields');
    var state = box.querySelector('.fc-admin-channel-state');
    if (!use || !enabled || !fields || !state) return;
    var locked = use.checked;
    var inputs = fields.querySelectorAll('input, select, textarea');
    for (var i = 0; i < inputs.length; i++) inputs[i].disabled = locked;
    enabled.disabled = locked;
    fields.classList.toggle('is-disabled', locked);
    state.textContent = locked ? '使用全局' : '单独设置';
  }
  var boxes = document.querySelectorAll('.fc-admin-channel');
  for (var i = 0; i < boxes.length; i++) {
    (function (box) {
      var use = box.querySelector('.fc-use-global');
      if (use) use.addEventListener('change', function () { sync(box); });
      sync(box);
    })(boxes[i]);
  }
})();
</script>
</body>
</html>
