<?php
$__last = 0;
foreach ($messages as $m) {
    if ((int) $m['id'] > $__last) {
        $__last = (int) $m['id'];
    }
}
?>
<div class="page-head compact discuss-page-head">
  <div>
    <nav class="crumbs"><a href="<?= e(url('home')) ?>">首页</a><span class="sep">/</span><span>公共讨论区</span></nav>
    <h1>公共讨论区</h1>
    <p class="muted">所有成员共用的公开讨论区。技术、比赛、资料、日常都可以聊，内容公开可见。</p>
  </div>
  <div class="page-actions">
    <span class="pub-badge"><?= icon('comment', 15) ?> <?= (int) $message_count ?> 条消息</span>
    <span class="pub-badge"><?= icon('users', 15) ?> <?= count($participants) ?> 位参与者</span>
  </div>
</div>

<div class="discuss-layout">
  <section class="card discuss-card">
    <div class="card-toolbar discuss-toolbar">
      <span class="card-title"><?= icon('comment', 17) ?> 全部讨论</span>
      <span class="muted small">今天 <?= (int) $today_count ?> 条 · 实时</span>
    </div>
    <div class="pub-stream" id="pubStream" data-last="<?= $__last ?>" data-api="<?= e(url('api/discuss')) ?>" data-token="<?= e(url('api/im-token')) ?>" data-me="<?= $me ? (int) $me['id'] : 0 ?>" data-admin="<?= $me && ((int) $me['id'] === 1 || is_admin($me)) ? 1 : 0 ?>" data-profile="<?= e(rtrim(ND_BASE_URL, '/') . '/u/__ID__') ?>">
      <?php if ($messages): ?><div class="pub-older"><button class="btn sm ghost" type="button" id="pubOlder" data-before="<?= (int) $messages[0]['id'] ?>"><?= icon('clock', 14) ?> 加载更早的消息</button></div><?php endif; ?>
      <?php if (!$messages): ?>
        <div class="pub-empty" id="pubEmpty"><?= icon('comment', 34) ?><b>还没有人发言</b><span>来发第一条消息，打个招呼或约一场训练赛。</span></div>
      <?php else: ?>
        <div id="pubList">
          <?php foreach ($messages as $m): ?>
            <?php echo discuss_render_message($m, $me); ?>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
    <div class="pub-jump" id="pubJump" hidden><button class="btn sm" type="button">有新消息，回到最新</button></div>
    <?php if ($me): ?>
      <form class="pub-composer" id="pubForm" method="post" action="<?= e(url('discuss')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="post">
        <input type="hidden" name="reply_to" id="pubReplyTo" value="0">
        <div class="pub-reply-bar" id="pubReplyBar" hidden>
          <span>回复 <b id="pubReplyName"></b></span>
          <button type="button" id="pubReplyCancel">取消</button>
        </div>
        <div class="pub-compose-row">
          <span class="msg-avatar composer-avatar"><?= e(mb_substr(social_user_display($me), 0, 1, 'UTF-8')) ?></span>
          <textarea name="body" id="pubBody" rows="1" maxlength="50000" placeholder="说点什么… Enter 发送，Ctrl+Enter 换行。纯文本，换行和空格会保留" required></textarea>
          <button class="btn" type="submit" id="pubSend"><?= icon('send', 16) ?> <span>发送</span></button>
        </div>
        <div class="pub-compose-foot"><span id="pubStatus" class="muted small">公开可见，请友善发言</span><span class="muted small"><span id="pubCount">0</span> / 50000</span></div>
      </form>
    <?php else: ?>
      <div class="pub-login">登录后即可参与讨论。<a class="btn sm" href="<?= e(url('login')) ?>">去登录</a><a class="btn sm ghost" href="<?= e(url('register')) ?>">注册</a></div>
    <?php endif; ?>
  </section>

  <aside class="discuss-side">
    <section class="card">
      <div class="card-toolbar"><span class="card-title">最近参与</span></div>
      <?php if (!$participants): ?>
        <p class="muted small" style="padding:14px 16px">暂无参与者</p>
      <?php else: ?>
        <div class="pub-people">
          <?php foreach ($participants as $u): ?>
            <a class="pub-person" href="<?= e(url('profile', array('id' => (int) $u['id']))) ?>"><span class="msg-avatar"><?= e(mb_substr(social_user_display($u), 0, 1, 'UTF-8')) ?></span><span><?= e(social_user_display($u)) ?></span></a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
    <section class="card">
      <div class="card-toolbar"><span class="card-title">讨论区规则</span></div>
      <div class="pub-rules">
        <p>公开区域，所有登录成员都能发言，访客可以阅读。</p>
        <p>纯文本消息，空格和换行原样保留；链接自动识别。引用回复会显示原消息。</p>
        <p>自己的消息可以删除，管理员可以清理违规内容。</p>
      </div>
    </section>
  </aside>
