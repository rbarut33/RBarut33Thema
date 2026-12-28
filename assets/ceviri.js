/* Otomatik çeviri: içerik kimliklerinin yanında arayüzdeki güvenli metin düğümleri de çevrilir. */
(function () {
  var S = window.RB_SITE || {};
  if (!S.api) return;
  var secim = 'oto';
  try { secim = S.dil || localStorage.getItem('rb_dil') || 'oto'; localStorage.setItem('rb_dil', secim); } catch (e) {}
  function cihaz() { return String(navigator.language || 'tr').slice(0, 2).toLowerCase(); }
  function hedef() {
    if (secim === 'kapali') return '';
    var d = secim === 'oto' ? cihaz() : secim;
    var s = document.querySelector('.rb-dil');
    if (s && !s.querySelector('option[value="' + d + '"]')) d = 'en';
    return d;
  }
  var bekleyen = [], zaman = 0, mesgul = false;
  var uiBekleyen = [], uiZaman = 0, uiMesgul = false, uiCevirilen = [];
  function uygun(x, h) {
    /* Site yazıları Türkçe: Türkçe okuyana yazı ve başlık çevrilmez. */
    return !(h === 'tr' && (x.dataset.cevir === 'i' || x.dataset.cevir === 'b'));
  }
  function tara(kok) {
    var h = hedef();
    if (!h) return;
    var l = Array.prototype.slice.call(kok.querySelectorAll ? kok.querySelectorAll('[data-cevir]') : []);
    if (kok.matches && kok.matches('[data-cevir]')) l.push(kok);
    l.forEach(function (x) {
      if (x.rbDil === h || !/^\d+$/.test(x.dataset.id || '') || !uygun(x, h)) return;
      x.rbDil = h; bekleyen.push(x);
    });
    if (bekleyen.length) { clearTimeout(zaman); zaman = setTimeout(gonder, 60); }
  }
  function gonder() {
    if (mesgul || !bekleyen.length) return;
    mesgul = true;
    var h = hedef(), grup = bekleyen.splice(0, 12), baslik = { 'Content-Type': 'application/json' };
    if (S.nonce) baslik['X-WP-Nonce'] = S.nonce;
    fetch(S.api + 'cevir', { method: 'POST', credentials: 'same-origin', headers: baslik, body: JSON.stringify({ hedef: h, oge: grup.map(function (x) { return { t: x.dataset.cevir, id: +x.dataset.id }; }) }) })
      .then(function (r) { if (!r.ok) throw new Error(); return r.json(); })
      .then(function (j) {
        if (h !== hedef()) return;
        grup.forEach(function (x) {
          var c = j.filter(function (o) { return o.t === x.dataset.cevir && o.id === +x.dataset.id; })[0];
          if (c && !c.ayni && x.isConnected) yerlestir(x, c, h);
        });
      })
      .catch(function () {})
      .then(function () { mesgul = false; gonder(); });
  }
  var uiHaric = '[data-cevir],script,style,noscript,textarea,input,select,option,pre,code,[contenteditable="true"],[translate="no"],.rb-ceviri,.rb-cevrilen,.rb-icerik,.rb-mesaj,.rb-yorum-metni,.rb-kart-yazar,.rb-yazar-ad,.rb-kimlik,.rb-isim,.rb-ad,.rb-avatar-durum,.rb-yorum-avatar-durum,time';
  function uiEkle(n) {
    if (!n || !n.parentElement || !n.nodeValue || n.rbUiQueued) return;
    var raw = n.nodeValue, left = (raw.match(/^\s*/) || [''])[0], right = (raw.match(/\s*$/) || [''])[0];
    var core = raw.slice(left.length, raw.length - right.length);
    if (!core || core.length > 240 || !/\p{L}{2}/u.test(core) || /https?:\/\//i.test(core)) return;
    if (n.parentElement.closest(uiHaric)) return;
    if (n.rbUiOriginal !== undefined) {
      if (raw === n.rbUiTranslated) return;
      n.rbUiOriginal = undefined; n.rbUiTranslated = undefined; n.rbUiLang = '';
    }
    var h = hedef();
    if (!h || n.rbUiLang === h) return;
    n.rbUiQueued = true; uiBekleyen.push({ node: n, raw: raw, core: core, left: left, right: right });
    clearTimeout(uiZaman); uiZaman = setTimeout(uiGonder, 100);
  }
  function uiTara(kok) {
    if (!hedef()) return;
    if (kok.nodeType === 3) { uiEkle(kok); return; }
    if (!kok.createTreeWalker && !kok.ownerDocument) return;
    var doc = kok.ownerDocument || kok, walker = doc.createTreeWalker(kok, NodeFilter.SHOW_TEXT), n;
    while ((n = walker.nextNode())) uiEkle(n);
  }
  function uiGonder() {
    if (uiMesgul || !uiBekleyen.length) return;
    var h = hedef();
    if (!h) { uiBekleyen.splice(0).forEach(function (x) { x.node.rbUiQueued = false; }); return; }
    uiMesgul = true;
    var grup = uiBekleyen.splice(0, 8), baslik = { 'Content-Type': 'application/json' };
    if (S.nonce) baslik['X-WP-Nonce'] = S.nonce;
    fetch(S.api + 'cevir-ui', { method: 'POST', credentials: 'same-origin', headers: baslik, body: JSON.stringify({ hedef: h, metinler: grup.map(function (x) { return x.core; }) }) })
      .then(function (r) { if (!r.ok) throw new Error(); return r.json(); })
      .then(function (j) {
        grup.forEach(function (x) {
          var n = x.node; n.rbUiQueued = false;
          if (h !== hedef() || !n.isConnected || n.nodeValue !== x.raw) return;
          n.rbUiLang = h;
          var c = j.filter(function (v) { return v.i === grup.indexOf(x); })[0];
          if (c && c.metin) {
            n.rbUiOriginal = x.raw; n.rbUiTranslated = x.left + c.metin + x.right;
            n.nodeValue = n.rbUiTranslated; uiCevirilen.push(n);
          }
        });
      })
      .catch(function () { grup.forEach(function (x) { x.node.rbUiQueued = false; }); })
      .then(function () { uiMesgul = false; if (uiBekleyen.length) uiGonder(); });
  }
  function uiOrijinaleDon() {
    uiCevirilen.forEach(function (n) {
      if (n.isConnected && n.rbUiOriginal !== undefined) n.nodeValue = n.rbUiOriginal;
      n.rbUiOriginal = undefined; n.rbUiTranslated = undefined; n.rbUiLang = ''; n.rbUiQueued = false;
    });
    uiCevirilen = [];
    uiBekleyen.splice(0).forEach(function (x) { x.node.rbUiQueued = false; });
  }
  function etiket(kaynak, h) {
    var k = kaynak.toUpperCase();
    return h === 'tr' ? k + '’den çevrildi' : k + ' → ' + h.toUpperCase();
  }
  function yerlestir(x, c, h) {
    temizle(x);
    var tur = x.dataset.cevir, baglanti = tur === 'b' && x.tagName === 'A';
    var y = baglanti ? x.cloneNode(false) : document.createElement(tur === 'i' || tur === 'y' ? 'div' : 'span');
    y.className = (y.className || '').replace('rb-yazi-metni', 'rb-yazi-metni rb-cevrilen');
    if (!y.classList.contains('rb-cevrilen')) y.classList.add('rb-cevrilen');
    y.removeAttribute('data-cevir'); y.removeAttribute('data-id'); y.hidden = false; y.lang = h; y.dir = 'auto';
    if (tur === 'i') { y.innerHTML = c.metin; if (window.rbSadelestir) window.rbSadelestir(y); }
    else yaz(y, c.metin);
    x.hidden = true; x.rbKopya = y; x.parentNode.insertBefore(y, x.nextSibling);
    if (tur === 'b') return;
    var d = document.createElement('button');
    d.type = 'button'; d.className = 'rb-ceviri'; d.setAttribute('translate', 'no');
    var ad = 'Google · ' + etiket(c.kaynak, h);
    d.textContent = '🌐 ' + ad; d.title = 'Orijinalini göster';
    d.onclick = function () {
      var asil = x.hidden;
      x.hidden = !asil; y.hidden = asil;
      d.textContent = asil ? '🌐 ' + c.kaynak.toUpperCase() + ' · orijinal' : '🌐 ' + ad;
      d.title = asil ? 'Çeviriyi göster' : 'Orijinalini göster';
    };
    x.rbCip = d;
    var mesaj = x.closest('.rb-mesaj');
    if (mesaj) mesaj.querySelector('time').after(d); else x.parentNode.insertBefore(d, x);
  }
  /* Çevrilen kısa metinde bağlantılar tıklanır kalır. */
  function yaz(y, metin) {
    metin.split(/(https?:\/\/[^\s]+)/g).forEach(function (p, i) {
      if (!p) return;
      if (i % 2) { var a = document.createElement('a'); a.href = p; a.target = '_blank'; a.rel = 'noopener noreferrer nofollow'; a.textContent = p; y.appendChild(a); }
      else y.appendChild(document.createTextNode(p));
    });
  }
  function temizle(x) {
    if (x.rbKopya) { x.rbKopya.remove(); x.rbKopya = null; }
    if (x.rbCip) { x.rbCip.remove(); x.rbCip = null; }
    x.hidden = false;
  }
  var secimler = document.querySelectorAll('.rb-dil');
  function goster() { secimler.forEach(function (s) { s.value = secim; }); }
  function sec(v) {
    secim = v;
    try { localStorage.setItem('rb_dil', v); } catch (e) {}
    goster(); bekleyen = [];
    uiOrijinaleDon();
    if (S.nonce) fetch(S.api + 'dil', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': S.nonce }, body: JSON.stringify({ dil: v }) }).catch(function () {});
    document.querySelectorAll('[data-cevir]').forEach(function (x) { x.rbDil = ''; temizle(x); });
    tara(document); uiTara(document);
  }
  secimler.forEach(function (s) { s.onchange = function () { sec(s.value); }; });
  goster();
  var sor = document.getElementById('rb-dil-sor');
  if (sor) {
    var soruldu = false;
    try { soruldu = !!(localStorage.getItem('rb_dil_soruldu') || localStorage.getItem('rb_dil')); } catch (e) {}
    /* Cihazı Türkçe olana sorulmaz; standart dil Türkçe. */
    if (!soruldu && cihaz() !== 'tr') sor.hidden = false;
    sor.querySelector('button').onclick = function () { sor.hidden = true; try { localStorage.setItem('rb_dil_soruldu', '1'); } catch (e) {} };
  }
  new MutationObserver(function (l) {
    l.forEach(function (m) { m.addedNodes.forEach(function (n) { if (n.nodeType === 1) tara(n); if (n.nodeType === 1 || n.nodeType === 3) uiTara(n); }); });
  }).observe(document.body, { childList: true, subtree: true });
  tara(document); uiTara(document);
})();
