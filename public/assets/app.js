/* Progressive enhancement only; every page works without this file. */
(function () {
  'use strict';

  var live = document.getElementById('live');
  var liveTimer = null;

  function announce(msg) {
    if (!live) { return; }
    live.textContent = '';
    clearTimeout(liveTimer);
    liveTimer = setTimeout(function () { live.textContent = msg; }, 50);
  }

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
      if (ok) { resolve(); } else { reject(new Error('copy command failed')); }
    });
  }

  // Copy/download buttons are rendered hidden; they only make sense with JS.
  document.querySelectorAll('[data-copy], [data-download-text]').forEach(function (b) { b.hidden = false; });

  var dialog = document.getElementById('confirm-dialog');
  var dialogOk = !!(dialog && typeof dialog.showModal === 'function');
  var pendingForm = null;

  if (dialogOk) {
    dialog.addEventListener('close', function () {
      var form = pendingForm;
      pendingForm = null;
      if (!form) { return; }
      if (dialog.returnValue === 'ok') {
        form.dataset.confirmed = '1';
        var submitter = lastSubmitter && form.contains(lastSubmitter) ? lastSubmitter : undefined;
        if (typeof form.requestSubmit === 'function') {
          form.requestSubmit(submitter);
        } else {
          form.submit();
        }
      } else if (lastSubmitter && lastSubmitter.focus) {
        lastSubmitter.focus();
      }
    });
  }
  var lastSubmitter = null;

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
        announce('Copied');
        setTimeout(function () { node.textContent = orig; }, 1500);
      }, function (err) {
        if (window.console) { console.error('Copy failed', err); }
        node.textContent = 'Copy failed';
        announce('Copy failed');
        setTimeout(function () { node.textContent = orig; }, 2500);
      });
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
    if (!f || !f.hasAttribute || !f.hasAttribute('data-confirm')) { return; }
    if (f.dataset.confirmed) {
      delete f.dataset.confirmed;
      return;
    }
    var text = f.getAttribute('data-confirm');
    lastSubmitter = ev.submitter || null;
    if (dialogOk) {
      ev.preventDefault();
      document.getElementById('confirm-text').textContent = text;
      var ok = dialog.querySelector('button[value=ok]');
      var sub = lastSubmitter && lastSubmitter.textContent ? lastSubmitter.textContent.trim() : '';
      if (ok) { ok.textContent = sub || 'Confirm'; }
      pendingForm = f;
      dialog.returnValue = '';
      dialog.showModal();
    } else if (!window.confirm(text)) {
      ev.preventDefault();
    }
  });

  document.addEventListener('focusin', function (ev) {
    document.querySelectorAll('details.usermenu[open]').forEach(function (d) {
      if (!d.contains(ev.target)) { d.removeAttribute('open'); }
    });
  });

  document.addEventListener('keydown', function (ev) {
    if (ev.key === 'Escape') {
      document.querySelectorAll('details.usermenu[open]').forEach(function (d) {
        d.removeAttribute('open');
        var s = d.querySelector('summary');
        if (s) { s.focus(); }
      });
      return;
    }
    if (ev.key !== '/' || ev.ctrlKey || ev.metaKey || ev.altKey) { return; }
    if (document.querySelector('dialog[open]')) { return; }
    var el = document.activeElement;
    if (el && (/^(INPUT|TEXTAREA|SELECT)$/.test(el.tagName) || el.isContentEditable)) { return; }
    var s = document.querySelector('input[type=search]');
    if (s) { ev.preventDefault(); s.focus(); s.select(); }
  });
})();
