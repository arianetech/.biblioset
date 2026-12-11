(function () {
  var $ = function (s) { return document.querySelector(s); };
  var $$ = function (s) { return Array.from(document.querySelectorAll(s)); };
  var store = {
    get: function (k, d) { try { return JSON.parse(localStorage.getItem(k)) || d; } catch (e) { return d; } },
    set: function (k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} }
  };

  /* ---------- Service worker (PWA) ---------- */
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () { navigator.serviceWorker.register('/sw.js').catch(function () {}); });
  }

  /* ---------- Accessibilité : taille du texte et contraste ---------- */
  var scale = parseFloat(store.get('enspd_fs', 1));
  function applyScale() { document.documentElement.style.setProperty('--fs-scale', scale); }
  applyScale();
  var boutonTheme = $('[data-theme-toggle]');
  function theme(sombre) {
    document.documentElement.setAttribute('data-bs-theme', sombre ? 'dark' : 'light');
    if (boutonTheme) {
      boutonTheme.innerHTML = '<i class="bi ' + (sombre ? 'bi-sun' : 'bi-moon-stars') + '"></i>';
      boutonTheme.setAttribute('aria-label', sombre ? 'Passer en mode clair' : 'Passer en mode sombre');
    }
  }
  theme(document.documentElement.getAttribute('data-bs-theme') === 'dark');
  if (boutonTheme) {
    boutonTheme.addEventListener('click', function () {
      var sombre = document.documentElement.getAttribute('data-bs-theme') !== 'dark';
      theme(sombre);
      try { localStorage.setItem('enspd_theme', sombre ? 'dark' : 'light'); } catch (e) {}
    });
  }

  $$('[data-a11y]').forEach(function (b) {
    var kind = b.getAttribute('data-a11y');
    b.addEventListener('click', function () {
      if (kind === 'bigger') { scale = Math.min(1.6, scale + 0.1); }
      if (kind === 'smaller') { scale = Math.max(0.8, scale - 0.1); }
      store.set('enspd_fs', scale); applyScale();
    });
  });
  /* ---------- Lecture audio (Web Speech API) ---------- */
  var synth = window.speechSynthesis;
  var chunks = [], idx = 0, rate = 1, speaking = false;

  function splitText(t) {
    var out = [], sentences = t.replace(/\s+/g, ' ').match(/[^.!?;:]+[.!?;:]?\s*/g) || [t];
    var cur = '';
    sentences.forEach(function (s) {
      if ((cur + s).length > 220) { if (cur) { out.push(cur); } cur = s; } else { cur += s; }
    });
    if (cur) { out.push(cur); }
    return out;
  }
  function speakNext() {
    if (!speaking || idx >= chunks.length) { speaking = false; setAudioState(''); return; }
    var u = new SpeechSynthesisUtterance(chunks[idx++]);
    u.lang = 'fr-FR'; u.rate = rate;
    u.onend = speakNext;
    u.onerror = function () { speaking = false; setAudioState('Lecture interrompue.'); };
    synth.speak(u);
  }
  function setAudioState(msg) { var s = $('#audio-state'); if (s) { s.textContent = msg; } }

  var PDFJS = 'https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/build/';
  function chargerPdfJs() {
    if (window.pdfjsLib) { return Promise.resolve(); }
    return new Promise(function (ok, ko) {
      var s = document.createElement('script');
      s.src = PDFJS + 'pdf.min.js'; s.onload = ok; s.onerror = ko;
      document.head.appendChild(s);
    });
  }
  // Lit le texte de toutes les pages, dans le navigateur
  function textePdf(url) {
    return chargerPdfJs().then(function () {
      pdfjsLib.GlobalWorkerOptions.workerSrc = PDFJS + 'pdf.worker.min.js';
      return pdfjsLib.getDocument({ url: url, withCredentials: true }).promise;
    }).then(function (pdf) {
      var pages = [];
      for (var n = 1; n <= pdf.numPages; n++) {
        pages.push(pdf.getPage(n).then(function (p) { return p.getTextContent(); }).then(function (c) {
          return c.items.map(function (i) { return i.str + (i.hasEOL ? ' ' : ''); }).join('');
        }));
      }
      return Promise.all(pages).then(function (t) { return t.join(' ').trim(); });
    });
  }
  function chargerTexte(btn) {
    var resume = function () {
      return fetch(btn.dataset.url, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
        .then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.json(); });
    };
    if (!btn.dataset.pdf) { return resume(); }
    return textePdf(btn.dataset.pdf).then(function (t) { return t ? { text: t, partial: false } : resume(); }, resume);
  }

  $$('[data-speak]').forEach(function (btn) {
    var action = btn.getAttribute('data-speak');
    btn.addEventListener('click', function () {
      if (!synth) { setAudioState('La lecture audio n\'est pas disponible sur ce navigateur.'); return; }
      if (action === 'play') {
        synth.cancel(); speaking = true; idx = 0; setAudioState('Chargement du texte…');
        chargerTexte(btn)
          .then(function (d) {
            chunks = splitText(d.text);
            setAudioState(d.partial ? 'Lecture du résumé uniquement (texte intégral indisponible).' : 'Lecture en cours…');
            speakNext();
          })
          .catch(function () { speaking = false; setAudioState('Impossible de charger le texte (hors connexion ou accès refusé).'); });
      } else if (action === 'pause') {
        if (synth.speaking && !synth.paused) { synth.pause(); setAudioState('En pause.'); }
        else if (synth.paused) { synth.resume(); setAudioState('Lecture en cours…'); }
      } else if (action === 'stop') {
        speaking = false; synth.cancel(); setAudioState('Lecture arrêtée.');
      }
    });
  });
  var rateSel = $('#audio-rate');
  if (rateSel) { rateSel.addEventListener('change', function () { rate = parseFloat(rateSel.value) || 1; }); }
  window.addEventListener('beforeunload', function () { if (synth) { synth.cancel(); } });

  // Hors ligne : uniquement les documents publics ou campus
  $$('[data-offline]').forEach(function (b) {
    b.addEventListener('click', function () {
      caches.open('enspd-docs').then(function (c) { return c.add(b.dataset.offline); })
        .then(function () { b.textContent = 'Disponible hors ligne'; })
        .catch(function () { b.textContent = 'Échec du téléchargement'; });
    });
  });
  // Appareil partagé : on efface les copies à la déconnexion
  $$('form[action$="deconnexion"]').forEach(function (f) {
    f.addEventListener('submit', function () { if (window.caches) { caches.delete('enspd-docs'); } });
  });

  $$('input[type=password]').forEach(function (champ) {
    var b = document.createElement('button');
    b.type = 'button'; b.className = 'btn btn-sm btn-link'; b.textContent = 'Afficher le mot de passe';
    b.addEventListener('click', function () {
      var cache = champ.type === 'password';
      champ.type = cache ? 'text' : 'password';
      b.textContent = cache ? 'Masquer le mot de passe' : 'Afficher le mot de passe';
    });
    (champ.closest('.input-group') || champ).after(b);
  });

  // Au retour de la connexion : actualise les copies hors ligne et retire celles qui ne sont plus accessibles
  function synchroniser() {
    if (!window.caches || !navigator.onLine) { return; }
    caches.open('enspd-docs').then(function (c) {
      c.keys().then(function (reqs) {
        reqs.forEach(function (req) {
          fetch(req.url, { cache: 'no-store' }).then(function (r) {
            if (r.ok && !r.redirected) { c.put(req, r); } else if ([403, 404].includes(r.status)) { c.delete(req); }
          }).catch(function () {});
        });
      });
    });
  }
  window.addEventListener('online', synchroniser);
  synchroniser();
})();
