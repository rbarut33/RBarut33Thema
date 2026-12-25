(function () {
  var C = window.RB_SOHBET, kutu = document.getElementById('rb-sohbet');
  if (!C || !kutu) return;
  C.ben = +C.ben; C.rutbe = +C.rutbe; C.kisi = +C.kisi;
  var $ = function (i) { return document.getElementById(i); };
  var akis = $('rb-mesajlar'), metin = $('rb-metin');
  var mesajModu = C.mod === 'ozel';
  var oda = C.oda, ozel = C.kisi || 0, ozelAd = '', son = 0, sira = 0, zaman, veri = {}, yanit = 0, sonYazim = '';
  var tamSayfa = !!$('rb-aktifler');
  var maddiDestekAc = $('rb-maddi-destek-ac'), maddiDestekView = $('rb-maddi-destek-view');
  function maddiDestekGoster(acik) {
    if (!maddiDestekView) return;
    kutu.classList.toggle('rb-maddi-destek-acik', !!acik);
    maddiDestekView.hidden = !acik;
    if (acik) panelKapat();
  }
  if (maddiDestekAc) maddiDestekAc.addEventListener('click', function () { maddiDestekGoster(true); });
  if ($('rb-maddi-destek-ac-ic')) $('rb-maddi-destek-ac-ic').addEventListener('click', function () {
    if ($('rb-destek')) $('rb-destek').hidden = true;
    maddiDestekGoster(true);
  });
  if ($('rb-maddi-destek-kapat')) $('rb-maddi-destek-kapat').addEventListener('click', function () { maddiDestekGoster(false); });

  function oku(k, v) { try { var x = JSON.parse(localStorage.getItem(k)); return x == null ? v : x; } catch (e) { return v; } }
  function yazK(k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} }
  var gorulen = oku('rb_gorulen_' + C.ben, {});
  function yetkili(y) { return C.yetkiler.indexOf(y) >= 0; }

  function el(t, c, y) { var e = document.createElement(t); if (c) e.className = c; if (y != null) e.textContent = y; return e; }
  function dugme(y, f, c) { var d = el('button', c || 'rb-kucuk', y); d.type = 'button'; d.onclick = f; return d; }
  var durumZ;
  function durum(y) { var d = $('rb-durum'); clearTimeout(durumZ); d.textContent = y || ''; d.hidden = !y; if (y && navigator.onLine) durumZ = setTimeout(function () { d.hidden = true; }, 6000); }

  function api(yol, yontem, govde) {
    var p = yol.split('?'), url = C.api + p[0] + (p[1] ? (C.api.indexOf('?') < 0 ? '?' : '&') + p[1] : '');
    return fetch(url, {
      method: yontem || 'GET', credentials: 'same-origin', cache: 'no-store',
      headers: { 'X-WP-Nonce': C.nonce, 'Content-Type': 'application/json' },
      body: govde ? JSON.stringify(govde) : undefined
    }).then(function (r) {
      return r.json().catch(function () { throw new Error('Sunucu yanıtı okunamadı.'); }).then(function (j) {
        if (!r.ok) { var e = new Error(j.message || 'Hata'); e.kod = r.status; e.ad = j.code; throw e; }
        return j;
      });
    });
  }
  function hata(e) { durum(e.ad === 'rest_cookie_invalid_nonce' || e.ad === 'rest_forbidden' ? 'Erişimin değişti, sayfayı yenile.' : e.message); }

  /* Metni güvenli biçimde DOM'a ekler: bağlantı, görsel/GIF ve YouTube kartı. */
  function icerik(hedef, yazi) {
    yazi.split(/(https?:\/\/[^\s]+)/g).forEach(function (p) {
      if (!/^https?:\/\//.test(p)) { if (p) hedef.appendChild(document.createTextNode(p)); return; }
      var a = el('a'); a.href = p; a.target = '_blank'; a.rel = 'noopener noreferrer nofollow';
      var yt = p.match(/(?:youtu\.be\/|youtube\.com\/(?:watch\?(?:.*&)?v=|shorts\/|live\/))([\w-]{11})/);
      var resim = /^https:\/\/[^?#]+\.(png|jpe?g|gif|webp)([?#].*)?$/i.test(p);
      if (yt || resim) {
        var i = el('img', 'rb-medya'); i.loading = 'lazy'; i.alt = 'görsel'; i.referrerPolicy = 'no-referrer';
        i.src = yt ? 'https://i.ytimg.com/vi/' + yt[1] + '/mqdefault.jpg' : p;
        i.onload = function () { if (altta) enAlta(); };
        a.appendChild(i);
      } else a.textContent = p;
      hedef.appendChild(a);
    });
  }

  var altta = true;
  function enAlta() { akis.scrollTop = akis.scrollHeight; }
  akis.addEventListener('scroll', function () { altta = akis.scrollHeight - akis.scrollTop - akis.clientHeight < 80; });

  function avatar(k) { var a = el('img', 'rb-avatar'); a.src = k.foto; a.alt = ''; a.referrerPolicy = 'no-referrer'; return a; }
  function rozet(k) { return k.rutbe === 4 ? 'Yönetici' : k.rutbe === 3 ? 'Mod' : k.rutbe === 2 ? 'Asistan' : k.rol; }

  function yanitla(m) {
    yanit = m.id;
    var y = $('rb-yanit'); y.textContent = ''; y.hidden = false;
    y.appendChild(el('span', '', '↩ ' + m.kim.ad + ': ' + m.metin.slice(0, 60)));
    y.appendChild(dugme('✕', yanitKapat));
    metin.focus();
  }
  function yanitKapat() { yanit = 0; $('rb-yanit').hidden = true; }

  function mesaj(m, sesli) {
    if (akis.querySelector('[data-id="' + m.id + '"]')) return;
    var ben = m.metin.indexOf('/me ') === 0;
    var bahis = m.kim.id !== C.ben && m.metin.toLocaleLowerCase('tr').indexOf('@' + C.ad.toLocaleLowerCase('tr')) >= 0;
    var s = el('div', 'rb-mesaj' + (ben ? ' rb-eylem' : '') + (bahis ? ' rb-bahis' : '')); s.dataset.id = m.id; s.dataset.kim = m.kim.id;
    s.hidden = m.gizli;
    var g = el('div');
    if (m.yanit) g.appendChild(el('div', 'rb-alinti', '↩ ' + m.yanit.ad + ': ' + m.yanit.metin));
    var ad = el('button', 'rb-ad', m.kim.ad); ad.type = 'button'; ad.onclick = function () { kisiMenusu(m.kim); };
    g.appendChild(ad);
    if (rozet(m.kim)) g.appendChild(el('span', 'rb-etiket r' + m.kim.rutbe, rozet(m.kim)));
    g.appendChild(el('time', '', new Date(m.zaman * 1000).toLocaleTimeString('tr-TR', { hour: '2-digit', minute: '2-digit' })));
    var y = el('span', 'rb-yazi-metni'); icerik(y, ben ? m.metin.slice(4) : m.metin); g.appendChild(y);
    if (m.duzenlendi) g.appendChild(el('small', 'rb-duzenlendi', ' · düzenlendi'));
    var i = el('span', 'rb-islem');
    if (m.kim.id === C.ben && Date.now() / 1000 - m.zaman <= 900) {
      var duz = dugme('✎', function () {
        var yeni = prompt('Mesajını düzenle:', m.metin);
        if (yeni === null || !yeni.trim()) return;
        api('duzenle', 'POST', { id: m.id, metin: yeni }).then(function () { sifirla(); durum('Mesaj güncellendi.'); }).catch(hata);
      }, 'rb-sil'); duz.title = 'Mesajı düzenle'; i.appendChild(duz);
    }
    if (!ozel && !mesajModu && yetkili('sil')) {
      var sabitBtn = dugme('📌', function () {
        api('sabitle', 'POST', { oda: oda, id: m.id }).then(function () { durum('Mesaj sabitlendi.'); cek(); }).catch(hata);
      }, 'rb-sil'); sabitBtn.title = 'Mesajı sabitle'; i.appendChild(sabitBtn);
    }
    var d = dugme('↩', function () { yanitla(m); }, 'rb-sil'); d.title = 'Yanıtla'; i.appendChild(d);
    if (m.kim.id !== C.ben) {
      d = dugme('⚑', function () { if (confirm('Bu mesaj yetkililere şikayet edilsin mi?')) api('sikayet', 'POST', { id: m.id }).then(function () { durum('Şikayetin iletildi.'); }).catch(hata); }, 'rb-sil');
      d.title = 'Şikayet et'; i.appendChild(d);
    }
    if (m.kim.id === C.ben || (!ozel && yetkili('sil') && C.rutbe > m.kim.rutbe)) {
      d = dugme('✕', function () { if (confirm('Mesaj silinsin mi?')) api('sil/' + m.id, 'POST', {}).then(function () { s.remove(); }).catch(hata); }, 'rb-sil');
      d.title = 'Sil'; i.appendChild(d);
    }
    s.appendChild(avatar(m.kim)); s.appendChild(g); s.appendChild(i);
    akis.appendChild(s);
    if (sesli && !m.gizli && !ozel && m.kim.id !== C.ben && window.RB_SES) window.RB_SES.cal('sohbet');
  }

  var aramaForm = $('rb-sohbet-ara'), aramaInput = $('rb-sohbet-ara-input'), aramaSonuc = $('rb-sohbet-ara-sonuc');
  if (aramaForm) aramaForm.onsubmit = function (e) {
    e.preventDefault();
    var q = aramaInput.value.trim();
    if (q.length < 2) { durum('Arama için en az 2 karakter yaz.'); return; }
    aramaSonuc.hidden = false; aramaSonuc.textContent = 'Aranıyor…';
    api('ara?q='+encodeURIComponent(q)+'&oda='+encodeURIComponent(oda)+'&ozel='+ozel).then(function (j) {
      aramaSonuc.textContent = '';
      if (!j.sonuclar.length) { aramaSonuc.appendChild(el('small','','Sonuç bulunamadı.')); return; }
      j.sonuclar.forEach(function (x) {
        var d = dugme(x.ad+': '+x.metin, function () {
          var m = akis.querySelector('[data-id="'+x.id+'"]');
          if (m) { m.scrollIntoView({behavior:'smooth',block:'center'}); m.classList.add('rb-arama-eslesme'); }
          else durum('Arşivde bulundu: '+x.ad+' · '+new Date(x.zaman*1000).toLocaleString('tr-TR'));
        }, 'rb-arama-sonuc');
        aramaSonuc.appendChild(d);
      });
    }).catch(function (e) { aramaSonuc.textContent = e.message; });
  };

  function arkadas(id, islem) { api('arkadas', 'POST', { id: id, islem: islem }).then(cek).catch(hata); }
  function menuKapat() { var e = $('rb-kisi'); if (e) e.remove(); }

  function kisiMenusu(k) {
    menuKapat();
    if (k.id === C.ben) return;
    var m = el('div'); m.id = 'rb-kisi'; m.setAttribute('role', 'dialog');
    var varMi = (veri.arkadaslar || []).some(function (a) { return a.id === k.id; });
    var yok = (veri.yoksay || []).indexOf(k.id) >= 0;
    var a = avatar(k); a.classList.add('rb-buyuk'); m.appendChild(a);
    m.appendChild(el('b', '', k.ad));
    if (k.bio) m.appendChild(el('p', 'rb-kisi-bio', k.bio));
    function sec(y, f) { m.appendChild(dugme(y, function () { menuKapat(); f(); }, 'rb-cip')); }
    sec('@ Bahset', function () { metin.value += '@' + k.ad + ' '; metin.focus(); });
    sec('✉️ Özel mesaj', function () { ozeleGec(k); });
    sec(varMi ? 'Arkadaşlıktan çıkar' : 'Arkadaş ekle', function () { arkadas(k.id, varMi ? 'sil' : 'iste'); if (!varMi) durum('Arkadaşlık isteği gönderildi.'); });
    if (k.rutbe < 2) sec(yok ? 'Yok saymayı kaldır' : 'Yok say', function () { api('yoksay', 'POST', { id: k.id }).then(function () { sifirla(); }).catch(hata); });
    if (C.rutbe > k.rutbe) {
      var ceza = function (tur, soruDk) {
        var dk = 0;
        if (soruDk) { dk = prompt('Kaç dakika? (0 = süresiz)', '10'); if (dk === null) return; if (!/^\d+$/.test(dk)) { durum('Süreyi sayı olarak yaz.'); return; } }
        var sebep = prompt('Sebep:', ''); if (sebep === null) return;
        api('yonet', 'POST', { id: k.id, islem: tur, dk: +dk, sebep: sebep }).then(function () { durum('İşlem uygulandı.'); cek(); }).catch(hata);
      };
      if (yetkili('sustur')) { sec('⚠ Uyar', function () { ceza('uyari'); }); sec('🔇 Sustur', function () { ceza('sustur', true); }); }
      if (yetkili('at')) sec('👢 At (5 dk)', function () { ceza('at'); });
      if (yetkili('yasak')) { sec('⛔ Yasakla', function () { ceza('yasak', true); }); if (C.rutbe >= 3) sec('🌐 IP yasağı', function () { ceza('ip', true); }); }
    }
    sec('Vazgeç', function () {});
    kutu.appendChild(m);
    m.querySelector('button').focus();
  }

  function baslik() { $('rb-oda-adi').textContent = ozel ? '🔒 ' + (ozelAd || 'Özel mesaj') : mesajModu ? 'Mesajlar' : '# ' + C.odalar[oda]; }
  function sifirla() {
    son = 0; akis.textContent = ''; altta = true; durum(''); yanitKapat();
    if (aramaSonuc) { aramaSonuc.hidden = true; aramaSonuc.textContent = ''; }
    baslik(); odalariCiz(); panelKapat(); cek();
  }
  function ozeleGec(k) {
    if (!mesajModu) { location.href = C.mesajUrl + '&kisi=' + k.id; return; }
    ozel = k.id; ozelAd = k.ad; sifirla();
  }

  function odalariCiz() {
    var l = $('rb-odalar'); if (!l) return;
    l.textContent = '';
    Object.keys(C.odalar).forEach(function (s) {
      l.appendChild(dugme('# ' + C.odalar[s], function () { oda = s; ozel = 0; sifirla(); }, 'rb-satir' + (!ozel && s === oda ? ' secili' : '')));
    });
  }

  function satirlar(id, liste, ek) {
    var l = $(id); if (!l) return;
    if (l.contains(document.activeElement)) return;
    l.textContent = '';
    if (!liste.length) l.appendChild(el('small', '', 'Kimse yok'));
    liste.forEach(function (k) {
      var s = el('div', 'rb-satir'), a = avatar(k);
      if (k.aktif) a.classList.add('rb-cevrim');
      s.appendChild(a); s.appendChild(el('span', 'rb-isim', k.ad));
      if (rozet(k)) s.appendChild(el('span', 'rb-etiket r' + k.rutbe, rozet(k)));
      ek(s, k);
      l.appendChild(s);
    });
  }
  function tiklanir(s, f) {
    s.tabIndex = 0; s.setAttribute('role', 'button'); s.onclick = f;
    s.onkeydown = function (e) { if (e.target === s && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); s.blur(); f(); } };
  }

  function uyeListesi() {
    var l = $('rb-uyeler'); if (!l || l.contains(document.activeElement)) return;
    l.textContent = '';
    var adlar = { 4: 'Yönetici', 3: 'Moderatörler', 2: 'Moderatör asistanları', 1: 'Üyeler' };
    var arkadasIds = (veri.arkadaslar || []).map(function (a) { return a.id; });
    [4, 3, 2, 1].forEach(function (r) {
      var grup = (veri.uyeler || []).filter(function (k) { return k.rutbe === r; });
      l.appendChild(el('h5', '', adlar[r] + ' (' + grup.length + ')'));
      if (!grup.length) l.appendChild(el('small', '', 'Henüz atanmadı'));
      grup.forEach(function (k) {
        var s = el('div', 'rb-satir'), a = avatar(k);
        if (k.aktif) a.classList.add('rb-cevrim');
        s.appendChild(a); s.appendChild(el('span', 'rb-isim', k.ad));
        if (k.rol) s.appendChild(el('span', 'rb-etiket', k.rol));
        if (k.id !== C.ben) {
          var m = dugme('✉️', function () { this.blur(); ozeleGec(k); }); m.title = 'Özel mesaj'; s.appendChild(m);
          if (arkadasIds.indexOf(k.id) < 0) {
            var e = dugme('➕', function () { this.blur(); arkadas(k.id, 'iste'); durum('Arkadaşlık isteği gönderildi.'); }); e.title = 'Arkadaş ekle'; s.appendChild(e);
          }
          a.onclick = function () { kisiMenusu(k); }; s.querySelector('.rb-isim').onclick = a.onclick;
        }
        l.appendChild(s);
      });
    });
  }
  function panelleriCiz() {
    if (!tamSayfa) return;
    satirlar('rb-aktifler', veri.aktifler, function (s, k) { tiklanir(s, function () { kisiMenusu(k); }); });
    satirlar('rb-arkadaslar', veri.arkadaslar, function (s, k) { tiklanir(s, function () { ozeleGec(k); }); });
    satirlar('rb-ozeller', veri.ozeller, function (s, k) {
      if (k.son > (gorulen[k.id] || 0) && k.id !== ozel) s.appendChild(el('i', 'rb-yeni', 'yeni'));
      tiklanir(s, function () { ozeleGec(k); });
    });
    $('rb-istek-kutu').hidden = !veri.istekler.length;
    satirlar('rb-istekler', veri.istekler, function (s, k) {
      s.appendChild(dugme('Kabul', function () { this.blur(); arkadas(k.id, 'kabul'); }));
      s.appendChild(dugme('✕', function () { this.blur(); arkadas(k.id, 'sil'); }));
    });
    uyeListesi();
    if (ozel && !ozelAd) (veri.uyeler || []).forEach(function (k) { if (k.id === ozel) { ozelAd = k.ad; baslik(); } });
  }

  function odaDurumu() {
    var a = veri.oda, s = veri.susturma, d = $('rb-duyuru');
    d.textContent = a.duyuru ? '📌 ' + a.duyuru : ''; d.hidden = !a.duyuru || !!ozel;
    var secsin = mesajModu && !ozel;
    var kapali = secsin || !!s || (!ozel && a.kilit && C.rutbe < 2);
    $('rb-bos').hidden = akis.childElementCount > 0;
    $('rb-bos').textContent = secsin ? '✉️ Sağdaki üye listesinden ya da arkadaşlarından birini seç, özel mesajlaş.' : ozel ? 'Henüz mesaj yok. İlk mesajı sen yaz 👋' : '👋 ' + C.odalar[oda] + ' odasına hoş geldin. İlk mesajı sen yaz, herkes görsün.';
    metin.disabled = kapali;
    metin.placeholder = secsin ? 'Önce bir kişi seç' : s ? 'Susturuldun' + (s.bitis ? ' (' + Math.max(1, Math.ceil((s.bitis - Date.now() / 1000) / 60)) + ' dk)' : '') + (s.sebep ? ': ' + s.sebep : '')
      : kapali ? 'Oda kilitli' : 'Mesaj yaz… (/yardim)';
    var u = veri.uyari;
    if (u && oku('rb_uyari', 0) !== u.id) { yazK('rb_uyari', u.id); alert('Yetkili uyarısı: ' + (u.sebep || 'Kurallara uy.')); }
  }

  function cek() {
    clearTimeout(zaman);
    var benim = ++sira, ilk = !son;
    api('akis?oda=' + encodeURIComponent(oda) + '&ozel=' + ozel + '&bos=' + (mesajModu && !ozel ? 1 : 0) + '&son=' + son + '&t=' + Date.now()).then(function (j) {
      if (benim !== sira) return;
      veri = j;
      var sabit = $('rb-sabit-mesaj');
      if (sabit) {
        sabit.hidden = !j.sabit; sabit.textContent = j.sabit ? '📌 '+j.sabit.ad+': '+j.sabit.metin : '';
        if (j.sabit && yetkili('sil')) {
          var kaldir = dugme('Sabitlemeyi kaldır', function () { api('sabitle','POST',{oda:oda,id:0}).then(function(){cek();}).catch(hata); }, 'rb-kucuk');
          sabit.appendChild(kaldir);
        }
      }
      j.mesajlar.forEach(function (m) { mesaj(m, !ilk); son = Math.max(son, m.id); });
      j.silinen.forEach(function (id) { var s = akis.querySelector('[data-id="' + id + '"]'); if (s) s.remove(); });
      if (ozel && son) { gorulen[ozel] = son; yazK('rb_gorulen_' + C.ben, gorulen); }
      if (j.mesajlar.length && altta) enAlta();
      odaDurumu(); panelleriCiz();
      zaman = setTimeout(cek, document.hidden ? 15000 : 3000);
    }).catch(function (e) {
      if (benim !== sira) return;
      hata(e);
      zaman = setTimeout(cek, 10000);
    });
  }
  window.addEventListener('offline', function () { durum('Bağlantı kesildi. İnternet gelince sohbet yeniden bağlanacak.'); });
  window.addEventListener('online', function () { durum('Bağlantı yeniden kuruldu.'); cek(); });
  document.addEventListener('visibilitychange', function () { if (!document.hidden) cek(); });

  var komutlar = '/yardim · /destek · /temizle · /me (eylem) · @ad ile bahset · Tab: ad tamamla · ↑: son mesajın · Esc: kapat';
  $('rb-yaz').onsubmit = function (e) {
    e.preventDefault();
    var y = metin.value.trim(); if (!y) return;
    if (y === '/destek') { $('rb-destek').hidden = false; metin.value = ''; return; }
    if (y === '/temizle') { akis.textContent = ''; metin.value = ''; return; }
    if (y === '/yardim') { durum(komutlar); metin.value = ''; return; }
    var yn = yanit; metin.value = ''; yanitKapat();
    api('mesaj', 'POST', { oda: oda, ozel: ozel, metin: y, yanit: yn }).then(function () {
      sonYazim = y; altta = true; durum(''); cek();
    }).catch(function (x) { if (!metin.value) metin.value = y; hata(x); });
  };
  /* Gönder'e dokununca telefon klavyesi kapanmasın. */
  $('rb-gonder').addEventListener('pointerdown', function (e) { e.preventDefault(); });

  metin.addEventListener('keydown', function (e) {
    if (e.isComposing) return;
    if (e.key === 'ArrowUp' && !metin.value && sonYazim) { e.preventDefault(); metin.value = sonYazim; }
    if (e.key === 'Tab' && !e.shiftKey) {
      var m = metin.value.match(/@([^\s@]*)$/); if (!m) return;
      var on = m[1].toLocaleLowerCase('tr');
      var k = (veri.aktifler || []).filter(function (a) { return a.id !== C.ben && a.ad.toLocaleLowerCase('tr').indexOf(on) === 0; })[0];
      if (k) { e.preventDefault(); metin.value = metin.value.slice(0, m.index) + '@' + k.ad + ' '; }
    }
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') { menuKapat(); panelKapat(); yanitKapat(); $('rb-emoji').hidden = true; $('rb-destek').hidden = true; }
  });
  $('rb-destek-kapat').onclick = function () { $('rb-destek').hidden = true; };
  

  /* Mobil klavye açılınca sohbet görünen alana sığar. */
  var vv = window.visualViewport;
  function boyut() {
    if (!tamSayfa || !vv) return;
    var acik = window.matchMedia('(max-width:700px)').matches && document.activeElement === metin && window.innerHeight - vv.height > 120;
    var mobilOdak = window.matchMedia('(max-width:700px) and (pointer:coarse)').matches && document.activeElement === metin;
    document.body.classList.toggle('rb-klavye', acik || mobilOdak);
    if (acik || mobilOdak) { kutu.style.height = vv.height + 'px'; kutu.style.top = vv.offsetTop + 'px'; }
    else { kutu.style.height = ''; kutu.style.top = ''; }
    if (altta) enAlta();
  }
  if (vv) { vv.addEventListener('resize', boyut); vv.addEventListener('scroll', boyut); }
  metin.addEventListener('focus', function () { setTimeout(boyut, 250); });
  metin.addEventListener('blur', function () { setTimeout(boyut, 150); });

  [['rb-ses-sohbet', 'sohbet', 'Sohbet'], ['rb-ses-ozel', 'ozel', 'Özel']].forEach(function (x) {
    var d = $(x[0]);
    function ciz() { var varsayilan = C.tercih && typeof C.tercih[x[1]] === 'boolean' ? C.tercih[x[1]] : true; var a = oku('rb_ses_' + x[1], varsayilan); d.textContent = (a ? '🔔 ' : '🔕 ') + x[2]; d.setAttribute('aria-pressed', a); }
    d.onclick = function () {
      var a = !oku('rb_ses_' + x[1], true); yazK('rb_ses_' + x[1], a); ciz();
      durum(x[2] + ' bildirimi ' + (a ? 'açık.' : 'kapalı.'));
      if (a && window.RB_SES) setTimeout(function () { window.RB_SES.cal(x[1]); }, 50);
    };
    ciz();
  });

  var emoji = $('rb-emoji');
  '😀 😂 😍 😎 🤔 😢 😡 👍 👎 👏 🙏 💪 ❤️ 🔥 🎉 ✨ 🌹 ☕ 🎮 🎵 📚 ✋ 👋 💯'.split(' ').forEach(function (x) {
    emoji.appendChild(dugme(x, function () { metin.value += x; emoji.hidden = true; metin.focus(); }));
  });
  $('rb-emoji-btn').onclick = function () { emoji.hidden = !emoji.hidden; };

  function panelKapat() { kutu.querySelectorAll('[data-panel]').forEach(function (p) { p.classList.remove('acik'); }); }
  kutu.querySelectorAll('[data-ac]').forEach(function (d) {
    d.onclick = function () {
      var p = kutu.querySelector('[data-panel="' + d.dataset.ac + '"]'), a = p.classList.contains('acik');
      panelKapat(); if (!a) p.classList.add('acik');
    };
  });

  baslik(); odalariCiz(); cek();
})();
