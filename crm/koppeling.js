/* La Negra CRM: stuurt een kopie van elke websiteaanvraag naar het CRM.
   Het bestaande formulier en de mail blijven gewoon werken. */
(function () {
  var url = new URL('intake.php', document.currentScript.src).href;
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (!f.matches || !f.matches('.lead-form, form[data-crm]')) return;
    var text = 'input[type=text], input:not([type])';
    var isDate = function (x) { return /^y{4}|^j{4}/i.test(x.placeholder) || /^\d{4}-\d\d-\d\d$/.test(x.value); };
    var get = function (s, n) {
      var els = [].filter.call(f.querySelectorAll(s), function (x) { return !x.closest('.hp') && !(s === text && isDate(x)); });
      return els[n || 0] ? els[n || 0].value.trim() : '';
    };
    // Op volgorde en soort veld, zodat het ook op de EN-, ES- en DE-pagina's werkt
    var d = new FormData();
    d.append('naam', get(text, 0)); d.append('plaats', get(text, 1));
    d.append('email', get('input[type=email]')); d.append('telefoon', get('input[type=tel]'));
    var dt = [].filter.call(f.querySelectorAll('input[type=date], ' + text), isDate)[0];
    d.append('datum', dt ? dt.value.trim() : get('input[type=date]'));
    d.append('soort', get('select', 0)); d.append('act', get('select', 1)); d.append('gasten', get('select', 2));
    d.append('bericht', get('textarea'));
    var hp = f.querySelector('.hp input'); d.append('website', hp ? hp.value : '');
    if (!d.get('naam') || !d.get('email')) return;
    if (!(navigator.sendBeacon && navigator.sendBeacon(url, d))) fetch(url, { method: 'POST', body: d, keepalive: true });
  }, true);
})();
