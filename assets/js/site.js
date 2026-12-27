/* La Negra Entertainment – menu en aanvraagformulier */
(function () {
  'use strict';

  // Mobiel menu
  var b = document.querySelector('.menu-toggle'), n = document.getElementById('hoofdmenu');
  if (b && n) {
    b.addEventListener('click', function () {
      var o = n.classList.toggle('open');
      b.setAttribute('aria-expanded', o);
      b.setAttribute('aria-label', o ? b.dataset.close : b.dataset.open);
    });
    n.addEventListener('click', function (e) {
      if (e.target.tagName === 'A') { n.classList.remove('open'); b.setAttribute('aria-expanded', 'false'); }
    });
  }

  // Datumvelden: alleen vandaag tot 3 jaar vooruit; telefoon alleen cijfers (de server controleert hetzelfde)
  var MELD = {
    nl: ['Kies een datum tussen vandaag en 3 jaar vooruit.', 'Vul een geldig telefoonnummer in (alleen cijfers), of laat het veld leeg.'],
    en: ['Please choose a date between today and 3 years from now.', 'Please enter a valid phone number (digits only), or leave it empty.'],
    es: ['Elige una fecha entre hoy y dentro de 3 años.', 'Introduce un número de teléfono válido (solo cifras) o deja el campo vacío.'],
    de: ['Bitte wählen Sie ein Datum zwischen heute und in 3 Jahren.', 'Bitte geben Sie eine gültige Telefonnummer ein (nur Ziffern) oder lassen Sie das Feld leer.']
  };
  var TT = MELD[(document.documentElement.lang || 'nl').slice(0, 2)] || MELD.nl;
  function iso(d) { return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); }
  function telOk(v) { v = v.trim(); if (!v) return true; if (!/^[0-9+()\s.\/-]{8,25}$/.test(v)) return false; var n = v.replace(/\D/g, '').length; return n >= 8 && n <= 15; }
  var vandaag = new Date(), tot = new Date(); tot.setFullYear(tot.getFullYear() + 3);
  document.querySelectorAll('input[type=date]').forEach(function (el) {
    if (!el.min) el.min = iso(vandaag);
    if (!el.max) el.max = iso(tot);
    el.addEventListener('input', function () { el.setCustomValidity(''); });
  });
  document.querySelectorAll('input[type=tel]').forEach(function (el) {
    el.addEventListener('input', function () { el.setCustomValidity(''); });
  });

  // Aanvraagformulier → zelfde verwerking als de chat (lanegra-chat/chat-lead.php)
  var started = Date.now();
  function src() {
    try {
      var s = JSON.parse(sessionStorage.getItem('lnc_src') || '{}');
      if (!s.referrer) { s.referrer = document.referrer || 'direct'; s.landing = location.pathname; }
      return s;
    } catch (e) { return {}; }
  }
  document.querySelectorAll('form.lead-form').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      var msg = f.querySelector('.form-msg'), btn = f.querySelector('button[type=submit]');
      var dEl = f.elements.datum, tEl = f.elements.telefoon;
      if (dEl && dEl.value) dEl.setCustomValidity(dEl.value < dEl.min || dEl.value > dEl.max ? TT[0] : '');
      if (tEl) tEl.setCustomValidity(telOk(tEl.value) ? '' : TT[1]);
      if (!f.checkValidity()) { f.reportValidity(); return; }
      var v = function (k) { var el = f.elements[k]; return el ? el.value.trim() : ''; };
      var payload = {
        lead: { type: v('type'), act: v('act'), datum: v('datum'), plaats: v('plaats'), gasten: v('gasten'),
                naam: v('naam'), email: v('email'), telefoon: v('telefoon'), opmerking: v('opmerking') },
        lang: document.documentElement.lang || 'nl', source: src(), page: location.href,
        transcript: [{ role: 'user', content: 'Aanvraag via het formulier op de website' }],
        website: v('website'), t: Math.round((Date.now() - started) / 1000)
      };
      btn.disabled = true; msg.className = 'form-msg'; msg.textContent = f.dataset.sending;
      fetch(f.action, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (d && d.ok) {
            f.reset(); msg.className = 'form-msg ok'; msg.textContent = f.dataset.ok;
            if (window.gtag) try { window.gtag('event', 'generate_lead', { method: 'form' }); } catch (x) {}
            if (window.fbq) try { window.fbq('track', 'Lead'); } catch (x) {}
          } else { msg.className = 'form-msg err'; msg.textContent = (d && d.error) || f.dataset.err; }
        })
        .catch(function () { msg.className = 'form-msg err'; msg.textContent = f.dataset.err; })
        .then(function () { btn.disabled = false; });
    });
  });
})();

/* Video-band: pas laden/afspelen als hij in beeld komt, geluidsknop */
(function () {
  var vids = document.querySelectorAll('video[data-autoplay]');
  if (!vids.length) return;
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  vids.forEach(function (v) {
    if (reduce) return;
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(function (es) {
        es.forEach(function (e) {
          if (e.isIntersecting) { var p = v.play(); if (p && p.catch) p.catch(function () {}); }
          else v.pause();
        });
      }, { threshold: 0.25 }).observe(v);
    } else { v.play(); }
    var btn = v.parentNode.querySelector('.bts-mute');
    if (!btn) return;
    btn.addEventListener('click', function () {
      v.muted = !v.muted;
      if (!v.muted && v.paused) v.play();
      btn.setAttribute('aria-pressed', v.muted ? 'false' : 'true');
      btn.setAttribute('aria-label', v.muted ? btn.dataset.on : btn.dataset.off);
    });
  });
})();

