(function () {
  'use strict';

  var ND = window.ND || {};
  var html = document.documentElement;

  function $(sel, root) { return (root || document).querySelector(sel); }
  function $$(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }

  function toast(text, bad) {
    var el = document.createElement('div');
    el.className = 'alert ' + (bad ? 'alert-error' : 'alert-success');
    el.style.position = 'fixed';
    el.style.right = '24px';
    el.style.bottom = '24px';
    el.style.zIndex = '99';
    el.style.margin = '0';
    el.style.boxShadow = '0 12px 30px rgba(0,0,0,.18)';
    el.textContent = text;
    document.body.appendChild(el);
    setTimeout(function () { el.remove(); }, 2400);
  }

  var ndConfirmDlg = null;
  var ndConfirmCb = null;

  function ensureConfirm() {
    if (ndConfirmDlg) { return ndConfirmDlg; }
    ndConfirmDlg = document.createElement('dialog');
    ndConfirmDlg.className = 'dialog';
    ndConfirmDlg.id = 'ndConfirm';
    var f = document.createElement('form');
    f.method = 'dialog';
    var h = document.createElement('h3');
    h.textContent = '请确认';
    var p = document.createElement('p');
    p.className = 'muted';
    p.id = 'ndConfirmText';
    var menu = document.createElement('menu');
    menu.className = 'dialog-actions';
    var cancel = document.createElement('button');
    cancel.className = 'btn ghost';
    cancel.value = 'cancel';
    cancel.textContent = '取消';
    var ok = document.createElement('button');
    ok.className = 'btn danger';
    ok.value = 'ok';
    ok.textContent = '确定';
    menu.appendChild(cancel);
    menu.appendChild(ok);
    f.appendChild(h);
    f.appendChild(p);
    f.appendChild(menu);
    ndConfirmDlg.appendChild(f);
    document.body.appendChild(ndConfirmDlg);
    ndConfirmDlg.addEventListener('close', function () {
      var cb = ndConfirmCb;
      ndConfirmCb = null;
      if (ndConfirmDlg.returnValue === 'ok' && cb) { cb(); }
    });
    return ndConfirmDlg;
  }

  function ndConfirm(msg, cb) {
    var dlg = ensureConfirm();
    $('#ndConfirmText', dlg).textContent = msg;
    ndConfirmCb = cb;
    dlg.returnValue = '';
    if (typeof dlg.showModal === 'function') { dlg.showModal(); }
    else { dlg.setAttribute('open', ''); }
  }

  function post(url, data, cb) {
    var body = new FormData();
    body.append('_csrf', ND.csrf || '');
    Object.keys(data || {}).forEach(function (k) { body.append(k, data[k]); });
    fetch(url, { method: 'POST', body: body, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (j) { cb(null, j); })
      .catch(function (e) { cb(e); });
  }

  function saveTheme(style, mode) {
    html.setAttribute('data-theme', style);
    html.setAttribute('data-mode', mode);
    ND.theme = { style: style, mode: mode };
    post(ND.base + 'api/theme', { theme_style: style, theme_mode: mode }, function () {});
  }

  function resolvedMode() {
    var mode = html.getAttribute('data-mode');
    if (mode === 'dark' || mode === 'light') { return mode; }
    return window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
  }

  $$('[data-theme-toggle]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      if (!ND.csrf) { return; }
      var next = resolvedMode() === 'dark' ? 'light' : 'dark';
      saveTheme(html.getAttribute('data-theme'), next);
      btn.innerHTML = next === 'dark'
        ? '<svg class="ico" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M20 14.5A8 8 0 0 1 9.5 4a8.2 8.2 0 1 0 10.5 10.5Z"/></svg>'
        : '<svg class="ico" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M5 5l1.5 1.5M17.5 17.5 19 19M19 5l-1.5 1.5M6.5 17.5 5 19"/></svg>';
    });
  });

  $$('[data-copy]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var text = btn.getAttribute('data-copy');
      var label = btn.getAttribute('data-copy-label') || '链接已复制';
      function done() { toast(label); }
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(done, function () { fallback(); });
      } else { fallback(); }
      function fallback() {
        var ta = document.createElement('textarea');
        ta.value = text;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        try { document.execCommand('copy'); done(); } catch (e) { toast('复制失败，请手动复制', true); }
        ta.remove();
      }
    });
  });

  $$('[data-copy-code]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var target = document.querySelector(btn.getAttribute('data-copy-code'));
      if (!target) { toast('没有找到可复制的内容', true); return; }
      var text = target.textContent || '';
      var label = btn.getAttribute('data-copy-label') || '已复制';
      function done() { toast(label); }
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(done, function () { fallback(); });
      } else { fallback(); }
      function fallback() {
        var ta = document.createElement('textarea');
        ta.value = text;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        try { document.execCommand('copy'); done(); } catch (e) { toast('复制失败，请手动选择代码', true); }
        ta.remove();
      }
    });
  });

  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (form && form.hasAttribute && form.hasAttribute('data-confirm')) {
      e.preventDefault();
      ndConfirm(form.getAttribute('data-confirm'), function () {
        form.submit();
      });
    }
  });

  var dialog = $('#opDialog');
  var opForm = $('#opForm');
  var opTitle = $('#opTitle');
  var opFields = $('#opFields');

  function field(label, name, value, type) {
    var wrap = document.createElement('label');
    wrap.className = 'field';
    var span = document.createElement('span');
    span.textContent = label;
    var input = document.createElement('input');
    input.type = type || 'text';
    input.name = name;
    input.value = value || '';
    wrap.appendChild(span);
    wrap.appendChild(input);
    return wrap;
  }

  function check(label, name, checked) {
    var wrap = document.createElement('label');
    wrap.className = 'check';
    var input = document.createElement('input');
    input.type = 'checkbox';
    input.name = name;
    input.value = '1';
    input.checked = !!checked;
    wrap.appendChild(input);
    wrap.appendChild(document.createTextNode(' ' + label));
    return wrap;
  }

  document.addEventListener('click', function (e) {
    var btn = e.target.closest ? e.target.closest('[data-op]') : null;
    if (!btn || !dialog || !opForm) { return; }
    var op = btn.getAttribute('data-op');
    opForm.reset();
    opForm.elements.action.value = op;
    opForm.elements.id.value = btn.getAttribute('data-id') || '';
    var scope = btn.getAttribute('data-scope') || 'user';
    opForm.elements.scope.value = scope;
    if (opForm.elements.group) { opForm.elements.group.value = btn.getAttribute('data-group') || '0'; }
    opForm.elements.dir.value = btn.getAttribute('data-dir') || '0';
    opFields.innerHTML = '';
    if (op === 'mkdir') {
      opTitle.textContent = '新建文件夹';
      opFields.appendChild(field('文件夹名称', 'name', ''));
    } else if (op === 'rename') {
      opTitle.textContent = '重命名';
      opFields.appendChild(field('新名称', 'name', btn.getAttribute('data-name')));
    } else if (op === 'pw') {
      opTitle.textContent = '下载密码';
      opFields.appendChild(field('密码（留空表示清除）', 'pw', '', 'text'));
    } else if (op === 'perm') {
      opTitle.textContent = '文件夹权限';
      opFields.appendChild(check('允许其他人重命名', 'allow_rename', btn.getAttribute('data-r') === '1'));
      opFields.appendChild(check('允许其他人删除', 'allow_delete', btn.getAttribute('data-d') === '1'));
      opFields.appendChild(check('允许其他人上传到里面', 'allow_upload', btn.getAttribute('data-u') === '1'));
      if (scope === 'public') {
        opFields.appendChild(check('不登录也能看到（游客可见）', 'allow_guest', btn.getAttribute('data-g') !== '0'));
      }
    }
    if (dialog.showModal) { dialog.showModal(); }
    var first = opFields.querySelector('input');
    if (first) { setTimeout(function () { first.focus(); first.select(); }, 30); }
  });

  $$('[data-close]').forEach(function (b) {
    b.addEventListener('click', function () {
      var d = b.closest('dialog');
      if (d) { d.close(); }
    });
  });

  $$('[data-filter]').forEach(function (input) {
    input.addEventListener('input', function () {
      var table = document.getElementById(input.getAttribute('data-filter'));
      if (!table) { return; }
      var q = input.value.trim().toLowerCase();
      $$('tbody tr', table).forEach(function (tr) {
        var name = (tr.getAttribute('data-name') || '').toLowerCase();
        tr.hidden = q !== '' && name.indexOf(q) === -1;
      });
    });
  });

  var emailInput = $('#emailInput');
  if (emailInput) {
    var emailSeq = 0;
    emailInput.addEventListener('blur', function () {
      var hint = $('#emailHint');
      var v = emailInput.value.trim();
      if (!v || !hint) { return; }
      var seq = ++emailSeq;
      hint.className = 'hint';
      hint.textContent = '正在校验邮箱域名和收件地址…';
      fetch(ND.base + 'api/email?email=' + encodeURIComponent(v), { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (j) {
          if (seq !== emailSeq) { return; }
          hint.textContent = j.message || '';
          hint.className = 'hint ' + (j.available ? 'ok' : (j.status === 'unknown' ? 'warn' : 'bad'));
        })
        .catch(function () {
          if (seq !== emailSeq) { return; }
          hint.textContent = '校验服务暂时不可用，请稍后再试';
          hint.className = 'hint warn';
        });
    });
  }

  var dropzone = $('#dropzone');
  if (dropzone) {
    var fileInput = $('#fileInput');
    var folderInput = $('#folderInput');
    var pwInput = $('#uploadPw');
    var scopeRadios = $$('input[name="scope_ui"]');
    var queue = [];
    var busy = false;
    var okCount = 0;
    var failCount = 0;
    var totalBytes = 0;
    var doneBytes = 0;
    var totalFiles = 0;
    var doneFiles = 0;
    var list = $('#uploadList');
    var summary = $('#uploadSummary');
    var bar = $('#uploadBar');
    var text = $('#uploadText');
    var waitMb = (window.ND && ND.bigFile && ND.bigFile.mb) || 0;
    var waitSec = (window.ND && ND.bigFile && ND.bigFile.sec) || 0;
    var pageScope = dropzone.getAttribute('data-scope') || 'user';
    var isPublicDir = pageScope === 'public';
    var isGroupDir = pageScope === 'group';
    var pageDir = dropzone.getAttribute('data-dir') || '0';
    var groupId = dropzone.getAttribute('data-group') || '0';
    var dirForScope = { user: isPublicDir || isGroupDir ? '0' : pageDir, 'public': isPublicDir ? pageDir : '0', group: isGroupDir ? pageDir : '0' };
    var oiRadios = $$('input[name="oi_kind"]');
    var oiPanel = $('#oiPanel');
    var oiTitle = $('#uploadPageTitle');
    var lastFileId = 0;

    function scopeValue() {
      for (var i = 0; i < scopeRadios.length; i++) {
        if (scopeRadios[i].checked) { return scopeRadios[i].value; }
      }
      return pageScope;
    }

    function oiValue() {
      for (var i = 0; i < oiRadios.length; i++) {
        if (oiRadios[i].checked) { return oiRadios[i].value; }
      }
      return '';
    }

    function oiField(name) {
      if (!oiPanel) { return ''; }
      var kind = oiValue();
      var group = kind ? oiPanel.querySelector('[data-oi-fields="' + kind + '"]') : null;
      var el = group ? group.querySelector('[name="' + name + '"]') : null;
      return el ? el.value.trim() : '';
    }

    function appendOi(fd) {
      var kind = oiValue();
      if (!kind) { return; }
      fd.append('oi_kind', kind);
      fd.append('oi_lang', oiField('oi_lang'));
      fd.append('oi_platform', oiField('oi_platform'));
      fd.append('oi_version', oiField('oi_version'));
      fd.append('oi_build', oiField('oi_build'));
    }

    function syncOiPanel() {
      var kind = oiValue();
      if (oiPanel) {
        var segs = oiPanel.querySelectorAll('.oi-kind-seg .seg-item');
        for (var i = 0; i < segs.length; i++) {
          var input = segs[i].querySelector('input');
          segs[i].classList.toggle('is-active', !!input && input.checked);
        }
        var groups = oiPanel.querySelectorAll('[data-oi-fields]');
        for (var j = 0; j < groups.length; j++) {
          groups[j].hidden = groups[j].getAttribute('data-oi-fields') !== kind;
        }
      }
      if (oiTitle) {
        oiTitle.textContent = kind === 'source' ? '发布源码' : (kind === 'binary' ? '发布预编译包' : '上传文件');
      }
    }
    for (var or = 0; or < oiRadios.length; or++) {
      oiRadios[or].addEventListener('change', syncOiPanel);
    }
    syncOiPanel();

    function refresh() {
      if (!summary) { return; }
      summary.hidden = totalFiles === 0;
      var pct = totalBytes > 0 ? Math.min(100, Math.round(doneBytes / totalBytes * 100)) : 0;
      if (bar) { bar.style.width = pct + '%'; }
      if (text) { text.textContent = pct + '% · ' + doneFiles + '/' + totalFiles + ' · ' + fmtSize(doneBytes) + ' / ' + fmtSize(totalBytes); }
    }

    function fmtSize(n) {
      if (n >= 1073741824) { return (n / 1073741824).toFixed(1) + ' GB'; }
      if (n >= 1048576) { return (n / 1048576).toFixed(1) + ' MB'; }
      if (n >= 1024) { return Math.round(n / 1024) + ' KB'; }
      return n + ' B';
    }

    function pushItems(items) {
      for (var i = 0; i < items.length; i++) {
        var f = items[i].file;
        queue.push({ file: f, path: items[i].path, waited: false });
        totalBytes += f.size;
        totalFiles++;
      }
      refresh();
      pump();
    }

    function addFiles(files, relative) {
      var items = [];
      for (var i = 0; i < files.length; i++) {
        items.push({ file: files[i], path: relative ? (files[i].webkitRelativePath || files[i].name) : files[i].name });
      }
      pushItems(items);
    }

    function rowFor(item) {
      var row = document.createElement('div');
      row.className = 'upload-row';
      var name = document.createElement('span');
      name.className = 'u-name';
      name.textContent = item.path;
      var size = document.createElement('span');
      size.className = 'u-size';
      size.textContent = fmtSize(item.file.size);
      var track = document.createElement('span');
      track.className = 'u-track';
      var fill = document.createElement('span');
      track.appendChild(fill);
      var state = document.createElement('span');
      state.className = 'u-state';
      state.textContent = '等待中';
      row.appendChild(name);
      row.appendChild(size);
      row.appendChild(track);
      row.appendChild(state);
      if (list) { list.appendChild(row); }
      return { row: row, state: state, fill: fill };
    }

    function waitTicket(item, ui, cb, attempt) {
      attempt = attempt || 1;
      ui.state.textContent = '准备中…';
      var fd = new FormData();
      fd.append('_csrf', ND.csrf || '');
      fd.append('size', String(item.file.size));
      fetch(ND.base + 'api/uploadwait', {
        method: 'POST',
        body: fd,
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      }).then(function (r) { return r.json(); }).then(function (j) {
        if (!j || !j.ok || !j.need) { cb(''); return; }
        item.waitToken = j.token;
        var left = j.sec | 0;
        ui.state.textContent = '大文件，等待 ' + left + 's';
        var timer = setInterval(function () {
          left--;
          if (left <= 0) {
            clearInterval(timer);
            cb(j.token);
          } else {
            ui.state.textContent = '大文件，等待 ' + left + 's';
          }
        }, 1000);
      }).catch(function () {
        if (attempt < 3) {
          setTimeout(function () { waitTicket(item, ui, cb, attempt + 1); }, 700 * attempt);
        } else {
          cb('');
        }
      });
    }

    function beginWait(item, ui) {
      waitTicket(item, ui, function () {
        item.waited = true;
        busy = false;
        queue.unshift(item);
        pump();
      });
    }

    function addRetry(ui, item) {
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'u-retry';
      btn.textContent = '重试';
      btn.addEventListener('click', function () {
        if (busy) { return; }
        ui.row.remove();
        doneFiles = Math.max(0, doneFiles - 1);
        doneBytes = Math.max(0, doneBytes - item.file.size);
        item.waited = !!item.waitToken;
        queue.unshift(item);
        refresh();
        pump();
      });
      ui.row.appendChild(btn);
    }

    function finishRow(ui, item, j) {
      if (j && j.ok) {
        ui.row.classList.add('done');
        ui.state.textContent = '完成';
        if (ui.fill) { ui.fill.style.width = '100%'; }
        if (j.items && j.items[0] && j.items[0].id) { lastFileId = parseInt(j.items[0].id, 10) || 0; }
        okCount++;
      } else {
        ui.row.classList.add('fail');
        ui.state.textContent = (j && j.errors && j.errors[0]) || (j && j.error) || '失败';
        failCount++;
        addRetry(ui, item);
      }
      doneBytes += item.file.size;
      totalBytes = Math.max(totalBytes, doneBytes);
      doneFiles++;
      busy = false;
      refresh();
      if (queue.length === 0) {
        if (okCount > 0) { toast('已上传 ' + okCount + ' 个文件'); }
        if (failCount > 0) { toast(failCount + ' 个文件上传失败', true); }
        if (okCount > 0) {
          setTimeout(function () {
            if (oiValue() !== '' && okCount === 1 && totalFiles === 1 && lastFileId > 0) {
              window.location.href = ND.base + 'file/' + encodeURIComponent(lastFileId);
              return;
            }
            var sc = scopeValue();
            var dir = dirForScope[sc] || '0';
            if (sc === 'group') {
              window.location.href = ND.base + 'team/' + encodeURIComponent(groupId) + (dir !== '0' ? '/dir/' + encodeURIComponent(dir) : '');
            } else {
              window.location.href = ND.base + (sc === 'public' ? 'public' : 'files') + (dir !== '0' ? '?dir=' + dir : '');
            }
          }, 900);
        }
      } else {
        pump();
      }
    }

    function failRow(ui, item, msg) {
      ui.row.classList.add('fail');
      ui.state.textContent = msg || '失败';
      failCount++;
      addRetry(ui, item);
      doneBytes += item.file.size;
      doneFiles++;
      busy = false;
      refresh();
      pump();
    }

    function uploadChunked(item, ui) {
      var uid = '';
      var buf = new Uint8Array(16);
      (window.crypto || window.msCrypto).getRandomValues(buf);
      for (var b = 0; b < buf.length; b++) { uid += ('0' + buf[b].toString(16)).slice(-2); }
      var chunkSize = (window.ND && ND.chunkSize) || 2097152;
      var total = Math.max(1, Math.ceil(item.file.size / chunkSize));
      var idx = 0;
      var sent = 0;
      var t0 = Date.now();
      var tries = 0;
      var sc = scopeValue();
      var dir = dirForScope[sc] || '0';

      function paint(loaded) {
        var done = sent + loaded;
        var pct = Math.min(99, Math.round(done / item.file.size * 100));
        var secs = Math.max(0.2, (Date.now() - t0) / 1000);
        ui.state.textContent = '分片 ' + Math.min(idx + 1, total) + '/' + total + ' · ' + pct + '% · ' + fmtSize(done / secs) + '/s';
        if (ui.fill) { ui.fill.style.width = pct + '%'; }
      }

      function fail(msg) {
        failRow(ui, item, msg);
      }

      function send() {
        if (idx >= total) { merge(); return; }
        var start = idx * chunkSize;
        var end = Math.min(item.file.size, start + chunkSize);
        var blob = item.file.slice(start, end);
        var fd = new FormData();
        fd.append('_csrf', ND.csrf || '');
        fd.append('uid', uid);
        fd.append('index', String(idx));
        fd.append('total', String(total));
        fd.append('size', String(item.file.size));
        fd.append('name', item.file.name);
        fd.append('path', item.path);
        fd.append('scope', sc);
        fd.append('group', sc === 'group' ? groupId : '0');
        fd.append('dir', dir);
        fd.append('pw', pwInput ? pwInput.value.trim() : '');
        appendOi(fd);
        fd.append('chunk', blob, 'chunk');
        var xhr = new XMLHttpRequest();
        xhr.open('POST', ND.base + 'api/chunk');
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        xhr.upload.onprogress = function (e) {
          if (e.lengthComputable) { paint(e.loaded); }
        };
        xhr.onload = function () {
          var j = null;
          try { j = JSON.parse(xhr.responseText); } catch (err) { j = null; }
          if (xhr.status === 200 && j && j.ok) {
            sent = end;
            idx++;
            tries = 0;
            paint(0);
            send();
            return;
          }
          var msg = (j && (j.error || (j.errors && j.errors[0]))) || ('分片上传失败（HTTP ' + xhr.status + '）');
          if (tries < 2) {
            tries++;
            ui.state.textContent = '分片重试 ' + tries + '/2…';
            setTimeout(send, 500 * tries);
          } else {
            fail(msg);
          }
        };
        xhr.onerror = function () {
          if (tries < 2) {
            tries++;
            ui.state.textContent = '网络波动，重试 ' + tries + '/2…';
            setTimeout(send, 500 * tries);
          } else {
            fail('网络错误，分片未完成');
          }
        };
        xhr.send(fd);
      }

      function merge() {
        ui.state.textContent = '合并文件中…';
        waitTicket(item, ui, function (token) {
          var fd = new FormData();
          fd.append('_csrf', ND.csrf || '');
          fd.append('uid', uid);
          if (token) { fd.append('wait_token', token); }
          var xhr = new XMLHttpRequest();
          xhr.open('POST', ND.base + 'api/finish');
          xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
          xhr.onload = function () {
            var j = null;
            try { j = JSON.parse(xhr.responseText); } catch (err) { j = null; }
            if (j && (j.ok || j.error || j.errors)) { finishRow(ui, item, j); }
            else { failRow(ui, item, '合并失败（HTTP ' + xhr.status + '）'); }
          };
          xhr.onerror = function () { failRow(ui, item, '网络错误，合并失败'); };
          xhr.send(fd);
        });
      }

      ui.state.textContent = '分片上传 1/' + total;
      send();
    }

    function pump() {
      if (busy || queue.length === 0) { return; }
      busy = true;
      var item = queue.shift();
      var ui = rowFor(item);
      var chunkSize = (window.ND && ND.chunkSize) || 2097152;
      if (item.file.size > chunkSize) {
        uploadChunked(item, ui);
        return;
      }
      var big = waitSec > 0 && waitMb > 0 && item.file.size > waitMb * 1048576;
      if (big && !item.waited) {
        beginWait(item, ui);
        return;
      }
      ui.state.textContent = '上传中…';
      var t0 = Date.now();
      var fd = new FormData();
      fd.append('_csrf', ND.csrf || '');
      fd.append('scope', scopeValue());
      fd.append('group', scopeValue() === 'group' ? groupId : '0');
      fd.append('dir', dirForScope[scopeValue()] || '0');
      fd.append('pw', pwInput ? pwInput.value.trim() : '');
      appendOi(fd);
      if (item.waitToken) { fd.append('wait_token', item.waitToken); }
      fd.append('files[]', item.file);
      fd.append('paths[]', item.path);
      var xhr = new XMLHttpRequest();
      xhr.open('POST', ND.base + 'upload');
      xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
      xhr.upload.onprogress = function (e) {
        if (!e.lengthComputable) { return; }
        var pct = Math.round(e.loaded / e.total * 100);
        if (ui.fill) { ui.fill.style.width = pct + '%'; }
        var secs = Math.max(0.2, (Date.now() - t0) / 1000);
        ui.state.textContent = pct + '% · ' + fmtSize(e.loaded / secs) + '/s';
      };
      xhr.onload = function () {
        var j = null;
        try { j = JSON.parse(xhr.responseText); } catch (err) { j = null; }
        if (j) { finishRow(ui, item, j); }
        else { failRow(ui, item, '服务器返回异常（HTTP ' + xhr.status + '）'); }
      };
      xhr.onerror = function () { failRow(ui, item, '网络错误'); };
      xhr.send(fd);
    }

    function walkEntry(entry, prefix, out, done) {
      if (!entry) { done(); return; }
      if (entry.isFile) {
        entry.file(function (f) { out.push({ file: f, path: prefix + f.name }); done(); }, done);
      } else if (entry.isDirectory) {
        var reader = entry.createReader();
        var readBatch = function () {
          reader.readEntries(function (entries) {
            if (!entries.length) { done(); return; }
            var pending = entries.length;
            entries.forEach(function (child) {
              walkEntry(child, prefix + entry.name + '/', out, function () {
                pending--;
                if (pending === 0) { readBatch(); }
              });
            });
          }, done);
        };
        readBatch();
      } else {
        done();
      }
    }

    dropzone.addEventListener('dragover', function (e) { e.preventDefault(); dropzone.classList.add('is-hot'); });
    dropzone.addEventListener('dragleave', function () { dropzone.classList.remove('is-hot'); });
    dropzone.addEventListener('drop', function (e) {
      e.preventDefault();
      dropzone.classList.remove('is-hot');
      var dt = e.dataTransfer;
      if (!dt) { return; }
      var entries = [];
      if (dt.items && dt.items.length) {
        for (var i = 0; i < dt.items.length; i++) {
          var en = dt.items[i].webkitGetAsEntry ? dt.items[i].webkitGetAsEntry() : null;
          if (en) { entries.push(en); }
        }
      }
      if (entries.length) {
        var out = [];
        var pending = entries.length;
        entries.forEach(function (en) {
          walkEntry(en, '', out, function () {
            pending--;
            if (pending === 0) { pushItems(out); }
          });
        });
      } else if (dt.files && dt.files.length) {
        addFiles(dt.files, false);
      }
    });
    if (fileInput) {
      fileInput.addEventListener('change', function () {
        if (fileInput.files.length) { addFiles(fileInput.files, false); }
        fileInput.value = '';
      });
    }
    if (folderInput) {
      folderInput.addEventListener('change', function () {
        if (folderInput.files.length) { addFiles(folderInput.files, true); }
        folderInput.value = '';
      });
    }
    var pf = $('#pickFiles');
    var pd = $('#pickFolder');
    if (pf && fileInput) { pf.addEventListener('click', function () { fileInput.click(); }); }
    if (pd && folderInput) { pd.addEventListener('click', function () { folderInput.click(); }); }
    scopeRadios.forEach(function (r) {
      r.addEventListener('change', function () {
        $$('.scope-seg .seg-item').forEach(function (it) { it.classList.remove('is-active'); });
        var lab = r.closest('.seg-item');
        if (lab) { lab.classList.add('is-active'); }
      });
    });
  }

  function initBulk() {
    var bar = $('#bulkBar');
    if (!bar) { return; }
    var form = $('#bulkForm');
    var ids = $('#bulkIds');
    var count = $('#bulkCount');
    var all = $('#pickAll');
    function picks() { return $$('.pick'); }
    function selected() { return picks().filter(function (c) { return c.checked; }); }
    function sync() {
      var n = selected().length;
      bar.hidden = n === 0;
      if (count) { count.textContent = '已选 ' + n + ' 项'; }
      if (all) {
        all.checked = n > 0 && n === picks().length;
        all.indeterminate = n > 0 && n < picks().length;
      }
    }
    document.addEventListener('change', function (e) {
      if (e.target && e.target.classList && e.target.classList.contains('pick')) { sync(); }
    });
    if (all) {
      all.addEventListener('change', function () {
        picks().forEach(function (c) { c.checked = all.checked; });
        sync();
      });
    }
    $$('[data-bulk]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var list = selected();
        if (!list.length) { return; }
        var action = btn.getAttribute('data-bulk');
        var msg = action === 'bulk_restore' ? ('恢复选中的 ' + list.length + ' 项？') : ('把选中的 ' + list.length + ' 项移入回收站？');
        ndConfirm(msg, function () {
          form.elements.action.value = action;
          ids.innerHTML = '';
          list.forEach(function (c) {
            var i = document.createElement('input');
            i.type = 'hidden';
            i.name = 'ids[]';
            i.value = c.value;
            ids.appendChild(i);
          });
          form.submit();
        });
      });
    });
    var zipBtn = $('[data-bulk-zip]');
    if (zipBtn) {
      zipBtn.addEventListener('click', function () {
        var list = selected();
        if (!list.length) { return; }
        var ids = list.map(function (c) { return c.value; }).join(',');
        window.location.href = ND.base + 'download?fids=' + encodeURIComponent(ids);
      });
    }
    $$('[data-bulk-cancel]').forEach(function (b) {
      b.addEventListener('click', function () {
        picks().forEach(function (c) { c.checked = false; });
        sync();
      });
    });
    sync();
  }

  function initDestination() {
    function pickedIds(btn) {
      var one = btn.getAttribute('data-id');
      if (one) { return [one]; }
      return $$('.pick').filter(function (c) { return c.checked; }).map(function (c) { return c.value; });
    }

    function currentDir() {
      var el = document.querySelector('#bulkForm input[name="dir"], #opForm input[name="dir"]');
      return el ? el.value : '0';
    }

    function openDialog(mode, scope, ids, btnGroup) {
      var dlg = document.createElement('dialog');
      dlg.className = 'dialog';
      var title = mode === 'move' ? '移动到' : '复制到';
      dlg.innerHTML = '<form method="post" class="form">' +
        '<h3>' + title + '</h3>' +
        '<div class="dialog-fields">' +
        '<label class="field"><span>目标文件夹</span><select name="target" class="sort-select"><option value="0">根目录</option></select></label>' +
        '<p class="muted small">已选 ' + ids.length + ' 项</p>' +
        '</div>' +
        '<menu class="dialog-actions"><button class="btn ghost" type="button" data-close>取消</button>' +
        '<button class="btn" type="submit">' + title + '</button></menu></form>';
      document.body.appendChild(dlg);
      var form = dlg.querySelector('form');
      var select = dlg.querySelector('select');
      form.action = ND.base + 'files/action';
      form.method = 'post';

      function hidden(name, value) {
        var i = document.createElement('input');
        i.type = 'hidden';
        i.name = name;
        i.value = value;
        form.appendChild(i);
      }
      hidden('_csrf', ND.csrf || '');
      hidden('action', mode);
      hidden('scope', scope);
      hidden('group', btnGroup);
      hidden('dir', currentDir());
      ids.forEach(function (id) { hidden('ids[]', id); });

      dlg.querySelector('[data-close]').addEventListener('click', function () { dlg.close(); dlg.remove(); });
      dlg.addEventListener('close', function () { dlg.remove(); });

      var url = ND.base + 'api/folders?scope=' + encodeURIComponent(scope)
        + (btnGroup ? ('&group=' + encodeURIComponent(btnGroup)) : '')
        + (mode === 'move' && ids.length === 1 ? ('&exclude=' + encodeURIComponent(ids[0])) : '');
      fetch(url, { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (j) {
          var list = (j && j.folders) || [];
          list.forEach(function (f) {
            if (String(f.id) === '0') { return; }
            var o = document.createElement('option');
            o.value = f.id;
            o.textContent = f.path;
            select.appendChild(o);
          });
        })
        .catch(function () {});

      if (dlg.showModal) { dlg.showModal(); } else { dlg.setAttribute('open', 'open'); }
      select.focus();
    }

    document.addEventListener('click', function (e) {
      var btn = e.target.closest ? e.target.closest('[data-dest]') : null;
      if (!btn) { return; }
      var mode = btn.getAttribute('data-dest') === 'copy' ? 'copy' : 'move';
      var scope = btn.getAttribute('data-scope') || 'user';
      var btnGroup = btn.getAttribute('data-group') || '0';
      var ids = pickedIds(btn);
      if (!ids.length) { toast('先勾选要处理的文件', true); return; }
      openDialog(mode, scope, ids, btnGroup);
    });
  }

  function initDropUpload() {
    var form = document.getElementById('bulkForm');
    if (!form || !window.fetch || !window.FormData) { return; }
    var dirEl = form.querySelector('input[name="dir"]');
    var dir = dirEl ? dirEl.value : '0';
    var overlay = null;
    var depth = 0;

    function ensure() {
      if (overlay) { return overlay; }
      overlay = document.createElement('div');
      overlay.className = 'drop-overlay';
      overlay.hidden = true;
      overlay.innerHTML = '<div class="drop-box">松开即可上传到当前目录</div>';
      document.body.appendChild(overlay);
      return overlay;
    }

    function text(msg) {
      ensure().querySelector('.drop-box').textContent = msg;
    }

    function hasFiles(e) {
      var t = e.dataTransfer && e.dataTransfer.types;
      return !!t && Array.prototype.indexOf.call(t, 'Files') >= 0;
    }

    document.addEventListener('dragenter', function (e) {
      if (!hasFiles(e)) { return; }
      e.preventDefault();
      depth++;
      text('松开即可上传到当前目录');
      ensure().hidden = false;
    });
    document.addEventListener('dragover', function (e) {
      if (!hasFiles(e)) { return; }
      e.preventDefault();
      e.dataTransfer.dropEffect = 'copy';
    });
    document.addEventListener('dragleave', function (e) {
      if (!hasFiles(e)) { return; }
      depth--;
      if (depth <= 0) { depth = 0; if (overlay) { overlay.hidden = true; } }
    });
    document.addEventListener('drop', function (e) {
      if (!hasFiles(e)) { return; }
      e.preventDefault();
      depth = 0;
      var files = e.dataTransfer.files;
      if (!files || !files.length) { if (overlay) { overlay.hidden = true; } return; }
      ensure().hidden = false;
      var list = Array.prototype.slice.call(files);
      var i = 0;
      function next() {
        if (i >= list.length) {
          text('上传完成，正在刷新…');
          setTimeout(function () { window.location.reload(); }, 400);
          return;
        }
        var f = list[i++];
        text('正在上传 ' + i + ' / ' + list.length + '：' + f.name);
        var body = new FormData();
        body.append('_csrf', ND.csrf || '');
        body.append('scope', 'user');
        body.append('dir', dir);
        body.append('files[]', f, f.name);
        body.append('paths[]', f.name);
        fetch(ND.base + 'upload', {
          method: 'POST',
          body: body,
          credentials: 'same-origin',
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (r) { return r.json(); }).then(function () { next(); }).catch(function () { next(); });
      }
      next();
    });
  }

  function initRowMenus() {
    function closeAll(except) {
      $$('.row-menu[open]').forEach(function (d) {
        if (d !== except) { d.open = false; }
      });
    }
    document.addEventListener('click', function (e) {
      var sum = e.target.closest ? e.target.closest('summary.menu-dots') : null;
      if (sum) {
        e.preventDefault();
        var box = sum.parentElement;
        if (box.open) { box.open = false; return; }
        closeAll(box);
        box.open = true;
        var panel = box.querySelector('.menu-panel');
        var r = sum.getBoundingClientRect();
        var width = 190;
        panel.style.top = (r.bottom + 6) + 'px';
        panel.style.left = Math.max(8, Math.min(window.innerWidth - width - 8, r.right - width)) + 'px';
        return;
      }
      if (!e.target.closest || !e.target.closest('.row-menu')) { closeAll(null); }
    });
    window.addEventListener('scroll', function () { closeAll(null); }, true);
  }

  function applyRadios() {
    $$('[data-theme-pick]').forEach(function (input) {
      input.addEventListener('change', function () {
        $$('.theme-card').forEach(function (c) { c.classList.remove('is-active'); });
        var card = input.closest('.theme-card');
        if (card) { card.classList.add('is-active'); }
      });
    });
    $$('[data-mode-group] .seg-item input').forEach(function (input) {
      input.addEventListener('change', function () {
        $$('[data-mode-group] .seg-item').forEach(function (s) { s.classList.remove('is-active'); });
        var item = input.closest('.seg-item');
        if (item) { item.classList.add('is-active'); }
        html.setAttribute('data-mode', input.value);
      });
    });
  }
  function initReadingTools() {
    var seq = 0;
    $$('[data-reading-layout]').forEach(function (layout) {
      var body = $('[data-reading-body]', layout);
      var section = $('[data-reading-toc-section]', layout);
      var nav = $('[data-reading-toc]', layout);
      var progress = $('[data-reading-progress]', layout);
      var progressBar = $('[data-reading-progress-bar]', layout);
      if (!body || !section || !nav) { return; }

      var heads = $$('h2, h3', body);
      if (!heads.length) { return; }

      var links = [];
      heads.forEach(function (h) {
        if (!h.id) {
          do { seq += 1; } while (document.getElementById('sec-' + seq));
          h.id = 'sec-' + seq;
        }
        var a = document.createElement('a');
        a.href = '#' + h.id;
        a.textContent = (h.textContent || '').trim();
        a.className = 'toc-l' + (h.tagName === 'H3' ? '3' : '2');
        a.addEventListener('click', function (e) {
          e.preventDefault();
          var top = h.getBoundingClientRect().top + window.pageYOffset - 78;
          window.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
          history.replaceState(null, '', '#' + h.id);
        });
        nav.appendChild(a);
        links.push({ h: h, a: a });
      });
      section.hidden = false;

      var start = 0;
      var height = 1;
      function measure() {
        start = body.getBoundingClientRect().top + window.pageYOffset;
        height = Math.max(1, body.offsetHeight);
      }
      function update() {
        var top = window.pageYOffset + window.innerHeight * 0.32;
        var pct = Math.max(0, Math.min(100, Math.round((top - start) / height * 100)));
        if (progress) { progress.textContent = '已读 ' + pct + '%'; }
        if (progressBar) { progressBar.style.width = pct + '%'; }
        var active = links[0];
        links.forEach(function (item) {
          if (item.h.getBoundingClientRect().top <= 120) { active = item; }
        });
        links.forEach(function (item) { item.a.classList.toggle('is-active', item === active); });
      }
      var ticking = false;
      function onScroll() {
        if (ticking) { return; }
        ticking = true;
        window.requestAnimationFrame(function () {
          ticking = false;
          update();
        });
      }
      measure();
      update();
      window.addEventListener('scroll', onScroll, { passive: true });
      window.addEventListener('resize', function () { measure(); update(); });
    });
  }

  applyRadios();
  initBulk();
  initDestination();
  initRowMenus();
  initDropUpload();
  initReadingTools();
  window.ND = ND;
  window.ndConfirm = ndConfirm;
})();
