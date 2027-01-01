// Vanilla pads the body for its fixed navbar; this header is in the flow.
(function () {
  function reset() {
    document.body.style.paddingTop = '';
  }
  document.addEventListener('DOMContentLoaded', reset);
  document.addEventListener('pjax:complete', reset);
  window.addEventListener('load', reset);
})();

// The language menu is a <details>: close it on an outside click or Escape.
(function () {
  function close(except) {
    document.querySelectorAll('details.vu-lang[open]').forEach(function (menu) {
      if (menu !== except) {
        menu.removeAttribute('open');
      }
    });
  }
  document.addEventListener('click', function (event) {
    close(event.target.closest('details.vu-lang'));
  });
  document.addEventListener('keydown', function (event) {
    if (event.key !== 'Escape') {
      return;
    }
    var menu = document.querySelector('details.vu-lang[open]');
    if (menu) {
      menu.removeAttribute('open');
      menu.querySelector('summary').focus();
    }
  });
})();