/* Dienstpagina's: "Bekijk met geluid" zet de YouTube-video aan met geluid en start hem vanaf het begin */
(function () {
  var link = document.querySelector('a[href="#video"]');
  var frame = document.querySelector('#video iframe');
  if (!link || !frame) return;
  function cmd(func, args) {
    frame.contentWindow.postMessage(JSON.stringify({ event: 'command', func: func, args: args || [] }), '*');
  }
  link.addEventListener('click', function (e) {
    e.preventDefault();
    document.getElementById('video').scrollIntoView({ behavior: 'smooth', block: 'center' });
    cmd('unMute'); cmd('setVolume', [100]); cmd('seekTo', [0, true]); cmd('playVideo');
  });
})();

/* Google Analytics 4 (G-G2DXEQDSCM): laadt pas nadat de bezoeker toestemming geeft (AVG / cookiewet).
   De keuze wordt onthouden; via een link "Cookie-instellingen" onderaan kan de bezoeker hem wijzigen. */
(function () {
  var ID = 'G-G2DXEQDSCM', KEY = 'ln-cookies';
  window.dataLayer = window.dataLayer || [];
  window.gtag = window.gtag || function () { window.dataLayer.push(arguments); };
  var lang = (document.documentElement.lang || 'nl').slice(0, 2);
  var T = {
    nl: ['We gebruiken analytische cookies (Google Analytics) om te zien hoe bezoekers onze site gebruiken. Mag dat?', 'Akkoord', 'Weigeren', 'Meer over privacy', '/algemene-voorwaarden.html#privacy', 'Cookie-instellingen'],
    en: ['We use analytics cookies (Google Analytics) to see how visitors use our site. Is that okay?', 'Accept', 'Decline', 'More about privacy', '/en/terms.html#privacy', 'Cookie settings'],
    de: ['Wir verwenden Analyse-Cookies (Google Analytics), um zu sehen, wie Besucher unsere Website nutzen. Sind Sie einverstanden?', 'Akzeptieren', 'Ablehnen', 'Mehr zum Datenschutz', '/en/terms.html#privacy', 'Cookie-Einstellungen'],
    es: ['Usamos cookies analíticas (Google Analytics) para ver cómo usan nuestra web los visitantes. ¿Te parece bien?', 'Aceptar', 'Rechazar', 'Más sobre privacidad', '/en/terms.html#privacy', 'Configuración de cookies']
  }[lang] || null;
  if (!T) return;

  function lees() { try { return localStorage.getItem(KEY); } catch (e) { return null; } }
  function bewaar(v) { try { localStorage.setItem(KEY, v); } catch (e) {} }
  var geladen = false;
  function laadGA() {
    if (geladen) return; geladen = true;
    window.gtag('consent', 'default', { ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied', analytics_storage: 'granted' });
    window.gtag('js', new Date());
    window.gtag('config', ID, { anonymize_ip: true });
    var s = document.createElement('script'); s.async = true; s.src = 'https://www.googletagmanager.com/gtag/js?id=' + ID;
    document.head.appendChild(s);
  }
  function verwijderGA() { document.cookie.split(';').forEach(function (c) { var n = c.split('=')[0].trim(); if (/^_ga/.test(n)) document.cookie = n + '=; Max-Age=0; path=/; domain=.' + location.hostname.replace(/^www\./, ''); }); }

  function banner() {
    if (document.querySelector('.ck-banner')) return;
    var d = document.createElement('div');
    d.className = 'ck-banner'; d.setAttribute('role', 'dialog'); d.setAttribute('aria-live', 'polite'); d.setAttribute('aria-label', T[5]);
    d.innerHTML = '<p>' + T[0] + ' <a href="' + T[4] + '">' + T[3] + '</a></p><div class="ck-btns"><button type="button" class="btn btn-yellow btn-sm" data-ck="ja">' + T[1] + '</button><button type="button" class="btn btn-ghost btn-sm" data-ck="nee">' + T[2] + '</button></div>';
    d.addEventListener('click', function (e) {
      var k = e.target.getAttribute && e.target.getAttribute('data-ck'); if (!k) return;
      bewaar(k); d.remove();
      if (k === 'ja') laadGA(); else verwijderGA();
    });
    document.body.appendChild(d);
  }

  var keuze = lees();
  if (keuze === 'ja') laadGA(); else if (keuze !== 'nee') banner();

  // Link onderaan de pagina om de keuze te wijzigen
  var fb = document.querySelector('.footer-bottom .wrap');
  if (fb) {
    var a = document.createElement('a'); a.href = '#'; a.className = 'ck-link'; a.textContent = T[5];
    a.addEventListener('click', function (e) { e.preventDefault(); try { localStorage.removeItem(KEY); } catch (x) {} banner(); });
    fb.appendChild(document.createTextNode(' · ')); fb.appendChild(a);
  }
})();
