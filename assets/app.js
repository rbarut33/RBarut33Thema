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
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') kapat(); });


  var kategoriBtn = q('#rb-kategori-ac'), kategoriPanel = q('#rb-kategori-panel');
  function kategoriKapat() { if (kategoriPanel) kategoriPanel.hidden = true; if (kategoriBtn) kategoriBtn.setAttribute('aria-expanded','false'); }
  if (kategoriBtn && kategoriPanel) {
    kategoriBtn.addEventListener('click', function () {
      var acik = kategoriPanel.hidden;
      kategoriPanel.hidden = !acik;
      kategoriBtn.setAttribute('aria-expanded', acik ? 'true' : 'false');
    });
    var kategoriKapatBtn = q('#rb-kategori-kapat');
    if (kategoriKapatBtn) kategoriKapatBtn.addEventListener('click', kategoriKapat);
    document.addEventListener('click', function(e) { if (!kategoriPanel.hidden && !kategoriPanel.contains(e.target) && !kategoriBtn.contains(e.target)) kategoriKapat(); });
  }

  var ara = q('#rb-ara-btn');
  if (ara) ara.onclick = function () { if (b.classList.toggle('rb-ara-acik')) q('.rb-arama input').focus(); };

  var form = q('.rb-arama[data-yerinde]');
  if (form) {
    var giris = form.querySelector('input[type=search]');
    var uygula_ara = function () {
      var d = giris.value.trim(), k = d.toLocaleLowerCase('tr');
      document.querySelectorAll('.rb-youtube #rb-videolar > div, .rb-izle-alt .rb-video').forEach(function (v) {
        v.hidden = v.querySelector('h3').textContent.toLocaleLowerCase('tr').indexOf(k) < 0;
      });
      document.dispatchEvent(new CustomEvent('rb-ara', { detail: d }));
    };
    giris.addEventListener('input', uygula_ara);
    form.addEventListener('submit', function (e) { e.preventDefault(); uygula_ara(); });
  }

  function bildir(yazi) {
    var t = q('#rb-toast'); if (t) t.remove();
    t = document.createElement('div'); t.id = 'rb-toast'; t.setAttribute('role', 'status'); t.textContent = yazi;
    b.appendChild(t); setTimeout(function () { t.remove(); }, 3000);
  }
  function kopyala(adres) {
    function elle() { prompt('Bağlantıyı kopyala:', adres); }
    if (navigator.clipboard) navigator.clipboard.writeText(adres).then(function () { bildir('Bağlantı kopyalandı.'); }, elle);
    else elle();
  }
  /* Canlı yayın paylaşımını koru; yazı ve kart şablonları artık data-paylas üretmiyor. */
  document.addEventListener('click', function (e) {
    var k = e.target.closest('[data-kopyala]'); if (k) { kopyala(k.dataset.kopyala); return; }
    var p = e.target.closest('[data-paylas]'); if (!p) return;
    var adres = p.dataset.paylas || location.href;
    if (navigator.share) navigator.share({ title: p.dataset.baslik || document.title, url: adres }).catch(function () {});
    else kopyala(adres);
  });
  /* Arkadaşa gönder ve Mesajlar'da yazı seçme: aynı küçük pencere. */
  var S = window.RB_SITE || {};
  function getir(url, secenek) {
    secenek = secenek || {};
    secenek.credentials = 'same-origin'; secenek.cache = 'no-store';
    secenek.headers = { 'X-WP-Nonce': S.nonce, 'Content-Type': 'application/json' };
    return fetch(url, secenek).then(function (r) {
      return r.json().then(function (j) { if (!r.ok) throw new Error(j.message || 'Gönderilemedi.'); return j; });
    });
  }
  function pencere(baslik, ipucu) {
    var d = document.createElement('dialog'); d.className = 'rb-sec';
    d.innerHTML = '<div><b></b><button type="button" class="rb-kucuk" aria-label="Kapat">✕</button></div><input type="search"><p role="status">Yükleniyor…</p><ul></ul>';
    d.querySelector('b').textContent = baslik;
    d.querySelector('input').placeholder = ipucu; d.querySelector('input').setAttribute('aria-label', ipucu);
    d.querySelector('button').onclick = function () { d.close(); };
    d.addEventListener('close', function () { d.remove(); });
    b.appendChild(d); d.showModal();
    return { d: d, ara: d.querySelector('input'), durum: d.querySelector('p'), liste: d.querySelector('ul') };
  }
  function satir(p, yazi, f) {
    var li = document.createElement('li'), x = document.createElement('button');
    x.type = 'button'; x.textContent = yazi; x.onclick = function () { f(x); }; li.appendChild(x); p.liste.appendChild(li);
  }
  function arkadasaGonder(adres, baslik) {
    var p = pencere('Arkadaşa gönder', 'Kişi ara'), kisiler = [];
    var metin = (baslik || '').slice(0, 200) + ' ' + adres;
    function ciz() {
      var k = p.ara.value.trim().toLocaleLowerCase('tr');
      var uyan = kisiler.filter(function (x) { return x.ad.toLocaleLowerCase('tr').indexOf(k) >= 0; })
        .sort(function (x, y) { return y.arkadas - x.arkadas; });
      p.liste.textContent = ''; p.durum.textContent = uyan.length ? '' : 'Kimse bulunamadı.';
      uyan.forEach(function (x) {
        satir(p, x.ad + (x.arkadas ? ' (arkadaşın)' : ''), function (dugme) {
          dugme.disabled = true;
          getir(S.api + 'mesaj', { method: 'POST', body: JSON.stringify({ ozel: x.id, metin: metin }) })
            .then(function () { p.d.close(); bildir(x.ad + ' kişisine özel mesajla gönderildi.'); })
            .catch(function (e) { dugme.disabled = false; p.durum.textContent = e.message; });
        });
      });
    }
    p.ara.oninput = ciz;
    getir(S.api + 'kisiler').then(function (j) { kisiler = j; ciz(); }).catch(function (e) { p.durum.textContent = e.message; });
  }
  function yaziSec() {
    var giris = q('#rb-metin');
    if (!giris || giris.disabled) { bildir('Önce bir konuşma seç.'); return; }
    var p = pencere('Yazı gönder', 'Yazı ara'), sira = 0, bekle;
    function yukle() {
      var benim = ++sira;
      getir(S.yazilar + '&per_page=15&_fields=id,title&search=' + encodeURIComponent(p.ara.value.trim())).then(function (j) {
        if (benim !== sira) return;
        p.liste.textContent = ''; p.durum.textContent = j.length ? '' : 'Yazı bulunamadı.';
        j.forEach(function (y) {
          var ad = new DOMParser().parseFromString(y.title.rendered, 'text/html').body.textContent;
          satir(p, ad, function () { giris.value = ad.slice(0, 200) + ' ' + S.ana + '?p=' + y.id; p.d.close(); giris.focus(); });
        });
      }).catch(function (e) { p.durum.textContent = e.message; });
    }
    p.ara.oninput = function () { clearTimeout(bekle); bekle = setTimeout(yukle, 300); };
    yukle();
  }
  document.addEventListener('click', function (e) {
    var g = e.target.closest('[data-gonder]');
    if (g) arkadasaGonder(g.dataset.gonder, g.dataset.baslik);
    else if (e.target.closest('[data-yazi-sec]')) yaziSec();
  });

  var yukari = q('#rb-yukari');
  if (yukari) {
    var goster = function () { yukari.hidden = window.scrollY < 500; };
    window.addEventListener('scroll', goster, { passive: true });
    yukari.onclick = function () { window.scrollTo({ top: 0, behavior: matchMedia('(prefers-reduced-motion:reduce)').matches ? 'auto' : 'smooth' }); };
    goster();
  }

  /* Yazının içine gömülü kalmış "Paylaş / Destek / Yeni / Eski" bağlantıları gizlenir.
     Paylaş ve destek üstteki yazar alanındadır; konu geçişi kağıdın altındadır. */
  function sadelestir(govde) {
    var sozler = /^(bunu|paylaş|destek|ol|daha|yeni|eski|önceki|sonraki|yazı|yazılar|konu|kayıt|gönderi|ana|sayfa)$/;
    var sade = function (x) { return x.textContent.toLocaleLowerCase('tr').replace(/[^a-zçğıöşü]+/g, ' ').trim(); };
    var gereksiz = function (x) {
      var t = sade(x);
      return !!t && t.split(' ').every(function (k) { return sozler.test(k); }) && /(^| )(paylaş|destek|yeni|eski|önceki|sonraki)( |$)/.test(t);
    };
    var bag = null;
    var gizle = function (x) {
      var liste = x.matches('a') ? [x] : x.querySelectorAll('a[href]');
      Array.prototype.forEach.call(liste, function (a) { if (/destek/i.test(a.textContent)) bag = a.href; });
      x.hidden = true;
    };
    var cocuklar = govde.children;
    for (var i = cocuklar.length - 1; i >= 0; i--) {
      var c = cocuklar[i];
      if (gereksiz(c)) gizle(c); else if (sade(c) || c.querySelector('img,iframe,video') || c.matches('img,iframe,video')) break;
    }
    govde.querySelectorAll('a[rel~=prev],a[rel~=next],.nav-previous,.nav-next,.post-navigation,.blog-pager').forEach(gizle);
    var arac = q('.rb-araclar');
    if (bag && arac && !q('#rb-destek-ust')) {
      var d = document.createElement('a'); d.className = 'rb-cip'; d.id = 'rb-destek-ust'; d.href = bag; d.textContent = '₺'; d.title = 'Destek ol'; d.setAttribute('aria-label', 'Destek ol'); arac.appendChild(d);
    }
  }

  window.rbSadelestir = sadelestir;
  if (q('.rb-yazi .rb-icerik')) sadelestir(q('.rb-yazi .rb-icerik'));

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

  var normalBoyut = 17, boyut = normalBoyut;
  try { boyut = +localStorage.getItem('rb_boyut') || normalBoyut; } catch (e) {}
  function uygula() {
    document.documentElement.style.setProperty('--okuma', boyut + 'px');
    document.documentElement.style.setProperty('--rb-satir', (boyut * 1.75) + 'px');
  }
  uygula();
  document.querySelectorAll('[data-boyut]').forEach(function (d) {
    d.onclick = function () {
      boyut = +d.dataset.boyut === 0 ? normalBoyut : Math.max(14, Math.min(24, boyut + +d.dataset.boyut)); uygula();
      try { localStorage.setItem('rb_boyut', boyut); } catch (e) {}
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
  document.addEventListener('click', function (e) {
    var d = e.target.closest && e.target.closest('.rb-oy button');
    if (!d) return;
    var C = window.RB_SITE, id = d.parentNode.dataset.id;
    if (!C.nonce) { location.href = C.giris; return; }
    d.disabled = true;
    fetch(C.oy + id + '/' + d.dataset.oy, { method: 'POST', credentials: 'same-origin', headers: { 'X-WP-Nonce': C.nonce } })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (j) {
        if (!j) return;
        document.querySelectorAll('.rb-oy[data-id="' + id + '"] button').forEach(function (b) {
          var s = b.dataset.oy === j.secili;
          b.classList.toggle('secili', s); b.setAttribute('aria-pressed', s);
        });
      }).catch(function () {}).then(function () { d.disabled = false; });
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

  /* Kendi yorumunu yerinde düzenle. */
  document.addEventListener('click', function (e) {
    var d = e.target.closest('.rb-duzenle');
    if (!d) return;
    var govde = d.closest('.comment-content') || d.parentNode;
    if (govde.querySelector('.rb-duzen-form')) return;
    var f = document.createElement('form'); f.className = 'rb-duzen-form';
    f.innerHTML = '<textarea rows="4" maxlength="2000" required aria-label="Yorum"></textarea><button type="submit" class="rb-abone-btn">Kaydet</button> <button type="button" class="rb-cip">Vazgeç</button>';
    f.querySelector('textarea').value = d.dataset.ham;
    f.querySelector('[type=button]').onclick = function () { f.remove(); };
    f.onsubmit = function (x) {
      x.preventDefault();
      getir(S.api + 'yorum/' + d.dataset.id, { method: 'POST', body: JSON.stringify({ metin: f.querySelector('textarea').value }) })
        .then(function () { location.reload(); }).catch(function (h) { bildir(h.message); });
    };
    govde.appendChild(f); f.querySelector('textarea').focus();
  });

  /* Profil sayfasındaki ses seçimleri bu cihazda saklanır. */
  document.querySelectorAll('[data-ses]').forEach(function (k) {
    var ad = 'rb_ses_' + k.dataset.ses;
    try { k.checked = localStorage.getItem(ad) !== 'false'; } catch (e) { k.checked = true; }
    k.onchange = function () { try { localStorage.setItem(ad, JSON.stringify(k.checked)); } catch (e) {} };
  });
})();
