(function () {
  document.addEventListener('submit', function (e) { var m = e.target.getAttribute('data-confirm'); if (m && !confirm(m)) e.preventDefault(); });
  document.querySelectorAll('.copy').forEach(function (i) { i.addEventListener('focus', function () { i.select(); }); });
  var f = document.getElementById('bform'); if (!f) return;
  var items = document.getElementById('items'), add = document.getElementById('addact'), box = document.getElementById('totals'), info = document.getElementById('actinfo'), timer, seq = 0, dirty = false;
  function calc() { clearTimeout(timer); timer = setTimeout(function () { var n = ++seq; fetch(f.dataset.calc, { method: 'POST', body: new FormData(f) }).then(function (r) { if (!r.ok || r.redirected) throw 0; return r.text(); }).then(function (t) { if (n === seq) box.innerHTML = t; }).catch(function () {}); }, 250); }
  function changed(e) { if (e && e.target === add) return; dirty = true; calc(); }
  f.addEventListener('input', changed); f.addEventListener('change', changed);
  f.addEventListener('submit', function () { dirty = false; });
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  items.addEventListener('click', function (e) { if (e.target.classList.contains('x')) { e.target.parentNode.remove(); changed(); } });
  add.addEventListener('change', function () {
    var o = add.selectedOptions[0]; if (!o.value) return;
    items.appendChild(document.getElementById('itpl').content.cloneNode(true));
    var i = items.lastElementChild.querySelectorAll('input');
    i[0].value = o.dataset.n; i[2].value = o.dataset.p; if (/^Samba danseres$/.test(o.dataset.n)) i[1].value = 2;
    info.textContent = o.dataset.i || ''; if (!o.dataset.n) i[0].focus();
    add.value = ''; changed();
  });
})();
