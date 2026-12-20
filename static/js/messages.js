(function () {
  'use strict';

  var app = document.getElementById('imApp');
  if (!app) { return; }
  var ND = window.ND || {};
  var messagesEl = document.getElementById('imMessages');
  var form = document.getElementById('imForm');
  var bodyEl = document.getElementById('imBody');
  var sendBtn = document.getElementById('imSendBtn');
  var contactsEl = document.getElementById('imContacts');
  var searchEl = document.getElementById('imSearch');
  var countEl = document.getElementById('imContactCount');
  var chatEl = document.getElementById('imChat');
  var noContactEl = document.getElementById('imNoContact');
  var presenceEl = document.getElementById('imPresence');
  var connEl = document.getElementById('imConn');
  var emptyEl = document.getElementById('imEmpty');
  var blockSlot = document.getElementById('imBlockSlot');
  var attachBtn = document.getElementById('imAttachBtn');
  var fileInput = document.getElementById('imFile');
  var uploadBar = document.getElementById('imUploadBar');
  var uploadFill = document.getElementById('imUploadFill');
  var uploadPct = document.getElementById('imUploadPct');
  var uploadName = document.getElementById('imUploadName');
  var fileModal = document.getElementById('imFileModal');
  var fileMeta = document.getElementById('imFileMeta');
  var fileDesc = document.getElementById('imFileDesc');
  var fileNote = document.getElementById('imFileNote');
  var fileError = document.getElementById('imFileError');
  var fileSendBtn = document.getElementById('imFileSend');
  var fileCloseBtn = document.getElementById('imFileClose');
  var fileCancelBtn = document.getElementById('imFileCancel');
  var state = {
    me: parseInt(app.getAttribute('data-me') || '0', 10),
    peer: parseInt(app.getAttribute('data-peer') || '0', 10),
    lastId: parseInt(app.getAttribute('data-last-id') || '0', 10),
    lastDay: '',
    ws: null,
    authed: false,
    wsUrl: '',
    retry: 0,
    reconnectTimer: null,
    connectTimer: null,
    pollTimer: null,
    pollBusy: false,
    online: {},
    sending: '',
    sendingAttachment: 0,
    sendTimer: null,
    loadSeq: 0,
    enterSend: app.getAttribute('data-enter-send') !== '0',
    showOnline: app.getAttribute('data-show-online') !== '0',
    showRead: app.getAttribute('data-show-read') !== '0',
    sound: app.getAttribute('data-sound') !== '0',
    blockState: app.getAttribute('data-block-state') || '',
    fileMax: parseInt(app.getAttribute('data-file-max') || '67108864', 10),
    fileMode: app.getAttribute('data-file-mode') === 'direct' ? 'direct' : 'link',
    audio: null,
    typingSentAt: 0,
    typingActive: false,
    draftTimer: null,
    lastDraft: '',
    draftPeer: 0,
    uploadQueue: [],
    uploading: false,
    pendingFile: null,
    pendingPeer: 0,
    pendingNext: null,
    modalBusy: false
  };
  var lastRow = messagesEl ? messagesEl.querySelector('.im-row:last-of-type') : null;
  if (lastRow) { state.lastDay = lastRow.getAttribute('data-day') || ''; }

  function api(path, params) {
    var qs = [];
    params = params || {};
    Object.keys(params).forEach(function (k) {
      if (params[k] !== null && typeof params[k] !== 'undefined' && params[k] !== '') {
        qs.push(encodeURIComponent(k) + '=' + encodeURIComponent(params[k]));
      }
    });
    return fetch((ND.base || '/') + path + (qs.length ? '?' + qs.join('&') : ''), {
      credentials: 'same-origin',
      headers: { 'Accept': 'application/json' }
    }).then(function (r) {
      return r.json().then(function (j) {
        if (!r.ok || !j.ok) { throw new Error(j.error || '请求失败'); }
        return j;
      });
    });
  }

  function post(path, data) {
    var fd = new FormData();
    fd.append('_csrf', ND.csrf || '');
    Object.keys(data || {}).forEach(function (k) { fd.append(k, data[k]); });
    return fetch((ND.base || '/') + path, {
      method: 'POST', body: fd, credentials: 'same-origin',
      headers: { 'Accept': 'application/json' }
    }).then(function (r) {
      return r.json().then(function (j) {
        if (!r.ok || !j.ok) { throw new Error(j.error || '请求失败'); }
        return j;
      });
    });
  }

  function toast(text, bad) {
    var el = document.createElement('div');
    el.className = 'alert ' + (bad ? 'alert-error' : 'alert-success');
    el.style.position = 'fixed';
    el.style.right = '24px';
    el.style.bottom = '24px';
    el.style.zIndex = '99';
    el.style.margin = '0';
    el.textContent = text;
    document.body.appendChild(el);
    setTimeout(function () { el.remove(); }, 2600);
  }

  function ping() {
    if (!state.sound) { return; }
    try {
      var Ctx = window.AudioContext || window.webkitAudioContext;
      if (!Ctx) { return; }
      if (!state.audio) { state.audio = new Ctx(); }
      if (state.audio.state === 'suspended' && state.audio.resume) { state.audio.resume(); }
      var osc = state.audio.createOscillator();
      var gain = state.audio.createGain();
      osc.type = 'sine';
      osc.frequency.value = 880;
      gain.gain.setValueAtTime(0.0001, state.audio.currentTime);
      gain.gain.exponentialRampToValueAtTime(0.05, state.audio.currentTime + 0.01);
      gain.gain.exponentialRampToValueAtTime(0.0001, state.audio.currentTime + 0.12);
      osc.connect(gain);
      gain.connect(state.audio.destination);
      osc.start();
      osc.stop(state.audio.currentTime + 0.14);
    } catch (e) {}
  }

  function nearBottom() {
    if (!messagesEl) { return true; }
    return messagesEl.scrollHeight - messagesEl.scrollTop - messagesEl.clientHeight < 90;
  }

  function scrollBottom() {
    if (messagesEl) { messagesEl.scrollTop = messagesEl.scrollHeight; }
  }

  function fmtTime(ts) {
    return (ts && ts.length >= 16) ? ts.slice(11, 16) : '';
  }

  function dayLabel(day) {
    if (!day) { return ''; }
    var now = new Date();
    var today = now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0') + '-' + String(now.getDate()).padStart(2, '0');
    return day === today ? '今天' : day;
  }

  function contactEl(peer) {
    return contactsEl ? contactsEl.querySelector('.im-contact[data-peer="' + peer + '"]') : null;
  }

  function contactName(peer) {
    var el = contactEl(peer);
    return el ? (el.getAttribute('data-name') || '联系人') : '联系人';
  }

  function contactHue(peer) {
    var el = contactEl(peer);
    var av = el ? el.querySelector('.im-avatar') : null;
    var h = av ? av.style.getPropertyValue('--h') : '';
    return h || '220';
  }

  function preview(text) {
    text = String(text || '').replace(/\s+/g, ' ').replace(/^\s+|\s+$/g, '');
    return text.length > 34 ? text.slice(0, 34) + '…' : text;
  }

  function msgPreview(msg) {
    if (!msg) { return ''; }
    if (msg.body) { return msg.body; }
    var a = msg.attachment;
    if (a) { return a.is_image ? '[图片]' : '[文件] ' + a.name; }
    return '';
  }

  function updateContact(peer, msg, unread) {
    var el = contactEl(peer);
    if (!el) { return; }
    var p = el.querySelector('[data-preview]');
    var t = el.querySelector('.im-contact-top time');
    if (msg) {
      if (p) {
        var draft = (peer === state.peer && bodyEl) ? bodyEl.value.trim() : '';
        if (draft) {
          p.textContent = '草稿：' + preview(draft);
        } else {
          p.textContent = preview(msgPreview(msg));
        }
      }
      el.setAttribute('data-last', msgPreview(msg));
      el.classList.toggle('has-draft', !!(peer === state.peer && bodyEl && bodyEl.value.trim()));
      if (t && msg.created_at) { t.textContent = fmtTime(msg.created_at); }
    }
    if (typeof unread === 'number') { setContactUnread(peer, unread); }
  }

  function setContactUnread(peer, n) {
    var el = contactEl(peer);
    if (!el) { return; }
    var badge = el.querySelector('.im-badge');
    if (!badge) {
      badge = document.createElement('span');
      badge.className = 'im-badge';
      badge.hidden = true;
      el.appendChild(badge);
    }
    if (n > 0) {
      badge.hidden = false;
      badge.textContent = n > 99 ? '99+' : String(n);
      el.classList.add('has-unread');
    } else {
      badge.hidden = true;
      badge.textContent = '';
      el.classList.remove('has-unread');
    }
  }

  function setHeaderUnread(n) {
    var link = document.querySelector('.im-btn');
    if (!link) { return; }
    var badge = link.querySelector('.bell-dot');
    if (n > 0) {
      if (!badge) {
        badge = document.createElement('span');
        badge.className = 'bell-dot';
        link.appendChild(badge);
      }
      badge.textContent = n > 99 ? '99+' : String(n);
    } else if (badge) {
      badge.remove();
    }
  }

  function headerUnread() {
    var b = document.querySelector('.im-btn .bell-dot');
    return b ? (parseInt(b.textContent, 10) || 0) : 0;
  }

  function setConn(text, cls) {
    if (!connEl) { return; }
    connEl.textContent = text;
    connEl.className = 'im-conn' + (cls ? ' ' + cls : '');
  }

  function setOnline(peer, online) {
    online = !!online;
    state.online[peer] = online;
    if (!state.showOnline) { return; }
    var el = contactEl(peer);
    if (el) { el.classList.toggle('is-online', online); }
    if (peer === state.peer) {
      var head = document.querySelector('.im-chat-head');
      if (head) { head.classList.toggle('is-online', online); }
      if (presenceEl) {
        presenceEl.textContent = online ? '在线' : '离线消息会保留';
      }
      if (!online) { showTyping(peer, false); }
    }
  }

  function markReadUpTo(lastId) {
    lastId = parseInt(lastId, 10) || 0;
    if (!lastId || !messagesEl || !state.showRead) { return; }
    Array.prototype.forEach.call(messagesEl.querySelectorAll('.im-row.mine'), function (row) {
      if ((parseInt(row.getAttribute('data-id'), 10) || 0) > lastId) { return; }
      row.classList.add('is-read');
      row.setAttribute('data-read', '1');
      var r = row.querySelector('.im-read');
      if (r) { r.classList.add('is-read'); r.textContent = '已读'; }
    });
  }

  function presenceIdleText(peer) {
    return state.online[peer] ? '在线' : '离线消息会保留';
  }

  function showTyping(peer, active) {
    if (!state.showOnline || peer !== state.peer || !presenceEl || state.blockState) { return; }
    presenceEl.textContent = active ? '正在输入…' : presenceIdleText(peer);
  }

  function sendTyping(active) {
    active = !!active && !state.blockState && state.peer > 0 && !state.pendingPeer;
    if (state.typingActive === active) { return; }
    if (state.ws && state.ws.readyState === 1) {
      state.typingActive = active;
      try {
        state.ws.send(JSON.stringify({ type: 'typing', to: state.peer, active: active ? 1 : 0 }));
      } catch (e) {}
    } else if (!active) {
      state.typingActive = false;
      post('api/messages', { action: 'typing', to: state.peer, active: 0 }).catch(function () {});
    }
  }

  function setActive(peer) {
    if (!contactsEl) { return; }
    Array.prototype.forEach.call(contactsEl.querySelectorAll('.im-contact'), function (el) {
      el.classList.toggle('is-on', parseInt(el.getAttribute('data-peer'), 10) === peer);
    });
  }

  function showEmpty(show) {
    if (emptyEl) { emptyEl.hidden = !show; }
  }

  function avatar(contact, small) {
    var span = document.createElement('span');
    span.className = 'im-avatar' + (small ? ' sm' : '');
    span.style.setProperty('--h', String(contact.hue || 220));
    span.textContent = contact.initial || (contact.display || '?').slice(0, 1);
    var dot = document.createElement('i');
    dot.className = 'im-dot';
    span.appendChild(dot);
    return span;
  }

  function linkifyInto(el, text) {
    text = String(text || '');
    var re = /(https?:\/\/[^\s<>"']+)/gi;
    var last = 0;
    var m;
    while ((m = re.exec(text)) !== null) {
      if (m.index > last) { el.appendChild(document.createTextNode(text.slice(last, m.index))); }
      var a = document.createElement('a');
      a.className = 'im-link';
      a.href = m[0];
      a.target = '_blank';
      a.rel = 'noopener noreferrer nofollow';
      a.textContent = m[0];
      el.appendChild(a);
      last = m.index + m[0].length;
    }
    if (last < text.length) { el.appendChild(document.createTextNode(text.slice(last))); }
  }

  function copyText(text, label) {
    text = String(text == null ? '' : text);
    function ok() { toast(label || '已复制'); }
    function fallback() {
      var ta = document.createElement('textarea');
      ta.value = text;
      ta.setAttribute('readonly', 'readonly');
      ta.style.position = 'fixed';
      ta.style.left = '-9999px';
      ta.style.top = '0';
      document.body.appendChild(ta);
      ta.select();
      ta.setSelectionRange(0, ta.value.length);
      var done = false;
      try { done = document.execCommand('copy'); } catch (err) { done = false; }
      document.body.removeChild(ta);
      if (done) { ok(); } else { toast('复制失败，请手动选择文本'); }
    }
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(text).then(ok, fallback);
    } else {
      fallback();
    }
  }

  function renderAttachment(att) {
    var box = document.createElement('div');
    box.className = 'im-attachment';
    if (!att) { return box; }
    var url = att.url || '';
    var name = att.name || '文件';
    var title = att.title || name;
    var desc = att.description || '';
    var note = att.note || '';
    var share = att.share_url || '';
    var direct = att.direct_url || url;
    var card = document.createElement('div');
    card.className = 'im-file-card';
    var main = document.createElement('div');
    main.className = 'im-file-main';
    if (att.is_image && att.inline_url) {
      var ia = document.createElement('a');
      ia.className = 'im-image-link';
      ia.href = att.inline_url;
      ia.target = '_blank';
      ia.rel = 'noopener';
      var img = document.createElement('img');
      img.className = 'im-image';
      img.src = att.inline_url;
      img.alt = name;
      img.loading = 'lazy';
      img.decoding = 'async';
      ia.appendChild(img);
      main.appendChild(ia);
    }
    var f = document.createElement('a');
    f.className = 'im-file';
    f.href = url;
    f.rel = 'noopener';
    f.setAttribute('download', '');
    var ico = document.createElement('span');
    ico.className = 'im-file-ico';
    ico.textContent = '\ud83d\udcc4';
    var fb = document.createElement('span');
    fb.className = 'im-file-body';
    var b = document.createElement('b');
    b.className = 'im-file-name';
    b.textContent = title;
    var meta = document.createElement('span');
    meta.className = 'im-file-meta';
    meta.textContent = name + (att.size ? ' \u00b7 ' + fmtSize(att.size) : '');
    fb.appendChild(b);
    fb.appendChild(meta);
    f.appendChild(ico);
    f.appendChild(fb);
    main.appendChild(f);
    if (desc) {
      var d = document.createElement('div');
      d.className = 'im-file-desc';
      d.textContent = desc;
      main.appendChild(d);
    }
    if (note) {
      var n = document.createElement('div');
      n.className = 'im-file-note';
      n.textContent = note;
      main.appendChild(n);
    }
    var acts = document.createElement('div');
    acts.className = 'im-file-actions';
    var dl = document.createElement('a');
    dl.className = 'im-file-action';
    dl.href = url;
    dl.setAttribute('download', '');
    dl.textContent = '下载文件';
    acts.appendChild(dl);
    var dcl = document.createElement('button');
    dcl.type = 'button';
    dcl.className = 'im-file-action';
    dcl.setAttribute('data-copy-text', direct);
    dcl.setAttribute('data-copy-label', '文件直链已复制');
    dcl.textContent = '复制文件直链';
    acts.appendChild(dcl);
    if (share) {
      var sc = document.createElement('button');
      sc.type = 'button';
      sc.className = 'im-file-action';
      sc.setAttribute('data-copy-text', share);
      sc.setAttribute('data-copy-label', '分享链接已复制');
      sc.textContent = '复制分享链接';
      acts.appendChild(sc);
    }
    if (desc) {
      var dc = document.createElement('button');
      dc.type = 'button';
      dc.className = 'im-file-action';
      dc.setAttribute('data-copy-text', desc);
      dc.setAttribute('data-copy-label', '描述已复制');
      dc.textContent = '复制描述';
      acts.appendChild(dc);
    }
    main.appendChild(acts);
    card.appendChild(main);
    box.appendChild(card);
    return box;
  }

  function fmtSize(n) {
    n = parseInt(n, 10) || 0;
    if (n >= 1073741824) { return (n / 1073741824).toFixed(1) + ' GB'; }
    if (n >= 1048576) { return (n / 1048576).toFixed(1) + ' MB'; }
    if (n >= 1024) { return (n / 1024).toFixed(1) + ' KB'; }
    return n + ' B';
  }

  function appendMessage(msg, force) {
    if (!messagesEl) { return; }
    msg = normalize(msg);
    if (!msg.id || messagesEl.querySelector('.im-row[data-id="' + msg.id + '"]')) { return; }
    var mine = msg.mine;
    var day = (msg.created_at || '').slice(0, 10);
    if (day && day !== state.lastDay) {
      var d = document.createElement('div');
      d.className = 'im-day';
      d.textContent = dayLabel(day);
      messagesEl.appendChild(d);
      state.lastDay = day;
    }
    var row = document.createElement('div');
    row.className = 'im-row ' + (mine ? 'mine' : 'other');
    row.setAttribute('data-id', String(msg.id));
    row.setAttribute('data-day', day);
    if (!mine) {
      row.appendChild(avatar({
        hue: contactHue(state.peer),
        initial: (contactEl(state.peer) ? (contactEl(state.peer).querySelector('.im-avatar') || {}).textContent : '') || '?'
      }, true));
    }
    var wrap = document.createElement('div');
    wrap.className = 'im-bubble-wrap';
    var bubble = document.createElement('div');
    bubble.className = 'im-bubble' + (msg.attachment ? ' is-media' : '');
    if (msg.body && !msg.attachment) {
      var text = document.createElement('div');
      text.className = 'im-text';
      linkifyInto(text, msg.body);
      bubble.appendChild(text);
    }
    if (msg.attachment) { bubble.appendChild(renderAttachment(msg.attachment)); }
    var meta = document.createElement('div');
    meta.className = 'im-meta';
    var time = document.createElement('time');
    time.textContent = fmtTime(msg.created_at);
    meta.appendChild(time);
    if (mine && state.showRead) {
      var readEl = document.createElement('span');
      readEl.className = 'im-read' + (msg.read ? ' is-read' : '');
      readEl.textContent = msg.read ? '已读' : '未读';
      meta.appendChild(readEl);
      if (msg.read) { row.classList.add('is-read'); }
    }
    wrap.appendChild(bubble);
    wrap.appendChild(meta);
    row.setAttribute('data-read', msg.read ? '1' : '0');
    row.appendChild(wrap);
    showEmpty(false);
    var atBottom = nearBottom();
    messagesEl.appendChild(row);
    state.lastId = Math.max(state.lastId, msg.id);
    if (force || atBottom || mine) { scrollBottom(); }
  }

  function normalize(m) {
    var msg = {
      id: parseInt(m.id, 10) || 0,
      from: parseInt(m.from || m.from_id, 10) || 0,
      to: parseInt(m.to || m.to_id, 10) || 0,
      body: String(m.body || ''),
      created_at: String(m.created_at || ''),
      read_at: String(m.read_at || ''),
      read: m.read === true || String(m.read_at || '') !== '',
      mine: m.mine === true || parseInt(m.from || m.from_id, 10) === state.me,
      attachment: m.attachment || null
    };
    if (msg.attachment && (msg.attachment.note === undefined || msg.attachment.note === null)) {
      msg.attachment.note = msg.body || '';
    }
    return msg;
  }

  function renderMessages(rows) {
    if (!messagesEl) { return; }
    Array.prototype.forEach.call(messagesEl.querySelectorAll('.im-row,.im-day'), function (n) { n.remove(); });
    state.lastDay = '';
    state.lastId = 0;
    showEmpty(!rows.length);
    rows.forEach(function (m) { appendMessage(m, false); });
    if (rows.length) { scrollBottom(); }
  }

  function setChatHeader(contact) {
    if (!contact) {
      if (chatEl) { chatEl.hidden = true; }
      if (noContactEl) { noContactEl.hidden = false; }
      return;
    }
    if (chatEl) { chatEl.hidden = false; }
    if (noContactEl) { noContactEl.hidden = true; }
    var head = chatEl ? chatEl.querySelector('.im-chat-head') : null;
    if (!head) { return; }
    head.classList.remove('is-online');
    var av = head.querySelector('.im-avatar');
    if (av) {
      av.textContent = contact.initial || (contact.display || '?').slice(0, 1);
      av.style.setProperty('--h', String(contact.hue || 220));
      var dot = document.createElement('i');
      dot.className = 'im-dot';
      av.appendChild(dot);
    }
    var name = head.querySelector('.im-chat-who b');
    var displayName = contact.display || contact.username || '联系人';
    if (name) { name.textContent = displayName; }
    var emptyPeer = document.getElementById('imEmptyPeer');
    if (emptyPeer) { emptyPeer.textContent = displayName; }
    var profile = head.querySelector('.im-head-actions > a');
    if (profile) { profile.href = (ND.base || '/') + 'u/' + contact.id; }
    setOnline(parseInt(contact.id, 10), !!state.online[parseInt(contact.id, 10)]);
  }

  function makeBlockForm(action, label, danger) {
    var f = document.createElement('form');
    f.method = 'post';
    f.action = (ND.base || '/') + 'messages';
    f.setAttribute('data-confirm', action === 'block'
      ? '拉黑后，对方将无法给你发送私信，你也不会再收到对方的消息提醒。'
      : '解除拉黑后，你们可以继续互相发送消息。');
    var csrf = document.createElement('input');
    csrf.type = 'hidden'; csrf.name = '_csrf'; csrf.value = ND.csrf || '';
    var act = document.createElement('input');
    act.type = 'hidden'; act.name = 'action'; act.value = action;
    var peer = document.createElement('input');
    peer.type = 'hidden'; peer.name = 'peer'; peer.value = String(state.peer);
    var btn = document.createElement('button');
    btn.type = 'submit';
    btn.className = 'im-mini-link' + (danger ? ' danger' : '');
    btn.textContent = label;
    f.appendChild(csrf); f.appendChild(act); f.appendChild(peer); f.appendChild(btn);
    return f;
  }

  function renderBlockSlot(contact) {
    if (!blockSlot || !contact) { return; }
    while (blockSlot.firstChild) { blockSlot.removeChild(blockSlot.firstChild); }
    if (state.blockState === 'self') {
      blockSlot.appendChild(makeBlockForm('unblock', '解除拉黑', false));
    } else if (state.blockState === '') {
      blockSlot.appendChild(makeBlockForm('block', '拉黑', true));
    }
  }

  function setComposerBlocked() {
    if (!form || !bodyEl) { return; }
    var blocked = state.blockState !== '';
    form.classList.toggle('is-blocked', blocked);
    bodyEl.disabled = blocked;
    if (sendBtn) { sendBtn.disabled = blocked; }
    if (attachBtn) { attachBtn.disabled = blocked; }
    var note = document.getElementById('imBlockNote');
    if (blocked) {
      if (!note) {
        note = document.createElement('div');
        note.className = 'im-block-note';
        note.id = 'imBlockNote';
        note.innerHTML = '<span class="im-block-note-ico">🔒</span>';
        form.parentNode.insertBefore(note, form);
      }
      var text = note.querySelector('.im-block-note-text');
      if (!text) {
        text = document.createElement('span');
        text.className = 'im-block-note-text';
        note.appendChild(text);
      }
      text.textContent = state.blockState === 'self'
        ? '你已将对方拉黑，解除后可继续发送消息。'
        : '对方已将你拉黑，你暂时无法发送消息。';
    } else if (note) {
      note.remove();
    }
  }

  function flushDraft(silent) {
    if (!state.peer || state.blockState) { return; }
    var body = bodyEl ? bodyEl.value : '';
    if (body === state.lastDraft) { return; }
    state.lastDraft = body;
    state.draftPeer = state.peer;
    if (state.draftTimer) { clearTimeout(state.draftTimer); state.draftTimer = null; }
    post('api/message-draft', { to: state.peer, body: body }).catch(function () {
      if (!silent) { toast('草稿保存失败', true); }
    });
  }

  function queueDraft() {
    if (!state.peer || state.blockState) { return; }
    if (state.draftTimer) { clearTimeout(state.draftTimer); }
    state.draftTimer = setTimeout(function () {
      state.draftTimer = null;
      flushDraft(true);
    }, 700);
  }

  function loadPeer(peer, push) {
    peer = parseInt(peer, 10) || 0;
    if (!peer) { return; }
    if (peer === state.peer && chatEl && !chatEl.hidden) { return; }
    flushDraft(true);
    if (state.pendingFile) { closeFileModal(true); }
    sendTyping(false);
    var seq = ++state.loadSeq;
    setActive(peer);
    // 先用联系人列表里的资料更新标题，避免接口返回前仍显示上一个用户的名字。
    var known = contactEl(peer);
    if (known) {
      var knownAv = known.querySelector('.im-avatar');
      var knownHue = knownAv ? parseInt(knownAv.style.getPropertyValue('--h'), 10) : 220;
      setChatHeader({
        id: peer,
        display: known.getAttribute('data-name') || '',
        initial: knownAv ? (knownAv.textContent || '').replace(/\s+/g, '').slice(0, 1) : '',
        hue: isNaN(knownHue) ? 220 : knownHue
      });
    }
    api('api/messages', { peer: peer }).then(function (j) {
      if (seq !== state.loadSeq) { return; }
      state.peer = peer;
      state.lastId = parseInt(j.last_id, 10) || 0;
      state.lastDay = '';
      state.blockState = j.contact && j.contact.block_state ? j.contact.block_state : '';
      setChatHeader(j.contact);
      renderMessages(j.messages || []);
      renderBlockSlot(j.contact);
      setComposerBlocked();
      if (bodyEl) {
        bodyEl.value = j.contact && j.contact.draft ? j.contact.draft : '';
        state.lastDraft = bodyEl.value;
      }
      if (j.read_last) { markReadUpTo(j.read_last); }
      var last = (j.messages || []).length ? j.messages[j.messages.length - 1] : null;
      updateContact(peer, last, 0);
      setContactUnread(peer, 0);
      setHeaderUnread(j.unread || 0);
      if (push && window.history && history.replaceState) {
        history.replaceState(null, '', (ND.base || '/') + 'messages/' + peer);
      }
      if (bodyEl && !state.blockState) { bodyEl.focus(); }
      if (state.authed) {
        sendRead(peer);
        sendTyping(!!(bodyEl && bodyEl.value.length));
      }
    }).catch(function (e) {
      toast(e.message || '会话加载失败', true);
    });
  }

  function sendRead(peer) {
    if (state.ws && state.authed) {
      state.ws.send(JSON.stringify({ type: 'read', peer: peer }));
    }
    setContactUnread(peer, 0);
  }

  function clearComposer() {
    sendTyping(false);
    if (bodyEl) { bodyEl.value = ''; bodyEl.focus(); }
    var own = contactEl(state.peer);
    if (own) {
      var pv = own.querySelector('[data-preview]');
      if (pv) { pv.textContent = preview(own.getAttribute('data-last') || '开始聊天'); }
      own.classList.remove('has-draft');
    }
    state.sending = '';
    state.sendingAttachment = 0;
    state.lastDraft = '';
    if (state.draftTimer) { clearTimeout(state.draftTimer); state.draftTimer = null; }
    if (state.sendTimer) { clearTimeout(state.sendTimer); state.sendTimer = null; }
    if (sendBtn) { sendBtn.disabled = state.blockState !== ''; }
    pumpUploadQueue();
  }

  function failComposer(message) {
    state.sending = '';
    state.sendingAttachment = 0;
    if (state.sendTimer) { clearTimeout(state.sendTimer); state.sendTimer = null; }
    if (sendBtn) { sendBtn.disabled = state.blockState !== ''; }
    if (message) { toast(message, true); }
    pumpUploadQueue();
  }

  function armSendTimeout() {
    if (state.sendTimer) { clearTimeout(state.sendTimer); }
    state.sendTimer = setTimeout(function () {
      state.sendTimer = null;
      if (!state.sending) { return; }
      failComposer('发送超时，请检查网络后重试');
    }, 12000);
  }

  function submitMessage(attachmentId) {
    var body = bodyEl ? bodyEl.value.trim() : '';
    attachmentId = parseInt(attachmentId, 10) || 0;
    if ((!body && !attachmentId) || !state.peer || state.sending || state.blockState) { return; }
    if (body.length > 2000) { body = body.slice(0, 2000); }
    state.sending = body || '[附件]';
    state.sendingAttachment = attachmentId;
    if (sendBtn) { sendBtn.disabled = true; }
    armSendTimeout();
    if (state.ws && state.authed && state.ws.readyState === 1) {
      state.ws.send(JSON.stringify({ type: 'send', to: state.peer, body: body, attachment: attachmentId }));
      return;
    }
    var fd = new FormData();
    fd.append('_csrf', ND.csrf || '');
    fd.append('to', String(state.peer));
    fd.append('body', body);
    if (attachmentId) { fd.append('attachment', String(attachmentId)); }
    fetch((ND.base || '/') + 'api/im-send', {
      method: 'POST',
      body: fd,
      credentials: 'same-origin'
    }).then(function (r) { return r.json(); }).then(function (j) {
      if (!j.ok) { throw new Error(j.error || '发送失败'); }
      appendMessage(j.message, true);
      updateContact(state.peer, j.message, 0);
      clearComposer();
    }).catch(function (e) {
      failComposer(e.message || '发送失败');
    });
  }

  function showUpload(name, pct) {
    if (!uploadBar) { return; }
    uploadBar.hidden = false;
    if (uploadName) { uploadName.textContent = name || '正在上传'; }
    pct = Math.max(0, Math.min(100, parseInt(pct, 10) || 0));
    if (uploadFill) { uploadFill.style.width = pct + '%'; }
    if (uploadPct) { uploadPct.textContent = pct + '%'; }
  }

  function hideUpload() {
    if (uploadBar) { uploadBar.hidden = true; }
    if (uploadFill) { uploadFill.style.width = '0%'; }
    if (uploadPct) { uploadPct.textContent = '0%'; }
  }

  function setFileError(message) {
    if (!fileError) { return; }
    fileError.textContent = message || '';
    fileError.classList.toggle('is-on', !!message);
  }

  function syncFileModeUi() {
    // 两种发送方式都保存描述；区别只在是否生成分享链接。
  }

  function setFileModalMode(mode) {
    Array.prototype.forEach.call(document.querySelectorAll('input[name="im_file_send_mode"]'), function (r) {
      r.checked = r.value === mode;
    });
    syncFileModeUi();
  }

  function openFileModal(attachment, file, next) {
    if (!fileModal) {
      submitMessage(attachment.id);
      if (next) { next(); }
      return;
    }
    sendTyping(false);
    state.pendingFile = attachment;
    state.pendingPeer = state.peer;
    state.pendingNext = next || null;
    state.modalBusy = false;
    if (fileMeta) {
      fileMeta.textContent = (file && file.name ? file.name : attachment.name) + ' · ' + fmtSize(attachment.size) + ' · 已上传，等待发送';
    }
    if (fileDesc) { fileDesc.value = ''; }
    if (fileNote) { fileNote.value = ''; }
    setFileError('');
    setFileModalMode(state.fileMode === 'direct' ? 'direct' : 'link');
    if (fileSendBtn) { fileSendBtn.disabled = false; fileSendBtn.textContent = '发送'; }
    fileModal.hidden = false;
    document.body.classList.add('im-modal-open');
    setTimeout(function () {
      if (fileDesc) { fileDesc.focus(); }
    }, 30);
  }

  function resetFileModal() {
    state.pendingFile = null;
    state.pendingPeer = 0;
    state.modalBusy = false;
    if (fileModal) { fileModal.hidden = true; }
    document.body.classList.remove('im-modal-open');
    setFileError('');
    if (fileSendBtn) { fileSendBtn.disabled = false; fileSendBtn.textContent = '发送'; }
  }

  function closeFileModal(discard) {
    var att = state.pendingFile;
    if (!att) { return; }
    var next = state.pendingNext;
    if (discard && !state.modalBusy) {
      post('api/im-discard', { attachment: att.id }).catch(function () {});
    }
    resetFileModal();
    if (next) { next(); }
  }

  function fileSendMode() {
    var checked = document.querySelector('input[name="im_file_send_mode"]:checked');
    return checked && checked.value === 'direct' ? 'direct' : 'link';
  }

  function sendPendingFile() {
    var att = state.pendingFile;
    if (!att || state.modalBusy) { return; }
    state.modalBusy = true;
    if (fileSendBtn) { fileSendBtn.disabled = true; fileSendBtn.textContent = '发送中…'; }
    setFileError('');
    var fd = new FormData();
    fd.append('_csrf', ND.csrf || '');
    fd.append('to', String(state.pendingPeer));
    fd.append('attachment', String(att.id));
    fd.append('mode', fileSendMode());
    fd.append('desc', fileDesc ? fileDesc.value : '');
    fd.append('note', fileNote ? fileNote.value : '');
    fetch((ND.base || '/') + 'api/im-send-file', {
      method: 'POST',
      body: fd,
      credentials: 'same-origin'
    }).then(function (r) { return r.json(); }).then(function (j) {
      if (!j.ok) { throw new Error(j.error || '发送失败'); }
      var msg = normalize(j.message || {});
      if (state.peer === (parseInt(msg.to, 10) || 0)) {
        appendMessage(msg, true);
      }
      updateContact(msg.to, msg, 0);
      state.modalBusy = false;
      var next = state.pendingNext;
      resetFileModal();
      clearComposer();
      toast(j.mode === 'link' ? '已保存到聊天文件并发送卡片' : '已保存到聊天文件并发送卡片');
      if (next) { next(); }
    }).catch(function (e) {
      state.modalBusy = false;
      if (fileSendBtn) { fileSendBtn.disabled = false; fileSendBtn.textContent = '发送'; }
      setFileError(e.message || '发送失败');
    });
  }

  function uploadOne(file, next) {
    if (!file) { next(); return; }
    if (file.size > state.fileMax) {
      toast('「' + file.name + '」超过 ' + fmtSize(state.fileMax) + '，无法发送', true);
      next();
      return;
    }
    state.uploading = true;
    showUpload(file.name, 0);
    var fd = new FormData();
    fd.append('_csrf', ND.csrf || '');
    fd.append('to', String(state.peer));
    fd.append('file', file);
    var xhr = new XMLHttpRequest();
    xhr.open('POST', (ND.base || '/') + 'api/im-upload', true);
    xhr.withCredentials = true;
    xhr.upload.onprogress = function (e) {
      if (e.lengthComputable) { showUpload(file.name, Math.round(e.loaded / e.total * 100)); }
    };
    xhr.onload = function () {
      state.uploading = false;
      var j = null;
      try { j = JSON.parse(xhr.responseText); } catch (e) {}
      if (xhr.status < 200 || xhr.status >= 300 || !j || !j.ok) {
        hideUpload();
        toast((j && j.error) || '上传失败（HTTP ' + xhr.status + '）', true);
        next();
        return;
      }
      showUpload(file.name, 100);
      setTimeout(hideUpload, 350);
      if (j.attachment) {
        openFileModal(j.attachment, file, next);
      } else {
        next();
      }
    };
    xhr.onerror = function () {
      state.uploading = false;
      hideUpload();
      toast('上传失败，请检查网络', true);
      next();
    };
    xhr.send(fd);
  }

  function pumpUploadQueue() {
    if (state.uploading || state.sending || state.blockState || !state.peer) { return; }
    if (!state.uploadQueue.length) { return; }
    var file = state.uploadQueue.shift();
    uploadOne(file, pumpUploadQueue);
  }

  function queueFiles(files) {
    if (!files || !files.length || state.blockState) { return; }
    Array.prototype.forEach.call(files, function (f) { state.uploadQueue.push(f); });
    pumpUploadQueue();
  }

  function wsHandle(data) {
    var type = data.type || '';
    if (type === 'ready') {
      state.authed = true;
      state.retry = 0;
      if (state.connectTimer) { clearTimeout(state.connectTimer); state.connectTimer = null; }
      setConn('实时通道', 'is-live');
      stopPolling();
      (data.online || []).forEach(function (id) { setOnline(parseInt(id, 10), true); });
      var unread = data.unread || {};
      Object.keys(unread).forEach(function (id) { setContactUnread(parseInt(id, 10), parseInt(unread[id], 10) || 0); });
      setHeaderUnread(parseInt(data.unread_total, 10) || 0);
      if (state.peer) { sendRead(state.peer); }
      if (state.peer && bodyEl && bodyEl.value.length) { sendTyping(true); }
      return;
    }
    if (type === 'presence') {
      var online = {};
      (data.online || []).forEach(function (id) { online[parseInt(id, 10)] = true; });
      Object.keys(state.online).forEach(function (id) {
        if (!online[parseInt(id, 10)]) { setOnline(parseInt(id, 10), false); }
      });
      Object.keys(online).forEach(function (id) { setOnline(parseInt(id, 10), true); });
      return;
    }
    if (type === 'typing') {
      showTyping(parseInt(data.from, 10) || 0, parseInt(data.active, 10) !== 0);
      return;
    }
    if (type === 'message') {
      var msg = normalize(data.message || {});
      if (msg.from === state.peer) {
        showTyping(state.peer, false);
        appendMessage(msg, nearBottom());
        updateContact(state.peer, msg, 0);
        sendRead(state.peer);
        setHeaderUnread(Math.max(0, headerUnread() - 1));
      } else {
        ping();
        var el = contactEl(msg.from);
        var n = parseInt(el && el.querySelector('.im-badge') ? (el.querySelector('.im-badge').textContent || '0') : '0', 10) + 1;
        updateContact(msg.from, msg, n);
        setHeaderUnread(headerUnread() + 1);
      }
      return;
    }
    if (type === 'sent') {
      var sent = normalize(data.message || {});
      if (sent.to === state.peer) { appendMessage(sent, true); }
      updateContact(sent.to, sent);
      if (state.sending && (sent.body === state.sending || (state.sendingAttachment && sent.attachment && sent.attachment.id === state.sendingAttachment))) {
        clearComposer();
      }
      if (sendBtn) { sendBtn.disabled = state.blockState !== ''; }
      return;
    }
    if (type === 'read') {
      if (parseInt(data.by, 10) === state.peer && data.last_id) { markReadUpTo(data.last_id); }
      return;
    }
    if (type === 'error') {
      failComposer(data.message || '消息发送失败');
      return;
    }
    if (type === 'auth_fail') {
      setConn('需要刷新', 'is-error');
      if (state.ws) { state.ws.close(); }
    }
  }

  function connect() {
    if (!window.WebSocket) {
      setConn('浏览器不支持实时连接', 'is-error');
      startPolling();
      return;
    }
    setConn('连接中', '');
    api('api/im-token').then(function (j) {
      state.wsUrl = j.ws || '';
      if (!state.wsUrl) { throw new Error('未配置 WebSocket 地址'); }
      var ws = new WebSocket(state.wsUrl);
      state.ws = ws;
      ws.onopen = function () {
        state.retry = 0;
        ws.send(JSON.stringify({ type: 'auth', token: j.token }));
      };
      if (state.connectTimer) { clearTimeout(state.connectTimer); }
      state.connectTimer = setTimeout(function () {
        state.connectTimer = null;
        if (state.authed) { return; }
        setConn('实时连接不可用 · 轮询', 'is-error');
        startPolling();
        try { ws.close(); } catch (e) {}
      }, 6000);
      ws.onmessage = function (ev) {
        var data;
        try { data = JSON.parse(ev.data); } catch (e) { return; }
        wsHandle(data);
      };
      ws.onerror = function () {
        setConn('实时连接异常', 'is-error');
      };
      ws.onclose = function () {
        state.authed = false;
        if (state.connectTimer) { clearTimeout(state.connectTimer); state.connectTimer = null; }
        setConn('已断开 · 自动重连', 'is-error');
        startPolling();
        if (state.reconnectTimer) { clearTimeout(state.reconnectTimer); }
        var wait = Math.min(15000, 1200 * Math.pow(2, state.retry));
        state.retry += 1;
        state.reconnectTimer = setTimeout(connect, wait);
      };
    }).catch(function () {
      setConn('实时连接不可用 · 轮询', 'is-error');
      startPolling();
    });
  }

  function stopPolling() {
    if (state.pollTimer) {
      clearInterval(state.pollTimer);
      state.pollTimer = null;
    }
  }

  function startPolling() {
    if (state.pollTimer) { return; }
    state.pollTimer = setInterval(poll, 3500);
    poll();
  }

  function poll() {
    if (state.authed || !state.peer || state.pollBusy) { return; }
    state.pollBusy = true;
    api('api/messages', { peer: state.peer, after: state.lastId }).then(function (j) {
      (j.messages || []).forEach(function (m) {
        appendMessage(m, state.peer === parseInt(m.from || m.from_id, 10));
        updateContact(state.peer, m, 0);
      });
      if (j.read_last) { markReadUpTo(j.read_last); }
      if (j.contacts) { syncContacts(j.contacts); }
      setHeaderUnread(j.unread || 0);
    }).catch(function () {}).then(function () {
      state.pollBusy = false;
    });
  }

  function syncContacts(list) {
    (list || []).forEach(function (c) {
      var id = parseInt(c.id, 10);
      updateContact(id, c.last_body ? { body: c.last_body, created_at: c.last_at } : null, parseInt(c.unread, 10) || 0);
      var el = contactEl(id);
      if (c.has_draft && c.draft) {
        var p = el ? el.querySelector('[data-preview]') : null;
        if (p) { p.textContent = '草稿：' + preview(c.draft); }
        if (el) { el.classList.add('has-draft'); }
      }
    });
  }

  function filterContacts() {
    if (!contactsEl) { return; }
    var q = (searchEl ? searchEl.value : '').toLowerCase().replace(/^\s+|\s+$/g, '');
    var n = 0;
    Array.prototype.forEach.call(contactsEl.querySelectorAll('.im-contact'), function (el) {
      var name = (el.getAttribute('data-name') || '').toLowerCase();
      var show = !q || name.indexOf(q) !== -1;
      el.hidden = !show;
      if (show) { n += 1; }
    });
    if (countEl) { countEl.textContent = String(n); }
  }

  if (messagesEl) {
    messagesEl.addEventListener('click', function (e) {
      var btn = e.target.closest ? e.target.closest('[data-copy-text]') : null;
      if (btn && messagesEl.contains(btn)) {
        e.preventDefault();
        copyText(btn.getAttribute('data-copy-text') || '', btn.getAttribute('data-copy-label') || '已复制');
        return;
      }
      var msgAv = e.target.closest ? e.target.closest('.im-row .im-avatar') : null;
      if (msgAv && state.peer) {
        var row = msgAv.closest('.im-row');
        if (row && !row.classList.contains('mine')) {
          e.preventDefault();
          window.location.href = (ND.base || '/') + 'u/' + state.peer;
        }
      }
    });
  }

  if (chatEl) {
    chatEl.addEventListener('click', function (e) {
      var av = e.target.closest ? e.target.closest('.im-chat-head .im-avatar') : null;
      if (!av || !state.peer) { return; }
      e.preventDefault();
      window.location.href = (ND.base || '/') + 'u/' + state.peer;
    });
  }

  if (contactsEl) {
    contactsEl.addEventListener('click', function (e) {
      var av = e.target.closest ? e.target.closest('.im-contact .im-avatar') : null;
      if (av) {
        var owner = av.closest('.im-contact');
        if (owner && !e.metaKey && !e.ctrlKey && !e.shiftKey && e.button === 0) {
          e.preventDefault();
          e.stopPropagation();
          window.location.href = (ND.base || '/') + 'u/' + owner.getAttribute('data-peer');
          return;
        }
      }

      var link = e.target.closest ? e.target.closest('.im-contact') : null;
      if (!link || !contactsEl.contains(link)) { return; }
      if (e.metaKey || e.ctrlKey || e.shiftKey || e.button !== 0) { return; }
      e.preventDefault();
      loadPeer(link.getAttribute('data-peer'), true);
    });
  }
  if (searchEl) { searchEl.addEventListener('input', filterContacts); }
  if (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      sendTyping(false);
      submitMessage(0);
    });
  }
  function insertNewline() {
    if (!bodyEl) { return; }
    var start = bodyEl.selectionStart;
    var end = bodyEl.selectionEnd;
    var value = bodyEl.value;
    if (value.length >= 2000) { return; }
    bodyEl.value = value.slice(0, start) + '\n' + value.slice(end);
    bodyEl.selectionStart = bodyEl.selectionEnd = start + 1;
    queueDraft();
    sendTyping(bodyEl.value.length > 0);
  }

  if (bodyEl) {
    bodyEl.addEventListener('input', function () {
      queueDraft();
      var own = contactEl(state.peer);
      if (own) {
        var pv = own.querySelector('[data-preview]');
        var draft = bodyEl.value.trim();
        if (pv) { pv.textContent = draft ? '草稿：' + preview(draft) : preview(own.getAttribute('data-last') || '开始聊天'); }
        own.classList.toggle('has-draft', !!draft);
      }
      sendTyping(bodyEl.value.length > 0);
    });
    bodyEl.addEventListener('keydown', function (e) {
      if (e.key !== 'Enter' || e.isComposing || e.keyCode === 229) { return; }
      var mod = e.ctrlKey || e.metaKey;
      if (state.enterSend) {
        if (mod) {
          e.preventDefault();
          insertNewline();
        } else if (!e.shiftKey) {
          e.preventDefault();
          sendTyping(false);
          submitMessage(0);
        }
      } else if (mod) {
        e.preventDefault();
        sendTyping(false);
        submitMessage(0);
      }
    });
  }

  if (attachBtn && fileInput) {
    attachBtn.addEventListener('click', function () { fileInput.click(); });
    fileInput.addEventListener('change', function () {
      queueFiles(fileInput.files);
      fileInput.value = '';
    });
  }

  Array.prototype.forEach.call(document.querySelectorAll('input[name="im_file_send_mode"]'), function (r) {
    r.addEventListener('change', syncFileModeUi);
  });
  if (fileSendBtn) { fileSendBtn.addEventListener('click', sendPendingFile); }
  if (fileCloseBtn) { fileCloseBtn.addEventListener('click', function () { closeFileModal(true); }); }
  if (fileCancelBtn) { fileCancelBtn.addEventListener('click', function () { closeFileModal(true); }); }
  if (fileModal) {
    fileModal.addEventListener('click', function (e) {
      if (e.target === fileModal && !state.modalBusy) { closeFileModal(true); }
    });
  }
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && state.pendingFile && !state.modalBusy) {
      closeFileModal(true);
    }
  });

  // 让聊天面板底边不超过视口。页头高度随主题和窄屏变化，不能靠固定 188px 猜。
  var shellEl = document.getElementById('imApp');
  function fitShell() {
    if (!shellEl) { return; }
    var rect = shellEl.getBoundingClientRect();
    var docTop = rect.top + (window.pageYOffset || document.documentElement.scrollTop || 0);
    var available = window.innerHeight - docTop - (window.innerWidth <= 900 ? 8 : 16);
    shellEl.style.height = Math.max(320, Math.floor(available)) + 'px';
  }
  fitShell();
  window.addEventListener('resize', fitShell);
  window.addEventListener('load', fitShell);
  if (state.peer) { setActive(state.peer); }
  filterContacts();
  if (state.peer) { setTimeout(scrollBottom, 0); }
  connect();
})();
