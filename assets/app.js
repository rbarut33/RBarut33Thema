(function () {
  var q = function (s) { return document.querySelector(s); };
  var btn = q('#rb-menu-btn'), perde = q('#rb-perde'), b = document.body;
  var dar = function () { return window.matchMedia('(max-width:1100px)').matches; };
  function kapat() { b.classList.remove('rb-acik'); perde.hidden = true; }
  if (btn) btn.onclick = function () {
    if (dar()) {
      var acik = b.classList.toggle('rb-acik');
      perde.hidden = !acik;
      btn.setAttribute('aria-expanded', acik);
    } else {
      var mini = b.classList.toggle('rb-mini');
      try { localStorage.setItem('rb_mini', mini ? '1' : '0'); } catch (e) {}
    }
  };
  if (perde) perde.onclick = kapat;
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { kapat(); aramaKapat(); } });

  var ara = q('#rb-ara-btn'), arama = q('.rb-arama'), aramaAlan = q('#rb-arama-input');
  function aramaKapat() {
    b.classList.remove('rb-ara-acik');
    if (ara) ara.setAttribute('aria-expanded', 'false');
  }
  if (ara && arama) ara.onclick = function () {
    var acik = b.classList.toggle('rb-ara-acik');
    ara.setAttribute('aria-expanded', acik ? 'true' : 'false');
    if (acik && aramaAlan) window.setTimeout(function () { aramaAlan.focus(); }, 40);
  };
  if (arama) arama.addEventListener('submit', function (e) {
    if (!aramaAlan || !aramaAlan.value.trim()) { e.preventDefault(); if (aramaAlan) aramaAlan.focus(); return; }
    aramaKapat();
  });
  document.addEventListener('click', function (e) {
    if (b.classList.contains('rb-ara-acik') && arama && !arama.contains(e.target) && ara && !ara.contains(e.target)) aramaKapat();
  });

  var paylas = q('#rb-paylas');
  if (paylas) paylas.onclick = function () {
    if (navigator.share) navigator.share({ title: document.title, url: location.href }).catch(function () {});
    else if (navigator.clipboard) navigator.clipboard.writeText(location.href).then(function () { paylas.textContent = 'Kopyalandı'; });
  };

  document.querySelectorAll('[data-sirala]').forEach(function (d) {
    d.onclick = function () {
      var k = q('#rb-videolar'); if (!k) return;
      var a = d.getAttribute('data-sirala');
      Array.prototype.slice.call(k.children)
        .sort(function (x, y) { return y.dataset[a] - x.dataset[a]; })
        .forEach(function (x) { k.appendChild(x); });
      document.querySelectorAll('[data-sirala]').forEach(function (o) { o.classList.toggle('secili', o === d); });
    };
  });

  document.querySelectorAll('[data-sekme]').forEach(function (d) {
    d.onclick = function () {
      document.querySelectorAll('[data-sekme]').forEach(function (o) {
        o.classList.toggle('secili', o === d);
        document.getElementById(o.dataset.sekme).hidden = o !== d;
      });
    };
  });

  var okuma = q('#rb-okuma');
  if (okuma) window.addEventListener('scroll', function () {
    var h = document.documentElement, t = h.scrollHeight - h.clientHeight;
    okuma.style.width = (t > 0 ? Math.min(100, h.scrollTop / t * 100) : 0) + '%';
  }, { passive: true });

  var boyut = 17, siteCfg = window.RB_SITE || {};
  try { boyut = +siteCfg.boyut || +localStorage.getItem('rb_boyut') || 17; } catch (e) {}
  function uygula() { document.documentElement.style.setProperty('--okuma', boyut + 'px'); }
  uygula();
  document.querySelectorAll('[data-boyut]').forEach(function (d) {
    d.onclick = function () {
      boyut = Math.max(14, Math.min(24, boyut + +d.dataset.boyut)); uygula();
      try { localStorage.setItem('rb_boyut', boyut); } catch (e) {}
      if (siteCfg.nonce && siteCfg.tercih) fetch(siteCfg.tercih, {method:'POST',credentials:'same-origin',headers:{'X-WP-Nonce':siteCfg.nonce,'Content-Type':'application/json'},body:JSON.stringify({boyut:boyut})}).catch(function(){});
    };
  });

  /* Uzak resim açılmazsa tema amblemi gösterilir. */
  document.querySelectorAll('img[data-yedek]').forEach(function (r) {
    function yedek() { if (r.src !== r.dataset.yedek) r.src = r.dataset.yedek; }
    r.addEventListener('error', yedek);
    if (r.complete && !r.naturalWidth) yedek();
  });

  document.querySelectorAll('img[data-logo]').forEach(function (r) {
    function yazi() { var t = document.createElement('b'); t.className = 'rb-logo-yazi'; t.textContent = 'RBarut33'; r.replaceWith(t); }
    if (r.complete && !r.naturalWidth) yazi(); else r.addEventListener('error', yazi);
  });

  var profil = q('.rb-profil');
  if (profil) {
    document.addEventListener('click', function (e) { if (!profil.contains(e.target)) profil.open = false; });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') profil.open = false; });
  }

  var alan = q('#comment');
  if (alan) {
    var say = function () { var s = q('#rb-sayi'); if (s) s.textContent = alan.value.length + ' / 2000'; };
    alan.addEventListener('input', say);
    document.querySelectorAll('[data-emoji]').forEach(function (d) {
      d.onclick = function () { alan.value += d.dataset.emoji; say(); alan.focus(); };
    });
  }
  document.querySelectorAll('.rb-begen').forEach(function (d) {
    d.onclick = function () {
      var C = window.RB_SITE;
      if (!C.nonce) { location.href = C.giris; return; }
      d.disabled = true;
      fetch(C.begen + d.dataset.id, { method: 'POST', credentials: 'same-origin', headers: { 'X-WP-Nonce': C.nonce } })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (j) {
          if (!j) return;
          d.querySelector('span').textContent = j.sayi; d.classList.toggle('secili', j.begendim); d.setAttribute('aria-pressed', j.begendim);
        }).catch(function () {}).then(function () { d.disabled = false; });
    };
  });
  var liste = q('.rb-yorum-liste');
  if (liste) {
    var ilk = Array.prototype.slice.call(liste.children);
    var puan = function (li) { var s = li.querySelector('.rb-begen span'); return s ? +s.textContent : 0; };
    document.querySelectorAll('[data-yorum]').forEach(function (d) {
      d.onclick = function () {
        var l = ilk.slice();
        if (d.dataset.yorum === 'begeni') l.sort(function (a, b) { return puan(b) - puan(a); });
        l.forEach(function (x) { liste.appendChild(x); });
        document.querySelectorAll('[data-yorum]').forEach(function (o) { o.classList.toggle('secili', o === d); });
      };
    });
  }

  /* Yazı içindeki kod bloklarına tek dokunuşla kopyalama aracı ekle. */
  function kodKopyala(metin) {
    if (navigator.clipboard && window.isSecureContext) return navigator.clipboard.writeText(metin);
    return new Promise(function (resolve, reject) {
      var alan = document.createElement('textarea');
      alan.value = metin; alan.setAttribute('readonly', '');
      alan.style.position = 'fixed'; alan.style.opacity = '0'; alan.style.pointerEvents = 'none';
      document.body.appendChild(alan); alan.select(); alan.setSelectionRange(0, alan.value.length);
      var ok = false;
      try { ok = document.execCommand('copy'); } catch (e) {}
      alan.remove();
      if (ok) resolve(); else reject(new Error('Kopyalama desteklenmiyor.'));
    });
  }
  document.querySelectorAll('.rb-icerik pre').forEach(function (pre) {
    if (pre.closest('.rb-code-wrap')) return;
    var kod = pre.querySelector('code') || pre;
    var sarmal = document.createElement('div'); sarmal.className = 'rb-code-wrap';
    var cubuk = document.createElement('div'); cubuk.className = 'rb-code-toolbar';
    var sinif = (kod.className + ' ' + pre.className).match(/language-([a-z0-9_-]+)/i);
    var etiket = document.createElement('span'); etiket.className = 'rb-code-label';
    etiket.textContent = sinif ? sinif[1].toUpperCase() : 'KOD';
    var kopya = document.createElement('button'); kopya.type = 'button'; kopya.className = 'rb-code-copy';
    kopya.textContent = '⧉ Tümünü kopyala';
    kopya.setAttribute('aria-label', 'Kod bloğunun tamamını kopyala');
    kopya.addEventListener('click', function () {
      kodKopyala(kod.textContent).then(function () {
        kopya.textContent = '✓ Kopyalandı'; kopya.setAttribute('aria-label', 'Kod kopyalandı');
        window.setTimeout(function () { kopya.textContent = '⧉ Tümünü kopyala'; kopya.setAttribute('aria-label', 'Kod bloğunun tamamını kopyala'); }, 1800);
      }).catch(function () {
        var secim = document.createRange(); secim.selectNodeContents(kod);
        var sec = window.getSelection(); sec.removeAllRanges(); sec.addRange(secim);
        kopya.textContent = 'Kodu seçtim · Ctrl+C'; 
      });
    });
    cubuk.appendChild(etiket); cubuk.appendChild(kopya);
    pre.parentNode.insertBefore(sarmal, pre);
    sarmal.appendChild(cubuk); sarmal.appendChild(pre);
  });

  /* İçerik içindeki harici bağlantılar güvenli biçimde yeni sekmede açılır. */
  document.querySelectorAll('.rb-icerik a[href]').forEach(function (a) {
    var href = a.getAttribute('href') || '';
    if (href.indexOf('http://') !== 0 && href.indexOf('https://') !== 0) return;
    try {
      var hedef = new URL(href, window.location.href);
      if (hedef.hostname && hedef.hostname !== window.location.hostname) {
        a.target = '_blank';
        var rel = (a.getAttribute('rel') || '').split(' ').filter(Boolean);
        ['noopener', 'noreferrer'].forEach(function (x) { if (rel.indexOf(x) < 0) rel.push(x); });
        a.setAttribute('rel', rel.join(' '));
      }
    } catch (e) {}
  });

})();