</div>

<script>
(function () {
  var stream = document.getElementById('pubStream');
  var form = document.getElementById('pubForm');
  var list = document.getElementById('pubList');
  var input = document.getElementById('pubBody');
  var status = document.getElementById('pubStatus');
  var count = document.getElementById('pubCount');
  var jump = document.getElementById('pubJump');
  var lastId = parseInt(stream.getAttribute('data-last') || '0', 10);
  var api = stream.getAttribute('data-api');
  var tokenApi = stream.getAttribute('data-token') || '';
  var meId = parseInt(stream.getAttribute('data-me') || '0', 10);
  var isAdmin = stream.getAttribute('data-admin') === '1';
  var profileBase = stream.getAttribute('data-profile') || '/u/__ID__';
  var nearBottom = true;
  var socket = null;
  var wsAuthed = false;
  var pendingSend = false;
  var reconnectTimer = null;
  var reconnectStep = 0;

  function scrollBottom(force) {
    if (force || nearBottom) {
      stream.scrollTop = stream.scrollHeight;
    }
  }
  stream.addEventListener('scroll', function () {
    nearBottom = stream.scrollHeight - stream.scrollTop - stream.clientHeight < 120;
    if (nearBottom) { jump.hidden = true; }
  });
  if (jump) { jump.addEventListener('click', function () { scrollBottom(true); jump.hidden = true; }); }

  var trashIcon = '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"/></svg>';
  var replyIcon = '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 17H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v3"/><path d="M13 21l4-4-4-4"/><path d="M21 21v-2a4 4 0 0 0-4-4h-4"/></svg>';

  function setStatus(text) {
    if (status) { status.textContent = text; }
  }

  function ensureList() {
    if (list && document.body.contains(list)) { return list; }
    var empty = document.getElementById('pubEmpty');
    if (empty) { empty.remove(); }
    list = document.createElement('div');
    list.id = 'pubList';
    stream.appendChild(list);
    return list;
  }

  function profileUrl(id) {
    return profileBase.replace('__ID__', String(id));
  }

  function buildMessage(p) {
    var mine = meId > 0 && parseInt(p.user_id, 10) === meId;
    var art = document.createElement('article');
    art.className = 'pub-msg' + (mine ? ' is-mine' : '');
    art.id = 'm' + p.id;
    art.setAttribute('data-id', String(p.id));
    art.setAttribute('data-user', p.name || '');

    var avatar = document.createElement('a');
    avatar.className = 'msg-avatar';
    avatar.href = profileUrl(p.user_id);
    avatar.title = p.name || '';
    avatar.textContent = p.initial || '?';
    art.appendChild(avatar);

    var main = document.createElement('div');
    main.className = 'msg-main';
    var head = document.createElement('header');
    head.className = 'msg-head';
    var nameLink = document.createElement('a');
    nameLink.className = 'msg-name';
    nameLink.href = profileUrl(p.user_id);
    nameLink.textContent = p.name || '';
    head.appendChild(nameLink);
    if (p.role) {
      var role = document.createElement('span');
      role.className = 'msg-role';
      role.textContent = p.role;
      head.appendChild(role);
    }
    var time = document.createElement('time');
    time.className = 'msg-time';
    time.setAttribute('datetime', p.created_at || '');
    time.title = p.created_at || '';
    time.textContent = p.created_ago || '';
    head.appendChild(time);
    if (mine || isAdmin) {
      var del = document.createElement('button');
      del.className = 'msg-del';
      del.type = 'button';
      del.title = '删除';
      del.setAttribute('data-delete', String(p.id));
      del.innerHTML = trashIcon;
      head.appendChild(del);
    }
    main.appendChild(head);

    if (p.parent) {
      var quote = document.createElement('a');
      quote.className = 'msg-quote';
      quote.href = '#m' + p.parent.id;
      var qname = document.createElement('b');
      qname.textContent = p.parent.name || '';
      quote.appendChild(qname);
      quote.appendChild(document.createTextNode(p.parent.excerpt || ''));
      main.appendChild(quote);
    }

    var body = document.createElement('div');
    body.className = 'msg-body pub-text';
    body.innerHTML = p.body_html || '';
    main.appendChild(body);
    art.appendChild(main);

    if (meId > 0) {
      var reply = document.createElement('button');
      reply.className = 'msg-reply';
      reply.type = 'button';
      reply.title = '回复';
      reply.setAttribute('data-reply', String(p.id));
      reply.setAttribute('data-reply-name', p.name || '');
      reply.innerHTML = replyIcon;
      art.appendChild(reply);
    }
    return art;
  }

  function afterAppend(el, mine) {
    if (!nearBottom && !mine) {
      jump.hidden = false;
    }
    scrollBottom(!!mine);
  }

  function appendPayload(p) {
    if (!p || !p.id) { return; }
    if (document.getElementById('m' + p.id)) { return; }
    var el = buildMessage(p);
    ensureList().appendChild(el);
    bind(el);
    afterAppend(el, meId > 0 && parseInt(p.user_id, 10) === meId);
    if (parseInt(p.id, 10) > lastId) {
      lastId = parseInt(p.id, 10);
      stream.setAttribute('data-last', String(lastId));
    }
  }

  function appendHtml(html) {
    var box = document.createElement('div');
    box.innerHTML = html;
    var el = box.firstElementChild;
    if (!el) { return; }
    var id = el.getAttribute('data-id') || '';
    if (id && document.getElementById('m' + id)) { return; }
    ensureList().appendChild(el);
    bind(el);
    afterAppend(el, false);
  }

  function removeById(id) {
    var el = document.getElementById('m' + id);
    if (el) { el.remove(); }
  }

  function syncAfter() {
    if (!api) { return; }
    fetch(api + '?after=' + lastId, {credentials: 'same-origin'}).then(function (r) { return r.json(); }).then(function (j) {
      if (!j.ok) { return; }
      j.items.forEach(function (it) { appendHtml(it.html); });
    }).catch(function () {});
  }

  function bind(item) {
    if (!item) { return; }
    var id = parseInt(item.getAttribute('data-id') || '0', 10);
    if (id > lastId) { lastId = id; stream.setAttribute('data-last', String(lastId)); }
    var del = item.querySelector('[data-delete]');
    if (del) {
      del.addEventListener('click', function () {
        var id = parseInt(del.getAttribute('data-delete') || '0', 10);
        if (!id) { return; }
        ndConfirm('删除这条消息？', function () {
          if (wsSend({type: 'public_delete', id: id})) { return; }
          var fd = new FormData();
          var csrf = document.querySelector('#pubForm input[name="_csrf"]');
          fd.append('_csrf', csrf ? csrf.value : '');
          fd.append('action', 'delete');
          fd.append('id', id);
          fetch(api, {method: 'POST', body: fd, credentials: 'same-origin'}).then(function (r) { return r.json(); }).then(function (j) {
            if (j.ok) { removeById(id); }
          });
        });
      });
    }
    var reply = item.querySelector('[data-reply]');
    if (reply) {
      reply.addEventListener('click', function () {
        if (!form) { return; }
        document.getElementById('pubReplyTo').value = reply.getAttribute('data-reply');
        document.getElementById('pubReplyName').textContent = reply.getAttribute('data-reply-name');
        document.getElementById('pubReplyBar').hidden = false;
        input.focus();
      });
    }
  }

  document.querySelectorAll('.pub-msg').forEach(bind);

  if (form) {
    var resetComposer = function () {
      input.value = '';
      input.style.height = 'auto';
      if (count) { count.textContent = '0'; }
      var replyTo = document.getElementById('pubReplyTo');
      var replyBar = document.getElementById('pubReplyBar');
      if (replyTo) { replyTo.value = '0'; }
      if (replyBar) { replyBar.hidden = true; }
      pendingSend = false;
      var sendBtn = document.getElementById('pubSend');
      if (sendBtn) { sendBtn.disabled = false; }
    };
    input.addEventListener('input', function () {
      count.textContent = String(input.value.length);
      input.style.height = 'auto';
      input.style.height = Math.min(160, input.scrollHeight) + 'px';
    });
    input.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' && !e.ctrlKey && !e.metaKey) {
        e.preventDefault();
        form.dispatchEvent(new Event('submit', {cancelable: true, bubbles: true}));
      }
    });
    document.getElementById('pubReplyCancel').addEventListener('click', function () {
      document.getElementById('pubReplyTo').value = '0';
      document.getElementById('pubReplyBar').hidden = true;
    });
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var body = input.value.trim();
      if (!body) { input.focus(); return; }
      var btn = document.getElementById('pubSend');
      if (btn) { btn.disabled = true; }
      setStatus('发送中…');
      var replyTo = parseInt((document.getElementById('pubReplyTo') || {}).value || '0', 10);
      if (wsSend({type: 'public_send', body: body, reply_to: replyTo})) {
        pendingSend = true;
        return;
      }
      var fd = new FormData(form);
      fetch(api, {method: 'POST', body: fd, credentials: 'same-origin'}).then(function (r) { return r.json(); }).then(function (j) {
        if (!j.ok) { throw new Error(j.error || '发送失败'); }
        appendHtml(j.html);
        resetComposer();
        setStatus('已发送');
        scrollBottom(true);
      }).catch(function (err) {
        setStatus(err.message || '发送失败');
        if (btn) { btn.disabled = false; }
      });
    });
  }

  var older = document.getElementById('pubOlder');
  if (older) {
    older.addEventListener('click', function () {
      var before = parseInt(older.getAttribute('data-before') || '0', 10);
      if (!before) { older.disabled = true; return; }
      older.disabled = true;
      fetch(api + '?before=' + before, {credentials: 'same-origin'}).then(function (r) { return r.json(); }).then(function (j) {
        if (!j.ok || !j.items.length) { older.textContent = '没有更早的消息了'; return; }
        var first = document.getElementById('pubList');
        j.items.forEach(function (it) {
          var box = document.createElement('div'); box.innerHTML = it.html;
          first.insertBefore(box.firstElementChild, first.firstChild);
        });
        older.setAttribute('data-before', j.items[0].id);
        older.disabled = false;
        if (!j.has_more) { older.textContent = '没有更早的消息了'; older.disabled = true; }
      }).catch(function () { older.disabled = false; });
    });
  }

  function wsSend(payload) {
    if (socket && wsAuthed && socket.readyState === 1) {
      socket.send(JSON.stringify(payload));
      return true;
    }
    return false;
  }

  function scheduleReconnect() {
    if (!form || !tokenApi || reconnectTimer) { return; }
    var delay = Math.min(10000, 1500 * Math.pow(1.6, reconnectStep));
    reconnectStep++;
    reconnectTimer = setTimeout(function () {
      reconnectTimer = null;
      connectWs();
    }, delay);
  }

  function connectWs() {
    if (!form || !tokenApi || !window.WebSocket) { return; }
    fetch(tokenApi, {credentials: 'same-origin', cache: 'no-store'}).then(function (r) { return r.json(); }).then(function (j) {
      if (!j.ok || !j.ws) { scheduleReconnect(); return; }
      try {
        socket = new WebSocket(j.ws);
      } catch (err) {
        scheduleReconnect();
        return;
      }
      socket.onopen = function () {
        socket.send(JSON.stringify({type: 'auth', token: j.token}));
      };
      socket.onmessage = function (ev) {
        var msg;
        try { msg = JSON.parse(ev.data); } catch (err) { return; }
        if (msg.type === 'ready') {
          wsAuthed = true;
          reconnectStep = 0;
          setStatus('实时已连接');
          syncAfter();
          return;
        }
        if (msg.type === 'public_message' && msg.message) {
          appendPayload(msg.message);
          if (pendingSend && parseInt(msg.message.user_id, 10) === meId) {
            resetComposer();
            setStatus('已发送');
          }
          return;
        }
        if (msg.type === 'public_delete') {
          removeById(parseInt(msg.id, 10));
          return;
        }
        if (msg.type === 'error') {
          if (pendingSend) {
            pendingSend = false;
            var btn = document.getElementById('pubSend');
            if (btn) { btn.disabled = false; }
          }
          setStatus(msg.message || '操作失败');
          return;
        }
        if (msg.type === 'auth_fail') {
          wsAuthed = false;
          try { socket.close(); } catch (err) {}
        }
      };
      socket.onclose = function () {
        wsAuthed = false;
        socket = null;
        if (form) {
          setStatus('实时连接已断开，正在重连…');
          scheduleReconnect();
        }
      };
      socket.onerror = function () {
        try { socket.close(); } catch (err) {}
      };
    }).catch(function () { scheduleReconnect(); });
  }

  if (form && tokenApi) {
    connectWs();
    setInterval(function () {
      if (wsAuthed || socket) { return; }
      connectWs();
    }, 30000);
    setInterval(function () {
      if (wsSend({type: 'ping'})) { /* 保持连接活跃 */ }
    }, 25000);
  }

  if (api) {
    setInterval(function () {
      if (document.hidden || wsAuthed) { return; }
      syncAfter();
    }, 4000);
  }
})();
</script>
