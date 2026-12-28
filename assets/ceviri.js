/* Otomatik çeviri: [data-cevir] taşıyan öğeler okuyanın diline çevrilir. */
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
  function etiket(kaynak, h) {
    var k = kaynak.toUpperCase();
    return h === 'tr' ? k + '’den çevrildi' : k + ' → ' + h.toUpperCase();
  }
  function yerlestir(x, c, h) {
    temizle(x);
    var tur = x.dataset.cevir, y = document.createElement(tur === 'i' || tur === 'y' ? 'div' : 'span');
    y.className = x.className.replace('rb-yazi-metni', 'rb-yazi-metni rb-cevrilen'); y.lang = h; y.dir = 'auto';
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
    if (S.nonce) fetch(S.api + 'dil', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': S.nonce }, body: JSON.stringify({ dil: v }) }).catch(function () {});
    document.querySelectorAll('[data-cevir]').forEach(function (x) { x.rbDil = ''; temizle(x); });
    tara(document);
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
    l.forEach(function (m) { m.addedNodes.forEach(function (n) { if (n.nodeType === 1) tara(n); }); });
  }).observe(document.body, { childList: true, subtree: true });
  tara(document);
})();
