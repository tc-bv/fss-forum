(function () {
  'use strict';

  var textarea = document.querySelector('[data-live-preview]');
  var output = document.querySelector('[data-preview-output]');
  if (!textarea || !output) { return; }

  var empty = '在左侧写正文，这里会实时显示排版效果。';
  var timer = null;
  var seq = 0;
  var last = null;

  function setEmpty() {
    output.innerHTML = '<p class="muted forum-preview-empty">' + empty + '</p>';
  }

  function render() {
    var text = textarea.value;
    if (last === text) { return; }
    last = text;
    if (text.trim() === '') {
      seq++;
      setEmpty();
      return;
    }
    var current = ++seq;
    output.classList.add('is-loading');
    var body = '_csrf=' + encodeURIComponent(window.ND.csrf) + '&content=' + encodeURIComponent(text);
    fetch(window.ND.base + 'api/markdown', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
      body: body
    }).then(function (res) {
      return res.json();
    }).then(function (data) {
      if (current !== seq) { return; }
      output.classList.remove('is-loading');
      if (data && data.ok) {
        output.innerHTML = data.html;
        if (window.ndRenderMath) { window.ndRenderMath(); }
      } else {
        output.innerHTML = '<p class="muted forum-preview-empty">预览暂时不可用：' + (data && data.error ? data.error : '请稍后重试') + '</p>';
      }
    }).catch(function () {
      if (current !== seq) { return; }
      output.classList.remove('is-loading');
      output.innerHTML = '<p class="muted forum-preview-empty">预览暂时不可用，正文仍可正常发布。</p>';
    });
  }

  function schedule() {
    if (timer) { clearTimeout(timer); }
    timer = setTimeout(render, 320);
  }

  textarea.addEventListener('input', schedule);
  setEmpty();
  render();
})();
