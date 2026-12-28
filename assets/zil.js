/* Bildirim paneli */
(function () {
  var zil = document.getElementById('rb-zil');
  if (!zil || !window.RB_ZIL) return;
  var sayi = zil.querySelector('em'), ul = zil.querySelector('ul');
  function iste(yontem) {
    return fetch(RB_ZIL.api, { method: yontem, credentials: 'same-origin', headers: { 'X-WP-Nonce': RB_ZIL.nonce } })
      .then(function (r) { if (!r.ok) throw r; return r.json(); });
  }
  function ciz(l) {
    var yeni = l.filter(function (b) { return !b.okundu; }).length;
    sayi.textContent = yeni; sayi.hidden = !yeni;
    ul.textContent = '';
    l.forEach(function (b) {
      var li = document.createElement('li'), x = document.createElement(b.url ? 'a' : 'span'), t = document.createElement('small');
      x.textContent = b.metin; if (b.url) x.href = b.url;
      if (!b.okundu) li.className = 'yeni';
      t.textContent = new Date(b.zaman * 1000).toLocaleString('tr-TR', { day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' });
      li.appendChild(x); li.appendChild(t); ul.appendChild(li);
    });
    if (!l.length) { var bos = document.createElement('li'); bos.textContent = 'Bildirim yok.'; ul.appendChild(bos); }
  }
  function yenile() { iste('GET').then(ciz).catch(function () {}); }
  zil.addEventListener('toggle', function () { if (zil.open) iste('GET').then(function (l) { ciz(l); sayi.hidden = true; return iste('POST'); }).catch(function () {}); });
  yenile(); setInterval(function () { if (!document.hidden && !zil.open) yenile(); }, 45000);
})();
