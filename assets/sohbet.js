(function () {
  var C = window.RB_SOHBET, kutu = document.getElementById('rb-sohbet');
  if (!C || !kutu) return;
  C.ben = +C.ben; C.rutbe = +C.rutbe; C.kisi = +C.kisi;
  var $ = function (i) { return document.getElementById(i); };
  var akis = $('rb-mesajlar'), metin = $('rb-metin');
  var mesajModu = C.mod === 'ozel';
  var oda = C.oda, ozel = C.kisi || 0, ozelAd = '', son = 0, sira = 0, zaman, veri = {}, yanit = 0, yanitBilgi = null, sonYazim = '';
  var mesgul = false, tekrar = false, kuyruk = [], gidiyor = false, gecici = 0;
  var tamSayfa = !kutu.classList.contains('rb-dar');
  var aranan = '';
  function kucuk(y) { return String(y).toLocaleLowerCase('tr'); }
  function oku(k, v) { try { var x = JSON.parse(localStorage.getItem(k)); return x == null ? v : x; } catch (e) { return v; } }
  function yazK(k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} }
  var gorulen = oku('rb_gorulen_' + C.ben, {});
  var mesajAyar = oku('rb_mesaj_ayar_' + C.ben, { onizleme: true, sira: true, ses: true });
  function yetkili(y) { return C.yetkiler.indexOf(y) >= 0; }

  function el(t, c, y) { var e = document.createElement(t); if (c) e.className = c; if (y != null) e.textContent = y; return e; }
  function dugme(y, f, c) { var d = el('button', c || 'rb-kucuk', y); d.type = 'button'; d.onclick = f; return d; }
  var durumZ;
  function durum(y) { var d = $('rb-durum'); clearTimeout(durumZ); d.textContent = y || ''; d.hidden = !y; if (y) durumZ = setTimeout(function () { d.hidden = true; }, 6000); }

  function api(yol, yontem, govde) {
    var p = yol.split('?'), url = C.api + p[0] + (p[1] ? (C.api.indexOf('?') < 0 ? '?' : '&') + p[1] : '');
    var kes = window.AbortController ? new AbortController() : null;
    var sure = kes && setTimeout(function () { kes.abort(); }, yontem === 'POST' ? 30000 : 20000);
    return fetch(url, {
      signal: kes ? kes.signal : undefined,
      method: yontem || 'GET', credentials: 'same-origin', cache: 'no-store',
      headers: { 'X-WP-Nonce': C.nonce, 'Content-Type': 'application/json' },
      body: govde ? JSON.stringify(govde) : undefined
    }).catch(function () { throw new Error('Bağlantı kurulamadı.'); }).then(function (r) {
      clearTimeout(sure);
      return r.json().catch(function () { throw new Error('Sunucu yanıtı okunamadı.'); }).then(function (j) {
        if (!r.ok) { var e = new Error(j.message || 'Hata'); e.kod = r.status; e.ad = j.code; throw e; }
        return j;
      });
    });
  }
  function hata(e) { durum(e.ad === 'rest_cookie_invalid_nonce' || e.ad === 'rest_forbidden' ? 'Erişimin değişti, sayfayı yenile.' : e.message); }

  /* Özel mesajda video ve sosyal medya bağlantısı içeride açılır. Adres yalnızca tanınan kimlikten kurulur. */
  function gomme(adres) {
    var u; try { u = new URL(adres); } catch (e) { return null; }
    if (u.protocol !== 'https:' && u.protocol !== 'http:') return null;
    var h = u.hostname.replace(/^(www|m)\./, ''), y = u.pathname, m;
    function cerceve(src, sinif) {
      var f = el('iframe', 'rb-gomu ' + sinif); f.src = src; f.loading = 'lazy'; f.title = h + ' içeriği';
      f.allow = 'encrypted-media; picture-in-picture; fullscreen'; f.allowFullscreen = true; f.referrerPolicy = 'strict-origin-when-cross-origin';
      return f;
    }
    if (h === 'youtube.com' || h === 'youtu.be') {
      m = h === 'youtu.be' ? y.match(/^\/([\w-]{11})/) : y.match(/^\/(?:shorts|live|embed)\/([\w-]{11})/);
      var id = m ? m[1] : (u.searchParams.get('v') || '');
      if (/^[\w-]{11}$/.test(id)) return cerceve('https://www.youtube.com/embed/' + id, y.indexOf('/shorts/') === 0 ? 'rb-dikey' : 'rb-yatay');
    }
    if (h === 'vimeo.com' && (m = y.match(/^\/(\d+)/))) return cerceve('https://player.vimeo.com/video/' + m[1], 'rb-yatay');
    if (h === 'tiktok.com' && (m = y.match(/\/video\/(\d+)/))) return cerceve('https://www.tiktok.com/embed/v2/' + m[1], 'rb-dikey');
    if (h === 'instagram.com' && (m = y.match(/\/(p|reel|tv)\/([\w-]+)/))) return cerceve('https://www.instagram.com/' + m[1] + '/' + m[2] + '/embed', 'rb-dikey');
    if ((h === 'x.com' || h === 'twitter.com') && (m = y.match(/\/status\/(\d+)/))) return cerceve('https://platform.twitter.com/embed/Tweet.html?theme=dark&id=' + m[1], 'rb-dikey');
    if (h === 'facebook.com' || h === 'fb.watch') {
      var video = h === 'fb.watch' || /\/(videos|watch|reel)\b/.test(y);
      return cerceve('https://www.facebook.com/plugins/' + (video ? 'video' : 'post') + '.php?href=' + encodeURIComponent(u.href), video ? 'rb-yatay' : 'rb-dikey');
    }
    var ana = '&parent=' + location.hostname;
    if (h === 'clips.twitch.tv' && (m = y.match(/^\/([\w-]+)/))) return cerceve('https://clips.twitch.tv/embed?clip=' + m[1] + ana, 'rb-yatay');
    if (h === 'twitch.tv') {
      if ((m = y.match(/^\/videos\/(\d+)/))) return cerceve('https://player.twitch.tv/?autoplay=false&video=' + m[1] + ana, 'rb-yatay');
      if ((m = y.match(/\/clip\/([\w-]+)/))) return cerceve('https://clips.twitch.tv/embed?clip=' + m[1] + ana, 'rb-yatay');
      if ((m = y.match(/^\/(\w+)\/?$/))) return cerceve('https://player.twitch.tv/?autoplay=false&channel=' + m[1] + ana, 'rb-yatay');
    }
    if (h === 'kick.com' && (m = y.match(/^\/([\w-]+)\/?$/))) return cerceve('https://player.kick.com/' + m[1] + '?autoplay=false', 'rb-yatay');
    if (u.protocol === 'https:' && /\.(mp4|webm|mov|m4v)$/i.test(y)) { var v = el('video', 'rb-gomu'); v.src = u.href; v.controls = true; v.preload = 'metadata'; v.playsInline = true; return v; }
    if (u.protocol === 'https:' && /\.(mp3|m4a|ogg|wav)$/i.test(y)) { var s = el('audio', 'rb-gomu'); s.src = u.href; s.controls = true; s.preload = 'metadata'; return s; }
    return null;
  }

  /* *kalın*  _eğik_  ~çizili~  `kod` (yalnızca özel mesajda). */
  function bicimle(hedef, yazi) {
    var k = /(^|[\s(])([*_~`])(?=\S)([^\n]*?\S)\2(?=$|[\s).,!?:;])/g, son = 0, m;
    while ((m = k.exec(yazi))) {
      var bas = m.index + m[1].length;
      hedef.appendChild(document.createTextNode(yazi.slice(son, bas)));
      var e = el({ '*': 'b', '_': 'i', '~': 's', '`': 'code' }[m[2]]);
      if (m[2] === '`') e.textContent = m[3]; else { var ic = k.lastIndex; k.lastIndex = 0; var parca = m[3]; bicimle(e, parca); k.lastIndex = ic; }
      hedef.appendChild(e); son = k.lastIndex;
    }
    hedef.appendChild(document.createTextNode(yazi.slice(son)));
  }

  /* Metni güvenli biçimde DOM'a ekler: bağlantı, görsel/GIF ve YouTube kartı. */
  function icerik(hedef, yazi) {
    yazi.split(/(https?:\/\/[^\s]+)/g).forEach(function (p) {
      if (!/^https?:\/\//.test(p)) { if (p) { if (mesajModu) bicimle(hedef, p); else hedef.appendChild(document.createTextNode(p)); } return; }
      var a = el('a'); a.href = p; a.target = '_blank'; a.rel = 'noopener noreferrer nofollow';
      var g = gomme(p);
      if (g) {
        /* Oynatıcının altında kaynağı açan küçük simge. */
        a.className = 'rb-kaynak'; a.textContent = '↗'; a.title = 'Kaynağında aç'; a.setAttribute('aria-label', 'Kaynağında aç');
        hedef.appendChild(g); hedef.appendChild(a); return;
      }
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
  function durumluAvatar(k) {
    var s = el('span', 'rb-avatar-durum'), d = k.durum || (k.aktif ? 'online' : 'offline');
    s.appendChild(avatar(k)); s.appendChild(el('i', 'rb-durum-nokta rb-durum-' + d));
    return s;
  }
  function rozet(k) { return k.rutbe === 4 ? 'Yönetici' : k.rutbe === 3 ? 'Mod' : k.rutbe === 2 ? 'Asistan' : k.rol; }
  function konusmaIslemi(k, islem) {
    if (islem === 'sil' && !confirm('Bu konuşmayı yalnızca kendi mesaj listenizden kaldırmak istiyor musunuz?')) return;
    api('konusma', 'POST', { id: k.id, islem: islem }).then(function () {
      if (ozel === k.id) { ozel = 0; ozelAd = ''; }
      cek(); durum(islem === 'sil' ? 'Konuşma kendi listenizden kaldırıldı.' : islem === 'gizle' ? 'Konuşma gizli mesajlara taşındı.' : 'Konuşma yeniden gösteriliyor.');
    }).catch(hata);
  }
  function konusmaSatirlari(id, liste, gizli) {
    var l = $(id); if (!l) return;
    l.textContent = '';
    (liste || []).forEach(function (k) {
      var s = el('div', 'rb-satir rb-konusma-satiri'), bilgi = el('span', 'rb-konusma-bilgi');
      s.appendChild(durumluAvatar(k)); bilgi.appendChild(el('span', 'rb-isim', k.ad));
      if (mesajAyar.onizleme) bilgi.appendChild(el('small', 'rb-konusma-onizleme', (k.son_gonderen || '') + ': ' + (k.son_metni || '')));
      if (mesajAyar.sira) bilgi.appendChild(el('small', 'rb-konusma-sira', k.sira || ''));
      s.appendChild(bilgi);
      if (k.son > (gorulen[k.id] || 0) && k.id !== ozel) s.appendChild(el('i', 'rb-yeni', 'yeni'));
      var islemler = el('span', 'rb-konusma-eylemler');
      var degistir = dugme(gizli ? 'Göster' : 'Gizle', function (e) { e.stopPropagation(); konusmaIslemi(k, gizli ? 'ac' : 'gizle'); }, 'rb-konusma-eylem');
      var sil = dugme('Sil', function (e) { e.stopPropagation(); konusmaIslemi(k, 'sil'); }, 'rb-konusma-eylem');
      islemler.appendChild(degistir); islemler.appendChild(sil); s.appendChild(islemler);
      tiklanir(s, function () { ozeleGec(k); });
      var x0 = null;
      s.addEventListener('touchstart', function (e) { if (e.touches.length === 1) x0 = e.touches[0].clientX; }, { passive: true });
      s.addEventListener('touchend', function (e) {
        if (x0 === null || !e.changedTouches.length) return;
        var dx = e.changedTouches[0].clientX - x0; x0 = null;
        if (Math.abs(dx) < 64) return;
        s.dataset.swiped = '1'; setTimeout(function () { delete s.dataset.swiped; }, 500);
        if (dx < 0 && !gizli) konusmaIslemi(k, 'gizle');
        else if (dx > 0) konusmaIslemi(k, 'sil');
        else if (dx < 0 && gizli) konusmaIslemi(k, 'ac');
      }, { passive: true });
      l.appendChild(s);
    });
    if (!liste || !liste.length) l.appendChild(el('small', '', 'Henüz konuşma yok'));
  }

  function yanitla(m) {
    yanit = m.id; yanitBilgi = { ad: m.kim.ad, metin: m.metin.slice(0, 90) };
    var y = $('rb-yanit'); y.textContent = ''; y.hidden = false;
    y.appendChild(el('span', '', '↩ ' + m.kim.ad + ': ' + m.metin.slice(0, 60)));
    y.appendChild(dugme('✕', yanitKapat));
    metin.focus();
  }
  var duzenlenen = null;
  function yanitKapat() { yanit = 0; $('rb-yanit').hidden = true; if (duzenlenen) { duzenlenen = null; metin.value = ''; } }
  function duzenle(m, s) {
    yanitKapat(); duzenlenen = { id: m.id, s: s, m: m };
    var y = $('rb-yanit'); y.textContent = ''; y.hidden = false;
    y.appendChild(el('span', '', '✎ Mesajını düzenliyorsun')); y.appendChild(dugme('✕', yanitKapat));
    metin.value = m.metin.replace(/^\/me /, ''); metin.focus();
  }
  function yenile(s, m, yazi) {
    m.metin = yazi; s.rbMetin = yazi;
    var eski = s.querySelector('.rb-yazi-metni'), y = el('span', 'rb-yazi-metni');
    icerik(y, yazi.indexOf('/me ') === 0 ? yazi.slice(4) : yazi);
    if (m.kim.id !== C.ben) { y.dataset.cevir = 'm'; y.dataset.id = m.id; }
    s.querySelectorAll('.rb-ceviri, .rb-cevrilen').forEach(function (x) { x.remove(); });
    eski.replaceWith(y);
  }

  function mesaj(m, sesli) {
    if (akis.querySelector('[data-id="' + m.id + '"]')) return;
    var gercek = typeof m.id === 'number';
    /* Sunucudan dönen kendi mesajım, ekranda bekleyen kopyasının yerine geçer. */
    if (gercek && m.kim.id === C.ben) {
      var es = Array.prototype.filter.call(akis.querySelectorAll('.rb-bekliyor'), function (x) { return x.rbMetin === m.metin; })[0];
      if (es) es.remove();
    }
    var ben = m.metin.indexOf('/me ') === 0;
    var bahis = m.kim.id !== C.ben && m.metin.toLocaleLowerCase('tr').indexOf('@' + C.ad.toLocaleLowerCase('tr')) >= 0;
    if (m.kim.id !== C.ben && C.etiket && m.metin.toLocaleLowerCase('tr').indexOf('@' + C.etiket.toLocaleLowerCase('tr')) >= 0) bahis = true;
    var s = el('div', 'rb-mesaj' + (ben ? ' rb-eylem' : '') + (bahis ? ' rb-bahis' : '')); s.dataset.id = m.id; s.dataset.kim = m.kim.id;
    s.hidden = m.gizli;
    var g = el('div');
    if (m.yanit) g.appendChild(el('div', 'rb-alinti', '↩ ' + m.yanit.ad + ': ' + m.yanit.metin));
    var ad = el('button', 'rb-ad', m.kim.ad); ad.type = 'button'; ad.onclick = function () { kisiMenusu(m.kim); };
    g.appendChild(ad);
    if (rozet(m.kim)) g.appendChild(el('span', 'rb-etiket r' + m.kim.rutbe, rozet(m.kim)));
    g.appendChild(el('time', '', new Date(m.zaman * 1000).toLocaleTimeString('tr-TR', { hour: '2-digit', minute: '2-digit' })));
    var y = el('span', 'rb-yazi-metni'); icerik(y, ben ? m.metin.slice(4) : m.metin); g.appendChild(y);
    if (m.kim.id !== C.ben) { y.dataset.cevir = 'm'; y.dataset.id = m.id; }
    var i = el('span', 'rb-islem');
    var d = dugme('↩', function () { yanitla(m); }, 'rb-sil'); d.title = 'Yanıtla'; i.appendChild(d);
    if (m.kim.id === C.ben) { d = dugme('✎', function () { duzenle(m, s); }, 'rb-sil'); d.title = 'Düzenle'; d.setAttribute('aria-label', 'Düzenle'); i.appendChild(d); }
    if (m.kim.id !== C.ben) {
      d = dugme('⚑', function () { if (confirm('Bu mesaj yetkililere şikayet edilsin mi?')) api('sikayet', 'POST', { id: m.id }).then(function () { durum('Şikayetin iletildi.'); }).catch(hata); }, 'rb-sil');
      d.title = 'Şikayet et'; i.appendChild(d);
    }
    if (m.kim.id === C.ben || (!ozel && yetkili('sil') && C.rutbe > m.kim.rutbe)) {
      d = dugme('✕', function () { if (confirm('Mesaj silinsin mi?')) api('sil/' + m.id, 'POST', {}).then(function () { s.remove(); }).catch(hata); }, 'rb-sil');
      d.title = 'Sil'; i.appendChild(d);
    }
    s.rbMetin = m.metin; s.rbMesaj = m; s.rbNot = el('small', 'rb-gidis'); g.appendChild(s.rbNot);
    s.appendChild(avatar(m.kim)); s.appendChild(g); s.appendChild(i);
    akis.insertBefore(s, gercek ? akis.querySelector('.rb-bekliyor') : null);
    if (sesli && !m.gizli && !ozel && m.kim.id !== C.ben && C.durum !== 'dnd' && C.durum !== 'offline' && window.RB_SES) window.RB_SES.cal('sohbet');
  }

  function arkadas(id, islem) { api('arkadas', 'POST', { id: id, islem: islem }).then(cek).catch(hata); }
  function menuKapat() { var e = $('rb-kisi'); if (e) e.remove(); }

  function kisiMenusu(k) {
    menuKapat();
    if (k.id === C.ben) return;
    var m = el('div'); m.id = 'rb-kisi'; m.setAttribute('role', 'dialog');
    var varMi = (veri.arkadaslar || []).some(function (a) { return a.id === k.id; });
    var yok = (veri.yoksay || []).indexOf(k.id) >= 0;
    var kapat = dugme('✕', menuKapat, 'rb-kisi-kapat');
    kapat.title = 'Kapat'; kapat.setAttribute('aria-label', 'Kapat'); m.appendChild(kapat);
    var a = avatar(k); a.classList.add('rb-buyuk'); m.appendChild(a);
    m.appendChild(el('b', '', k.ad));
    function sec(y, f, hedef) { (hedef || m).appendChild(dugme(y, function () { menuKapat(); f(); }, 'rb-cip')); }
    sec('@ Bahset', function () { metin.value += '@' + (k.etiket || k.ad) + ' '; metin.focus(); });
    sec('✉️ Özel mesaj', function () { ozeleGec(k); });
    sec(varMi ? 'Arkadaşlıktan çıkar' : 'Arkadaş ekle', function () { arkadas(k.id, varMi ? 'sil' : 'iste'); if (!varMi) durum('Arkadaşlık isteği gönderildi.'); });
    if (k.rutbe < 2) sec(yok ? 'Yok saymayı kaldır' : 'Yok say', function () { api('yoksay', 'POST', { id: k.id }).then(function () { sifirla(); }).catch(hata); });
    if (C.rutbe > k.rutbe) {
      var yonetim = el('div', 'rb-kisi-yonetim');
      var ceza = function (tur, soruDk) {
        var dk = 0;
        if (soruDk) { dk = prompt('Kaç dakika? (0 = süresiz)', '10'); if (dk === null) return; if (!/^\d+$/.test(dk)) { durum('Süreyi sayı olarak yaz.'); return; } }
        var sebep = prompt('Sebep:', ''); if (sebep === null) return;
        api('yonet', 'POST', { id: k.id, islem: tur, dk: +dk, sebep: sebep }).then(function () { durum('İşlem uygulandı.'); cek(); }).catch(hata);
      };
      if (yetkili('sustur')) { sec('⚠ Uyar', function () { ceza('uyari'); }, yonetim); sec('🔇 Sustur', function () { ceza('sustur', true); }, yonetim); }
      if (yetkili('at')) sec('👢 At (5 dk)', function () { ceza('at'); }, yonetim);
      if (yetkili('yasak')) { sec('⛔ Yasakla', function () { ceza('yasak', true); }, yonetim); if (C.rutbe >= 3) sec('🌐 IP yasağı', function () { ceza('ip', true); }, yonetim); }
      if (yonetim.childNodes.length) {
        yonetim.insertBefore(el('b', 'rb-kisi-yonetim-baslik', 'Yönetim seçenekleri'), yonetim.firstChild);
        m.appendChild(yonetim);
      }
    }
    kutu.appendChild(m);
    kapat.focus();
  }

  function baslik() { kutu.classList.toggle('rb-secili', !!ozel); $('rb-oda-adi').textContent = ozel ? '🔒 ' + (ozelAd || 'Özel mesaj') : mesajModu ? 'Mesajlar' : '# ' + C.odalar[oda]; }
  function sifirla() {
    sira++; mesgul = false; tekrar = false; son = 0; akis.textContent = ''; altta = true; durum(''); yanitKapat();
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
      var s = el('div', 'rb-satir');
      s.appendChild(durumluAvatar(k)); s.appendChild(el('span', 'rb-isim', k.ad));
      if (rozet(k)) s.appendChild(el('span', 'rb-etiket r' + k.rutbe, rozet(k)));
      ek(s, k);
      l.appendChild(s);
    });
  }
  function tiklanir(s, f) {
    s.tabIndex = 0; s.setAttribute('role', 'button'); s.onclick = function (e) { if (s.dataset.swiped) { e.preventDefault(); return; } f(e); };
    s.onkeydown = function (e) { if (e.target === s && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); s.blur(); f(); } };
  }

  function uyeListesi() {
    var l = $('rb-uyeler'), baslik = $('rb-uye-baslik');
    if (!l || l.contains(document.activeElement)) return;
    l.textContent = '';
    var arkadasIds = (veri.arkadaslar || []).map(function (k) { return +k.id; });
    var uyeler = (veri.uyeler || []).filter(function (k) {
      return +k.id !== C.ben && arkadasIds.indexOf(+k.id) < 0;
    });
    if (baslik) baslik.hidden = !uyeler.length;
    l.hidden = !uyeler.length;
    uyeler.sort(function (a, b) {
      var sira = { online: 0, dnd: 1, offline: 2 };
      return (sira[a.durum || (a.aktif ? 'online' : 'offline')] ?? 2) - (sira[b.durum || (b.aktif ? 'online' : 'offline')] ?? 2) || a.ad.localeCompare(b.ad, 'tr');
    });
    uyeler.forEach(function (k) {
      var durum = k.durum || (k.aktif ? 'online' : 'offline');
      var s = el('div', 'rb-satir rb-uye-' + durum), a = avatar(k);
      s.appendChild(durumluAvatar(k));
      s.appendChild(el('span', 'rb-isim', k.ad));
      var m = dugme('✉', function () { this.blur(); ozeleGec(k); });
      m.title = 'Özel mesaj'; m.setAttribute('aria-label', 'Özel mesaj'); s.appendChild(m);
      a.onclick = function () { kisiMenusu(k); };
      s.querySelector('.rb-isim').onclick = a.onclick;
      l.appendChild(s);
    });
  }

  function panelleriCiz() {
    if (!tamSayfa) return;
    var arkadasListe = (veri.arkadaslar || []).filter(function (k) { return +k.id !== C.ben; });
    arkadasListe.sort(function (a, b) {
      var sira = { online: 0, dnd: 1, offline: 2 };
      return (sira[a.durum || (a.aktif ? 'online' : 'offline')] ?? 2) - (sira[b.durum || (b.aktif ? 'online' : 'offline')] ?? 2) || a.ad.localeCompare(b.ad, 'tr');
    });
    var arkadasKutusu = $('rb-arkadaslar');
    if (arkadasKutusu) {
      arkadasKutusu.textContent = '';
      var gruplar = [
        { durum: 'online', baslik: 'Çevrim içi' },
        { durum: 'dnd', baslik: 'Rahatsız etmeyin' },
        { durum: 'offline', baslik: 'Çevrim dışı' }
      ];
      gruplar.forEach(function (grup) {
        var kisiler = arkadasListe.filter(function (k) { return (k.durum || (k.aktif ? 'online' : 'offline')) === grup.durum; });
        if (!kisiler.length) return;
        arkadasKutusu.appendChild(el('h5', 'rb-arkadas-grup-baslik', grup.baslik));
        kisiler.forEach(function (k) {
          var s = el('div', 'rb-satir');
          s.appendChild(durumluAvatar(k));
          s.appendChild(el('span', 'rb-isim', k.ad));
          tiklanir(s, function () { ozeleGec(k); });
          arkadasKutusu.appendChild(s);
        });
      });
      var arkadasBaslik = arkadasKutusu.previousElementSibling;
      if (arkadasBaslik) arkadasBaslik.hidden = !arkadasListe.length;
      arkadasKutusu.hidden = !arkadasListe.length;
    }
    konusmaSatirlari('rb-ozeller', veri.ozeller, false);
    konusmaSatirlari('rb-gizliler', veri.gizliler, true);
    if ($('rb-gizli-baslik')) $('rb-gizli-baslik').hidden = !veri.gizliler.length;
    if ($('rb-gizliler')) $('rb-gizliler').hidden = !veri.gizliler.length;
    if ($('rb-istek-kutu')) $('rb-istek-kutu').hidden = !veri.istekler.length;
    satirlar('rb-istekler', veri.istekler, function (s, k) {
      s.appendChild(dugme('Kabul', function () { this.blur(); arkadas(k.id, 'kabul'); }));
      s.appendChild(dugme('✕', function () { this.blur(); arkadas(k.id, 'sil'); }));
    });
    uyeListesi(); suz();
    if (ozel && !ozelAd) (veri.uyeler || []).forEach(function (k) { if (k.id === ozel) { ozelAd = k.ad; baslik(); } });
  }

  /* Üstteki arama kutusu: sohbette mesajları, Mesajlar'da kişileri arar. */
  function suz() {
    if (!tamSayfa) return;
    if (!mesajModu) {
      akis.querySelectorAll('.rb-mesaj').forEach(function (s) {
        s.classList.toggle('rb-elendi', !!aranan && kucuk(s.textContent).indexOf(aranan) < 0);
      });
      return;
    }
    var var_ = {};
    (veri.ozeller || []).forEach(function (k) { var_[k.id] = true; });
    document.querySelectorAll('#rb-ozeller .rb-satir').forEach(function (s) {
      s.hidden = kucuk(s.querySelector('.rb-isim').textContent).indexOf(aranan) < 0;
    });
    var yeni = (veri.uyeler || []).filter(function (k) { return aranan && k.id !== C.ben && !var_[k.id] && kucuk(k.ad).indexOf(aranan) >= 0; });
    $('rb-bulunan').hidden = !aranan;
    satirlar('rb-kisiler', yeni, function (s, k) { tiklanir(s, function () { ozeleGec(k); }); });
  }
  document.addEventListener('rb-ara', function (e) { aranan = kucuk(e.detail); suz(); });
  if ($('rb-geri')) $('rb-geri').onclick = function () { ozel = 0; ozelAd = ''; sifirla(); };

  function odaDurumu() {
    var a = veri.oda, s = veri.susturma, d = $('rb-duyuru');
    d.textContent = a.duyuru ? '📌 ' + a.duyuru : ''; d.hidden = !a.duyuru || !!ozel;
    var secsin = mesajModu && !ozel;
    var kapali = secsin || !!s || (!ozel && a.kilit && C.rutbe < 2);
    $('rb-bos').hidden = akis.childElementCount > 0;
    $('rb-bos').textContent = secsin ? '✉️ Listeden bir konuşma seç. Yeni mesaj için üstteki aramaya kişinin adını yaz.' : ozel ? 'Henüz mesaj yok. İlk mesajı sen yaz 👋' : '👋 ' + C.odalar[oda] + ' odasına hoş geldin. İlk mesajı sen yaz, herkes görsün.';
    metin.disabled = kapali;
    metin.placeholder = secsin ? 'Önce bir kişi seç' : s ? 'Susturuldun' + (s.bitis ? ' (' + Math.max(1, Math.ceil((s.bitis - Date.now() / 1000) / 60)) + ' dk)' : '') + (s.sebep ? ': ' + s.sebep : '')
      : kapali ? 'Oda kilitli' : 'Mesaj yaz… (/yardim)';
    var u = veri.uyari;
    if (u && oku('rb_uyari', 0) !== u.id) { yazK('rb_uyari', u.id); alert('Yetkili uyarısı: ' + (u.sebep || 'Kurallara uy.')); }
  }

  /* Aynı anda tek yenileme: yavaş bağlantıda gelen cevap çöpe gitmesin. */
  function cek() {
    clearTimeout(zaman);
    if (mesgul) { tekrar = true; return; }
    mesgul = true;
    var benim = sira, ilk = !son;
    function bitti(sure) {
      mesgul = false;
      if (tekrar) { tekrar = false; cek(); }
      else { clearTimeout(zaman); zaman = setTimeout(cek, sure); }
    }
    api('akis?oda=' + encodeURIComponent(oda) + '&ozel=' + ozel + '&bos=' + (mesajModu && !ozel ? 1 : 0) + '&son=' + son + '&t=' + Date.now()).then(function (j) {
      if (benim !== sira) return;
      veri = j;
      if (j.durum) C.durum = j.durum;
      j.mesajlar.forEach(function (m) { mesaj(m, !ilk); son = Math.max(son, m.id); });
      (j.duzenlenen || []).forEach(function (d) {
        var s = akis.querySelector('[data-id="' + d.id + '"]');
        if (!s || !s.rbMesaj) return;
        if (s.rbMesaj.metin !== d.metin) yenile(s, s.rbMesaj, d.metin);
        if (!s.rbNot.textContent) s.rbNot.textContent = 'düzenlendi';
      });
      j.silinen.forEach(function (id) { var s = akis.querySelector('[data-id="' + id + '"]'); if (s) s.remove(); });
      if (ozel && son) { gorulen[ozel] = son; yazK('rb_gorulen_' + C.ben, gorulen); }
      if (j.mesajlar.length && altta) enAlta();
      odaDurumu(); panelleriCiz();
      bitti(document.hidden ? 15000 : 2500);
    }).catch(function (e) {
      if (benim !== sira) return;
      hata(e); bitti(8000);
    });
  }

  /* Mesaj önce ekrana yerleşir, arkada sırayla gönderilir. */
  function ekranaKoy(y, hedefOda, hedefOzel, yn, alinti) {
    var ben = (veri.uyeler || []).filter(function (k) { return k.id === C.ben; })[0] || { id: C.ben, ad: C.ad, foto: C.foto, rutbe: C.rutbe, rol: '' };
    var m = { id: 'g' + (++gecici), kim: ben, metin: y, zaman: Date.now() / 1000, gizli: false, yanit: alinti };
    mesaj(m, false);
    var s = akis.querySelector('[data-id="' + m.id + '"]');
    s.classList.add('rb-bekliyor'); s.rbNot.textContent = '🕓 gönderiliyor';
    $('rb-bos').hidden = true; altta = true; enAlta();
    kuyruk.push({ m: m, s: s, oda: hedefOda, ozel: hedefOzel, yanit: yn, alinti: alinti, deneme: 0 });
    siradakiniGonder();
  }
  function siradakiniGonder() {
    if (gidiyor || !kuyruk.length) return;
    gidiyor = true;
    var k = kuyruk[0];
    api('mesaj', 'POST', { oda: k.oda, ozel: k.ozel, metin: k.m.metin, yanit: k.yanit }).then(function (j) {
      kuyruk.shift(); gidiyor = false;
      if (akis.querySelector('[data-id="' + j.id + '"]')) k.s.remove();
      else {
        k.m.id = j.id; k.s.dataset.id = j.id; k.s.classList.remove('rb-bekliyor');
        k.s.rbNot.textContent = '✓ gönderildi';
        setTimeout(function () { k.s.rbNot.textContent = ''; }, 2500);
      }
      durum(''); siradakiniGonder(); cek();
    }).catch(function (x) {
      /* Sunucu "yavaş" derse mesaj ekranda bekler, kendiliğinden yeniden denenir. */
      if (x.kod === 429 && k.deneme++ < 30) { setTimeout(function () { gidiyor = false; siradakiniGonder(); }, 700); return; }
      kuyruk.shift(); gidiyor = false;
      if (k.s.isConnected) {
        k.s.classList.add('rb-gitmedi'); k.s.rbNot.textContent = '⚠ Gönderilemedi ';
        k.s.rbNot.appendChild(dugme('Tekrar dene', function () { k.s.remove(); ekranaKoy(k.m.metin, k.oda, k.ozel, k.yanit, k.alinti); }));
        k.s.rbNot.appendChild(dugme('Vazgeç', function () { k.s.remove(); }));
      } else if (!metin.value) metin.value = k.m.metin;
      hata(x); siradakiniGonder();
    });
  }
  document.addEventListener('visibilitychange', function () { if (!document.hidden) cek(); });

  var komutlar = '/yardim · /destek · /temizle · /me (eylem) · @ad ile bahset · Tab: ad tamamla · ↑: son mesajın · Esc: kapat';
  $('rb-yaz').onsubmit = function (e) {
    e.preventDefault();
    var y = metin.value.trim(); if (!y) return;
    if (y === '/destek') { $('rb-destek').hidden = false; metin.value = ''; return; }
    if (y === '/temizle') { akis.textContent = ''; metin.value = ''; return; }
    if (y === '/yardim') { durum(komutlar); metin.value = ''; return; }
    if (duzenlenen) {
      var d = duzenlenen;
      api('duzenle/' + d.id, 'POST', { metin: y }).then(function (j) { if (d.s.isConnected) { yenile(d.s, d.m, j.metin); d.s.rbNot.textContent = 'düzenlendi'; } }).catch(function (x) { hata(x); });
      yanitKapat(); return;
    }
    var yn = yanit, alinti = yn ? yanitBilgi : null; metin.value = ''; yanitKapat();
    sonYazim = y; durum('');
    ekranaKoy(y, oda, ozel, yn, alinti);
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
    if (!d) return;
    function ciz() { var a = oku('rb_ses_' + x[1], true); d.textContent = a ? '🔔' : '🔕'; d.title = x[2] + ' bildirimi'; d.setAttribute('aria-label', d.title); d.setAttribute('aria-pressed', a); }
    d.onclick = function () {
      var a = !oku('rb_ses_' + x[1], true); yazK('rb_ses_' + x[1], a); ciz();
      durum(x[2] + ' bildirimi ' + (a ? 'açık.' : 'kapalı.'));
      if (a && window.RB_SES) setTimeout(function () { window.RB_SES.cal(x[1]); }, 50);
    };
    ciz();
  });
  kutu.querySelectorAll('[data-mesaj-ayar]').forEach(function (g) {
    var anahtar = g.dataset.mesajAyar;
    function ciz() { g.checked = anahtar === 'ses' ? oku('rb_ses_ozel', mesajAyar.ses !== false) : mesajAyar[anahtar] !== false; }
    g.onchange = function () {
      if (anahtar === 'ses') { yazK('rb_ses_ozel', g.checked); mesajAyar.ses = g.checked; }
      else mesajAyar[anahtar] = g.checked;
      yazK('rb_mesaj_ayar_' + C.ben, mesajAyar); ciz(); panelleriCiz();
    };
    ciz();
  });

  var aktiflikSec = $('rb-aktiflik');
  if (aktiflikSec) {
    aktiflikSec.addEventListener('change', function () {
      api('durum', 'POST', { durum: aktiflikSec.value }).then(function (j) {
        if (j.durum) {
          C.durum = j.durum;
          var nokta = document.querySelector('.rb-profil-tetik .rb-durum-nokta');
          if (nokta) {
            nokta.classList.remove('rb-durum-online', 'rb-durum-offline', 'rb-durum-dnd');
            nokta.classList.add('rb-durum-' + j.durum);
            nokta.setAttribute('aria-label', j.durum === 'dnd' ? 'Rahatsız etmeyin' : j.durum === 'online' ? 'Çevrim içi' : 'Çevrimdışı');
          }
        }
        durum('Aktiflik tercihin kaydedildi.');
      }).catch(function (e) { hata(e); });
    });
  }

  /* ---- Özel mesaj eklentileri ---- */
  function hazir() { if (!ozel || metin.disabled) { durum('Önce bir konuşma seç.'); return false; } return true; }
  function dosyaGonder(adres, kime) {
    return api('mesaj', 'POST', { oda: oda, ozel: kime, metin: adres, yanit: 0 }).then(function () { altta = true; cek(); });
  }
  if ($('rb-dosya')) {
    $('rb-dosya-btn').onclick = function () { if (hazir()) $('rb-dosya').click(); };
    $('rb-dosya').onchange = function () {
      var f = this.files[0], kime = ozel; this.value = '';
      if (!f || !kime) return;
      if (f.size > 8 * 1048576) { durum('Dosya en fazla 8 MB olabilir.'); return; }
      var v = new FormData(); v.append('dosya', f);
      durum('Yükleniyor…');
      fetch(C.api + 'yukle', { method: 'POST', credentials: 'same-origin', headers: { 'X-WP-Nonce': C.nonce }, body: v })
        .then(function (r) { return r.json().then(function (j) { if (!r.ok) throw new Error(j.message); return j; }); })
        .then(function (j) { return dosyaGonder(j.url, kime); })
        .then(function () { durum(''); })
        .catch(function (e) { durum(e.message || 'Yüklenemedi.'); });
    };
    kutu.querySelectorAll('[data-bicim]').forEach(function (d) {
      d.onclick = function () {
        if (!hazir()) return;
        var i = d.dataset.bicim, a = metin.selectionStart, z = metin.selectionEnd, v = metin.value;
        metin.value = v.slice(0, a) + i + v.slice(a, z) + i + v.slice(z);
        metin.focus(); metin.setSelectionRange(a + 1, z + 1);
      };
    });
    $('rb-gif').onclick = function () { if (hazir()) gifPenceresi(ozel); };
  }
  function gifPenceresi(kime) {
    var d = el('dialog', 'rb-sec');
    d.innerHTML = '<div><b>GIF gönder</b><button type="button" class="rb-kucuk" aria-label="Kapat">✕</button></div><input type="search" placeholder="GIF ara" aria-label="GIF ara"><p role="status"></p><ul class="rb-gifler"></ul><small>Powered by GIPHY</small>';
    var ara = d.querySelector('input'), bilgi = d.querySelector('p'), liste = d.querySelector('ul'), sira = 0, bekle;
    d.querySelector('button').onclick = function () { d.close(); };
    d.addEventListener('close', function () { d.remove(); });
    document.body.appendChild(d); d.showModal();
    if (!C.giphy) {
      ara.hidden = true; d.querySelector('small').hidden = true;
      bilgi.textContent = 'GIF araması henüz ayarlanmadı. Cihazındaki bir GIF dosyasını gönderebilirsin.';
      liste.appendChild(dugme('Cihazdan GIF seç', function () { d.close(); $('rb-dosya').click(); }, 'rb-cip'));
      return;
    }
    function yukle() {
      var benim = ++sira, q = ara.value.trim();
      bilgi.textContent = 'Yükleniyor…';
      fetch('https://api.giphy.com/v1/gifs/' + (q ? 'search' : 'trending') + '?api_key=' + encodeURIComponent(C.giphy) + '&limit=24&rating=pg-13' + (q ? '&lang=tr&q=' + encodeURIComponent(q) : ''))
        .then(function (r) { if (!r.ok) throw new Error(); return r.json(); })
        .then(function (j) {
          if (benim !== sira) return;
          liste.textContent = ''; bilgi.textContent = j.data.length ? '' : 'GIF bulunamadı.';
          j.data.forEach(function (g) {
            var li = el('li'), b = el('button'), i = el('img');
            b.type = 'button'; i.src = g.images.fixed_width.url; i.alt = g.title || 'GIF'; i.loading = 'lazy'; b.appendChild(i);
            b.onclick = function () { d.close(); dosyaGonder((g.images.downsized || g.images.original).url, kime).catch(hata); };
            li.appendChild(b); liste.appendChild(li);
          });
        })
        .catch(function () { if (benim === sira) bilgi.textContent = 'GIF servisine ulaşılamadı. Biraz sonra tekrar dene.'; });
    }
    ara.oninput = function () { clearTimeout(bekle); bekle = setTimeout(yukle, 500); };
    yukle();
  }

  var emoji = $('rb-emoji');
  '😀 😂 😍 😎 🤔 😢 😡 👍 👎 👏 🙏 💪 ❤️ 🔥 🎉 ✨ 🌹 ☕ 🎮 🎵 📚 ✋ 👋 💯'.concat(mesajModu ? ' 😊 😉 😘 🥰 😅 🤣 🙂 😴 😭 😱 🥳 🤗 🤝 ✌️ 👌 💔 💕 ⭐ 🌙 ☀️ 🐱 🐶 ⚽ 🎂 🎁 🍕' : '').split(' ').forEach(function (x) {
    emoji.appendChild(dugme(x, function () { metin.value += x; emoji.hidden = true; metin.focus(); }));
  });
  $('rb-emoji-btn').onclick = function () { emoji.hidden = !emoji.hidden; };

  function panelKapat() {
    kutu.querySelectorAll('[data-panel]').forEach(function (p) { p.classList.remove('acik'); });
    kutu.querySelectorAll('[data-ac]').forEach(function (d) { d.classList.remove('secili'); });
  }
  kutu.querySelectorAll('[data-ac]').forEach(function (d) {
    d.onclick = function () {
      var p = kutu.querySelector('[data-panel="' + d.dataset.ac + '"]'), a = p.classList.contains('acik');
      panelKapat(); if (!a) { p.classList.add('acik'); d.classList.add('secili'); }
    };
  });

  baslik(); odalariCiz(); cek();
})();
