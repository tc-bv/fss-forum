(function () {
  'use strict';

  var app = document.getElementById('fcApp');
  if (!app) return;

  var stream = document.getElementById('fcStream');
  var list = document.getElementById('fcList');
  var olderWrap = document.getElementById('fcOlderWrap');
  var olderBtn = document.getElementById('fcOlder');
  var jumpEl = document.getElementById('fcJump');
  var jumpBtn = document.getElementById('fcJumpBtn');
  var form = document.getElementById('fcForm');
  var bodyEl = document.getElementById('fcBody');
  var sendBtn = document.getElementById('fcSend');
  var emojiBtn = document.getElementById('fcEmoji');
  var emojiPanel = document.getElementById('fcEmojiPanel');
  var statusEl = document.getElementById('fcStatus');
  var countEl = document.getElementById('fcCount');
  var totalEl = document.getElementById('fcTotal');
  var todayEl = document.getElementById('fcToday');
  var liveEl = document.getElementById('fcLive');
  var modeBtn = document.getElementById('fcMode');
  var fileInput = document.getElementById('fcFile');
  var attachBtn = document.getElementById('fcAttach');
  var attachBar = document.getElementById('fcAttachBar');
  var attachPreview = document.getElementById('fcAttachPreview');
  var attachRemove = document.getElementById('fcAttachRemove');
  var replyBar = document.getElementById('fcReplyBar');
  var replyName = document.getElementById('fcReplyName');
  var replyText = document.getElementById('fcReplyText');
  var replyCancel = document.getElementById('fcReplyCancel');
  var replyInput = document.getElementById('fcReplyTo');
  var side = document.getElementById('fcSide');
  var sideToggle = document.getElementById('fcSideToggle');
  var sideClose = document.getElementById('fcSideClose');
  var sideMask = document.getElementById('fcSideMask');
  var mediaGrid = document.getElementById('fcMediaGrid');
  var fileList = document.getElementById('fcFileList');
  var sideTotal = document.getElementById('fcSideTotal');
  var sideMedia = document.getElementById('fcSideMedia');
  var sideFiles = document.getElementById('fcSideFiles');
  var sideBytes = document.getElementById('fcSideBytes');
  var searchForm = document.getElementById('fcSearchForm');
  var searchInput = document.getElementById('fcSearchInput');
  var searchHint = document.getElementById('fcSearchHint');
  var searchResults = document.getElementById('fcSearchResults');
  var lightbox = document.getElementById('fcLightbox');
  var lightboxImg = lightbox ? lightbox.querySelector('img') : null;
  var lightboxClose = document.getElementById('fcLightboxClose');
  var modal = document.getElementById('fcModal');
  var modalTitle = document.getElementById('fcModalTitle');
  var modalText = document.getElementById('fcModalText');
  var modalOk = document.getElementById('fcModalOk');
  var modalCancel = document.getElementById('fcModalCancel');
  var profileBtn = document.getElementById('fcProfile');
  var profileModal = document.getElementById('fcProfileModal');
  var profileForm = document.getElementById('fcProfileForm');
  var profileNameInput = document.getElementById('fcProfileName');
  var profileSignInput = document.getElementById('fcProfileSignature');
  var profileError = document.getElementById('fcProfileError');
  var profileCancel = document.getElementById('fcProfileCancel');
  var profileSave = document.getElementById('fcProfileSave');
  var channelsEl = document.getElementById('fcChannels');
  var channelsToggle = document.getElementById('fcChannelsToggle');
  var channelsMask = document.getElementById('fcChannelsMask');
  var channelCreateBtn = document.getElementById('fcChannelCreate');
  var channelCreateFoot = document.getElementById('fcChannelCreateFoot');
  var channelModal = document.getElementById('fcChannelModal');
  var channelForm = document.getElementById('fcChannelForm');
  var channelNameInput = document.getElementById('fcChannelName');
  var channelPasswordInput = document.getElementById('fcChannelPassword');
  var channelSecureInput = document.getElementById('fcChannelSecure');
  var channelPasswordHint = document.getElementById('fcChannelPasswordHint');
  var channelPasswordLabel = document.getElementById('fcChannelPasswordLabel');
  var channelError = document.getElementById('fcChannelError');
  var channelCancel = document.getElementById('fcChannelCancel');
  var channelSubmit = document.getElementById('fcChannelSubmit');
  var unlockForm = document.getElementById('fcUnlockForm');
  var unlockPassword = document.getElementById('fcUnlockPassword');
  var unlockError = document.getElementById('fcUnlockError');
  var unlockSubmit = document.getElementById('fcUnlockSubmit');
  var secureGate = document.getElementById('fcSecureGate');
  var secureGateForm = document.getElementById('fcSecureGateForm');
  var secureGatePassword = document.getElementById('fcSecureGatePassword');
  var secureGateError = document.getElementById('fcSecureGateError');
  var secureGateSubmit = document.getElementById('fcSecureGateSubmit');

  var sendUrl = app.getAttribute('data-send-url') || '';
  var pollUrl = app.getAttribute('data-poll-url') || '';
  var uploadUrl = app.getAttribute('data-upload-url') || '';
  var deleteUrl = app.getAttribute('data-delete-url') || '';
  var searchUrl = app.getAttribute('data-search-url') || '';
  var sidebarUrl = app.getAttribute('data-sidebar-url') || '';
  var aroundUrl = app.getAttribute('data-around-url') || '';
  var profileUrl = app.getAttribute('data-profile-url') || '';
  var identityBtn = document.getElementById('fcIdentity');
  var csrf = app.getAttribute('data-csrf') || '';
  var guest = app.getAttribute('data-guest') || '';
  var guestCode = (app.getAttribute('data-guest-code') || '').toUpperCase();
  var maxBody = parseInt(app.getAttribute('data-max-body') || '5000', 10) || 5000;
  var maxFile = parseInt(app.getAttribute('data-max-file') || '64', 10) || 64;
  var maxChunk = parseInt(app.getAttribute('data-max-chunk') || '524288', 10) || 524288;
  var activeUploadId = '';
  var wsUrl = app.getAttribute('data-ws') || '';
  // HTTPS 页面不能连 ws://（混合内容会被浏览器直接拦截）。
  if (wsUrl && location.protocol === 'https:' && /^ws:\/\//i.test(wsUrl)) {
    wsUrl = 'wss://' + wsUrl.replace(/^ws:\/\//i, '');
  }
  // 后台若误存了本机地址，远程访问时改回当前域名，避免连到访客自己的电脑。
  try {
    var wsParsed = new URL(wsUrl);
    var wsLocalHosts = { 'localhost': 1, '127.0.0.1': 1, '::1': 1, '[::1]': 1 };
    if (wsLocalHosts[wsParsed.hostname] && !wsLocalHosts[location.hostname]) {
      wsParsed.hostname = location.hostname;
      if (location.protocol === 'https:') wsParsed.protocol = 'wss:';
      wsUrl = wsParsed.toString();
    }
  } catch (e) {}
  var channelId = parseInt(app.getAttribute('data-channel-id') || '1', 10) || 1;

  function channelTokenKey(id) {
    return 'fssforum-channel-token-' + id;
  }

  function readChannelToken(id) {
    try { return sessionStorage.getItem(channelTokenKey(id)) || ''; } catch (e) { return ''; }
  }

  function saveChannelToken(token, id) {
    id = parseInt(id || channelId, 10) || channelId;
    if (!token) return;
    token = String(token);
    if (id === channelId) channelToken = token;
    try { sessionStorage.setItem(channelTokenKey(id), token); } catch (e) {}
  }

  function rememberChannelToken(data) {
    if (!data || !data.token) return;
    var id = data.channel && data.channel.id ? parseInt(data.channel.id, 10) : channelId;
    saveChannelToken(data.token, id);
  }

  function clearChannelUnlocks() {
    // 只清当前标签页的解锁凭证；关闭标签页后 sessionStorage 也会自动消失。
    try {
      for (var i = sessionStorage.length - 1; i >= 0; i--) {
        var key = sessionStorage.key(i);
        if (key && (key.indexOf('fssforum-channel-token-') === 0 || key.indexOf('fssforum-secure-key-') === 0)) {
          sessionStorage.removeItem(key);
        }
      }
    } catch (e) {}
    // 清掉旧版本留在 localStorage 里的长期令牌/密钥，避免升级后又被它们解锁。
    try {
      for (var j = localStorage.length - 1; j >= 0; j--) {
        var oldKey = localStorage.key(j);
        if (oldKey && (oldKey.indexOf('fssforum-channel-token-') === 0 || oldKey.indexOf('fssforum-secure-key-') === 0)) {
          localStorage.removeItem(oldKey);
        }
      }
    } catch (e) {}
  }

  function pageWasReloaded() {
    try {
      var nav = performance.getEntriesByType && performance.getEntriesByType('navigation');
      if (nav && nav.length) return nav[0].type === 'reload';
      if (performance.navigation) return performance.navigation.type === 1;
    } catch (e) {}
    return false;
  }

  if (pageWasReloaded() && location.search.indexOf('fct=') === -1) {
    clearChannelUnlocks();
  }

  function channelUrlWithToken(url, token) {
    if (!token) return url;
    try {
      var next = new URL(url, location.href);
      next.searchParams.set('fct', token);
      return next.pathname + next.search + next.hash;
    } catch (e) {
      return url + (url.indexOf('?') >= 0 ? '&' : '?') + 'fct=' + encodeURIComponent(token);
    }
  }

  var channelSlug = app.getAttribute('data-channel-slug') || 'main';
  var channelName = app.getAttribute('data-channel-name') || '大厅';
  var channelToken = app.getAttribute('data-channel-token') || '';
  var channelLocked = app.getAttribute('data-channel-locked') === '1';
  var channelHome = app.getAttribute('data-channel-home') || '/';

  if (channelToken) {
    saveChannelToken(channelToken, channelId);
    if (location.search.indexOf('fct=') !== -1) {
      try {
        var cleanUrl = new URL(location.href);
        cleanUrl.searchParams.delete('fct');
        history.replaceState(null, '', cleanUrl.pathname + cleanUrl.search + cleanUrl.hash);
      } catch (e) {}
    }
  }
  var channelsUrl = app.getAttribute('data-channels-url') || '';
  var createUrl = app.getAttribute('data-channel-create-url') || '';
  var unlockUrl = app.getAttribute('data-channel-unlock-url') || '';
  var channelSecure = app.getAttribute('data-channel-secure') === '1';
  var secureSalt = app.getAttribute('data-secure-salt') || '';
  var secureIter = parseInt(app.getAttribute('data-secure-iter') || '150000', 10) || 150000;
  var secureKey = null;
  var secureDecryptFailures = 0;
  var secureInitialLoaded = false;
  var secureBlobUrls = {};

  var lastId = parseInt(app.getAttribute('data-last') || '0', 10) || 0;
  var lastEvent = parseInt(app.getAttribute('data-last-event') || '0', 10) || 0;
  var nearBottom = true;
  var sending = false;
  var uploading = false;
  var attach = null;
  var reply = null;
  var pollBusy = false;
  var pollTimer = null;
  var ws = null;
  var wsReady = false;
  var wsCurrentUrl = wsUrl;
  var wsConnectionReady = false;
  var wsFallbackTried = false;
  var wsRetry = 0;
  var wsTimer = null;
  var reconnectTimer = null;
  var statusTimer = null;
  var statusSeq = 0;
  var sidebarTimer = null;
  var aroundMode = false;
  var modalResolve = null;

  if (channelLocked) {
    setLive('locked', '密码频道');
    bindChannelChrome();
    return;
  }

  if (channelSecure) {
    if (!window.FSSCrypto || !window.FSSCrypto.available()) {
      setLive('locked', '无法解密');
      if (secureGate) {
        secureGate.hidden = false;
        if (secureGateError) {
          secureGateError.textContent = '这个浏览器不支持 Web Crypto，安全频道无法解密。';
          secureGateError.hidden = false;
        }
      }
      bindChannelChrome();
      return;
    }
    bindSecureGate();
    secureKey = window.FSSCrypto.getKey(channelId);
    if (!secureKey) {
      setLive('locked', '待解锁');
      bindChannelChrome();
      showSecureGate('');
      return;
    }
  }

  var ICON = {
    reply: '<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 7 4 12l5 5"/><path d="M4 12h10a6 6 0 0 1 6 6v1"/></svg>',
    copy: '<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="11" height="11" rx="2"/><path d="M15 9V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v7a2 2 0 0 0 2 2h3"/></svg>',
    trash: '<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16"/><path d="M9 7V5h6v2"/><path d="M6 7l1 13h10l1-13"/></svg>',
    file: '<svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8Z"/><path d="M14 3v5h5"/></svg>',
    image: '<svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9.5" r="1.5"/><path d="m21 16-4.5-4.5L7 20"/></svg>',
    download: '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v12"/><path d="m7 11 5 5 5-5"/><path d="M4 20h16"/></svg>'
  };

  function esc(value) {
    return String(value == null ? '' : value).replace(/[&<>"']/g, function (ch) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch];
    });
  }

  function $(id) { return document.getElementById(id); }

  function secureTextToHtml(text) {
    return esc(text).replace(/\n/g, '<br>');
  }

  function secureNormalizeItem(item) {
    if (!channelSecure || !item) return Promise.resolve(item);
    var jobs = [];
    var body = String(item.body || '');
    if (body && (item.encrypted || window.FSSCrypto.isEncryptedText(body))) {
      jobs.push(window.FSSCrypto.decryptText(secureKey, body, channelId).then(function (plain) {
        item.body = plain;
        item.body_html = secureTextToHtml(plain);
        item.encrypted = 0;
      }).catch(function () {
        secureDecryptFailures++;
        item.body = '';
        item.body_html = '<span class="fc-decrypt-failed">[这条消息无法解密，密钥可能不匹配]</span>';
        item.encrypted = 0;
      }));
    }
    if (item.reply && String(item.reply.body || '') && (item.reply.encrypted || window.FSSCrypto.isEncryptedText(item.reply.body))) {
      jobs.push(window.FSSCrypto.decryptText(secureKey, item.reply.body, channelId).then(function (plain) {
        item.reply.body = plain;
        item.reply.encrypted = 0;
      }).catch(function () {
        item.reply.body = '[回复无法解密]';
        item.reply.encrypted = 0;
      }));
    }
    if (!jobs.length) return Promise.resolve(item);
    return Promise.all(jobs).then(function () { return item; });
  }

  function secureNormalizeItems(items) {
    if (!channelSecure) return Promise.resolve(items || []);
    var list = items || [];
    return Promise.all(list.map(function (item) {
      return secureNormalizeItem(item).catch(function () { return item; });
    }));
  }

  function secureObjectUrlFor(att) {
    if (!att || !att.id) return Promise.reject(new Error('附件不存在'));
    if (secureBlobUrls[att.id] && secureBlobUrls[att.id].url) return Promise.resolve(secureBlobUrls[att.id].url);
    if (secureBlobUrls[att.id] && secureBlobUrls[att.id].promise) return secureBlobUrls[att.id].promise;
    secureBlobUrls[att.id] = { url: '', promise: null };
    secureBlobUrls[att.id].promise = fetch(att.url, {
      credentials: 'same-origin',
      headers: channelToken ? { 'X-FChannel-Token': channelToken } : {}
    }).then(function (res) {
      if (!res.ok) throw new Error('附件下载失败（' + res.status + '）');
      return res.arrayBuffer();
    }).then(function (buffer) {
      if (!secureKey) throw new Error('这个标签页没有解密密钥');
      return window.FSSCrypto.decryptFile(secureKey, buffer, channelId);
    }).then(function (plain) {
      var blob = new Blob([plain], { type: att.mime || 'application/octet-stream' });
      var url = URL.createObjectURL(blob);
      secureBlobUrls[att.id].url = url;
      return url;
    }).catch(function (err) {
      secureBlobUrls[att.id] = null;
      throw err;
    });
    return secureBlobUrls[att.id].promise;
  }

  function secureImageLoad(att, img, button) {
    if (!att || !img) return;
    img.classList.add('is-secure-loading');
    secureObjectUrlFor(att).then(function (url) {
      img.src = url;
      img.classList.remove('is-secure-loading');
      if (button) button.setAttribute('data-fc-lightbox', url);
    }).catch(function () {
      img.classList.remove('is-secure-loading');
      img.classList.add('is-secure-failed');
      img.alt = '图片无法解密';
      if (button) button.removeAttribute('data-fc-lightbox');
    });
  }

  function secureDownload(att) {
    if (!att) return;
    if (!secureKey) {
      setStatus('这个标签页没有解密密钥，请重新输入频道密码', 'error');
      return;
    }
    setStatus('正在解密文件…', '', true);
    secureObjectUrlFor(att).then(function (url) {
      var a = document.createElement('a');
      a.href = url;
      a.download = att.name || 'file';
      a.rel = 'noopener';
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      setStatus('已解密并开始下载', 'ok');
    }).catch(function (err) {
      setStatus(err.message || '文件解密失败', 'error');
    });
  }

  function bindSecureGate() {
    if (!secureGateForm || secureGateForm.getAttribute('data-bound') === '1') return;
    secureGateForm.setAttribute('data-bound', '1');
    secureGateForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var password = secureGatePassword ? secureGatePassword.value : '';
      if (!password) {
        if (secureGateError) { secureGateError.textContent = '请输入频道密码'; secureGateError.hidden = false; }
        if (secureGatePassword) secureGatePassword.focus();
        return;
      }
      if (!secureSalt) {
        if (secureGateError) { secureGateError.textContent = '频道缺少密钥盐，无法解密'; secureGateError.hidden = false; }
        return;
      }
      if (secureGateSubmit) secureGateSubmit.disabled = true;
      if (secureGateError) secureGateError.hidden = true;
      var verify = unlockUrl
        ? postJSON(unlockUrl, { slug: channelSlug, password: password }).then(function (data) {
            rememberChannelToken(data);
            return data;
          })
        : Promise.resolve(true);
      verify.then(function () {
        return window.FSSCrypto.deriveKey(password, secureSalt, secureIter);
      }).then(function (key) {
        return fetchJSON(pollUrl + '?after=0&event=0' + channelQuery(), { credentials: 'same-origin' }).then(function (data) {
          var list = (data && data.items) || [];
          var probe = null;
          for (var i = 0; i < list.length; i++) {
            if (list[i] && list[i].encrypted && window.FSSCrypto.isEncryptedText(list[i].body)) { probe = list[i]; break; }
          }
          if (!probe) return true;
          return window.FSSCrypto.decryptText(key, probe.body, channelId).then(function () { return true; }).catch(function () {
            throw new Error('密码不对，无法解密这个频道');
          });
        }).then(function () {
          window.FSSCrypto.storeKey(channelId, key);
          window.location.href = channelUrlWithToken(location.href, channelToken);
        });
      }).catch(function (err) {
        if (secureGateSubmit) secureGateSubmit.disabled = false;
        if (secureGateError) {
          secureGateError.textContent = err.message || '密码不对';
          secureGateError.hidden = false;
        }
      });
    });
  }

  function showSecureGate(message) {
    if (!secureGate) return;
    secureGate.hidden = false;
    secureGate.classList.add('is-open');
    if (message && secureGateError) {
      secureGateError.textContent = message;
      secureGateError.hidden = false;
    }
    if (secureGatePassword) setTimeout(function () { secureGatePassword.focus(); }, 80);
  }

  function setStatus(text, kind, hold) {
    if (!statusEl) return;
    statusSeq++;
    var seq = statusSeq;
    statusEl.textContent = text || '';
    statusEl.className = 'fc-status' + (kind ? ' is-' + kind : '');
    if (statusTimer) clearTimeout(statusTimer);
    if (text && !hold) {
      statusTimer = setTimeout(function () {
        if (seq !== statusSeq) return;
        statusEl.textContent = '公开可见，请友善发言';
        statusEl.className = 'fc-status';
      }, 3200);
    }
  }

  function setLive(state, text) {
    if (!liveEl) return;
    liveEl.setAttribute('data-state', state);
    var label = liveEl.querySelector('span');
    if (label) label.textContent = text;
  }

  function isNearBottom() {
    return stream.scrollHeight - stream.scrollTop - stream.clientHeight < 140;
  }

  function scrollBottom(force) {
    if (force || nearBottom) {
      stream.scrollTop = stream.scrollHeight;
      nearBottom = true;
      if (jumpEl) jumpEl.hidden = true;
    }
  }

  function showJump(text) {
    if (!jumpEl || !jumpBtn) return;
    jumpBtn.textContent = text || '有新消息，回到最新';
    jumpEl.hidden = false;
  }

  function syncChannelRow(total) {
    var row = document.querySelector('.fc-channel-row[data-channel-id="' + channelId + '"] small');
    if (!row) return;
    row.textContent = total > 0 ? total + ' 条消息' : '还没有消息';
  }

  function setCounts(total, today) {
    if (totalEl && typeof total === 'number') totalEl.textContent = String(Math.max(0, total));
    if (todayEl && typeof today === 'number') todayEl.textContent = String(Math.max(0, today));
    if (sideTotal && typeof total === 'number') sideTotal.textContent = String(Math.max(0, total));
    if (typeof total === 'number') syncChannelRow(Math.max(0, total));
  }

  function bumpCount(delta) {
    if (totalEl) {
      var total = (parseInt(totalEl.textContent, 10) || 0) + delta;
      totalEl.textContent = String(Math.max(0, total));
      if (sideTotal) sideTotal.textContent = String(Math.max(0, total));
      syncChannelRow(Math.max(0, total));
    }
    if (todayEl) {
      var today = (parseInt(todayEl.textContent, 10) || 0) + delta;
      todayEl.textContent = String(Math.max(0, today));
    }
  }

  function updateCounter() {
    if (!bodyEl) return;
    var length = bodyEl.value.length;
    if (countEl) countEl.textContent = String(length);
    if (countEl) {
      countEl.className = length >= maxBody ? 'fc-counter is-full' : (length > maxBody * 0.85 ? 'fc-counter is-near' : 'fc-counter');
    }
    bodyEl.style.height = 'auto';
    bodyEl.style.height = Math.min(bodyEl.scrollHeight, 180) + 'px';
  }

  function updateSendState() {
    if (sendBtn) sendBtn.disabled = sending || uploading;
  }

  function ensureList() {
    if (list) return list;
    list = document.createElement('div');
    list.id = 'fcList';
    list.className = 'fc-list';
    var tail = $('fcStreamTail');
    if (tail && tail.parentNode) tail.parentNode.insertBefore(list, tail);
    else stream.appendChild(list);
    return list;
  }

  function clearEmpty() {
    var empty = $('fcEmpty');
    if (empty && empty.parentNode) empty.parentNode.removeChild(empty);
    var loading = $('fcSecureLoading');
    if (loading && loading.parentNode) loading.parentNode.removeChild(loading);
  }

  function showEmpty() {
    if (!list) return;
    var loading = $('fcSecureLoading');
    if (loading && loading.parentNode) loading.parentNode.removeChild(loading);
    if (list.querySelector('.fc-msg')) return;
    list.innerHTML = '<div class="fc-empty" id="fcEmpty"><span class="fc-empty-mark" aria-hidden="true">#</span><b>频道里还很安静</b><span>不用注册，发第一条就好。</span></div>';
  }

  function makeFileCard(att) {
    var a = document.createElement('a');
    a.className = 'fc-file';
    a.href = att.download || att.url || '#';
    a.rel = 'noopener';
    if (att.encrypted) {
      a.href = '#';
      a.classList.add('is-secure-file');
      a.addEventListener('click', function (e) {
        e.preventDefault();
        secureDownload(att);
      });
    }
    var ico = document.createElement('span');
    ico.className = 'fc-file-icon';
    ico.innerHTML = att.is_image ? ICON.image : ICON.file;
    a.appendChild(ico);
    var copy = document.createElement('span');
    copy.className = 'fc-file-copy';
    var name = document.createElement('b');
    name.textContent = att.name || 'file';
    var meta = document.createElement('span');
    meta.textContent = (att.size_text || '') + (att.is_image && att.width ? ' · ' + att.width + ' × ' + att.height : '');
    copy.appendChild(name);
    copy.appendChild(meta);
    a.appendChild(copy);
    var down = document.createElement('span');
    down.className = 'fc-file-down';
    down.innerHTML = ICON.download;
    a.appendChild(down);
    return a;
  }

  function makeQuote(p) {
    var rid = parseInt(p.reply_id || 0, 10);
    if (!rid) return null;
    var q = document.createElement('button');
    q.type = 'button';
    q.className = 'fc-quote';
    q.setAttribute('data-fc-goto', String(rid));
    q.title = '跳到原消息';
    var line = document.createElement('span');
    line.className = 'fc-quote-line';
    line.setAttribute('aria-hidden', 'true');
    q.appendChild(line);
    var copy = document.createElement('span');
    copy.className = 'fc-quote-copy';
    var name = document.createElement('b');
    var body = document.createElement('span');
    var r = p.reply;
    if (r) {
      name.textContent = r.name || r.guest || '----';
      if (r.deleted) {
        body.textContent = '原消息已删除';
      } else {
        var text = String(r.body || '').replace(/\s+/g, ' ').trim();
        if (!text && r.attachment) text = '[附件]';
        if (text.length > 80) text = text.slice(0, 80) + '…';
        body.textContent = text || '[消息]';
      }
    } else {
      name.textContent = '原消息';
      body.textContent = '原消息已删除';
    }
    copy.appendChild(name);
    copy.appendChild(body);
    q.appendChild(copy);
    return q;
  }

  function makeTool(action, id, icon, title, danger) {
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'fc-msg-tool' + (danger ? ' is-danger' : '');
    btn.setAttribute(action === 'delete' ? 'data-delete' : 'data-fc-' + action, String(id));
    btn.title = title;
    btn.setAttribute('aria-label', title);
    btn.innerHTML = icon;
    return btn;
  }

  function buildMessage(p) {
    var mine = (p.guest || '').toUpperCase() === guestCode;
    var article = document.createElement('article');
    article.className = 'fc-msg' + (mine ? ' is-mine' : '');
    article.id = 'm' + p.id;
    article.setAttribute('data-id', String(p.id));
    article.setAttribute('data-guest', String(p.guest || '').toUpperCase());
    article.setAttribute('data-created', p.created_at || '');

    var avatar = document.createElement('div');
    avatar.className = 'fc-avatar';
    avatar.style.setProperty('--fc-hue', String(p.avatar_hue || 28));
    avatar.setAttribute('aria-hidden', 'true');
    var initials = document.createElement('span');
    var displayName = p.name || p.guest || '----';
    initials.textContent = Array.from(displayName).slice(0, 4).join('');
    avatar.appendChild(initials);
    article.appendChild(avatar);

    var main = document.createElement('div');
    main.className = 'fc-msg-main';
    var head = document.createElement('header');
    head.className = 'fc-msg-head';

    var guestEl = document.createElement('span');
    guestEl.className = 'fc-guest';
    guestEl.textContent = displayName;
    guestEl.title = '用户名';
    head.appendChild(guestEl);
    if (mine) {
      var you = document.createElement('span');
      you.className = 'fc-you';
      you.textContent = '我';
      head.appendChild(you);
    }
    var ip = document.createElement('span');
    ip.className = 'fc-ip';
    ip.title = '发送来源 IP';
    ip.textContent = 'IP ' + (p.ip || '未知');
    head.appendChild(ip);
    var time = document.createElement('time');
    time.setAttribute('datetime', p.created_at || '');
    time.title = p.created_at || '';
    time.textContent = p.created_ago || '';
    head.appendChild(time);

    var tools = document.createElement('div');
    tools.className = 'fc-msg-tools';
    tools.appendChild(makeTool('reply', p.id, ICON.reply, '回复这条消息'));
    tools.appendChild(makeTool('copy', p.id, ICON.copy, '复制全文'));
    if (mine) tools.appendChild(makeTool('delete', p.id, ICON.trash, '撤回这条消息', true));
    head.appendChild(tools);
    main.appendChild(head);

    if (p.signature) {
      var sign = document.createElement('p');
      sign.className = 'fc-sign';
      sign.textContent = p.signature;
      main.appendChild(sign);
    }

    var quote = makeQuote(p);
    if (quote) main.appendChild(quote);

    if (p.body) {
      var text = document.createElement('div');
      text.className = 'fc-text';
      text.innerHTML = p.body_html || esc(p.body).replace(/\n/g, '<br>');
      main.appendChild(text);
      var raw = document.createElement('div');
      raw.className = 'fc-raw';
      raw.hidden = true;
      raw.textContent = p.body;
      main.appendChild(raw);
    }

    if (p.attachment) {
      var att = p.attachment;
      if (att.is_image) {
        var imageBtn = document.createElement('button');
        imageBtn.type = 'button';
        imageBtn.className = 'fc-image';
        imageBtn.title = att.name || '';
        var img = document.createElement('img');
        img.alt = att.name || '';
        img.loading = 'lazy';
        img.decoding = 'async';
        if (att.encrypted) {
          imageBtn.classList.add('is-secure-image');
          img.src = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==';
        } else {
          imageBtn.setAttribute('data-fc-lightbox', att.url || '');
          img.src = att.thumb || att.url || '';
        }
        if (att.width) img.width = att.width;
        if (att.height) img.height = att.height;
        imageBtn.appendChild(img);
        main.appendChild(imageBtn);
        if (att.encrypted) secureImageLoad(att, img, imageBtn);
      }
      main.appendChild(makeFileCard(att));
    }

    article.appendChild(main);
    return article;
  }

  function appendMessageNow(p, force, noCount) {
    if (!p || !p.id) return false;
    if (document.getElementById('m' + p.id)) {
      lastId = Math.max(lastId, parseInt(p.id, 10) || 0);
      return false;
    }
    var target = ensureList();
    clearEmpty();
    var wasNear = nearBottom;
    target.appendChild(buildMessage(p));
    lastId = Math.max(lastId, parseInt(p.id, 10) || 0);
    if (!noCount) bumpCount(1);
    if (force || wasNear) {
      scrollBottom(true);
    } else if (!aroundMode) {
      showJump('有新消息，回到最新');
    }
    return true;
  }

  function prependMessagesNow(items) {
    if (!items || !items.length) return 0;
    var target = ensureList();
    clearEmpty();
    var beforeHeight = stream.scrollHeight;
    var beforeTop = stream.scrollTop;
    var first = target.firstChild;
    var added = 0;
    for (var i = 0; i < items.length; i++) {
      if (!items[i] || document.getElementById('m' + items[i].id)) continue;
      target.insertBefore(buildMessage(items[i]), first);
      first = target.firstChild;
      added++;
    }
    if (!added) return 0;
    stream.scrollTop = beforeTop + (stream.scrollHeight - beforeHeight);
    var firstEl = target.firstElementChild;
    if (firstEl && olderBtn) olderBtn.setAttribute('data-before', firstEl.getAttribute('data-id') || '0');
    return added;
  }

  function appendMessage(p, force, noCount) {
    if (!channelSecure) return appendMessageNow(p, force, noCount);
    if (!p || !p.id) return false;
    secureNormalizeItem(p).then(function (item) {
      appendMessageNow(item, force, noCount);
    }).catch(function () {
      appendMessageNow(p, force, noCount);
    });
    return true;
  }

  function prependMessages(items) {
    if (!channelSecure) return prependMessagesNow(items);
    secureNormalizeItems(items).then(function (list) {
      prependMessagesNow(list);
    });
    return true;
  }

  function removeMessage(id) {
    var el = document.getElementById('m' + id);
    if (el && el.parentNode) {
      el.parentNode.removeChild(el);
      bumpCount(-1);
      showEmpty();
      return true;
    }
    return false;
  }

  function fetchJSON(url, options) {
    options = options || {};
    var headers = options.headers || {};
    if (channelToken && !headers['X-FChannel-Token']) {
      headers['X-FChannel-Token'] = channelToken;
    }
    options.headers = headers;
    return fetch(url, options).then(function (res) {
      return res.text().then(function (text) {
        var data = null;
        try { data = JSON.parse(text); } catch (e) { data = null; }
        if (!res.ok) {
          var msg = data && data.error ? data.error : '请求失败（' + res.status + '）';
          throw new Error(msg);
        }
        if (!data) throw new Error('服务器返回了无法识别的内容');
        return data;
      });
    });
  }

  function postJSON(url, payload) {
    var data = payload || {};
    if (typeof data.channel === 'undefined') data.channel = channelId;
    if (typeof data.csrf === 'undefined') data.csrf = csrf;
    if (typeof data.guest === 'undefined') data.guest = guest;
    return fetchJSON(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'X-FC-CSRF': csrf
      },
      body: JSON.stringify(data)
    });
  }

  function channelQuery(prefix) {
    return (prefix || '&') + 'channel=' + encodeURIComponent(channelId);
  }

  function markEvents(events) {
    if (!events || !events.length) return;
    for (var i = 0; i < events.length; i++) {
      var ev = events[i];
      lastEvent = Math.max(lastEvent, parseInt(ev.id, 10) || 0);
      if (ev.kind === 'delete') removeMessage(parseInt(ev.message_id, 10) || 0);
    }
  }

  function pollNew() {
    if (pollBusy || !pollUrl) return;
    pollBusy = true;
    fetchJSON(pollUrl + '?after=' + encodeURIComponent(lastId) + '&event=' + encodeURIComponent(lastEvent) + channelQuery(), {
      credentials: 'same-origin'
    }).then(function (data) {
      if (data.items && data.items.length) {
        if (channelSecure) {
          secureNormalizeItems(data.items).then(function (list) {
            var firstLoad = !secureInitialLoaded;
            for (var i = 0; i < list.length; i++) appendMessageNow(list[i], false, firstLoad);
            if (!secureInitialLoaded) {
              secureInitialLoaded = true;
              var first = list[0];
              if (first && olderBtn) olderBtn.setAttribute('data-before', String(first.id));
              if (olderWrap) olderWrap.hidden = !data.has_more;
            }
            if (secureDecryptFailures > 0) {
              // 首屏全部无法解密时，清掉错误密钥并重新显示密钥门。
              var hasMessage = list.some(function (item) { return document.getElementById('m' + item.id); });
              if (!hasMessage) {
                window.FSSCrypto.clearKey(channelId);
                secureKey = null;
                stopPolling();
                bindSecureGate();
                showSecureGate('密钥不匹配，请重新输入频道密码');
              }
            }
            scheduleSidebar();
          });
        } else {
          for (var i = 0; i < data.items.length; i++) appendMessageNow(data.items[i], false);
          scheduleSidebar();
        }
      } else if (channelSecure && !secureInitialLoaded) {
        secureInitialLoaded = true;
        clearEmpty();
        showEmpty();
      }
      markEvents(data.events);
    }).catch(function () {
      // 轮询失败不打扰阅读，WebSocket 或下一次轮询会自动恢复。
    }).then(function () {
      pollBusy = false;
    });
  }

  function startPolling() {
    if (pollTimer) return;
    pollNew();
    pollTimer = setInterval(function () {
      if (!document.hidden && !wsReady) pollNew();
    }, 4000);
  }

  function stopPolling() {
    if (pollTimer) {
      clearInterval(pollTimer);
      pollTimer = null;
    }
  }

  function loadOlder() {
    if (!olderBtn || !pollUrl) return;
    var before = parseInt(olderBtn.getAttribute('data-before') || '0', 10);
    if (before <= 0) return;
    olderBtn.disabled = true;
    olderBtn.textContent = '加载中…';
    fetchJSON(pollUrl + '?before=' + encodeURIComponent(before) + '&event=' + encodeURIComponent(lastEvent) + channelQuery(), {
      credentials: 'same-origin'
    }).then(function (data) {
      if (data.items && data.items.length) prependMessages(data.items);
      if (!data.has_more) {
        if (olderWrap) olderWrap.hidden = true;
      }
      olderBtn.disabled = false;
      olderBtn.textContent = '加载更早的消息';
    }).catch(function (err) {
      olderBtn.disabled = false;
      olderBtn.textContent = '加载更早的消息';
      setStatus(err.message || '加载失败', 'error');
    });
  }

  function renderReplyBar() {
    if (!replyBar || !replyInput) return;
    if (!reply) {
      replyBar.hidden = true;
      replyInput.value = '0';
      return;
    }
    replyBar.hidden = false;
    replyInput.value = String(reply.id);
    if (replyName) replyName.textContent = '回复 ' + (reply.name || ('访客 ' + (reply.guest || '----')));
    if (replyText) replyText.textContent = reply.text || '[消息]';
  }

  function setReply(id) {
    var el = document.getElementById('m' + id);
    if (!el) return;
    var raw = el.querySelector('.fc-raw');
    var text = raw ? raw.textContent : '';
    if (!text) {
      var textEl = el.querySelector('.fc-text');
      text = textEl ? textEl.textContent : '';
    }
    if (!text) {
      var fileEl = el.querySelector('.fc-file-copy b');
      text = fileEl ? '[附件] ' + fileEl.textContent : '[消息]';
    }
    text = String(text).replace(/\s+/g, ' ').trim();
    if (text.length > 70) text = text.slice(0, 70) + '…';
    var nameEl = el.querySelector('.fc-guest');
    reply = {
      id: id,
      guest: el.getAttribute('data-guest') || '----',
      name: nameEl ? nameEl.textContent : '',
      text: text
    };
    renderReplyBar();
    setStatus('正在回复，按 Esc 取消', '', true);
    bodyEl.focus();
  }

  function clearReply() {
    reply = null;
    renderReplyBar();
  }

  function clearComposer() {
    bodyEl.value = '';
    if (attach && attach.previewUrl) {
      try { URL.revokeObjectURL(attach.previewUrl); } catch (e) {}
    }
    attach = null;
    if (fileInput) fileInput.value = '';
    if (attachBar) attachBar.hidden = true;
    if (attachPreview) attachPreview.innerHTML = '';
    clearReply();
    updateCounter();
    bodyEl.focus();
  }

  function renderAttach() {
    if (!attach) {
      if (attachBar) attachBar.hidden = true;
      if (attachPreview) attachPreview.innerHTML = '';
      return;
    }
    if (attachBar) attachBar.hidden = false;
    if (!attachPreview) return;
    attachPreview.innerHTML = '';
    if (attach.is_image && (attach.previewUrl || !attach.encrypted)) {
      var img = document.createElement('img');
      img.src = attach.previewUrl || attach.thumb || attach.url;
      img.alt = attach.name || '';
      attachPreview.appendChild(img);
    } else {
      var ico = document.createElement('span');
      ico.className = 'fc-attach-icon';
      ico.innerHTML = ICON.file;
      attachPreview.appendChild(ico);
    }
    var copy = document.createElement('span');
    copy.className = 'fc-attach-copy';
    var name = document.createElement('b');
    name.textContent = attach.name || 'file';
    var meta = document.createElement('span');
    meta.textContent = attach.size_text || '';
    copy.appendChild(name);
    copy.appendChild(meta);
    attachPreview.appendChild(copy);
  }

  function renderUploading(file) {
    if (!attachBar || !attachPreview) return;
    attachBar.hidden = false;
    attachPreview.innerHTML = '';
    var ico = document.createElement('span');
    ico.className = 'fc-attach-icon';
    ico.innerHTML = ICON.file;
    attachPreview.appendChild(ico);
    var copy = document.createElement('span');
    copy.className = 'fc-attach-copy';
    var name = document.createElement('b');
    name.textContent = file.name || 'file';
    var meta = document.createElement('span');
    meta.textContent = '上传中…';
    copy.appendChild(name);
    copy.appendChild(meta);
    var bar = document.createElement('span');
    bar.className = 'fc-attach-progress';
    var fill = document.createElement('i');
    bar.appendChild(fill);
    copy.appendChild(bar);
    attachPreview.appendChild(copy);
    return fill;
  }

  function sendMessage() {
    if (sending || uploading) return;
    var body = bodyEl.value;
    if (!body.trim() && !attach) {
      setStatus('写点什么，或者带一个文件', 'error');
      bodyEl.focus();
      return;
    }
    sending = true;
    updateSendState();
    setStatus(channelSecure ? '正在加密并发送…' : '发送中…', '', true);
    var preparedBody = body;
    var encryptStep = Promise.resolve();
    if (channelSecure && body !== '') {
      if (!secureKey) {
        sending = false;
        updateSendState();
        setStatus('这个标签页没有解密密钥，请重新输入频道密码', 'error');
        return;
      }
      encryptStep = window.FSSCrypto.encryptText(secureKey, body, channelId).then(function (cipher) {
        preparedBody = cipher;
      });
    }
    encryptStep.then(function () {
      return postJSON(sendUrl, {
        body: preparedBody,
        attachment: attach ? attach.id : 0,
        reply_to: reply ? reply.id : 0,
        guest: guest,
        csrf: csrf
      });
    }).then(function (data) {
      var added = data.message ? appendMessage(data.message, true) : false;
      if (typeof data.count === 'number') {
        if (typeof data.today === 'number') {
          setCounts(data.count, data.today);
        } else {
          var today = parseInt(todayEl ? todayEl.textContent : '0', 10) || 0;
          setCounts(data.count, today + (added ? 1 : 0));
        }
      }
      clearComposer();
      setStatus('已发送', 'ok');
      scheduleSidebar();
      sending = false;
      updateSendState();
    }).catch(function (err) {
      sending = false;
      updateSendState();
      setStatus(err.message || '发送失败', 'error');
    });
  }

  function randomUploadId() {
    var bytes = new Uint8Array(16);
    if (window.crypto && window.crypto.getRandomValues) {
      window.crypto.getRandomValues(bytes);
    } else {
      for (var i = 0; i < 16; i++) bytes[i] = Math.floor(Math.random() * 256);
    }
    var out = '';
    for (var j = 0; j < bytes.length; j++) {
      out += ('0' + bytes[j].toString(16)).slice(-2);
    }
    return out;
  }

  function cancelUpload(id) {
    if (!id) return;
    try {
      var fd = new FormData();
      fd.append('action', 'cancel');
      fd.append('upload_id', id);
      fd.append('channel', String(channelId));
      fd.append('csrf', csrf);
      fd.append('guest', guest);
      var xhr = new XMLHttpRequest();
      xhr.open('POST', uploadUrl, true);
      xhr.setRequestHeader('X-FC-CSRF', csrf);
      if (channelToken) xhr.setRequestHeader('X-FChannel-Token', channelToken);
      xhr.send(fd);
    } catch (e) {}
  }

  function uploadFile(file) {
    if (!file || uploading) return;
    if (file.size <= 0) {
      setStatus('不能上传空文件', 'error');
      return;
    }
    if (file.size > maxFile * 1024 * 1024) {
      setStatus('单个文件最大 ' + maxFile + ' MB', 'error');
      return;
    }
    var original = file;
    uploading = true;
    updateSendState();
    var fill = renderUploading(original);
    var prepared;
    if (channelSecure) {
      if (!secureKey) {
        uploading = false;
        updateSendState();
        if (attachBar) attachBar.hidden = true;
        setStatus('这个标签页没有解密密钥，请重新输入频道密码', 'error');
        return;
      }
      setStatus('正在浏览器里加密文件…', '', true);
      prepared = window.FSSCrypto.encryptFile(secureKey, original, channelId).then(function (blob) {
        return blob;
      }).catch(function (err) {
        uploading = false;
        updateSendState();
        if (attachBar) attachBar.hidden = true;
        if (attachPreview) attachPreview.innerHTML = '';
        setStatus(err.message || '文件加密失败', 'error');
        throw err;
      });
    } else {
      prepared = Promise.resolve(original);
    }
    prepared.then(function (blob) {
      startUpload(blob, original, fill);
    });
  }

  function startUpload(file, original, fill) {
    // 服务端按 upload_max_filesize / post_max_size 算出安全片大小；
    // 浏览器不要写死 512 KB，否则小限制环境仍会在单片上传时失败。
    var chunkSize = Math.max(4096, Math.min(maxChunk, 4 * 1024 * 1024));
    var total = Math.max(1, Math.ceil(file.size / chunkSize));
    var uploadId = randomUploadId();
    activeUploadId = uploadId;
    var index = 0;
    var chunkAttempt = 0;
    var encrypted = channelSecure ? 1 : 0;

    setStatus('上传中 0%', '', true);

    function fail(message) {
      if (!uploading) return;
      uploading = false;
      updateSendState();
      cancelUpload(uploadId);
      activeUploadId = '';
      if (attachBar) attachBar.hidden = true;
      if (attachPreview) attachPreview.innerHTML = '';
      setStatus(message || '上传失败', 'error');
    }

    function sendChunk() {
      if (!uploading) return;
      var start = index * chunkSize;
      var end = Math.min(file.size, start + chunkSize);
      var fd = new FormData();
      fd.append('file', file.slice(start, end), original.name);
      fd.append('upload_id', uploadId);
      fd.append('channel', String(channelId));
      fd.append('chunk_index', String(index));
      fd.append('chunk_total', String(total));
      fd.append('file_size', String(file.size));
      fd.append('file_name', original.name);
      fd.append('encrypted', String(encrypted));
      fd.append('file_mime', original.type || '');
      fd.append('plain_size', String(original.size));
      fd.append('csrf', csrf);
      fd.append('guest', guest);

      var xhr = new XMLHttpRequest();
      xhr.open('POST', uploadUrl, true);
      xhr.setRequestHeader('X-FC-CSRF', csrf);
      xhr.timeout = 300000;
      xhr.upload.onprogress = function (ev) {
        if (!ev.lengthComputable) return;
        var pct = Math.min(100, Math.round((start + ev.loaded) / file.size * 100));
        if (fill) fill.style.width = pct + '%';
        setStatus('上传中 ' + pct + '%', '', true);
      };
      xhr.onload = function () {
        var data = null;
        try { data = JSON.parse(xhr.responseText); } catch (e) {}
        if (!(xhr.status >= 200 && xhr.status < 300 && data && data.ok)) {
          // 网络抖动或临时 5xx 自动重试一次；真正的限制错误直接提示，避免无意义重试。
          if (chunkAttempt < 1 && (xhr.status === 0 || xhr.status >= 500)) {
            chunkAttempt++;
            setStatus('网络波动，正在重试…', '', true);
            setTimeout(sendChunk, 700);
            return;
          }
          fail(data && data.error ? data.error : '上传失败');
          return;
        }
        if (index < total - 1) {
          index++;
          chunkAttempt = 0;
          sendChunk();
          return;
        }
        if (!data.attachment) {
          fail('上传完成但缺少附件信息');
          return;
        }
        uploading = false;
        activeUploadId = '';
        updateSendState();
        attach = data.attachment;
        if (encrypted && attach.is_image) {
          try { attach.previewUrl = URL.createObjectURL(original); } catch (e) {}
        }
        renderAttach();
        setStatus(encrypted ? '附件已加密存储，可以发送了' : '附件已就绪，可以发送了', 'ok');
        bodyEl.focus();
      };
      xhr.onerror = function () { if (chunkAttempt < 1) { chunkAttempt++; setStatus('网络波动，正在重试…', '', true); setTimeout(sendChunk, 700); return; } fail('上传失败，请检查网络'); };
      xhr.ontimeout = function () { if (chunkAttempt < 1) { chunkAttempt++; setStatus('网络较慢，正在重试…', '', true); setTimeout(sendChunk, 700); return; } fail('上传超时，请重试'); };
      xhr.send(fd);
    }

    sendChunk();
  }

  function shortName(name) {
    return Array.from(String(name || '----')).slice(0, 4).join('');
  }

  function updateProfileDom(name, signature) {
    if (identityBtn && name) identityBtn.textContent = name;
    var nodes = document.querySelectorAll('.fc-msg[data-guest="' + guestCode + '"]');
    for (var i = 0; i < nodes.length; i++) {
      var el = nodes[i];
      var nameEl = el.querySelector('.fc-guest');
      if (nameEl) nameEl.textContent = name;
      var avatarEl = el.querySelector('.fc-avatar span');
      if (avatarEl) avatarEl.textContent = shortName(name);
      var main = el.querySelector('.fc-msg-main');
      var head = el.querySelector('.fc-msg-head');
      var sign = el.querySelector('.fc-sign');
      if (signature) {
        if (!sign) {
          sign = document.createElement('p');
          sign.className = 'fc-sign';
          if (head && main) main.insertBefore(sign, head.nextSibling);
        }
        sign.textContent = signature;
      } else if (sign && sign.parentNode) {
        sign.parentNode.removeChild(sign);
      }
    }
  }

  function closeProfile() {
    if (!profileModal) return;
    profileModal.hidden = true;
    if (profileError) profileError.hidden = true;
  }

  function openProfile() {
    if (!profileModal) return;
    profileModal.hidden = false;
    if (profileError) profileError.hidden = true;
    if (profileNameInput) {
      profileNameInput.focus();
      profileNameInput.select();
    }
  }

  function saveProfile(e) {
    if (e) e.preventDefault();
    if (!profileUrl) return;
    var name = profileNameInput ? profileNameInput.value : '';
    var signature = profileSignInput ? profileSignInput.value : '';
    if (profileSave) profileSave.disabled = true;
    if (profileError) profileError.hidden = true;
    postJSON(profileUrl, { name: name, signature: signature, guest: guest, csrf: csrf }).then(function (data) {
      var p = data.profile || {};
      var shown = p.name || p.default_name || guestCode;
      var sig = p.signature || '';
      if (profileNameInput) {
        profileNameInput.value = p.custom_name || '';
        profileNameInput.placeholder = p.default_name || shown;
      }
      if (profileSignInput) profileSignInput.value = p.custom_signature || '';
      app.setAttribute('data-profile-name', shown);
      app.setAttribute('data-profile-signature', sig);
      updateProfileDom(shown, sig);
      closeProfile();
      setStatus('资料已保存', 'ok');
    }).catch(function (err) {
      if (profileError) {
        profileError.textContent = err.message || '保存失败';
        profileError.hidden = false;
      }
    }).then(function () {
      if (profileSave) profileSave.disabled = false;
    });
  }

  function askConfirm(title, text) {
    if (!modal) return Promise.resolve(window.confirm(text));
    if (modalResolve) modalResolve(false);
    modalTitle.textContent = title || '确认';
    modalText.textContent = text || '';
    modal.hidden = false;
    return new Promise(function (resolve) {
      modalResolve = function (ok) {
        modal.hidden = true;
        modalResolve = null;
        resolve(!!ok);
      };
      if (modalOk) modalOk.focus();
    });
  }

  function deleteMessage(id) {
    askConfirm('撤回这条消息？', '撤回后不会出现在频道里，操作不可撤销。').then(function (ok) {
      if (!ok) return;
      postJSON(deleteUrl, { id: id, guest: guest, csrf: csrf }).then(function () {
        removeMessage(id);
        scheduleSidebar();
        setStatus('已撤回', 'ok');
      }).catch(function (err) {
        setStatus(err.message || '撤回失败', 'error');
      });
    });
  }

  function copyMessage(id) {
    var el = document.getElementById('m' + id);
    if (!el) return;
    var raw = el.querySelector('.fc-raw');
    var text = raw ? raw.textContent : '';
    if (!text) {
      var textEl = el.querySelector('.fc-text');
      text = textEl ? textEl.textContent : '';
    }
    var fileEl = el.querySelector('.fc-file');
    if (fileEl) {
      var fileName = el.querySelector('.fc-file-copy b');
      text += (text ? '\n' : '') + '[附件] ' + (fileName ? fileName.textContent : '') + '\n' + fileEl.href;
    }
    copyText(text).then(function () {
      setStatus('已复制全文', 'ok');
    }).catch(function () {
      setStatus('复制失败，请手动选择文本', 'error');
    });
  }

  function copyText(text) {
    function fallback() {
      return new Promise(function (resolve, reject) {
        var ta = document.createElement('textarea');
        ta.value = text;
        ta.setAttribute('readonly', 'readonly');
        ta.style.position = 'fixed';
        ta.style.left = '-9999px';
        ta.style.top = '0';
        document.body.appendChild(ta);
        ta.focus();
        ta.select();
        var ok = false;
        try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
        document.body.removeChild(ta);
        if (ok) resolve(); else reject(new Error('copy failed'));
      });
    }
    if (navigator.clipboard && navigator.clipboard.writeText) {
      return navigator.clipboard.writeText(text).catch(fallback);
    }
    return fallback();
  }

  function openLightbox(url) {
    if (!lightbox || !lightboxImg || !url) return;
    lightboxImg.src = url;
    lightbox.hidden = false;
    document.body.style.overflow = 'hidden';
  }

  function closeLightbox() {
    if (!lightbox) return;
    lightbox.hidden = true;
    if (lightboxImg) lightboxImg.src = '';
    document.body.style.overflow = '';
  }

  function applyMode(mode) {
    document.documentElement.setAttribute('data-mode', mode);
    try { localStorage.setItem('fssforum-mode', mode); } catch (e) {}
  }

  function toggleMode() {
    var current = document.documentElement.getAttribute('data-mode') || 'auto';
    var dark = current === 'dark';
    if (current === 'auto') {
      dark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
    }
    applyMode(dark ? 'light' : 'dark');
  }

  function highlight(text, query) {
    var safe = esc(text);
    if (!query) return safe;
    var escaped = query.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    try {
      return safe.replace(new RegExp('(' + escaped + ')', 'ig'), '<em>$1</em>');
    } catch (e) {
      return safe;
    }
  }

  function renderSearchResults(data, query) {
    if (!searchResults) return;
    searchResults.innerHTML = '';
    var items = data.items || [];
    if (!items.length) {
      searchResults.innerHTML = '<p class="fc-search-none">没有找到匹配的消息。</p>';
      if (searchHint) searchHint.textContent = '没有找到匹配的正文、IP 或文件名。';
      return;
    }
    if (searchHint) searchHint.textContent = '找到 ' + items.length + ' 条，点一条定位到原消息。';
    for (var i = 0; i < items.length; i++) {
      (function (item) {
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'fc-search-result';
        btn.setAttribute('data-fc-goto', String(item.id));
        var head = document.createElement('span');
        head.className = 'fc-search-result-head';
        head.innerHTML = '<b>' + esc(item.name || item.guest || '----') + '</b><span>IP ' + esc(item.ip || '未知') + '</span><span>' + esc(item.created_ago || '') + '</span>';
        btn.appendChild(head);
        var p = document.createElement('p');
        p.innerHTML = item.body ? highlight(item.body, query) : '<span class="fc-search-att">[附件]</span>';
        btn.appendChild(p);
        if (item.attachment) {
          var att = document.createElement('span');
          att.className = 'fc-search-att';
          att.textContent = '附件：' + (item.attachment.name || 'file');
          btn.appendChild(att);
        }
        searchResults.appendChild(btn);
      })(items[i]);
    }
  }

  function search(query) {
    if (!searchUrl) return;
    var q = String(query || '').trim();
    if (!q) {
      if (searchHint) searchHint.textContent = '输入关键词后按 Enter，点结果可定位到原消息。';
      if (searchResults) searchResults.innerHTML = '';
      return;
    }
    if (channelSecure) {
      secureSearch(q);
      return;
    }
    if (searchHint) searchHint.textContent = '搜索中…';
    fetchJSON(searchUrl + '?q=' + encodeURIComponent(q) + channelQuery(), { credentials: 'same-origin' }).then(function (data) {
      renderSearchResults(data, q);
    }).catch(function (err) {
      if (searchHint) searchHint.textContent = err.message || '搜索失败';
    });
  }

  function secureSearch(q) {
    if (!secureKey) {
      if (searchHint) searchHint.textContent = '这个标签页没有解密密钥，无法搜索安全频道。';
      return;
    }
    var needle = q.toLowerCase();
    var matches = [];
    var scanned = 0;
    var pages = 0;
    var before = lastId > 0 ? lastId + 1 : 0;
    var finished = false;
    if (searchHint) searchHint.textContent = '正在本地解密并搜索最近消息…';
    if (searchResults) searchResults.innerHTML = '';

    function finish() {
      if (finished) return;
      finished = true;
      renderSearchResults({ items: matches }, q);
      if (searchHint) {
        searchHint.textContent = matches.length
          ? '找到 ' + matches.length + ' 条（本地解密扫描 ' + scanned + ' 条）。'
          : '最近 ' + scanned + ' 条里没有匹配；安全频道搜索上限 5000 条。';
      }
    }

    function step() {
      if (finished) return;
      if (matches.length >= 50 || scanned >= 5000 || pages >= 30) {
        finish();
        return;
      }
      var url;
      if (before > 0) {
        url = pollUrl + '?before=' + encodeURIComponent(before) + '&event=0&limit=200' + channelQuery();
      } else {
        url = pollUrl + '?after=0&event=0&limit=200' + channelQuery();
      }
      fetchJSON(url, { credentials: 'same-origin' }).then(function (data) {
        var items = (data && data.items) || [];
        if (!items.length) {
          finish();
          return;
        }
        return secureNormalizeItems(items).then(function (list) {
          for (var i = 0; i < list.length; i++) {
            var item = list[i];
            var att = item.attachment || {};
            var hay = [item.body || '', item.ip || '', item.name || '', att.name || ''].join(' ').toLowerCase();
            if (hay.indexOf(needle) !== -1) matches.push(item);
            if (matches.length >= 50) break;
          }
          scanned += list.length;
          pages++;
          var first = list[0];
          var nextBefore = first ? parseInt(first.id, 10) || 0 : 0;
          if (!data.has_more || nextBefore <= 0 || nextBefore === before) {
            finish();
            return;
          }
          before = nextBefore;
          step();
        });
      }).catch(function (err) {
        if (searchHint) searchHint.textContent = err.message || '搜索失败';
      });
    }

    step();
  }

  function renderSidebar(data) {
    if (!data) return;
    if (sideMedia) sideMedia.textContent = String((data.stats && typeof data.stats.images === 'number') ? data.stats.images : (data.images || []).length);
    if (sideFiles) sideFiles.textContent = String((data.stats && typeof data.stats.files === 'number') ? data.stats.files : (data.files || []).length);
    if (sideTotal && data.stats) sideTotal.textContent = String(data.stats.messages || 0);
    if (sideBytes && data.stats) sideBytes.textContent = data.stats.bytes_text || '—';
    if (mediaGrid) {
      mediaGrid.innerHTML = '';
      var images = data.images || [];
      for (var i = 0; i < images.length; i++) {
        (function (item) {
          var att = item.attachment || {};
          var btn = document.createElement('button');
          btn.type = 'button';
          btn.className = 'fc-media-item';
          btn.setAttribute('data-fc-lightbox', att.url || '');
          btn.title = att.name || '';
          var img = document.createElement('img');
          img.alt = att.name || '';
          img.loading = 'lazy';
          img.decoding = 'async';
          if (att.encrypted) {
            img.src = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==';
            btn.classList.add('is-secure-image');
          } else {
            img.src = att.thumb || att.url || '';
          }
          btn.appendChild(img);
          if (att.encrypted) secureImageLoad(att, img, btn);
          var label = document.createElement('span');
          label.textContent = item.name || item.guest || '';
          btn.appendChild(label);
          mediaGrid.appendChild(btn);
        })(images[i]);
      }
      if (!images.length) mediaGrid.innerHTML = '<p class="fc-side-empty">还没有图片。</p>';
    }
    if (fileList) {
      fileList.innerHTML = '';
      var files = data.files || [];
      for (var j = 0; j < files.length; j++) {
        (function (item) {
          var att = item.attachment || {};
          var a = document.createElement('a');
          a.className = 'fc-side-file';
          a.href = att.download || att.url || '#';
          a.title = att.name || '';
          if (att.encrypted) {
            a.href = '#';
            a.addEventListener('click', function (e) {
              e.preventDefault();
              secureDownload(att);
            });
          }
          a.innerHTML = '<span class="fc-side-file-icon">' + ICON.file + '</span>';
          var copy = document.createElement('span');
          copy.className = 'fc-side-file-copy';
          var name = document.createElement('b');
          name.textContent = att.name || 'file';
          var meta = document.createElement('span');
          meta.textContent = (item.name || item.guest || '') + ' · ' + (att.size_text || '') + ' · ' + (item.created_ago || '');
          copy.appendChild(name);
          copy.appendChild(meta);
          a.appendChild(copy);
          fileList.appendChild(a);
        })(files[j]);
      }
      if (!files.length) fileList.innerHTML = '<p class="fc-side-empty">还没有文件。</p>';
    }
  }

  function refreshSidebar() {
    if (!sidebarUrl) return;
    fetchJSON(sidebarUrl + '?channel=' + encodeURIComponent(channelId), { credentials: 'same-origin' }).then(function (data) {
      renderSidebar(data.sidebar);
    }).catch(function () {});
  }

  function scheduleSidebar() {
    if (sidebarTimer) clearTimeout(sidebarTimer);
    sidebarTimer = setTimeout(refreshSidebar, 900);
  }

  function loadAround(id) {
    if (!aroundUrl) return;
    setStatus('定位中…', '', true);
    fetchJSON(aroundUrl + '?id=' + encodeURIComponent(id) + channelQuery(), { credentials: 'same-origin' }).then(function (data) {
      if (!data.items || !data.items.length) throw new Error('没有找到这条消息');
      var render = function (items) {
        list.innerHTML = '';
        clearEmpty();
        for (var i = 0; i < items.length; i++) {
          if (!items[i]) continue;
          list.appendChild(buildMessage(items[i]));
        }
        if (data.last) lastId = Math.max(lastId, parseInt(data.last, 10) || 0);
        var first = items[0];
        var last = items[items.length - 1];
        if (olderBtn) olderBtn.setAttribute('data-before', String(first.id));
        if (olderWrap) olderWrap.hidden = !data.has_older;
        if (last) lastId = Math.max(lastId, parseInt(last.id, 10) || 0);
        aroundMode = true;
        showJump('回到最新消息');
        var target = document.getElementById('m' + id);
        if (target) {
          requestAnimationFrame(function () {
            target.scrollIntoView({ block: 'center', behavior: 'smooth' });
            target.classList.add('is-target');
            setTimeout(function () { target.classList.remove('is-target'); }, 1900);
          });
        }
        setStatus('已定位到这条消息', 'ok');
        if (window.innerWidth <= 900) setSide(false);
      };
      if (channelSecure) {
        secureNormalizeItems(data.items).then(render);
      } else {
        render(data.items);
      }
    }).catch(function (err) {
      setStatus(err.message || '定位失败', 'error');
    });
  }

  function gotoMessage(id) {
    var el = document.getElementById('m' + id);
    if (el) {
      el.scrollIntoView({ block: 'center', behavior: 'smooth' });
      el.classList.add('is-target');
      setTimeout(function () { el.classList.remove('is-target'); }, 1900);
      if (window.innerWidth <= 900) setSide(false);
      return;
    }
    loadAround(id);
  }

  function setChannels(open) {
    var mobile = window.innerWidth <= 900;
    if (mobile) {
      app.classList.toggle('is-channels-open', open);
      if (channelsMask) channelsMask.hidden = !open;
    } else {
      app.classList.toggle('is-channels-closed', !open);
    }
    if (channelsToggle) channelsToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
  }

  function toggleChannels() {
    var mobile = window.innerWidth <= 900;
    var open = mobile ? app.classList.contains('is-channels-open') : !app.classList.contains('is-channels-closed');
    setChannels(!open);
  }

  function channelFormError(el, text) {
    if (!el) return;
    el.textContent = text || '';
    el.hidden = !text;
  }

  function updateChannelSecureUI() {
    var secure = !!(channelSecureInput && channelSecureInput.checked);
    if (channelPasswordInput) {
      channelPasswordInput.placeholder = secure ? '安全频道必须设置密码，至少 4 位' : '留空就是公开频道；填写则至少 4 位';
    }
    if (channelPasswordLabel) {
      channelPasswordLabel.textContent = secure ? '进群密码（必填）' : '进群密码（可选）';
    }
    if (channelPasswordHint) {
      channelPasswordHint.textContent = secure
        ? '安全频道必须设置密码；消息和文件在浏览器里加密后上传，屏幕上仍显示明文。'
        : '不填密码就是公开频道，任何人打开链接都能直接进入。';
    }
  }

  function openChannelModal() {
    if (!channelModal) return;
    channelModal.hidden = false;
    channelFormError(channelError, '');
    if (channelNameInput) {
      channelNameInput.value = '';
      setTimeout(function () { channelNameInput.focus(); }, 30);
    }
    if (channelPasswordInput) channelPasswordInput.value = '';
    if (channelSecureInput) channelSecureInput.checked = false;
    updateChannelSecureUI();
  }

  function closeChannelModal() {
    if (channelModal) channelModal.hidden = true;
  }

  function bindChannelChrome() {
    if (channelsToggle) channelsToggle.addEventListener('click', toggleChannels);
    if (channelsMask) channelsMask.addEventListener('click', function () { setChannels(false); });
    if (channelCreateBtn) channelCreateBtn.addEventListener('click', openChannelModal);
    if (channelCreateFoot) channelCreateFoot.addEventListener('click', openChannelModal);
    if (channelCancel) channelCancel.addEventListener('click', closeChannelModal);
    if (channelModal) {
      channelModal.addEventListener('click', function (e) {
        if (e.target === channelModal) closeChannelModal();
      });
    }
    if (channelLocked && modeBtn) modeBtn.addEventListener('click', toggleMode);
    if (channelsEl) {
      channelsEl.addEventListener('click', function (e) {
        var row = e.target && e.target.closest ? e.target.closest('.fc-channel-row') : null;
        if (!row) return;
        if (row && window.innerWidth <= 900) setChannels(false);
        var targetId = parseInt(row.getAttribute('data-channel-id') || '0', 10) || 0;
        var targetToken = targetId > 0 ? readChannelToken(targetId) : '';
        if (targetToken && targetId !== channelId && !e.metaKey && !e.ctrlKey && !e.shiftKey && !e.altKey) {
          e.preventDefault();
          window.location.href = channelUrlWithToken(row.href, targetToken);
        }
      });
    }
    if (channelSecureInput) {
      channelSecureInput.addEventListener('change', updateChannelSecureUI);
    }
    if (channelForm) {
      channelForm.addEventListener('submit', function (e) {
        e.preventDefault();
        var name = channelNameInput ? channelNameInput.value.trim() : '';
        var password = channelPasswordInput ? channelPasswordInput.value.trim() : '';
        var secure = !!(channelSecureInput && channelSecureInput.checked);
        if (!name) {
          channelFormError(channelError, '给频道起个名字');
          if (channelNameInput) channelNameInput.focus();
          return;
        }
        if (secure && password === '') {
          channelFormError(channelError, '安全频道必须设置进群密码');
          if (channelPasswordInput) channelPasswordInput.focus();
          return;
        }
        if (secure && (!window.FSSCrypto || !window.FSSCrypto.available())) {
          channelFormError(channelError, '这个浏览器不支持 Web Crypto，不能创建安全频道');
          return;
        }
        if (password !== '' && password.length < 4) {
          channelFormError(channelError, '密码至少 4 位；普通频道留空就是公开频道');
          if (channelPasswordInput) channelPasswordInput.focus();
          return;
        }
        if (channelSubmit) channelSubmit.disabled = true;
        channelFormError(channelError, '');
        postJSON(createUrl, { name: name, password: password, secure: secure ? 1 : 0 }).then(function (data) {
          rememberChannelToken(data);
          if (secure && data.channel && data.channel.secure_salt && window.FSSCrypto && window.FSSCrypto.available()) {
            return window.FSSCrypto.deriveKey(password, data.channel.secure_salt, data.channel.secure_iter).then(function (key) {
              window.FSSCrypto.storeKey(data.channel.id, key);
              window.location.href = channelUrlWithToken(data.url || channelHome, data.token);
            });
          }
          if (data.url) {
            window.location.href = channelUrlWithToken(data.url, data.token);
          } else {
            window.location.href = channelUrlWithToken(channelHome, data.token);
          }
        }).catch(function (err) {
          if (channelSubmit) channelSubmit.disabled = false;
          channelFormError(channelError, err.message || '创建失败');
        });
      });
    }
    if (unlockForm) {
      unlockForm.addEventListener('submit', function (e) {
        e.preventDefault();
        var password = unlockPassword ? unlockPassword.value.trim() : '';
        if (!password) {
          channelFormError(unlockError, '请输入频道密码');
          if (unlockPassword) unlockPassword.focus();
          return;
        }
        if (unlockSubmit) unlockSubmit.disabled = true;
        channelFormError(unlockError, '');
        postJSON(unlockUrl, { slug: channelSlug, password: password }).then(function (data) {
          rememberChannelToken(data);
          var nextUrl = data.url || channelHome;
          // 安全频道在服务端解锁后立刻用同一个密码派生密钥，避免“解锁一次、再解密一次”的二次输入。
          if (channelSecure && data.channel && data.channel.secure_salt && window.FSSCrypto && window.FSSCrypto.available()) {
            return window.FSSCrypto.deriveKey(password, data.channel.secure_salt, data.channel.secure_iter).then(function (key) {
              window.FSSCrypto.storeKey(channelId, key);
              window.location.href = channelUrlWithToken(nextUrl, data.token);
            });
          }
          window.location.href = channelUrlWithToken(nextUrl, data.token);
        }).catch(function (err) {
          if (unlockSubmit) unlockSubmit.disabled = false;
          channelFormError(unlockError, err.message || '密码不对');
          if (unlockPassword) {
            unlockPassword.select();
            unlockPassword.focus();
          }
        });
      });
    }
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && channelModal && !channelModal.hidden) closeChannelModal();
    });
    if (window.innerWidth <= 900) {
      app.classList.remove('is-channels-open');
      if (channelsMask) channelsMask.hidden = true;
      if (channelsToggle) channelsToggle.setAttribute('aria-expanded', 'false');
    } else {
      app.classList.remove('is-channels-closed');
      if (channelsToggle) channelsToggle.setAttribute('aria-expanded', 'true');
    }
    if (channelLocked) setLive('locked', '密码频道');
  }

  function setSide(open) {
    if (!side) return;
    var mobile = window.innerWidth <= 900;
    if (mobile) {
      app.classList.toggle('is-side-open', open);
      if (sideMask) sideMask.hidden = !open;
    } else {
      app.classList.toggle('is-side-closed', !open);
    }
    if (sideToggle) sideToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (open) refreshSidebar();
  }

  function toggleSide() {
    var mobile = window.innerWidth <= 900;
    var open = mobile ? app.classList.contains('is-side-open') : !app.classList.contains('is-side-closed');
    setSide(!open);
  }

  function switchTab(name) {
    var tabs = side ? side.querySelectorAll('[data-fc-tab]') : [];
    var panels = side ? side.querySelectorAll('[data-fc-panel]') : [];
    for (var i = 0; i < tabs.length; i++) {
      var active = tabs[i].getAttribute('data-fc-tab') === name;
      tabs[i].classList.toggle('is-active', active);
      tabs[i].setAttribute('aria-selected', active ? 'true' : 'false');
    }
    for (var j = 0; j < panels.length; j++) {
      panels[j].classList.toggle('is-active', panels[j].getAttribute('data-fc-panel') === name);
    }
    if (name === 'search' && searchInput) searchInput.focus();
  }

  function wsHello() {
    if (!ws || ws.readyState !== 1) return;
    try {
      ws.send(JSON.stringify({ type: 'hello', since: lastId, channel: channelId, token: channelToken }));
    } catch (e) {}
  }

  function wsFallbackUrl() {
    if (wsFallbackTried) return '';
    var alt = (location.protocol === 'https:' ? 'wss://' : 'ws://') + location.host + '/ws';
    if (alt === wsCurrentUrl) return '';
    return alt;
  }

  function tryWsFallback() {
    var alt = wsFallbackUrl();
    if (!alt) return false;
    wsFallbackTried = true;
    wsCurrentUrl = alt;
    if (liveEl) liveEl.title = '实时地址：' + wsCurrentUrl;
    return true;
  }

  function connectWS() {
    if (!wsCurrentUrl || !window.WebSocket) {
      setLive('polling', '轮询');
      startPolling();
      return;
    }
    if (wsTimer) clearTimeout(wsTimer);
    wsTimer = setTimeout(function () {
      if (!wsReady) {
        setLive('polling', '轮询');
        startPolling();
        console.warn('[FSSForum] WebSocket 未连接：' + wsCurrentUrl);
        if (!wsConnectionReady && tryWsFallback()) {
          try { ws.close(); } catch (e) {}
        }
      }
    }, 5000);
    wsConnectionReady = false;
    try {
      ws = new WebSocket(wsCurrentUrl);
    } catch (e) {
      if (wsTimer) { clearTimeout(wsTimer); wsTimer = null; }
      setLive('polling', '轮询');
      startPolling();
      return;
    }
    ws.onopen = function () {
      wsReady = false;
      wsRetry = 0;
      setLive('polling', '连接中');
      if (wsTimer) clearTimeout(wsTimer);
      // 隧道/反代可能只建立了 TCP 却永远不返回 ready，不能一直停在“连接中”。
      wsTimer = setTimeout(function () {
        if (!wsReady) {
          setLive('polling', '轮询');
          startPolling();
          console.warn('[FSSForum] WebSocket 未就绪：' + wsCurrentUrl);
          if (!wsConnectionReady && tryWsFallback()) {
            try { ws.close(); } catch (e) {}
          }
        }
      }, 4500);
      wsHello();
    };
    ws.onmessage = function (event) {
      var data = null;
      try { data = JSON.parse(event.data); } catch (e) { return; }
      if (!data || !data.type) return;
      if (data.type === 'ready') {
        wsReady = true;
        wsConnectionReady = true;
        if (wsTimer) { clearTimeout(wsTimer); wsTimer = null; }
        stopPolling();
        setLive('online', '实时');
      } else if (data.type === 'message' && data.message) {
        if (data.message.channel_id && parseInt(data.message.channel_id, 10) !== channelId) return;
        appendMessage(data.message, false, channelSecure && !secureInitialLoaded);
        scheduleSidebar();
      } else if (data.type === 'delete') {
        if (data.channel_id && parseInt(data.channel_id, 10) !== channelId) return;
        removeMessage(parseInt(data.id, 10) || 0);
        scheduleSidebar();
      } else if (data.type === 'error') {
        // 鉴权失败或服务端拒绝时，把状态落到轮询，避免一直显示“连接中”。
        if (wsTimer) { clearTimeout(wsTimer); wsTimer = null; }
        setLive('polling', '轮询');
        startPolling();
        setStatus(data.message || '实时通道连接失败', 'error');
      } else if (data.type === 'resync') {
        pollNew();
      }
    };
    ws.onclose = function () {
      var wasReady = wsConnectionReady;
      wsReady = false;
      wsConnectionReady = false;
      if (wsTimer) { clearTimeout(wsTimer); wsTimer = null; }
      setLive('polling', '轮询');
      startPolling();
      if (!wasReady && tryWsFallback()) {
        if (reconnectTimer) { clearTimeout(reconnectTimer); reconnectTimer = null; }
        reconnectTimer = setTimeout(function () {
          reconnectTimer = null;
          connectWS();
        }, 80);
        return;
      }
      if (reconnectTimer) return;
      wsRetry = Math.min(wsRetry + 1, 5);
      var delay = Math.min(15000, 1000 * Math.pow(2, wsRetry - 1));
      reconnectTimer = setTimeout(function () {
        reconnectTimer = null;
        connectWS();
      }, delay);
    };
    ws.onerror = function () {
      if (wsTimer) { clearTimeout(wsTimer); wsTimer = null; }
      setLive('polling', '轮询');
      startPolling();
      console.warn('[FSSForum] WebSocket 连接失败：' + wsCurrentUrl);
    };
  }

  function onDocumentClick(e) {
    var target = e.target;
    if (!target || !target.closest) return;
    var light = target.closest('[data-fc-lightbox]');
    if (light) {
      e.preventDefault();
      openLightbox(light.getAttribute('data-fc-lightbox'));
      return;
    }
    var del = target.closest('[data-delete]');
    if (del) {
      e.preventDefault();
      deleteMessage(parseInt(del.getAttribute('data-delete'), 10) || 0);
      return;
    }
    var rep = target.closest('[data-fc-reply]');
    if (rep) {
      e.preventDefault();
      setReply(parseInt(rep.getAttribute('data-fc-reply'), 10) || 0);
      return;
    }
    var copy = target.closest('[data-fc-copy]');
    if (copy) {
      e.preventDefault();
      copyMessage(parseInt(copy.getAttribute('data-fc-copy'), 10) || 0);
      return;
    }
    var goto = target.closest('[data-fc-goto]');
    if (goto) {
      var gid = parseInt(goto.getAttribute('data-fc-goto'), 10) || 0;
      if (gid) gotoMessage(gid);
    }
  }

  stream.addEventListener('scroll', function () {
    nearBottom = isNearBottom();
    if (nearBottom && jumpEl && !aroundMode) jumpEl.hidden = true;
  });
  if (jumpBtn) {
    jumpBtn.addEventListener('click', function () {
      if (aroundMode) {
        window.location.reload();
        return;
      }
      scrollBottom(true);
    });
  }
  if (olderBtn) olderBtn.addEventListener('click', loadOlder);

  function setEmojiOpen(open) {
    if (!emojiPanel || !emojiBtn) return;
    emojiPanel.hidden = !open;
    emojiBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
  }

  if (emojiBtn && emojiPanel) {
    emojiBtn.addEventListener('click', function (e) {
      e.stopPropagation();
      setEmojiOpen(emojiPanel.hidden);
    });
    emojiPanel.addEventListener('click', function (e) {
      var pick = e.target && e.target.closest ? e.target.closest('[data-fc-emoji]') : null;
      if (!pick) return;
      var emoji = pick.getAttribute('data-fc-emoji') || '';
      var start = typeof bodyEl.selectionStart === 'number' ? bodyEl.selectionStart : bodyEl.value.length;
      var end = typeof bodyEl.selectionEnd === 'number' ? bodyEl.selectionEnd : start;
      bodyEl.value = bodyEl.value.slice(0, start) + emoji + bodyEl.value.slice(end);
      bodyEl.focus();
      try { bodyEl.setSelectionRange(start + emoji.length, start + emoji.length); } catch (err) {}
      updateCounter();
    });
    document.addEventListener('click', function (e) {
      if (emojiPanel.hidden) return;
      if (emojiPanel.contains(e.target) || emojiBtn.contains(e.target)) return;
      setEmojiOpen(false);
    });
  }

  bodyEl.addEventListener('input', updateCounter);
  bodyEl.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && !e.shiftKey && !e.ctrlKey && !e.metaKey && !e.altKey && !e.isComposing) {
      e.preventDefault();
      sendMessage();
    }
    if (e.key === 'Escape' && reply) {
      e.preventDefault();
      clearReply();
      setStatus('');
    }
    if (e.key === 'Escape' && emojiPanel && !emojiPanel.hidden) {
      setEmojiOpen(false);
    }
  });
  bodyEl.addEventListener('paste', function (e) {
    var files = e.clipboardData && e.clipboardData.files;
    if (files && files.length) {
      e.preventDefault();
      uploadFile(files[0]);
    }
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    sendMessage();
  });
  if (attachBtn) attachBtn.addEventListener('click', function () { if (fileInput) fileInput.click(); });
  if (fileInput) fileInput.addEventListener('change', function () {
    if (fileInput.files && fileInput.files[0]) uploadFile(fileInput.files[0]);
  });
  window.addEventListener('beforeunload', function () {
    for (var key in secureBlobUrls) {
      if (secureBlobUrls[key] && secureBlobUrls[key].url) {
        try { URL.revokeObjectURL(secureBlobUrls[key].url); } catch (e) {}
      }
    }
    if (!activeUploadId || !navigator.sendBeacon) return;
    try {
      var fd = new FormData();
      fd.append('action', 'cancel');
      fd.append('upload_id', activeUploadId);
      fd.append('channel', String(channelId));
      fd.append('csrf', csrf);
      fd.append('guest', guest);
      navigator.sendBeacon(uploadUrl, fd);
    } catch (e) {}
  });
  if (attachRemove) attachRemove.addEventListener('click', function () {
    if (attach && attach.previewUrl) {
      try { URL.revokeObjectURL(attach.previewUrl); } catch (e) {}
    }
    attach = null;
    if (fileInput) fileInput.value = '';
    renderAttach();
    setStatus('');
    bodyEl.focus();
  });
  if (replyCancel) replyCancel.addEventListener('click', function () {
    clearReply();
    setStatus('');
    bodyEl.focus();
  });

  var dragDepth = 0;
  ['dragenter', 'dragover'].forEach(function (name) {
    form.addEventListener(name, function (e) {
      e.preventDefault();
      if (name === 'dragenter') dragDepth++;
      form.classList.add('is-dragging');
    });
  });
  form.addEventListener('dragleave', function () {
    dragDepth = Math.max(0, dragDepth - 1);
    if (dragDepth === 0) form.classList.remove('is-dragging');
  });
  form.addEventListener('drop', function (e) {
    e.preventDefault();
    dragDepth = 0;
    form.classList.remove('is-dragging');
    if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]) {
      uploadFile(e.dataTransfer.files[0]);
    }
  });

  document.addEventListener('click', onDocumentClick);
  if (lightboxClose) lightboxClose.addEventListener('click', closeLightbox);
  if (lightbox) lightbox.addEventListener('click', function (e) {
    if (e.target === lightbox) closeLightbox();
  });
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    if (profileModal && !profileModal.hidden) { closeProfile(); return; }
    if (lightbox && !lightbox.hidden) { closeLightbox(); return; }
    if (modal && !modal.hidden && modalResolve) modalResolve(false);
  });

  if (modalOk) modalOk.addEventListener('click', function () { if (modalResolve) modalResolve(true); });
  if (profileBtn) profileBtn.addEventListener('click', openProfile);
  if (identityBtn) identityBtn.addEventListener('click', openProfile);
  if (profileCancel) profileCancel.addEventListener('click', closeProfile);
  if (profileForm) profileForm.addEventListener('submit', saveProfile);
  if (profileModal) profileModal.addEventListener('click', function (e) { if (e.target === profileModal) closeProfile(); });
  if (modalCancel) modalCancel.addEventListener('click', function () { if (modalResolve) modalResolve(false); });
  if (modal) modal.addEventListener('click', function (e) { if (e.target === modal && modalResolve) modalResolve(false); });

  if (modeBtn) modeBtn.addEventListener('click', toggleMode);
  if (sideToggle) sideToggle.addEventListener('click', toggleSide);
  if (sideToggle) sideToggle.setAttribute('aria-expanded', window.innerWidth > 900 ? 'true' : 'false');
  if (sideClose) sideClose.addEventListener('click', function () { setSide(false); });
  if (sideMask) sideMask.addEventListener('click', function () { setSide(false); });
  if (side) {
    var tabs = side.querySelectorAll('[data-fc-tab]');
    for (var i = 0; i < tabs.length; i++) {
      tabs[i].addEventListener('click', function () { switchTab(this.getAttribute('data-fc-tab')); });
    }
  }
  if (searchForm) searchForm.addEventListener('submit', function (e) {
    e.preventDefault();
    search(searchInput ? searchInput.value : '');
  });

  document.addEventListener('visibilitychange', function () {
    if (!document.hidden) {
      if (wsReady && ws && ws.readyState === 1) {
        wsHello();
      } else {
        pollNew();
      }
    }
  });

  setInterval(function () {
    if (ws && ws.readyState === 1) {
      try { ws.send(JSON.stringify({ type: 'ping' })); } catch (e) {}
    }
  }, 25000);

  bindChannelChrome();
  window.addEventListener('resize', function () {
    if (window.innerWidth > 900) {
      app.classList.remove('is-channels-open');
      app.classList.remove('is-channels-closed');
      if (channelsMask) channelsMask.hidden = true;
      if (channelsToggle) channelsToggle.setAttribute('aria-expanded', 'true');
    } else {
      app.classList.remove('is-channels-closed');
    }
  });

  if (window.innerWidth <= 900) {
    app.classList.remove('is-side-open');
    if (sideMask) sideMask.hidden = true;
    if (sideToggle) sideToggle.setAttribute('aria-expanded', 'false');
  } else {
    app.classList.remove('is-side-closed');
    if (sideToggle) sideToggle.setAttribute('aria-expanded', 'true');
  }

  updateCounter();
  updateSendState();
  scrollBottom(true);
  setTimeout(function () { scrollBottom(true); }, 120);
  // 安全频道首屏由服务端留空，必须先拉一次密文；WebSocket 连上后不会补发 since=0 的历史。
  if (channelSecure && !secureInitialLoaded) pollNew();
  if (wsUrl && window.WebSocket) connectWS();
  else { setLive('polling', '轮询'); startPolling(); }
})();
