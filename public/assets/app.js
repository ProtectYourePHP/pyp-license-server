/* Progressive enhancement only; every page works without this file. */
(function () {
  'use strict';

  function copyText(text) {
    if (navigator.clipboard && window.isSecureContext) {
      return navigator.clipboard.writeText(text);
    }
    return new Promise(function (resolve, reject) {
      var ta = document.createElement('textarea');
      ta.value = text;
      ta.setAttribute('readonly', '');
      document.body.appendChild(ta);
      ta.select();
      var ok = false;
      try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
      document.body.removeChild(ta);
      if (ok) { resolve(); } else { reject(); }
    });
  }

  document.addEventListener('click', function (ev) {
    var t = ev.target;
    if (!t || !t.closest) { return; }

    document.querySelectorAll('details.usermenu[open]').forEach(function (d) {
      if (!d.contains(t)) { d.removeAttribute('open'); }
    });

    var copy = t.closest('[data-copy]');
    if (copy) {
      ev.preventDefault();
      var label = copy.querySelector('.copy-label');
      var node = label || copy;
      var orig = node.textContent;
      copyText(copy.getAttribute('data-copy')).then(function () {
        node.textContent = 'Copied';
        setTimeout(function () { node.textContent = orig; }, 1500);
      }, function () {});
      return;
    }

    var dl = t.closest('[data-download-text]');
    if (dl) {
      ev.preventDefault();
      var blob = new Blob([dl.getAttribute('data-download-text')], { type: 'text/plain' });
      var url = URL.createObjectURL(blob);
      var a = document.createElement('a');
      a.href = url;
      a.download = dl.getAttribute('data-filename') || 'download.txt';
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
    }
  });

  document.addEventListener('submit', function (ev) {
    var f = ev.target;
    if (f && f.hasAttribute && f.hasAttribute('data-confirm') && !window.confirm(f.getAttribute('data-confirm'))) {
      ev.preventDefault();
    }
  });

  document.addEventListener('keydown', function (ev) {
    if (ev.key === 'Escape') {
      document.querySelectorAll('details.usermenu[open]').forEach(function (d) { d.removeAttribute('open'); });
      return;
    }
    if (ev.key !== '/' || ev.ctrlKey || ev.metaKey || ev.altKey) { return; }
    var el = document.activeElement;
    if (el && (/^(INPUT|TEXTAREA|SELECT)$/.test(el.tagName) || el.isContentEditable)) { return; }
    var s = document.querySelector('input[type=search]');
    if (s) { ev.preventDefault(); s.focus(); s.select(); }
  });
})();
