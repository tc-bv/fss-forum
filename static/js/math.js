(function () {
  'use strict';

  function renderMath() {
    if (!window.katex) { return; }
    var nodes = document.querySelectorAll('.md-math[data-tex]');
    Array.prototype.forEach.call(nodes, function (el) {
      if (el.getAttribute('data-math-done') === '1') { return; }
      var tex = el.getAttribute('data-tex') || '';
      if (tex === '') { return; }
      try {
        katex.render(tex, el, {
          displayMode: el.classList.contains('md-math-block'),
          throwOnError: false,
          strict: false,
          trust: false
        });
        el.setAttribute('data-math-done', '1');
      } catch (err) {
        // 保留原始 TeX 文本，避免公式错误让整段内容消失。
      }
    });
  }

  window.ndRenderMath = renderMath;

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', renderMath);
  } else {
    renderMath();
  }
})();
