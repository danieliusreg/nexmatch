
(function () {
  'use strict';
  var root = document.documentElement;
  function store(k, v) { try { localStorage.setItem(k, v); } catch (e) {} }


  document.addEventListener('click', function (e) {
    var t = e.target.closest('[data-toggle]');
    if (!t) return;
    var what = t.getAttribute('data-toggle');
    if (what === 'side') {
      var c = root.classList.toggle('side-collapsed');
      store('nm-side', c ? '1' : '0');
    } else if (what === 'rail') {
      var on = root.classList.toggle('rail-on');
      if (innerWidth > 1280) store('nm-rail', on ? '1' : '0');
    }
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && innerWidth <= 1280) root.classList.remove('rail-on');
    var tag = (document.activeElement && document.activeElement.tagName) || '';
    if (e.key === '/' && !/INPUT|TEXTAREA|SELECT/.test(tag)) {
      var s = document.querySelector('[data-search]');
      if (s) { e.preventDefault(); s.focus(); }
    }
  });


  document.querySelectorAll('.toasts .alert').forEach(function (a) {
    var x = document.createElement('button');
    x.type = 'button'; x.className = 'x'; x.setAttribute('aria-label', 'Uždaryti'); x.textContent = '×';
    function close() { a.classList.add('out'); setTimeout(function () { a.remove(); }, 220); }
    x.addEventListener('click', close);
    a.appendChild(x);
    if (!a.classList.contains('error')) setTimeout(close, 6000);
  });


  var dlg = null;
  function ask(message, danger, done) {
    if (!dlg) {
      dlg = document.createElement('dialog');
      dlg.className = 'modal';
      dlg.innerHTML = '<p></p><div class="actions"><button type="button" class="secondary" data-no>Atšaukti</button><button type="button" data-yes>Taip</button></div>';
      document.body.appendChild(dlg);
    }
    dlg.querySelector('p').textContent = message;
    var yes = dlg.querySelector('[data-yes]'), no = dlg.querySelector('[data-no]');
    yes.className = danger ? 'danger' : '';
    function end(r) { yes.onclick = no.onclick = null; dlg.close(); if (r) done(); }
    yes.onclick = function () { end(true); };
    no.onclick = function () { end(false); };
    dlg.oncancel = function () { yes.onclick = no.onclick = null; };
    if (dlg.showModal) { dlg.showModal(); no.focus(); } else if (window.confirm(message)) { done(); }
  }

  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (f.__ok) return; // jau patvirtinta
    var msg = f.getAttribute('data-confirm');
    if (msg) {
      e.preventDefault();
      var sub = e.submitter || null;
      ask(msg, f.hasAttribute('data-danger'), function () {
        f.__ok = true;
        if (f.requestSubmit) f.requestSubmit(sub); else f.submit();
      });
      return;
    }
  }, true);

 
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (e.defaultPrevented) return;
    if (f.__busy) { e.preventDefault(); return; }
    f.__busy = true;
    var b = e.submitter || f.querySelector('button[type=submit],button:not([type])');
    if (b) b.classList.add('is-loading');
    setTimeout(function () { f.__busy = false; if (b) b.classList.remove('is-loading'); }, 8000);
  });
  window.addEventListener('pageshow', function () {
    document.querySelectorAll('.is-loading').forEach(function (b) { b.classList.remove('is-loading'); });
    document.querySelectorAll('form').forEach(function (f) { f.__busy = false; f.__ok = false; });
  });

 
  var panels = Array.prototype.slice.call(document.querySelectorAll('[data-tab]'));
  if (panels.length > 1) {
    var key = 'nm-tab:' + location.pathname + location.search;
    var bar = document.createElement('div');
    bar.className = 'tabs'; bar.setAttribute('role', 'tablist');
    var btns = {};
    function show(id, save) {
      panels.forEach(function (p) { p.hidden = p.getAttribute('data-tab') !== id; });
      Object.keys(btns).forEach(function (k) { btns[k].setAttribute('aria-selected', k === id ? 'true' : 'false'); });
      if (save) { try { sessionStorage.setItem(key, id); } catch (e) {} history.replaceState(null, '', '#' + id); }
    }
    panels.forEach(function (p) {
      var id = p.getAttribute('data-tab');
      var b = document.createElement('button');
      b.type = 'button'; b.setAttribute('role', 'tab');
      b.textContent = p.getAttribute('data-tab-label') || id;
      var n = p.getAttribute('data-tab-badge');
      if (n && n !== '0') { var s = document.createElement('span'); s.className = 'n'; s.textContent = n; b.appendChild(s); }
      b.addEventListener('click', function () { show(id, true); });
      btns[id] = b; bar.appendChild(b);
    });
    panels[0].parentNode.insertBefore(bar, panels[0]);
    var start = location.hash.slice(1), saved = null;
    try { saved = sessionStorage.getItem(key); } catch (e) {}
    var def = document.querySelector('[data-tab-default]');
    var first = (def || panels[0]).getAttribute('data-tab');
    show(btns[start] ? start : (btns[saved] ? saved : first), false);
  }
})();
