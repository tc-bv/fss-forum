<?php
$__mode = isset($ND_UI['mode']) ? (string) $ND_UI['mode'] : 'auto';
if (!in_array($__mode, array('auto', 'light', 'dark'), true)) {
    $__mode = 'auto';
}
$__csrf = isset($csrf) ? (string) $csrf : '';
$__guest = isset($guest_token) ? (string) $guest_token : '';
$__guestCode = isset($guest_code) ? (string) $guest_code : '';
$__maxBody = isset($max_body) ? (int) $max_body : (defined('ND_FORUM_MAX_BODY') ? (int) ND_FORUM_MAX_BODY : 5000);
$__maxFile = isset($file_max_mb) ? (int) $file_max_mb : (defined('ND_FORUM_FILE_MB') ? (int) ND_FORUM_FILE_MB : 64);
$__side = isset($sidebar) && is_array($sidebar) ? $sidebar : array('images' => array(), 'files' => array(), 'stats' => array());
$__stats = isset($__side['stats']) && is_array($__side['stats']) ? $__side['stats'] : array();
$__profile = isset($profile) && is_array($profile) ? $profile : array();
$__profileName = isset($__profile['name']) ? (string) $__profile['name'] : '';
$__profileSign = isset($__profile['signature']) ? (string) $__profile['signature'] : '';
$__profileDefault = isset($__profile['default_name']) ? (string) $__profile['default_name'] : '';
$__profileCustom = isset($__profile['custom_name']) ? (string) $__profile['custom_name'] : '';
$__profileCustomSign = isset($__profile['custom_signature']) ? (string) $__profile['custom_signature'] : '';
$__channel = isset($channel) && is_array($channel) ? $channel : array('id' => 1, 'slug' => 'main', 'name' => '大厅', 'has_password' => false, 'secure' => 0, 'message_count' => 0);
$__channelId = (int) $__channel['id'];
$__channelName = (string) $__channel['name'];
$__channelSlug = (string) $__channel['slug'];
$__channelSecure = !empty($__channel['secure']);
$__channelLocked = !empty($channel_locked);
$__channelToken = isset($channel_token) ? (string) $channel_token : '';
$__channels = isset($channels) && is_array($channels) ? $channels : array();
$__channelHome = isset($channel_home_url) ? (string) $channel_home_url : url('home');
?>
<!doctype html>
<html lang="zh-CN" data-theme="forum" data-mode="<?= e($__mode) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="color-scheme" content="light dark">
<title><?= e(isset($title) ? $title : 'FSSForum') ?></title>
<meta name="description" content="FSSForum：不用注册的公开聊天频道。">
<link rel="icon" href="<?= e(ND_BASE_URL) ?>static/img/favicon-forum.svg" type="image/svg+xml">
<script>
(function () {
  try {
    var m = localStorage.getItem('fssforum-mode');
    if (m === 'light' || m === 'dark') document.documentElement.setAttribute('data-mode', m);
  } catch (e) {}
})();
</script>
<link rel="stylesheet" href="<?= e(ND_BASE_URL) ?>static/css/base.css?v=20261220">
<link rel="stylesheet" href="<?= e(ND_BASE_URL) ?>static/css/theme-forum.css?v=20261225a">
</head>
<body class="fc-body">
<div class="fc-app" id="fcApp"
     data-last="<?= (int) $last_id ?>"
     data-last-event="<?= (int) $last_event ?>"
     data-send-url="<?= e(url('api/fchat/send')) ?>"
     data-poll-url="<?= e(url('api/fchat/poll')) ?>"
     data-upload-url="<?= e(url('api/fchat/upload')) ?>"
     data-delete-url="<?= e(url('api/fchat/delete')) ?>"
     data-search-url="<?= e(isset($search_url) ? $search_url : url('api/fchat/search')) ?>"
     data-sidebar-url="<?= e(isset($sidebar_url) ? $sidebar_url : url('api/fchat/sidebar')) ?>"
     data-around-url="<?= e(isset($around_url) ? $around_url : url('api/fchat/around')) ?>"
     data-csrf="<?= e($__csrf) ?>"
     data-guest="<?= e($__guest) ?>"
     data-guest-code="<?= e($__guestCode) ?>"
     data-ws="<?= e(isset($ws_url) ? $ws_url : '') ?>"
     data-max-body="<?= $__maxBody ?>"
     data-max-file="<?= $__maxFile ?>"
     data-max-chunk="<?= (int) fchat_upload_chunk_size() ?>"
     data-profile-url="<?= e(isset($profile_url) ? $profile_url : url('api/fchat/profile')) ?>"
     data-profile-name="<?= e($__profileCustom !== '' ? $__profileCustom : $__profileDefault) ?>"
     data-profile-signature="<?= e($__profileCustomSign) ?>"
     data-profile-default="<?= e($__profileDefault) ?>"
     data-channel-id="<?= $__channelId ?>"
     data-channel-slug="<?= e($__channelSlug) ?>"
     data-channel-name="<?= e($__channelName) ?>"
     data-channel-token="<?= e($__channelToken) ?>"
     data-channel-locked="<?= $__channelLocked ? 1 : 0 ?>"
     data-channel-secure="<?= $__channelSecure ? 1 : 0 ?>"
     data-secure-salt="<?= e(isset($__channel['secure_salt']) ? $__channel['secure_salt'] : '') ?>"
     data-secure-iter="<?= (int) (isset($__channel['secure_iter']) ? $__channel['secure_iter'] : 0) ?>"
     data-channel-home="<?= e($__channelHome) ?>"
     data-channels-url="<?= e(isset($channels_url) ? $channels_url : url('api/fchat/channels')) ?>"
     data-channel-create-url="<?= e(isset($channel_create_url) ? $channel_create_url : url('api/fchat/channel-create')) ?>"
     data-channel-unlock-url="<?= e(isset($channel_unlock_url) ? $channel_unlock_url : url('api/fchat/channel-unlock')) ?>">

  <header class="fc-top">
    <button class="fc-top-icon fc-channels-toggle" type="button" id="fcChannelsToggle" title="频道列表" aria-label="展开频道列表" aria-expanded="true"><?= icon('menu', 18) ?></button>
    <div class="fc-brand">
      <span class="fc-mark" aria-hidden="true">F</span>
      <span class="fc-brand-copy">
        <b><?= e(ND_PRODUCT) ?></b>
        <span>匿名频道</span>
      </span>
    </div>
    <div class="fc-channel">
      <b># <?= e($__channelName) ?></b>
      <span><?= $__channelSecure ? '安全频道 · 浏览器端加密' : ($__channel['has_password'] ? '密码频道' : '公开频道') ?> · 不用注册 · IP 公开</span>
    </div>
    <div class="fc-top-actions">
      <span class="fc-live" id="fcLive" data-state="<?= $__channelLocked ? 'locked' : 'polling' ?>"><i aria-hidden="true"></i><span><?= $__channelLocked ? '密码频道' : '连接中' ?></span></span>
      <span class="fc-stat" title="频道内现存消息"><b id="fcTotal"><?= (int) $message_count ?></b> 条</span>
      <?php if (!$__channelLocked): ?>
      <button class="fc-top-icon" type="button" id="fcProfile" title="设置用户名和签名" aria-label="设置用户名和签名"><?= icon('user', 17) ?></button>
      <?php endif; ?>
      <a class="fc-top-icon" href="<?= e(isset($admin_url) ? $admin_url : url('admin')) ?>" title="频道管理" aria-label="频道管理"><?= icon('lock', 17) ?></a>
      <button class="fc-top-icon fc-mode" type="button" id="fcMode" title="切换明暗" aria-label="切换明暗">
        <span class="fc-mode-light" aria-hidden="true"><?= icon('sun', 17) ?></span>
        <span class="fc-mode-dark" aria-hidden="true"><?= icon('moon', 17) ?></span>
      </button>
      <?php if (!$__channelLocked): ?>
      <button class="fc-top-icon fc-side-toggle" type="button" id="fcSideToggle" title="频道资料" aria-label="打开频道资料" aria-expanded="false"><?= icon('list', 18) ?></button>
      <?php endif; ?>
    </div>
  </header>

  <div class="fc-shell" id="fcShell">
    <aside class="fc-channels" id="fcChannels" aria-label="频道列表">
      <div class="fc-channels-inner">
        <div class="fc-channels-head">
          <div><p>频道</p><b>所有频道</b></div>
          <button class="fc-channels-create" type="button" id="fcChannelCreate" title="新建频道" aria-label="新建频道"><?= icon('plus', 17) ?></button>
        </div>
        <div class="fc-channel-list" id="fcChannelList">
          <?php foreach ($__channels as $__c): ?>
            <?php $__isCurrent = (int) $__c['id'] === $__channelId; ?>
            <a class="fc-channel-row<?= $__isCurrent ? ' is-current' : '' ?>" href="<?= e($__c['url']) ?>"<?= $__isCurrent ? ' aria-current="page"' : '' ?> data-channel-id="<?= (int) $__c['id'] ?>">
              <span class="fc-channel-avatar" aria-hidden="true">#</span>
              <span class="fc-channel-row-copy">
                <b><?= e($__c['name']) ?></b>
                <small><?= (int) $__c['message_count'] > 0 ? (int) $__c['message_count'] . ' 条消息' : '还没有消息' ?></small>
              </span>
              <?php if (!empty($__c['secure'])): ?>
                <span class="fc-channel-row-key fc-channel-row-secure" title="安全频道：消息和文件在浏览器里加密" aria-label="安全频道"><?= icon('shield', 13) ?></span>
              <?php elseif (!empty($__c['has_password'])): ?>
                <span class="fc-channel-row-key" aria-hidden="true"><?= icon('lock', 13) ?></span>
              <?php endif; ?>
            </a>
          <?php endforeach; ?>
        </div>
        <div class="fc-channels-foot">
          <span>普通频道密码可留空；安全频道必须设密码</span>
          <button type="button" id="fcChannelCreateFoot">新建频道</button>
        </div>
      </div>
    </aside>
    <main class="fc-main">
      <?php if ($__channelLocked): ?>
      <div class="fc-locked" id="fcLocked">
        <form class="fc-locked-card" id="fcUnlockForm">
          <span class="fc-locked-mark" aria-hidden="true"><?= icon('lock', 26) ?></span>
          <p class="fc-side-kicker"><?= $__channelSecure ? '安全频道' : '密码频道' ?></p>
          <h2># <?= e($__channelName) ?></h2>
          <p class="fc-locked-copy"><?= $__channelSecure ? '这个安全频道需要密码。密码同时用于解锁频道和在浏览器里派生解密密钥；消息、图片和文件在浏览器里加密后才上传，服务端只保存密文。' : '这个频道设置了访问密码。输入频道密码后即可进入，和创建者没有群主或管理员关系。' ?></p>
          <label class="fc-profile-field">
            <span>频道密码</span>
            <input type="password" id="fcUnlockPassword" name="password" autocomplete="current-password" maxlength="64" placeholder="输入频道密码" required>
          </label>
          <p class="fc-profile-error" id="fcUnlockError" hidden></p>
          <div class="fc-locked-actions">
            <a class="fc-modal-cancel" href="<?= e(url('home')) ?>">回大厅</a>
            <button type="submit" class="fc-modal-ok" id="fcUnlockSubmit">进入频道</button>
          </div>
        </form>
      </div>
      <?php else: ?>
      <div class="fc-stream" id="fcStream">
        <div class="fc-stream-inner">
          <div class="fc-intro">
            <span class="fc-intro-badge"><?= $__channelSecure ? '安全频道' : ($__channel['has_password'] ? '密码频道' : '公开频道') ?></span>
            <p><?= $__channelSecure ? '这个安全频道已经解锁，可以说话；消息和文件在浏览器里用 AES-256-GCM 加密后才发送，服务端只保存密文，屏幕上仍显示明文。消息旁的 IP 会公开；刷新标签页后需要重新输入密码。' : ($__channel['has_password'] ? '这个频道已经解锁，可以说话；消息旁的 IP 会公开显示。请勿发送身份证、住址、电话等隐私信息。' : '任何人打开就能说话，消息旁的 IP 会公开显示。请勿发送身份证、住址、电话等隐私信息。') ?></p>
            <p class="fc-intro-meta"><span>今日 <b id="fcToday"><?= (int) $today_count ?></b> 条</span><span>Enter 发送</span><span>Shift + Enter 换行</span><span>单条上限 <b><?= $__maxBody ?></b> 字</span></p>
          </div>

          <?php if ($error !== ''): ?>
            <div class="fc-error" role="alert"><?= e($error) ?></div>
          <?php endif; ?>

          <div class="fc-older-wrap" id="fcOlderWrap"<?= !empty($has_older) ? '' : ' hidden' ?>>
            <button class="fc-older" type="button" id="fcOlder" data-before="<?= $messages ? (int) $messages[0]['id'] : 0 ?>">加载更早的消息</button>
          </div>

          <div class="fc-list" id="fcList">
            <?php if ($__channelSecure && !$messages): ?>
              <div class="fc-secure-loading" id="fcSecureLoading"><span class="fc-secure-spinner" aria-hidden="true"></span><b>正在用浏览器密钥解密消息…</b></div>
            <?php endif; ?>
            <?php if (!$messages): ?>
              <div class="fc-empty" id="fcEmpty">
                <span class="fc-empty-mark" aria-hidden="true">#</span>
                <b>频道里还很安静</b>
                <span>不用注册，发第一条就好。</span>
              </div>
            <?php else: ?>
              <?php foreach ($messages as $m): ?>
                <?php include ND_ROOT . '/views/forum_chat_message.php'; ?>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
          <div class="fc-stream-tail" id="fcStreamTail"></div>
        </div>
      </div>

      <div class="fc-jump" id="fcJump" hidden><button type="button" id="fcJumpBtn">有新消息，回到最新</button></div>

      <div class="fc-dock">
        <form class="fc-composer" id="fcForm" method="post" action="<?= e($__channelHome) ?>" enctype="multipart/form-data">
          <input type="hidden" name="_csrf" value="<?= e($__csrf) ?>">
          <input type="hidden" name="reply_to" value="0" id="fcReplyTo">
          <div class="fc-reply-bar" id="fcReplyBar" hidden>
            <span class="fc-reply-line" aria-hidden="true"></span>
            <span class="fc-reply-copy"><b id="fcReplyName">回复</b><span id="fcReplyText"></span></span>
            <button class="fc-reply-cancel" type="button" id="fcReplyCancel" title="取消回复" aria-label="取消回复"><?= icon('x', 15) ?></button>
          </div>
          <div class="fc-attach-bar" id="fcAttachBar" hidden>
            <div class="fc-attach-preview" id="fcAttachPreview"></div>
            <button class="fc-attach-remove" type="button" id="fcAttachRemove" title="移除附件" aria-label="移除附件"><?= icon('x', 15) ?></button>
          </div>
          <div class="fc-compose-row">
            <textarea id="fcBody" name="body" rows="1" maxlength="<?= $__maxBody ?>" placeholder="发消息到 #<?= e($__channelName) ?>…" aria-label="消息内容"></textarea>
            <div class="fc-compose-tools">
              <button class="fc-icon-btn" type="button" id="fcEmoji" title="表情" aria-label="插入表情" aria-expanded="false">☺</button>
              <button class="fc-icon-btn" type="button" id="fcAttach" title="发送文件或图片" aria-label="发送文件或图片"><?= icon('plus', 20) ?></button>
              <input type="file" id="fcFile" name="file" hidden>
              <button class="fc-send" type="submit" id="fcSend" title="发送"><?= icon('send', 17) ?><span>发送</span></button>
            </div>
          </div>
          <div class="fc-emoji-panel" id="fcEmojiPanel" hidden aria-label="常用表情">
            <?php foreach (array('😀','😄','😁','😂','🤣','😊','😍','😘','😎','🤔','😅','😭','😡','🥳','😴','👍','👎','👏','🙏','💪','🤝','🎉','🔥','❤️','💔','⭐','🌙','☀️','🍺','🍜','🐱','🐶') as $__emoji): ?>
              <button type="button" data-fc-emoji="<?= e($__emoji) ?>" aria-label="<?= e($__emoji) ?>"><?= e($__emoji) ?></button>
            <?php endforeach; ?>
          </div>
          <div class="fc-compose-foot">
            <span class="fc-compose-identity">
              <button class="fc-identity" type="button" id="fcIdentity" title="修改用户名和签名"><?= e($__profileCustom !== '' ? $__profileCustom : $__profileDefault) ?></button>
              <span class="fc-status" id="fcStatus">公开可见，请友善发言</span>
            </span>
            <span class="fc-counter"><span id="fcCount">0</span> / <?= $__maxBody ?></span>
          </div>
          <div class="fc-drop-hint" id="fcDropHint">松手发送文件</div>
        </form>
      </div>
      <?php endif; ?>
    </main>

    <?php if (!$__channelLocked): ?>
    <aside class="fc-side" id="fcSide" aria-label="频道资料">
      <div class="fc-side-inner">
        <header class="fc-side-head">
          <div>
            <p class="fc-side-kicker">频道资料</p>
            <h2># <?= e($__channelName) ?></h2>
          </div>
          <button class="fc-side-close" type="button" id="fcSideClose" title="收起" aria-label="收起频道资料"><?= icon('x', 18) ?></button>
        </header>
        <div class="fc-side-stats">
          <div><b id="fcSideTotal"><?= (int) (isset($__stats['messages']) ? $__stats['messages'] : $message_count) ?></b><span>消息</span></div>
          <div><b id="fcSideMedia"><?= (int) (isset($__stats['images']) ? $__stats['images'] : count($__side['images'])) ?></b><span>图片</span></div>
          <div><b id="fcSideFiles"><?= (int) (isset($__stats['files']) ? $__stats['files'] : count($__side['files'])) ?></b><span>文件</span></div>
          <div><b id="fcSideBytes"><?= e(isset($__stats['bytes_text']) ? $__stats['bytes_text'] : '—') ?></b><span>占用</span></div>
        </div>
        <div class="fc-side-tabs" role="tablist">
          <button class="fc-side-tab is-active" type="button" data-fc-tab="media" role="tab" aria-selected="true">媒体</button>
          <button class="fc-side-tab" type="button" data-fc-tab="files" role="tab" aria-selected="false">文件</button>
          <button class="fc-side-tab" type="button" data-fc-tab="search" role="tab" aria-selected="false">搜索</button>
        </div>
        <div class="fc-side-body">
          <section class="fc-side-panel is-active" data-fc-panel="media">
            <div class="fc-media-grid" id="fcMediaGrid">
              <?php foreach ($__side['images'] as $__img): ?>
                <?php $__a = $__img['attachment']; ?>
                <button class="fc-media-item" type="button" data-fc-lightbox="<?= e($__a['url']) ?>" data-fc-goto="<?= (int) $__img['message_id'] ?>" title="<?= e($__a['name']) ?>">
                  <img src="<?= e($__a['thumb'] !== '' ? $__a['thumb'] : $__a['url']) ?>" alt="<?= e($__a['name']) ?>" loading="lazy" decoding="async">
                  <span><?= e(isset($__img['name']) && $__img['name'] !== '' ? $__img['name'] : $__img['guest']) ?></span>
                </button>
              <?php endforeach; ?>
              <?php if (!$__side['images']): ?><p class="fc-side-empty">还没有图片。</p><?php endif; ?>
            </div>
          </section>
          <section class="fc-side-panel" data-fc-panel="files">
            <div class="fc-side-files" id="fcFileList">
              <?php foreach ($__side['files'] as $__f): ?>
                <?php $__a = $__f['attachment']; ?>
                <a class="fc-side-file" href="<?= e($__a['download']) ?>" data-fc-goto="<?= (int) $__f['message_id'] ?>" title="<?= e($__a['name']) ?>">
                  <span class="fc-side-file-icon"><?= icon('file', 17) ?></span>
                  <span class="fc-side-file-copy"><b><?= e($__a['name']) ?></b><span><?= e(isset($__f['name']) && $__f['name'] !== '' ? $__f['name'] : $__f['guest']) ?> · <?= e($__a['size_text']) ?> · <?= e($__f['created_ago']) ?></span></span>
                </a>
              <?php endforeach; ?>
              <?php if (!$__side['files']): ?><p class="fc-side-empty">还没有文件。</p><?php endif; ?>
            </div>
          </section>
          <section class="fc-side-panel" data-fc-panel="search">
            <form class="fc-search" id="fcSearchForm" role="search">
              <label class="fc-search-box">
                <?= icon('search', 16) ?>
                <input type="search" id="fcSearchInput" placeholder="搜正文、IP 或文件名" autocomplete="off" enterkeyhint="search">
              </label>
            </form>
            <p class="fc-search-hint" id="fcSearchHint">输入关键词后按 Enter，点结果可定位到原消息。</p>
            <div class="fc-search-results" id="fcSearchResults"></div>
          </section>
        </div>
      </div>
    </aside>
    <div class="fc-side-mask" id="fcSideMask" hidden></div>
    <?php endif; ?>
    <div class="fc-channels-mask" id="fcChannelsMask" hidden></div>
  </div>
