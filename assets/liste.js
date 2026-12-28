/* Okuma listesi: konuları işaretle, "Listeyi başlat" ile sırayla oku. Bu cihazda saklanır. */
(function () {
  function oku() { try { return JSON.parse(localStorage.getItem('rb_liste')) || { oge: [], acik: false }; } catch (e) { return { oge: [], acik: false }; } }
  function yaz() { try { localStorage.setItem('rb_liste', JSON.stringify(D)); } catch (e) {} ciz(); }
  var D = oku(), serit = null;
  var govde = document.querySelector('.rb-yazi .rb-icerik[data-id]');
  var burada = govde ? +govde.dataset.id : 0;
  function sira(id) { for (var i = 0; i < D.oge.length; i++) if (D.oge[i].id === id) return i; return -1; }
  function el(t, c, y) { var e = document.createElement(t); if (c) e.className = c; if (y != null) e.textContent = y; return e; }
  function btn(y, f, c) { var b = el('button', c || 'rb-cip', y); b.type = 'button'; b.onclick = f; return b; }
  function git(i) { var o = D.oge[i]; if (!o) return; D.acik = true; yaz(); location.href = o.adres; }

  document.addEventListener('click', function (e) {
    var k = e.target.closest('[data-liste]');
    if (!k) return;
    var id = +k.dataset.liste, i = sira(id);
    if (i >= 0) D.oge.splice(i, 1); else D.oge.push({ id: id, baslik: k.dataset.baslik, adres: k.dataset.adres });
    if (!D.oge.length) D.acik = false;
    yaz();
  });

  /* Yandan açılan liste: kapalıyken yalnızca kenardaki sekme görünür. */
  var cekmece = null, acikMi = false;
  function ac() { acikMi = true; cekmeceCiz(); }
  function kapat() { acikMi = false; cekmeceCiz(); }
  function cikar(i) { D.oge.splice(i, 1); if (!D.oge.length) D.acik = false; yaz(); }
  function surukle(tut, li, ul) {
    tut.addEventListener('pointerdown', function (e) {
      e.preventDefault(); tut.setPointerCapture(e.pointerId);
      function tasi(ev) {
        var diger = [].filter.call(ul.children, function (x) { return x !== li; });
        var once = null;
        for (var n = 0; n < diger.length; n++) { var r = diger[n].getBoundingClientRect(); if (ev.clientY < r.top + r.height / 2) { once = diger[n]; break; } }
        if (li.nextSibling !== once) { ul.insertBefore(li, once); tut.setPointerCapture(ev.pointerId); }
      }
      function birak() {
        document.removeEventListener('pointermove', tasi); document.removeEventListener('pointerup', birak); document.removeEventListener('pointercancel', birak);
        D.oge = [].map.call(ul.children, function (x) { return x.oge; }); yaz();
      }
      document.addEventListener('pointermove', tasi); document.addEventListener('pointerup', birak); document.addEventListener('pointercancel', birak);
    });
  }
  function cekmeceCiz() {
    if (!cekmece) { cekmece = el('aside', 'rb-cekmece'); document.body.appendChild(cekmece); }
    cekmece.textContent = '';
    cekmece.hidden = !D.oge.length;
    if (!D.oge.length) { acikMi = false; return; }
    cekmece.classList.toggle('acik', acikMi);
    var sekme = btn(acikMi ? '›' : '‹', acikMi ? kapat : ac, 'rb-sekme');
    sekme.setAttribute('aria-label', acikMi ? 'Listeyi kapat' : 'Okuma listesini aç');
    cekmece.appendChild(sekme);
    if (!acikMi) return;
    var kutu = el('div', 'rb-cek-kutu'), bas = el('div', 'rb-cek-bas'), i = sira(burada);
    function d(y, ad, f) { var b = btn(y, f, 'rb-cek-dugme'); b.setAttribute('aria-label', ad); bas.appendChild(b); return b; }
    d('🗑', 'Listeyi temizle', function () { if (this.dataset.emin) { D = { oge: [], acik: false }; yaz(); } else { this.dataset.emin = 1; this.textContent = 'Sil?'; } });
    d('‹', 'Önceki', function () { git(i - 1); }).disabled = i < 1;
    bas.appendChild(el('b', '', 'Liste (' + D.oge.length + ')'));
    d('›', 'Sonraki', function () { git(i + 1); }).disabled = i >= D.oge.length - 1;
    d('▶', 'Listeyi başlat', function () { git(0); });
    kutu.appendChild(bas);
    var ul = el('ul');
    D.oge.forEach(function (o, n) {
      var li = el('li', o.id === burada ? 'burada' : ''); li.oge = o;
      var sil = btn('✕', function () { cikar(n); }, 'rb-cek-sil'); sil.setAttribute('aria-label', 'Listeden çıkar');
      var tut = el('span', 'rb-tut', '⠿'); surukle(tut, li, ul);
      var a = el('a', '', (n + 1) + '. ' + o.baslik); a.href = o.adres; a.onclick = function (e) { e.preventDefault(); git(n); };
      var tik = el('input'); tik.type = 'checkbox'; tik.checked = !!o.okundu; tik.setAttribute('aria-label', 'Okundu');
      tik.onchange = function () { o.okundu = tik.checked; yaz(); };
      [sil, tut, a, tik].forEach(function (x) { li.appendChild(x); });
      ul.appendChild(li);
    });
    kutu.appendChild(ul); cekmece.appendChild(kutu);
  }

  function ciz() {
    document.querySelectorAll('[data-liste]').forEach(function (k) {
      var var_ = sira(+k.dataset.liste) >= 0;
      k.classList.toggle('secili', var_); k.setAttribute('aria-pressed', var_);
      k.title = var_ ? 'Okuma listesinden çıkar' : 'Okuma listesine ekle'; k.setAttribute('aria-label', k.title);
    });
    var i = sira(burada);
    if (serit) { serit.remove(); serit = null; }
    cekmeceCiz();
  }

  /* Yazının sonuna gelince sonrakine geçmek isteyip istemediği sorulur. */
  function bittiSor() {
    var i = sira(burada);
    if (!D.acik || i < 0) return;
    var son = i >= D.oge.length - 1;
    var d = el('dialog', 'rb-sec');
    d.appendChild(el('b', '', son ? 'Okuma listen bitti 🎉' : 'Bu yazı bitti. Sonrakine geçilsin mi?'));
    if (!son) {
      d.appendChild(el('span', '', D.oge[i + 1].baslik));
      d.appendChild(btn('Sonrakine geç', function () { git(i + 1); }, 'rb-abone-btn'));
      d.appendChild(btn('Burada kal', function () { d.close(); }));
    } else d.appendChild(btn('Tamam', function () { D.acik = false; yaz(); d.close(); }, 'rb-abone-btn'));
    d.addEventListener('close', function () { d.remove(); });
    document.body.appendChild(d); d.showModal();
  }
  if (govde && window.IntersectionObserver) {
    var isaret = el('span', 'rb-son'), kaydi = false, basla = Date.now();
    govde.parentNode.insertBefore(isaret, govde.nextElementSibling);
    window.addEventListener('scroll', function () { kaydi = true; }, { passive: true, once: true });
    var goz = new IntersectionObserver(function (l) {
      if (!l[0].isIntersecting || sira(burada) < 0) return;
      var o = D.oge[sira(burada)]; if (!o.okundu) { o.okundu = true; yaz(); }
      if (!D.acik) return;
      /* Kısa yazı açılır açılmaz sorulmasın. */
      var bekle = kaydi ? 0 : Math.max(0, 8000 - (Date.now() - basla));
      goz.disconnect(); setTimeout(bittiSor, bekle + 600);
    });
    goz.observe(isaret);
  }
  window.addEventListener('storage', function (e) { if (e.key === 'rb_liste') { D = oku(); ciz(); } });
  window.addEventListener('pageshow', function () { D = oku(); ciz(); });
  ciz();
})();