</div>

<div class="fc-lightbox" id="fcLightbox" hidden>
  <button type="button" class="fc-lightbox-close" id="fcLightboxClose" aria-label="关闭"><?= icon('x', 22) ?></button>
  <img src="" alt="">
</div>

<div class="fc-modal" id="fcModal" hidden>
  <div class="fc-modal-card" role="dialog" aria-modal="true" aria-labelledby="fcModalTitle">
    <h3 id="fcModalTitle">确认</h3>
    <p id="fcModalText"></p>
    <div class="fc-modal-actions">
      <button type="button" class="fc-modal-cancel" id="fcModalCancel">取消</button>
      <button type="button" class="fc-modal-ok" id="fcModalOk">确定</button>
    </div>
  </div>
</div>

<div class="fc-modal fc-profile-modal" id="fcProfileModal" hidden>
  <form class="fc-modal-card fc-profile-card" id="fcProfileForm" role="dialog" aria-modal="true" aria-labelledby="fcProfileTitle">
    <h3 id="fcProfileTitle">你的资料</h3>
    <p>用户名默认是 IP 的十六进制，留空即使用默认名。签名会显示在你的每条消息下面。</p>
    <label class="fc-profile-field">
      <span>用户名</span>
      <input type="text" id="fcProfileName" name="name" maxlength="20" autocomplete="nickname" placeholder="<?= e($__profileDefault) ?>" value="<?= e($__profileCustom) ?>">
    </label>
    <label class="fc-profile-field">
      <span>签名</span>
      <input type="text" id="fcProfileSignature" name="signature" maxlength="80" autocomplete="off" placeholder="一句话介绍自己" value="<?= e($__profileCustomSign) ?>">
    </label>
    <p class="fc-profile-error" id="fcProfileError" hidden></p>
    <div class="fc-modal-actions">
      <button type="button" class="fc-modal-cancel" id="fcProfileCancel">取消</button>
      <button type="submit" class="fc-modal-ok" id="fcProfileSave">保存</button>
    </div>
  </form>
</div>

<div class="fc-modal fc-channel-modal" id="fcChannelModal" hidden>
  <form class="fc-modal-card fc-channel-card" id="fcChannelForm" role="dialog" aria-modal="true" aria-labelledby="fcChannelTitle">
    <h3 id="fcChannelTitle">新建频道</h3>
    <p>频道是匿名的，普通频道的进群密码可以留空；安全频道必须设置密码；消息和文件会在浏览器里加密，服务端只保存密文。没有群主、管理员或成员列表。</p>
    <label class="fc-profile-field">
      <span>频道名</span>
      <input type="text" id="fcChannelName" name="name" maxlength="24" autocomplete="off" placeholder="例如 深夜闲聊" required>
    </label>
    <label class="fc-profile-field">
      <span id="fcChannelPasswordLabel">进群密码（可选）</span>
      <input type="password" id="fcChannelPassword" name="password" maxlength="64" autocomplete="new-password" placeholder="留空就是公开频道；填写则至少 4 位">
      <small class="fc-profile-hint" id="fcChannelPasswordHint">不填密码就是公开频道，任何人打开链接都能直接进入。</small>
    </label>
    <label class="fc-check-field">
      <input type="checkbox" id="fcChannelSecure" name="secure" value="1">
      <span>安全频道（消息和文件在浏览器里 AES-256-GCM 加密）</span>
    </label>
    <small class="fc-profile-hint fc-check-hint">默认关闭。开启后必须设置进群密码；消息和文件先在你的浏览器里加密再上传，界面仍显示明文。</small>
    <p class="fc-profile-error" id="fcChannelError" hidden></p>
    <div class="fc-modal-actions">
      <button type="button" class="fc-modal-cancel" id="fcChannelCancel">取消</button>
      <button type="submit" class="fc-modal-ok" id="fcChannelSubmit">创建并进入</button>
    </div>
  </form>
</div>

<div class="fc-modal fc-keygate" id="fcSecureGate" hidden>
  <form class="fc-modal-card fc-keygate-card" id="fcSecureGateForm" role="dialog" aria-modal="true" aria-labelledby="fcSecureGateTitle">
    <span class="fc-keygate-mark" aria-hidden="true"><?= icon('shield', 24) ?></span>
    <h3 id="fcSecureGateTitle">安全频道已锁定</h3>
    <p>这个标签页还没有解密密钥。输入频道密码，密钥只保留在当前标签页的会话里，不会发送给服务器；刷新标签页或关闭后需要重新输入。</p>
    <label class="fc-profile-field">
      <span>频道密码</span>
      <input type="password" id="fcSecureGatePassword" autocomplete="current-password" maxlength="64" placeholder="输入频道密码" required>
    </label>
    <p class="fc-profile-error" id="fcSecureGateError" hidden></p>
    <div class="fc-modal-actions">
      <a class="fc-modal-cancel" href="<?= e(url('home')) ?>">回大厅</a>
      <button type="submit" class="fc-modal-ok" id="fcSecureGateSubmit">解锁并解密</button>
    </div>
  </form>
</div>

<noscript><div class="fc-noscript">需要启用 JavaScript 才能实时收发消息。</div></noscript>
<script>if (typeof globalThis === 'undefined') { window.globalThis = window; }</script>
<script src="<?= e(ND_BASE_URL) ?>static/vendor/noble/noble-ciphers-hashes.min.js?v=20261225a" defer></script>
<script src="<?= e(ND_BASE_URL) ?>static/js/forum_crypto.js?v=20261220b" defer></script>
<script src="<?= e(ND_BASE_URL) ?>static/js/forum_chat.js?v=20261220b" defer></script>
</body>
</html>
