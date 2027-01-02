/* RBarut33 tema betiği.
   Önizlemedeki yıldız arka planı ve tüm etkileşimler buraya taşındı;
   gerçek işlemler admin-ajax.php üzerinden WordPress'e gider. */
(function () {
  'use strict';
  var A = window.rbAyar || { ajaxUrl: '/wp-admin/admin-ajax.php', nonce: '' };
  function $(s, k) { return (k || document).querySelector(s); }
  function $$(s, k) { return Array.prototype.slice.call((k || document).querySelectorAll(s)); }
  function el(i) { return document.getElementById(i); }
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function post(action, veri) {
    var fd = new FormData();
    fd.append('action', action);
    fd.append('nonce', A.nonce);
    Object.keys(veri || {}).forEach(function (k) { fd.append(k, veri[k]); });
    return fetch(A.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd })
      .then(function (r) {
        return r.text().then(function (t) {
          try { return JSON.parse(t); }
          catch (e) { throw new Error('Sunucu cevabı okunamadı (' + r.status + ')'); }
        });
      });
  }
  function bilgi(baslik, metin) {
    var d = el('pencere');
    if (!d) { alert(baslik + ': ' + metin); return; }
    d.innerHTML = '<h2 id="pBaslik">' + esc(baslik) + '</h2><p>' + esc(metin) + '</p><div class="alt-dugme"><span></span><button type="button" class="ana-btn" data-kapat>Tamam</button></div>';
    if (!d.open) d.showModal();
  }
  document.addEventListener('click', function (e) {
    var k = e.target.closest('[data-kapat]');
    if (k) { var d = el('pencere'); if (d) d.close(); }
  });

  /* ---------------- Biçim araç çubuğu (sohbet + yorum + özel mesaj) ----------------
     Görsel: dosya yükleme YOK; bağlantı (URL) ile görsel eklenir.
     Google'da görsel arayıp adresini yapıştırma da desteklenir.
     İkon düğmesi: ikon listesi açar, tıklanan ikon imleç konumuna eklenir. */
  var RB_IKONLAR = ['😀','😂','😍','😎','🤔','😢','😡','👍','👎','❤️','🔥','🎉','👏','🙏','💯','✅','⚠️','📌','💬','🎥','🎮','🚀','⭐','🎁','🏆','💡','🔔','📢','👋','🤝','😴','🥳','😱','🤗','🫡','💪','🌟','🎵','📺','🔴'];
  /* Veri tasarrufu: JS ile uretilen gorseller de "Goster" dugmesiyle acilir */
  function rbSaverAktif() { return !!(window.rbAyar && rbAyar.veriTasarruf); }
  function rbGorselHTML(url, alt, sinif) {
    if (rbSaverAktif()) return '<span class="rb-saver ' + (sinif || '') + '" data-saver><button type="button" class="goster-btn" data-goster-url="' + esc(url) + '" data-goster-alt="' + esc(alt || '') + '">Goster</button></span>';
    return '<img class="' + (sinif || '') + '" src="' + esc(url) + '" alt="' + esc(alt || '') + '" loading="lazy" referrerpolicy="no-referrer">';
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-goster-url]');
    if (!b) return;
    var url = b.getAttribute('data-goster-url'), alt = b.getAttribute('data-goster-alt') || '';
    var img = document.createElement('img');
    img.className = 'rb-gosterilen-gorsel'; img.alt = alt; img.loading = 'lazy'; img.referrerPolicy = 'no-referrer';
    img.src = url;
    img.onerror = function () { img.onerror = null; img.src = (rbAyar.temaUrl || '') + '/assets/img/avatar.png'; };
    var yer = b.closest('[data-saver]') || b.parentNode;
    if (yer && yer.parentNode) yer.parentNode.replaceChild(img, yer); else if (b.parentNode) b.replaceWith(img);
  });
  function rbMetinHTML(metin) {
    var m = String(metin == null ? '' : metin);
    var gorseller = [];
    m = m.replace(/!\[([^\]]*)\]\((https?:\/\/[^\s)]+)\)/g, function (es, alt, url) {
      gorseller.push({ alt: alt, url: url });
      return '\x01IMG' + (gorseller.length - 1) + '\x01';
    });
    m = m.replace(/\[img\](https?:\/\/[^\s\[]+)\[\/img\]/gi, function (es, url) {
      gorseller.push({ alt: '', url: url });
      return '\x01IMG' + (gorseller.length - 1) + '\x01';
    });
    m = esc(m);
    m = m.replace(/\[(ses|video)\]\((https?:\/\/[^\s)]+\/rb-mesaj\/u\d+-[a-f0-9]+\.(?:webm|ogg|m4a|mp4))\)/g, function (es, t, url) {
      var e = t === 'ses' ? 'audio' : 'video';
      return '<' + e + ' class="mesaj-medya" controls preload="metadata" playsinline src="' + url + '"></' + e + '>';
    });
    m = m.replace(/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/g, '<a href="$2" target="_blank" rel="noopener nofollow">$1</a>');
    m = m.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');
    m = m.replace(/\*([^*]+)\*/g, '<em>$1</em>');
    m = m.replace(/~~([^~]+)~~/g, '<s>$1</s>');
    m = m.replace(/`([^`]+)`/g, '<code>$1</code>');
    m = m.replace(/^&gt; ?(.*)$/gm, '<blockquote>$1</blockquote>');
    m = m.replace(/\n/g, '<br>');
    gorseller.forEach(function (g, i) {
      var img = rbGorselHTML(g.url, g.alt, 'mesaj-gorsel');
      m = m.split('\x01IMG' + i + '\x01').join(img);
    });
    return m;
  }
  function rbBicimPanelKapat(kok) {
    if (kok) kok.querySelectorAll('.bicim-panel').forEach(function (p) { p.hidden = true; });
  }
  function rbBicimPanelAc(b, girdi, tip) {
    var kok = b.closest('.bicim') || b.parentElement;
    if (!kok) return null;
    rbBicimPanelKapat(kok.parentElement || kok);
    var panel = kok.querySelector('.bicim-panel-' + tip);
    if (!panel) {
      panel = document.createElement('div');
      panel.className = 'bicim-panel bicim-panel-' + tip;
      kok.appendChild(panel);
    }
    panel.hidden = false;
    return panel;
  }
  function rbBicimTikla(b, girdi) {
    if (!girdi) return;
    var s = girdi.selectionStart != null ? girdi.selectionStart : girdi.value.length;
    var f = girdi.selectionEnd != null ? girdi.selectionEnd : s;
    var secili = girdi.value.substring(s, f);
    var isaret = b.getAttribute('data-bicim');
    if (isaret === 'img') {
      var panel = rbBicimPanelAc(b, girdi, 'gorsel');
      if (!panel) return;
      panel.innerHTML = '<div class="panel-satir">' +
        '<input type="url" class="gorsel-url" placeholder="Görselin internet adresi (https://...)" aria-label="Görsel adresi">' +
        '<button type="button" class="dugme gorsel-ekle">Ekle</button>' +
        '<a class="dugme" href="https://www.google.com/search?tbm=isch&q=" target="_blank" rel="noopener">Google’da görsel ara</a>' +
        '</div>' +
        '<p>Görseli Google’da bulup sağ tıklayıp <b>“Görüntü adresini kopyala”</b> de, buraya yapıştırıp <b>Ekle</b>’ye bas. Dosya yüklenmez; görsel bağlantısıyla gösterilir.</p>';
      var urlInput = panel.querySelector('.gorsel-url');
      var ekleBtn = panel.querySelector('.gorsel-ekle');
      function gorselEkle() {
        var url = urlInput.value.trim();
        if (!/^https?:\/\//i.test(url)) { urlInput.focus(); return; }
        var yeni = '![](' + url + ')';
        var suAn = girdi.selectionStart != null ? girdi.selectionStart : girdi.value.length;
        var bitis = girdi.selectionEnd != null ? girdi.selectionEnd : suAn;
        girdi.value = girdi.value.substring(0, suAn) + yeni + girdi.value.substring(bitis);
        girdi.focus();
        girdi.selectionStart = girdi.selectionEnd = suAn + yeni.length;
        panel.hidden = true;
      }
      ekleBtn.addEventListener('click', gorselEkle);
      urlInput.addEventListener('keydown', function (ev) { if (ev.key === 'Enter') { ev.preventDefault(); gorselEkle(); } });
      urlInput.focus();
      return;
    }
    if (isaret === 'emoji') {
      var panel2 = rbBicimPanelAc(b, girdi, 'ikonlar');
      if (!panel2) return;
      if (!panel2.dataset.dolu) {
        panel2.dataset.dolu = '1';
        var liste = document.createElement('div');
        liste.className = 'ikon-listesi';
        RB_IKONLAR.forEach(function (ik) {
          var btn = document.createElement('button');
          btn.type = 'button';
          btn.textContent = ik;
          btn.setAttribute('aria-label', 'İkon ekle: ' + ik);
          btn.addEventListener('click', function () {
            var a = girdi.selectionStart != null ? girdi.selectionStart : girdi.value.length;
            var z = girdi.selectionEnd != null ? girdi.selectionEnd : a;
            girdi.value = girdi.value.substring(0, a) + ik + girdi.value.substring(z);
            girdi.focus();
            girdi.selectionStart = girdi.selectionEnd = a + ik.length;
          });
          liste.appendChild(btn);
        });
        panel2.appendChild(liste);
      }
      return;
    }
    var yeni = '';
    if (isaret === 'link') yeni = '[' + (secili || 'bağlantı metni') + '](https://)';
    else yeni = isaret + (secili || 'metin') + isaret;
    girdi.value = girdi.value.substring(0, s) + yeni + girdi.value.substring(f);
    girdi.focus();
    if (girdi.selectionStart != null) {
      try { girdi.selectionStart = girdi.selectionEnd = s + yeni.length; } catch (e) {}
    }
  }

  /* ---------------- Yıldızlı arka plan (önizlemeyle aynı) ---------------- */
  (function () {
    var cv = el('yildizlar'); if (!cv) return;
    var ctx = cv.getContext('2d'), stars = [], shots = [];
    function size() {
      cv.width = innerWidth; cv.height = innerHeight; stars = [];
      for (var i = 0; i < 70; i++) {
        var d = Math.random();
        stars.push({ x: Math.random() * cv.width, y: Math.random() * cv.height, r: 1.5 + d * 3.5, d: d, ph: Math.random() * 6.28, sp: .008 + Math.random() * .02 });
      }
    }
    size(); addEventListener('resize', size);
    function star(x, y, r, a, s) {
      ctx.save(); ctx.globalAlpha = a; ctx.shadowColor = 'rgba(217,106,127,.9)'; ctx.shadowBlur = 8;
      ctx.fillStyle = s && s.d > .6 ? '#7a1020' : '#d96a7f'; ctx.beginPath();
      for (var i = 0; i < 10; i++) {
        var ang = -Math.PI / 2 + i * Math.PI / 5, rad = i % 2 ? r * .42 : r,
          px = x + Math.cos(ang) * rad, py = y + Math.sin(ang) * rad;
        i ? ctx.lineTo(px, py) : ctx.moveTo(px, py);
      }
      ctx.closePath(); ctx.fill(); ctx.restore();
    }
    function draw() {
      ctx.clearRect(0, 0, cv.width, cv.height);
      stars.forEach(function (s) { s.ph += s.sp; star(s.x, s.y, s.r, (.25 + .75 * s.d) * (.35 + .65 * Math.abs(Math.sin(s.ph))), s); });
      if (shots.length < 2 && Math.random() < .006) {
        var L = Math.random() < .5;
        shots.push({ x: L ? -20 : cv.width + 20, y: Math.random() * cv.height * .6, vx: (L ? 1 : -1) * (.7 + Math.random() * .8), vy: .35 + Math.random() * .5, r: 4 + Math.random() * 4 });
      }
      shots = shots.filter(function (s) { return s.x > -80 && s.x < cv.width + 80 && s.y < cv.height + 80; });
      shots.forEach(function (s) {
        var g = ctx.createLinearGradient(s.x - s.vx * 160, s.y - s.vy * 160, s.x, s.y);
        ['#93c', '#39f', '#3c6', '#fc0', '#f80', '#e33'].forEach(function (c, i) { g.addColorStop(i / 5, c); });
        ctx.save(); ctx.globalAlpha = .85; ctx.strokeStyle = g; ctx.lineWidth = 2.5; ctx.lineCap = 'round';
        ctx.beginPath(); ctx.moveTo(s.x - s.vx * 160, s.y - s.vy * 160); ctx.lineTo(s.x, s.y); ctx.stroke(); ctx.restore();
        star(s.x, s.y, s.r, 1, { d: 1 }); s.x += s.vx; s.y += s.vy;
      });
      requestAnimationFrame(draw);
    }
    draw();
  })();

  /* ---------------- Mobil çekmeceler ve sağ menü akordiyonu ---------------- */
  var sag = el('sagMenu'), perde = el('perde'), profil = el('profilBtn'),
    uyeler = $('.uyeler'), uyeAc = el('uyeAc'),
    mobil = function () { return innerWidth <= 900; };
  function sagAc(a) {
    if (sag) sag.classList.toggle('acik', a);
    if (perde) perde.classList.toggle('acik', a);
    if (profil) profil.setAttribute('aria-expanded', a ? 'true' : 'false');
    if (el('menuBtn')) el('menuBtn').setAttribute('aria-expanded', a ? 'true' : 'false');
  }
  function uyeAcik(a) { if (uyeler) uyeler.classList.toggle('acik', a); }
  function kapatHepsi() { sagAc(false); uyeAcik(false); if (perde) perde.classList.remove('acik'); }
  if (profil) profil.addEventListener('click', function (e) {
    /* Mobilde profil fotografi simgesi hamburger yerine gecer: sag cekmeceyi acar
       (icinde Profilim + Arkadaslar secenekleri var). Masaustunde profil fotografi
       gizli (CSS); gorunse bile dogrudan profile gider. */
    if (window.innerWidth <= 900) {
      e.preventDefault();
      sagAc(!sag.classList.contains('acik'));
    }
  });
  if (perde) perde.addEventListener('click', kapatHepsi);
  $$('[data-ac]').forEach(function (b) {
    b.addEventListener('click', function () {
      var t = el(b.getAttribute('data-ac'));
      if (t) t.classList.toggle('acik');
    });
  });
  $$('.sag a, .sag button').forEach(function (a) {
    if (!a.hasAttribute('data-ac')) a.addEventListener('click', function () { if (mobil()) kapatHepsi(); });
  });

  /* ---------------- Sekmeler (profil / ayarlar) ---------------- */
  function sekmeAc(grup, id) {
    $$('[data-' + grup + ']').forEach(function (x) { x.classList.remove('secili'); });
    var btn = $('[data-' + grup + '="' + id + '"]');
    if (btn) btn.classList.add('secili');
    $$('.ptab, .spane').forEach(function (p) { p.classList.remove('acik'); });
    var panel = el(id);
    if (panel) panel.classList.add('acik');
  }
  window.ptAc = function (id) { sekmeAc('ptab', id); };
  window.stAc = function (id) { sekmeAc('st', id); };
  $$('[data-ptab]').forEach(function (s) {
    s.addEventListener('click', function () { sekmeAc('ptab', s.getAttribute('data-ptab')); });
  });
  $$('#sayfa-ayarlar .sekmeler [data-st]').forEach(function (s) {
    s.addEventListener('click', function () { sekmeAc('st', s.getAttribute('data-st')); });
  });
  $$('[data-ptac]').forEach(function (b) {
    b.addEventListener('click', function () { sekmeAc('ptab', b.getAttribute('data-ptac')); });
  });
  var duzenleBtn = el('duzenleBtn');
  if (duzenleBtn) duzenleBtn.addEventListener('click', function () { sekmeAc('ptab', 'pt-duzenle'); });

  /* ---------------- Üyelik formu (sağ menü, misafir) ---------------- */
  var uyeForm = el('uyeForm');
  function uyelik(kayit, otp) {
    if (!uyeForm) return;
    uyeForm.hidden = false;
    uyeForm.innerHTML = '<h2>' + (kayit ? 'Kayıt ol' : 'Giriş yap') + '</h2><form class="iletisim-form" id="uForm" method="post">' +
      '<select id="uYontem" aria-label="Yöntem"><option value="eposta">E-posta</option><option value="otp"' + (otp ? ' selected' : '') + '>OTP (doğrulama uygulaması)</option></select>' +
      '<input name="ad" placeholder="Kullanıcı adı" aria-label="Kullanıcı adı" autocomplete="username" required>' +
      (otp
        ? '<input type="hidden" name="_rbotp" value="' + esc(rbAyar.otpNonce) + '">' + (kayit ? '' : '<input name="kod" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" placeholder="6 haneli kod" aria-label="6 haneli kod" required><p><a href="' + rbAyar.homeUrl + '?rb_otp=kurtar">Koduma erişemiyorum</a></p>')
        : kayit
        ? '<input name="eposta" type="email" placeholder="E-posta" aria-label="E-posta" required><p>Kayıt olunca e-postana bir doğrulama bağlantısı gönderilir. Bağlantıya dokunarak hesabını doğrularsın; sonra giriş yapabilirsin.</p>' + (rbAyar.guvenlikKayitHtml || '')
        : '<input name="sifre" type="password" placeholder="Şifre" aria-label="Şifre" autocomplete="current-password" required>') +
      '<div class="alt-dugme"><button id="solBtn" type="' + (kayit ? 'submit' : 'button') + '"' + (kayit ? ' class="ana-btn"' : '') + '>Kayıt ol</button>' +
      '<button id="sagBtn" type="' + (kayit ? 'button' : 'submit') + '"' + (kayit ? '' : ' class="ana-btn"') + '>Giriş yap</button></div></form>';
    if (sag) sag.scrollTop = 0;
    var diger = el(kayit ? 'sagBtn' : 'solBtn');
    if (diger) diger.onclick = function () { uyelik(!kayit, otp); };
    el('uYontem').onchange = function () { uyelik(kayit, this.value === 'otp'); };
    if (otp) { el('uForm').action = rbAyar.homeUrl + '?rb_otp=' + (kayit ? 'kayit' : 'giris'); return; }
    var form = el('uForm');
    form.onsubmit = function (e) {
      e.preventDefault();
      if (kayit) {
        post('rb_kayit', { ad: form.ad.value, eposta: form.eposta.value, rb33_registration_answer: form.rb33_registration_answer ? form.rb33_registration_answer.value : '', rb33_registration_website: form.rb33_registration_website ? form.rb33_registration_website.value : '' })
          .then(function (r) { bilgi(r.success ? 'Kayıt' : 'Hata', r.data.mesaj || 'İşlem tamamlandı.'); if (r.success) uyelik(false); })
          .catch(function (err) { bilgi('Hata', 'Kayıt isteği sunucuya ulaşamadı. ' + (err && err.message ? err.message : '') + ' Sayfayı yenileyip tekrar dene; sorun sürerse site yöneticisine haber ver.'); });
      } else {
        location.href = rbAyar.girisUrl || '/wp-login.php';
      }
    };
  }
  if (uyeForm) uyelik(true);

  /* ---------------- Tekli kayit sayfasi formu (/kayit/) ---------------- */
  var tekilKayitForm = el('tekilKayitForm');
  if (tekilKayitForm) tekilKayitForm.addEventListener('submit', function (e) {
    e.preventDefault();
    var btn = el('tekilKayitBtn'), hata = el('tekilKayitHata');
    if (hata) { hata.hidden = true; hata.textContent = ''; }
    if (btn) { btn.disabled = true; btn.textContent = 'Gönderiliyor…'; }
    post('rb_kayit', { ad: tekilKayitForm.ad.value, eposta: tekilKayitForm.eposta.value, rb33_registration_answer: tekilKayitForm.rb33_registration_answer ? tekilKayitForm.rb33_registration_answer.value : '', rb33_registration_website: tekilKayitForm.rb33_registration_website ? tekilKayitForm.rb33_registration_website.value : '' })
      .then(function (r) {
        if (r.success) {
          tekilKayitForm.reset();
          bilgi('Kayıt', r.data.mesaj || 'Kaydın alındı.');
        } else if (hata) {
          hata.textContent = r.data.mesaj || 'Kayıt tamamlanamadı. Bilgilerini kontrol edip tekrar dene.';
          hata.hidden = false;
        }
      })
      .catch(function () {
        if (hata) { hata.textContent = 'Kayıt isteği sunucuya ulaşamadı. Sayfayı yenileyip tekrar dene; sorun sürerse site yöneticisine haber ver.'; hata.hidden = false; }
      })
      .then(function () { if (btn) { btn.disabled = false; btn.textContent = 'Kayıt ol'; } });
  });

  /* ---------------- Onay pencereleri ve hesap işlemleri ---------------- */
  var onaylar = {
    dondur: ['Hesabını dondurmak üzeresin', 'Profilin ve paylaşımların gizlenir. Hesabın silinmez, tekrar giriş yaparak açabilirsin. Yanlışlıkla bastıysan Vazgeç’e dokun.', 'Evet, dondur'],
    sil: ['Hesabını kalıcı olarak silmek üzeresin', 'Profilin, mesajların ve verilerin silinir. Bu işlem geri alınamaz. Ara vermek istiyorsan hesabını dondurabilirsin. Devam etmek için aşağıya SİL yaz.', 'Kalıcı olarak sil'],
    sifre: ['Şifren değişsin mi?', 'Onaylarsan e-postana bilgilendirme gönderilir.', 'Evet, değiştir'],
    eposta: ['E-postan değişsin mi?', 'Onaylarsan mevcut adresine doğrulama bilgisi gönderilir.', 'Evet, değiştir']
  };
  function onaySor(islem, sonra) {
    var d = el('pencere'); if (!d) return;
    var o = onaylar[islem]; if (!o) return;
    d.innerHTML = '<h2 id="pBaslik">' + esc(o[0]) + '</h2><p>' + esc(o[1]) + '</p>' +
      (islem === 'sil' ? '<div class="iletisim-form"><input id="silYazi" aria-label="SİL yaz" autocomplete="off"></div>' : '') +
      '<div class="alt-dugme"><button type="button" data-kapat autofocus>Vazgeç</button><button type="button" class="ana-btn" id="onayla">' + esc(o[2]) + '</button></div>';
    if (!d.open) d.showModal();
    el('onayla').onclick = function () {
      if (islem === 'sil' && el('silYazi').value.trim().toLocaleUpperCase('tr') !== 'SİL') { el('silYazi').focus(); return; }
      d.close();
      if (sonra) sonra();
    };
  }
  document.addEventListener('click', function (e) {
    var t = e.target.closest('[data-onay]');
    if (!t) return;
    var islem = t.getAttribute('data-onay');
    if (islem === 'dondur') {
      onaySor('dondur', function () {
        post('rb_hesap_dondur', {}).then(function (r) {
          bilgi('Hesap', r.data && r.data.mesaj ? r.data.mesaj : 'Hesabın donduruldu.');
          if (r.success) setTimeout(function () { location.href = '/'; }, 1200);
        });
      });
    } else if (islem === 'sil') {
      onaySor('sil', function () {
        post('rb_hesap_sil', {}).then(function (r) {
          bilgi('Hesap', r.data && r.data.mesaj ? r.data.mesaj : 'Hesabın silindi.');
          if (r.success) setTimeout(function () { location.href = '/'; }, 1200);
        });
      });
    }
  });

  /* ---------------- Ayarlar formları ---------------- */
  var sifreForm = el('sifreForm');
  if (sifreForm) sifreForm.addEventListener('submit', function (e) {
    e.preventDefault();
    onaySor('sifre', function () {
      post('rb_sifre_degistir', { mevcut: sifreForm.mevcut.value, yeni: sifreForm.yeni.value })
        .then(function (r) { bilgi(r.success ? 'Şifre' : 'Hata', r.data.mesaj || ''); sifreForm.reset(); });
    });
  });
  var epostaForm = el('epostaForm');
  if (epostaForm) epostaForm.addEventListener('submit', function (e) {
    e.preventDefault();
    onaySor('eposta', function () {
      post('rb_eposta_degistir', { eposta: epostaForm.eposta.value, sifre: epostaForm.sifre.value })
        .then(function (r) { bilgi(r.success ? 'E-posta' : 'Hata', r.data.mesaj || ''); epostaForm.reset(); });
    });
  });
  var ekForm = el('ekEpostaForm');
  if (ekForm) {
    var ekGonder = function (islem, adres) {
      post(islem, { eposta: adres, sifre: ekForm.sifre.value }).then(function (r) {
        bilgi(r.success ? 'E-posta' : 'Hata', (r.data && r.data.mesaj) || '');
        if (!r.success) return;
        ekForm.reset();
        if (islem !== 'rb_ek_ekle') setTimeout(function () { var a = new URL(location.href); a.searchParams.set('sekme', 'eposta'); location.href = a.href; }, 1200);
      });
    };
    ekForm.addEventListener('submit', function (e) {
      e.preventDefault();
      ekGonder('rb_ek_ekle', ekForm.eposta.value);
    });
    document.addEventListener('click', function (e) {
      var b = e.target.closest('[data-ek]');
      if (!b) return;
      if (!ekForm.sifre.value) { ekForm.sifre.focus(); bilgi('E-posta', 'Önce şifreni yaz.'); return; }
      ekGonder(b.getAttribute('data-ek'), b.getAttribute('data-adres'));
    });
  }
  var unuttumForm = el('unuttumForm');
  if (unuttumForm) unuttumForm.addEventListener('submit', function (e) {
    e.preventDefault();
    post('rb_sifre_sifirla', { eposta: unuttumForm.eposta.value })
      .then(function (r) { bilgi('Şifre sıfırlama', r.data.mesaj || ''); unuttumForm.reset(); });
  });
  var sifreBelirleForm = el('sifreBelirleForm');
  if (sifreBelirleForm) sifreBelirleForm.addEventListener('submit', function (e) {
    e.preventDefault();
    post('rb_sifre_belirle', { token: sifreBelirleForm.token.value, sifre1: sifreBelirleForm.sifre1.value, sifre2: sifreBelirleForm.sifre2.value })
      .then(function (r) { bilgi(r.success ? 'Şifre' : 'Hata', r.data.mesaj || ''); if (r.success) sifreBelirleForm.reset(); });
  });

  /* ---------------- Profil formu ve fotoğraf ---------------- */
  var profilForm = el('profilForm');
  if (profilForm) profilForm.addEventListener('submit', function (e) {
    e.preventDefault();
    post('rb_profil_kaydet', {
      gorunen_ad: profilForm.gorunen_ad.value,
      hakkinda: profilForm.hakkinda.value,
      dogum: profilForm.dogum ? profilForm.dogum.value : '',
      sehir: profilForm.sehir ? profilForm.sehir.value : '',
      meslek: profilForm.meslek ? profilForm.meslek.value : '',
      web: profilForm.web ? profilForm.web.value : ''
    })
      .then(function (r) { bilgi(r.success ? 'Profil' : 'Hata', r.data.mesaj || 'Profilin kaydedildi.'); if (r.success) location.reload(); });
  });
  var avatarForm = el('avatarForm');
  if (avatarForm) {
    var dosya = el('avatarDosya'), kirpma = el('avatarKirpma'), kutu = el('avatarKutu'),
      oniz = el('avatarOnizleme'), zoom = el('avatarZoom'),
      kaydetBtn = el('avatarKaydet'), vazgecBtn = el('avatarVazgec'),
      hamImg = new Image(), konum = { x: 0, y: 0 }, surukle = null;
    // Fotoğraf önce kare alana %100 sığdırılır (cover). Zoom bu sığdırılmış
    // hâlin üzerinden en fazla 2,5 kat yakınlaştırır; böylece buruna kadar
    // devasa zoom oluşmaz. Konum, fotoğrafın kutuyu tam kaplayacağı
    // aralıkta tutulur; boşluk kalmaz, fotoğraf kutudan taşmaz.
    function kirpTemel() {
      var kw = kutu.clientWidth || 220, kh = kutu.clientHeight || 220;
      var olcek = Math.max(kw / hamImg.naturalWidth, kh / hamImg.naturalHeight);
      return { kw: kw, kh: kh, w: hamImg.naturalWidth * olcek, h: hamImg.naturalHeight * olcek };
    }
    function kirpCiz() {
      if (!oniz || !hamImg.naturalWidth) return;
      var t = kirpTemel();
      var z = parseFloat(zoom ? zoom.value : 1) || 1;
      var w = t.w * z, h = t.h * z;
      konum.x = Math.min(0, Math.max(t.kw - w, konum.x));
      konum.y = Math.min(0, Math.max(t.kh - h, konum.y));
      oniz.style.width = w + 'px'; oniz.style.height = h + 'px';
      oniz.style.left = konum.x + 'px'; oniz.style.top = konum.y + 'px';
    }
    function kirpKanvas() {
      var cv = document.createElement('canvas'); cv.width = 512; cv.height = 512;
      var c = cv.getContext('2d'), t = kirpTemel(), z = parseFloat(zoom ? zoom.value : 1) || 1;
      var w = t.w * z, h = t.h * z;
      var olcek = 512 / t.kw;
      c.drawImage(hamImg, konum.x * olcek, konum.y * olcek, w * olcek, h * olcek);
      return cv.toDataURL('image/jpeg', 0.85);
    }
    if (dosya) dosya.addEventListener('change', function () {
      var f = dosya.files && dosya.files[0]; if (!f) return;
      if (f.size > 10 * 1024 * 1024) { bilgi('Hata', 'Dosya çok büyük (en fazla 10 MB).'); return; }
      var url = URL.createObjectURL(f);
      hamImg.onload = function () {
        if (kirpma) kirpma.hidden = false;
        var t = kirpTemel();
        konum = { x: (t.kw - t.w) / 2, y: (t.kh - t.h) / 2 };
        if (zoom) zoom.value = 1;
        kirpCiz();
      };
      hamImg.src = url;
      if (oniz) oniz.src = url;
    });
    if (zoom) zoom.addEventListener('input', kirpCiz);
    if (kutu) {
      kutu.addEventListener('pointerdown', function (e) { surukle = { x: e.clientX - konum.x, y: e.clientY - konum.y }; kutu.setPointerCapture(e.pointerId); });
      kutu.addEventListener('pointermove', function (e) {
        if (!surukle) return;
        konum.x = e.clientX - surukle.x; konum.y = e.clientY - surukle.y; kirpCiz();
      });
      kutu.addEventListener('pointerup', function () { surukle = null; });
    }
    if (kaydetBtn) kaydetBtn.addEventListener('click', function () {
      post('rb_avatar_kirp_kaydet', { gorsel: kirpKanvas() })
        .then(function (r) { bilgi(r.success ? 'Fotoğraf' : 'Hata', r.data.mesaj || 'Fotoğraf güncellendi.'); if (r.success) setTimeout(function () { location.reload(); }, 800); });
    });
    if (vazgecBtn) vazgecBtn.addEventListener('click', function () {
      if (kirpma) kirpma.hidden = true;
      if (dosya) dosya.value = '';
      hamImg.src = '';
    });
    avatarForm.addEventListener('submit', function (e) { e.preventDefault(); });
  }

  /* ---------------- Tercih / arkadaş ekleme formları ---------------- */
  function tercihFormBagla(id, alanlar) {
    var f = el(id); if (!f) return;
    /* Otomatik kaydetme: tik/select degisince aninda kaydedilir, ayrica kaydet butonu yoktur. */
    var not = f.querySelector('.otomatik-not');
    if (!not) { not = document.createElement('small'); not.className = 'otomatik-not'; f.appendChild(not); }
    var zaman = null;
    function kaydet() {
      var v = {};
      alanlar.forEach(function (k) {
        var inp = f.querySelector('[name="' + k + '"]');
        if (!inp) return;
        if (inp.type === 'checkbox') v[k] = inp.checked ? 1 : 0;
        else v[k] = inp.value;
      });
      post('rb_tercih_kaydet', v).then(function (r) {
        not.textContent = r.success ? 'Kaydedildi ✓' : (r.data.mesaj || 'Kaydedilemedi.');
        not.style.color = r.success ? 'var(--cevrimici, #3f8f5f)' : 'var(--vurgu)';
        clearTimeout(zaman);
        zaman = setTimeout(function () { not.textContent = ''; }, 2500);
      });
    }
    f.addEventListener('change', kaydet);
    f.addEventListener('submit', function (e) { e.preventDefault(); kaydet(); });
  }
  tercihFormBagla('tercihForm', ['arkadas_kim', 'mesaj_kim', 'takip_kim']);
  tercihFormBagla('gizlilikForm', ['arkadas_kim', 'mesaj_kim', 'takip_kim']);
  tercihFormBagla('bildirimForm', ['b_arkadas', 'b_mesaj', 'b_canli', 'b_video', 'b_yorum', 'b_ses']);
  tercihFormBagla('veriForm', ['veri_tasarruf']);
  var arkadasEkleForm = el('arkadasEkleForm');
  if (arkadasEkleForm) arkadasEkleForm.addEventListener('submit', function (e) {
    e.preventDefault();
    post('rb_arkadas_ara', { kullanici: arkadasEkleForm.kullanici.value.trim() })
      .then(function (r) { bilgi(r.success ? 'Arkadaşlık' : 'Hata', r.data.mesaj || 'İşlem tamamlandı.'); if (r.success) arkadasEkleForm.reset(); });
  });
  /* Arkadaşlar bölümünde kullanıcı adıyla canlı üye arama */
  var araInput = el('arkadasAraInput'), araSonuc = el('arkadasAraSonuc'), araZaman = null;
  if (araInput && araSonuc) {
    araInput.addEventListener('input', function () {
      clearTimeout(araZaman);
      var q = araInput.value.trim();
      if (q.length < 2) { araSonuc.innerHTML = ''; return; }
      araZaman = setTimeout(function () {
        post('rb_uye_ara', { kullanici: q }).then(function (r) {
          if (!r.success) { araSonuc.innerHTML = ''; return; }
          var liste = r.data.sonuclar || [];
          if (!liste.length) { araSonuc.innerHTML = '<div class="ozellik-satir"><div>Üye bulunamadı<small>Farklı bir kullanıcı adı dene</small></div></div>'; return; }
          araSonuc.innerHTML = liste.map(function (u) {
            return '<div class="ozellik-satir"><div style="display:flex;gap:8px;align-items:center">' +
              (u.avatar ? '<img src="' + esc(u.avatar) + '" alt="" width="32" height="32" style="object-fit:cover" onerror="this.onerror=null;this.src=\'' + rbAyar.homeUrl + 'wp-content/themes/galaxy-bordo/assets/img/avatar.png\'">' : '') +
              '<div><b style="font-weight:500">' + esc(u.gorunen) + '</b> <small>Seviye ' + u.seviye + ' · ' + esc(u.rol.ad) + '</small><small>@' + esc(u.kadi) + ' · ' + (u.cevrimici ? 'Çevrimiçi' : 'Çevrimdışı') + '</small></div></div>' +
              '<div class="dugmeler"><button class="ikon-yalin dugme-ikon" type="button" data-arkadas-islem="ekle" data-user-id="' + u.id + '" aria-label="Arkadaş ekle" title="Arkadaş ekle"><svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/></svg></button>' +
              '<button class="ikon-yalin dugme-ikon" type="button" data-takip="' + u.id + '" aria-label="Takip et" title="Takip et"><svg viewBox="0 0 24 24"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M13.7 21a2 2 0 0 1-3.4 0"/></svg></button>' +
              '</div></div>';
          }).join('');
        });
      }, 350);
    });
  }
  /* Bildirimler sayfası: Tümünü temizle */
  var temizleBtn = el('bildirimTemizleBtn');
  if (temizleBtn) temizleBtn.addEventListener('click', function () {
    post('rb_bildirim_temizle', {}).then(function (r) {
      bilgi('Bildirimler', r.data.mesaj || 'Tüm bildirimler temizlendi.');
      if (r.success) setTimeout(function () { location.reload(); }, 700);
    });
  });

  /* ---------------- Çevrimiçi durumu düğmesi ---------------- */
  var durumBtn = el('durumBtn'), durumIc = el('durumIc'), durumYazi = el('durumYazi');
  var gizlen = false;
  function durumGuncelle() {
    if (durumYazi) durumYazi.textContent = gizlen ? 'Çevrimdışı' : 'Çevrimiçi';
    [durumIc, el('durumNokta'), el('yaziNokta')].forEach(function (n) {
      if (n) n.classList.toggle('cevrimdisi', gizlen);
    });
    var yz = el('yaziDurum');
    if (yz) yz.textContent = gizlen ? 'Aktif değil' : 'Aktif';
  }
  if (durumBtn) durumBtn.addEventListener('click', function () {
    gizlen = !gizlen;
    durumGuncelle();
    post('rb_durum', { gizlen: gizlen ? 1 : 0 });
  });

  /* ---------------- Yazı boyutu (A+ / A-) ---------------- */
  var icerik = el('icerik'), boyut = 16;
  var buyut = el('buyut'), kucult = el('kucult');
  if (buyut) buyut.addEventListener('click', function () { boyut = Math.min(24, boyut + 2); if (icerik) icerik.style.fontSize = boyut + 'px'; });
  if (kucult) kucult.addEventListener('click', function () { boyut = Math.max(12, boyut - 2); if (icerik) icerik.style.fontSize = boyut + 'px'; });

  /* ---------------- Yazı beğeni ---------------- */
  var begenBtn = el('begenBtn');
  if (begenBtn) begenBtn.addEventListener('click', function () {
    post('rb_yazi_begen', { post_id: begenBtn.getAttribute('data-post-id') })
      .then(function (r) {
        if (!r.success) return;
        begenBtn.setAttribute('aria-pressed', r.data.begenecek ? 'true' : 'false');
        var s = el('begenSayi'); if (s) s.textContent = r.data.sayi;
      });
  });

  /* ---------------- Paylaş ve listeye ekle ---------------- */
  $$('[data-paylas]').forEach(function (b) {
    b.addEventListener('click', function () {
      var url = b.getAttribute('data-paylas');
      if (navigator.share) navigator.share({ url: url }).catch(function () {});
      else if (navigator.clipboard) { navigator.clipboard.writeText(url); bilgi('Paylaş', 'Bağlantı kopyalandı.'); }
    });
  });
  /* ---------------- Geçici okuma listesi (sol kenar sekmesi; sekme kapanınca ya da temizlenince silinir) ---------------- */
  var OKU_KEY = 'rb_okuma_liste', OKU_AC = 'rb_okuma_ac';
  function okumaListe() { try { return JSON.parse(sessionStorage.getItem(OKU_KEY) || '[]'); } catch (e) { return []; } }
  function okumaKaydet(l) { sessionStorage.setItem(OKU_KEY, JSON.stringify(l)); }
  function okumaYuzde(id) { return Number(sessionStorage.getItem('rb_oku_' + id) || 0); }
  function okumaGoruldu(id) { return sessionStorage.getItem('rb_gor_' + id) === '1'; }
  function okumaAcik() { return sessionStorage.getItem(OKU_AC) === '1'; }
  function okumaSayfaId() { var f = el('yorumForm'); var i = f && f.querySelector('input[name="comment_post_ID"]'); return i ? String(i.value) : ''; }
  function okumaRenk(y) {
    /* 0 gri, 100 yeşil, arası altından yeşile geçiş */
    if (y <= 0) return '#9a9a9a';
    if (y >= 100) return '#3f8f5f';
    var t = y / 100, a = [201, 162, 74], b = [63, 143, 95];
    return 'rgb(' + Math.round(a[0] + (b[0] - a[0]) * t) + ',' + Math.round(a[1] + (b[1] - a[1]) * t) + ',' + Math.round(a[2] + (b[2] - a[2]) * t) + ')';
  }
  function okumaTikDurumu(x) { var y = okumaYuzde(x.id); return x.tik === undefined ? y >= 100 : !!x.tik; }
  function okumaCiz() {
    var l = okumaListe(), p = el('okumaPanel');
    if (!l.length) { if (p) p.parentNode.removeChild(p); return; }
    if (!p) { p = document.createElement('aside'); p.id = 'okumaPanel'; document.body.appendChild(p); p.addEventListener('click', okumaTikla); }
    var aktif = okumaSayfaId(), i = l.findIndex(function (x) { return x.id === aktif; });
    var onceki = i > 0 ? l[i - 1] : null, sonraki = i === -1 ? l[0] : (i < l.length - 1 ? l[i + 1] : null);
    var acik = okumaAcik();
    p.className = 'okuma-panel' + (acik ? ' acik' : '');
    var satirlar = l.map(function (x, k) {
      var y = okumaYuzde(x.id), g = okumaGoruldu(x.id), tik = okumaTikDurumu(x);
      return '<li class="okuma-satir" draggable="true" data-id="' + x.id + '">' +
        '<span class="okuma-tut" title="Sürükle">⠿</span>' +
        '<a href="' + x.url + '">' + (k + 1) + '. ' + x.baslik.replace(/[<>&]/g, '') + '</a>' +
        '<span class="okuma-goz' + (g ? ' tam' : '') + '" title="' + (g ? 'Görüldü' : 'Görülmedi') + '"><svg viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg></span>' +
        '<span class="okuma-yuzde" style="background:' + okumaRenk(y) + '">%' + y + '</span>' +
        '<button type="button" class="okuma-tik' + (tik ? ' on' : '') + '" data-oku="tik" data-id="' + x.id + '" aria-label="Okundu işareti" title="Okundu işareti">✓</button>' +
        '<button type="button" class="okuma-sil" data-oku="sil" data-id="' + x.id + '" aria-label="Listeden çıkar">×</button></li>';
    }).join('');
    p.innerHTML =
      '<button type="button" class="okuma-sekme" data-oku="ac" aria-expanded="' + acik + '" aria-label="Okuma listesini aç/kapat" title="Okuma listesi">' +
        '<svg viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg><span>' + l.length + '</span></button>' +
      '<div class="okuma-govde">' +
        '<div class="okuma-ust"><button type="button" data-oku="onceki"' + (onceki ? '' : ' disabled') + ' aria-label="Önceki">‹</button>' +
        '<b>Okuma listesi (' + l.length + ')</b>' +
        '<button type="button" data-oku="sonraki"' + (sonraki ? '' : ' disabled') + ' aria-label="Sonraki">›</button>' +
        '<button type="button" data-oku="temizle" aria-label="Listeyi temizle" title="Listeyi temizle">🗑</button></div>' +
        '<ol class="okuma-liste">' + satirlar + '</ol></div>';
    p.dataset.onceki = onceki ? onceki.url : ''; p.dataset.sonraki = sonraki ? sonraki.url : '';
  }
  function okumaTikla(e) {
    var b = e.target.closest('[data-oku]'); if (!b) return;
    var islem = b.getAttribute('data-oku'), l = okumaListe(), id = b.getAttribute('data-id');
    if (islem === 'ac') { sessionStorage.setItem(OKU_AC, okumaAcik() ? '0' : '1'); okumaCiz(); }
    else if (islem === 'temizle') { okumaKaydet([]); sessionStorage.setItem(OKU_AC, '0'); okumaCiz(); }
    else if (islem === 'onceki' && e.currentTarget.dataset.onceki) location.href = e.currentTarget.dataset.onceki;
    else if (islem === 'sonraki' && e.currentTarget.dataset.sonraki) location.href = e.currentTarget.dataset.sonraki;
    else if (islem === 'sil') { okumaKaydet(l.filter(function (x) { return x.id !== id; })); okumaCiz(); }
    else if (islem === 'tik') {
      l.forEach(function (x) { if (x.id === id) x.tik = !okumaTikDurumu(x); });
      okumaKaydet(l); okumaCiz();
    }
  }
  /* Sürükle-bırak ile sıralama */
  document.addEventListener('dragstart', function (e) {
    var satir = e.target.closest && e.target.closest('.okuma-satir'); if (!satir) return;
    e.dataTransfer.setData('text/plain', satir.getAttribute('data-id'));
  });
  document.addEventListener('dragover', function (e) { if (e.target.closest && e.target.closest('.okuma-satir')) e.preventDefault(); });
  document.addEventListener('drop', function (e) {
    var hedef = e.target.closest && e.target.closest('.okuma-satir'); if (!hedef) return;
    e.preventDefault();
    var kaynakId = e.dataTransfer.getData('text/plain'), hedefId = hedef.getAttribute('data-id');
    if (kaynakId === hedefId) return;
    var l = okumaListe(), k = l.findIndex(function (x) { return x.id === kaynakId; }), h = l.findIndex(function (x) { return x.id === hedefId; });
    if (k < 0 || h < 0) return;
    var tasinan = l.splice(k, 1)[0]; l.splice(h, 0, tasinan);
    okumaKaydet(l); okumaCiz();
  });
  function okumaButonGuncelle() {
    var l = okumaListe();
    $$('[data-liste-ekle]').forEach(function (b) {
      var id = b.getAttribute('data-liste-ekle');
      var varmi = l.some(function (x) { return x.id === id; });
      b.classList.toggle('tik-on', varmi);
      b.textContent = varmi ? '✓' : '+';
      b.setAttribute('aria-pressed', varmi ? 'true' : 'false');
      b.setAttribute('aria-label', varmi ? 'Listeden çıkar' : 'Listeye ekle');
      b.title = varmi ? 'Listeden çıkar' : 'Listeye ekle';
    });
    /* Konu kartlarinda goruldu gozu + okuma yuzdesi */
    $$('.kart').forEach(function (kart) {
      var b = kart.querySelector('[data-liste-ekle]');
      var isaret = kart.querySelector('.kart-oku-isaret');
      if (!b) return;
      var id = b.getAttribute('data-liste-ekle');
      var y = okumaYuzde(id), g = okumaGoruldu(id);
      if (!g && y <= 0) { if (isaret) isaret.remove(); return; }
      if (!isaret) {
        isaret = document.createElement('span');
        isaret.className = 'kart-oku-isaret';
        var baslik = kart.querySelector('h2');
        if (baslik) baslik.appendChild(isaret);
      }
      isaret.innerHTML = '<span class="okuma-goz' + (g ? ' tam' : '') + '"><svg viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg></span>' +
        '<span class="okuma-yuzde" style="background:' + okumaRenk(y) + '">%' + y + '</span>';
    });
  }
  $$('[data-liste-ekle]').forEach(function (b) {
    b.addEventListener('click', function () {
      /* Sessiz toggle: uyari popup'i YOK. Tik = listede, tekrar bas = listeden cikar.
         Ekleme arka planda yapilir; panel goze sokulmaz, sag kenardaki tutamacta sayi artar. */
      var kart = b.closest('.kart'), a = kart && kart.querySelector('h2 a');
      if (!a) return;
      var id = b.getAttribute('data-liste-ekle'), l = okumaListe();
      if (l.some(function (x) { return x.id === id; })) {
        l = l.filter(function (x) { return x.id !== id; });
      } else {
        l.push({ id: id, url: a.href, baslik: a.textContent.trim() });
      }
      okumaKaydet(l);
      okumaCiz();
      okumaButonGuncelle();
    });
  });

  /* Yazı sayfasında okuma yüzdesi ve görüldü işareti */
  var oku_icerik = el('icerik'), oku_id = okumaSayfaId();
  if (oku_icerik && oku_id) {
    sessionStorage.setItem('rb_gor_' + oku_id, '1');
    var yorumNot = document.createElement('p');
    yorumNot.id = 'yorumKilitNot'; yorumNot.className = 'yorum-bos';
    if (el('yorumForm')) el('yorumForm').parentNode.insertBefore(yorumNot, el('yorumForm'));
    var okumaGuncelle = function () {
      var top = oku_icerik.getBoundingClientRect().top + window.pageYOffset;
      var h = oku_icerik.offsetHeight || 1;
      var pct = Math.round(((window.pageYOffset + window.innerHeight) - top) / h * 100);
      if (pct > 99) pct = 100; if (pct < 0) pct = 0;
      if (pct > okumaYuzde(oku_id)) sessionStorage.setItem('rb_oku_' + oku_id, String(pct));
      var y = okumaYuzde(oku_id), f = el('yorumForm');
      if (f) {
        if (y >= 100) { f.style.display = ''; yorumNot.style.display = 'none'; }
        else { f.style.display = 'none'; yorumNot.style.display = ''; yorumNot.textContent = 'Yorum yapabilmek için bu yazıyı %100 okumanız gerekmektedir. Şu an: %' + y; }
      }
      var l = okumaListe(), k = l.findIndex(function (x) { return x.id === oku_id; });
      if (k > -1 && (l[k].okunma !== y || l[k].gor !== okumaGoruldu(oku_id))) { l[k].okunma = y; l[k].gor = okumaGoruldu(oku_id); okumaKaydet(l); okumaCiz(); okumaButonGuncelle(); }
    };
    window.addEventListener('scroll', okumaGuncelle, { passive: true });
    okumaGuncelle();
  }
  okumaCiz();
  okumaButonGuncelle();

  /* ---------------- Misafir yorum formu: gönder yalnızca ad, geçerli e-posta ve yorum doluyken açılır ---------------- */
  var mf = el('misafirForm');
  if (mf) {
    var mfAd = mf.elements.author, mfEp = mf.elements.email, mfYo = mf.elements.comment,
      mfBtn = mf.querySelector('button[type=submit]');
    var mfKontrol = function () {
      var adOk = mfAd.value.trim().length >= 2;
      var epOk = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(mfEp.value.trim());
      var yorumOk = mfYo.value.trim().length > 0;
      mfBtn.disabled = !(adOk && epOk && yorumOk);
    };
    [mfAd, mfEp, mfYo].forEach(function (i) { i.addEventListener('input', mfKontrol); });
    mf.addEventListener('submit', function (e) {
      if (mfBtn.disabled) { e.preventDefault(); return; }
      mfBtn.disabled = true;
    });
    mfKontrol();
  }

  /* ---------------- Yorum işlemleri ---------------- */
  var yorumListe = el('yorumListe'), yorumForm = el('yorumForm');
  function yorumEylemKapat(y, btn) {
    y.querySelectorAll('[data-y="duzenle"]').forEach(function (d) { d.setAttribute('aria-pressed', 'false'); });
    var p = y.querySelector('.yorum-balon p');
    if (p) p.contentEditable = 'false';
  }
  if (yorumListe) yorumListe.addEventListener('click', function (e) {
    var b = e.target.closest('[data-y]'); if (!b) return;
    var y = b.closest('.yorum'), t = b.getAttribute('data-y');
    if (t === 'begen') {
      post('rb_yorum_begen', { comment_id: b.getAttribute('data-comment-id') }).then(function (r) {
        if (!r.success) return;
        b.setAttribute('aria-pressed', r.data.begenecek ? 'true' : 'false');
        var s = b.querySelector('span'); if (s) s.textContent = r.data.sayi;
      });
    } else if (t === 'yanit') {
      var form = yorumForm ? yorumForm.cloneNode(true) : null;
      if (!form) return;
      var kap = y.nextElementSibling;
      if (!kap || !kap.classList.contains('yanitlar')) {
        kap = document.createElement('div'); kap.className = 'yanitlar'; y.after(kap);
      }
      kap.querySelectorAll('form').forEach(function (f) { f.remove(); });
      form.id = ''; form.querySelector('textarea').value = '';
      form.querySelector('#comment_parent').value = y.getAttribute('data-comment-id') || '0';
      kap.append(form);
      form.querySelector('textarea').focus();
    } else if (t === 'sikayet') {
      post('rb_sikayet', { tip: 'yorum', id: y.getAttribute('data-comment-id') })
        .then(function (r) { bilgi('Şikayet', r.data.mesaj || 'Şikayetin yetkililere bildirildi.'); b.setAttribute('aria-pressed', 'true'); });
    } else if (t === 'duzenle') {
      var p = y.querySelector('.yorum-balon p');
      var ac = p.contentEditable !== 'true';
      p.contentEditable = ac ? 'true' : 'false';
      b.setAttribute('aria-pressed', ac ? 'true' : 'false');
      if (ac) p.focus();
    } else if (t === 'sil') {
      if (b.classList.contains('emin')) {
        bilgi('Sil', 'Yorum silme WordPress panelinden yapılır. Yorum işaretlendi.');
        b.classList.remove('emin');
      } else {
        b.classList.add('emin'); b.append(' Silinsin mi?');
        setTimeout(function () { b.classList.remove('emin'); if (b.lastChild && b.lastChild.nodeType === 3) b.lastChild.remove(); }, 3000);
      }
    }
  });
  if (yorumForm) yorumForm.addEventListener('submit', function (e) {
    e.preventDefault();
    var fd = new FormData(yorumForm);
    fetch(yorumForm.action, { method: 'POST', credentials: 'same-origin', body: fd })
      .then(function () { bilgi('Yorum', 'Yorumun gönderildi. Onay bekliyorsa yönetici onayından sonra görünür.'); yorumForm.reset(); })
      .catch(function () { bilgi('Hata', 'Yorum gönderilemedi.'); });
  });

  /* ---------------- Arkadaşlık isteğini / arkadaşlığı iptal (onaylı) ---------------- */
  document.addEventListener('click', function (e) {
    var c = e.target.closest('[data-arkadas-iptal]');
    if (!c) return;
    if (!window.confirm(c.getAttribute('data-onay') || 'Emin misin?')) return;
    post('rb_arkadas', { islem: 'iptal', user_id: c.getAttribute('data-arkadas-iptal') })
      .then(function (r) { bilgi('Arkadaşlık', r.data && r.data.mesaj ? r.data.mesaj : 'İşlem tamamlandı.'); if (r.success) setTimeout(function () { location.reload(); }, 900); });
  });

  /* ---------------- Dondurulmuş hesap: açma onayı ---------------- */
  document.addEventListener('click', function (e) {
    var d = e.target.closest('[data-dondurma-islem="ac"]');
    if (!d) return;
    d.disabled = true;
    post('rb_hesap_ac', {}).then(function (r) {
      if (r.success) location.reload();
      else { d.disabled = false; bilgi('Hesap', r.data && r.data.mesaj ? r.data.mesaj : 'Hesap açılamadı.'); }
    }).catch(function () { d.disabled = false; bilgi('Hesap', 'Sunucuya ulaşılamadı. Tekrar dene.'); });
  });

  /* ---------------- Arkadaşlık / engel / bildirim ---------------- */
  document.addEventListener('click', function (e) {
    var ark = e.target.closest('[data-arkadas-islem]');
    if (ark) {
      if (ark.getAttribute('data-arkadas-islem') === 'ekle' && !window.confirm('Bu kişiye arkadaşlık isteği göndermek istiyor musun?')) return;
      post('rb_arkadas', { islem: ark.getAttribute('data-arkadas-islem'), user_id: ark.getAttribute('data-user-id') })
        .then(function (r) { bilgi('Arkadaşlık', r.data.mesaj || 'İşlem tamamlandı.'); if (r.success) setTimeout(function () { location.reload(); }, 900); });
      return;
    }
    var takip = e.target.closest('[data-takip]');
    if (takip) {
      post('rb_takip', { user_id: takip.getAttribute('data-takip') })
        .then(function (r) { bilgi('Takip', r.data.mesaj || 'İşlem tamamlandı.'); if (r.success) setTimeout(function () { location.reload(); }, 900); });
      return;
    }
    var eng = e.target.closest('[data-engel-islem]');
    if (eng) {
      post('rb_engel', { islem: eng.getAttribute('data-engel-islem'), user_id: eng.getAttribute('data-user-id') })
        .then(function (r) { bilgi('Engel', r.data.mesaj || 'İşlem tamamlandı.'); if (r.success) setTimeout(function () { location.reload(); }, 900); });
      return;
    }
    var sik = e.target.closest('[data-sikayet]');
    if (sik) {
      post('rb_sikayet', { tip: sik.getAttribute('data-sikayet'), id: sik.getAttribute('data-id') })
        .then(function (r) { bilgi('Şikayet', r.data.mesaj || 'Şikayetin yetkililere bildirildi.'); });
      return;
    }
    var adm = e.target.closest('[data-admin-islem]');
    if (adm) {
      post('rb_admin', { islem: adm.getAttribute('data-admin-islem'), user_id: adm.getAttribute('data-user-id') || 0, deger: adm.getAttribute('data-deger') || '' })
        .then(function (r) { bilgi('Yönetim', r.data.mesaj || 'İşlem tamamlandı.'); if (r.success) setTimeout(function () { location.reload(); }, 900); });
      return;
    }
    var ceza = e.target.closest('[data-ceza]');
    if (ceza) {
      var tip = ceza.getAttribute('data-ceza');
      var sure = tip === 'sustur' ? prompt('Kaç dakika susturulsun?', '10') : '';
      post('rb_admin', { islem: tip, user_id: 0, deger: sure || '' })
        .then(function (r) { bilgi('Ceza', r.data.mesaj || 'İşlem tamamlandı.'); });
      return;
    }
    var bakim = e.target.closest('[data-bakim]');
    if (bakim) {
      post('rb_admin', { islem: 'bakim' }).then(function (r) {
        bilgi('Bakım modu', r.success ? (r.data.aktif ? 'Bakım modu açıldı.' : 'Bakım modu kapatıldı.') : (r.data.mesaj || 'Hata'));
      });
      return;
    }
    var yeniUyeler = e.target.closest('[data-yeni-uyeler]');
    if (yeniUyeler) {
      post('rb_uye_listesi', {}).then(function (r) {
        if (r.success) bilgi('Yeni üyeler', 'Çevrimiçi: ' + r.data.cevrimici.length + ', çevrimdışı: ' + r.data.cevrimdisi.length + ' üye listelendi. Sohbet sayfasından üyelere tıklayarak özel mesaj açabilirsin.');
      });
      return;
    }
    var hareket = e.target.closest('[data-hareket]');
    if (hareket) {
      post('rb_uye_listesi', {}).then(function (r) {
        bilgi('Hareket kaydı', 'Son işlemlerin bildirim sayfasında listelenir.');
      });
    }
  });

  /* ---------------- Özel mesaj formu ---------------- */
  var ozelForm = el('ozelMesajForm');
  /* Mobil mesajlar (v1.8): ilk açılışta sol konuşma listesi görünür.
     Konuşma seçilince (sayfada konuşma açıksa) içerik görünür; üstteki
     "Konuşmalar" düğmesi listeye geri döner. */
  var mesajListeAcBtn = el('mesajListeAc'), mesajListeKutu = el('mesajListeKutu');
  var mesajListeAcUst = el('mesajListeAcUst');
  if (window.innerWidth <= 900) {
    var konusmaAcikMi = !!el('ozelMesajForm') || !!el('yeniMesajForm');
    if (konusmaAcikMi) document.body.classList.add('mesaj-acik');
  }
  function mesajListeyiGoster() { document.body.classList.remove('mesaj-acik'); }
  function mesajIcerigiGoster() { document.body.classList.add('mesaj-acik'); }
  if (mesajListeAcUst) mesajListeAcUst.addEventListener('click', mesajListeyiGoster);
  if (mesajListeAcBtn) mesajListeAcBtn.addEventListener('click', mesajListeyiGoster);
  if (mesajListeKutu) {
    $$('#mesajListeKutu [data-kon-usma]').forEach(function (a) {
      a.addEventListener('click', mesajIcerigiGoster);
    });
  }
  var mesajlariYenileDisf = null;
  if (ozelForm) ozelForm.addEventListener('submit', function (e) {
    e.preventDefault();
    post('rb_ozel_mesaj_gonder', { alici_id: ozelForm.alici_id.value, metin: ozelForm.metin.value })
      .then(function (r) {
        bilgi(r.success ? 'Mesaj' : 'Hata', r.success ? 'Mesajın gönderildi.' : (r.data.mesaj || 'Gönderilemedi.'));
        if (r.success) { ozelForm.reset(); if (mesajlariYenileDisf) mesajlariYenileDisf(); }
      });
  });
  /* Mesajlar sayfası: canlı yeni mesaj + yazıyor göstergesi + tikler */
  var mesajListe = el('mesajListe'), mesajYaziyor = el('mesajYaziyor');
  if (mesajListe && ozelForm) {
    var karsiIdSayfa = mesajListe.getAttribute('data-karsi'), sonIdSayfa = 0;
    $$('#mesajListe [data-msg-id]').forEach(function (n) {
      var id = parseInt(n.getAttribute('data-msg-id'), 10);
      if (id > sonIdSayfa) sonIdSayfa = id;
    });
    function mesajSatirHTML(m) {
      var ad = m.benim ? 'Sen' : esc(m.gorunen || m.kadi);
      var tik = m.benim ? '<span class="tik" title="' + (m.tik >= 3 ? 'Karşıya ulaştı' : 'Siteye ulaştı') + '">' + (m.tik >= 3 ? '✓✓✓' : '✓✓') + '</span>' : '';
      return '<div class="ozellik-satir" data-msg-id="' + m.id + '"><div><b style="font-weight:500">' + ad + '</b> <small>' + esc(m.zaman) + '</small>' + tik +
        (m.duzenlendi ? ' <small style="color:var(--soluk)">(düzenlendi)</small>' : '') +
        '<small style="display:block;color:var(--soluk);font-size:12px">' + rbMetinHTML(m.metin) + '</small></div></div>';
    }
    function mesajlariYenile() {
      post('rb_yeni_mesajlar', { oda_id: 0, son_id: sonIdSayfa, karsi_id: karsiIdSayfa }).then(function (r) {
        if (!r.success) return;
        (r.data.mesajlar || []).forEach(function (m) {
          if (m.id > sonIdSayfa) {
            sonIdSayfa = m.id;
            mesajListe.insertAdjacentHTML('beforeend', mesajSatirHTML(m));
          }
        });
        if (mesajYaziyor) {
          if (r.data.yazanlar && r.data.yazanlar.length) {
            mesajYaziyor.hidden = false;
            mesajYaziyor.textContent = 'Yazıyor…';
          } else mesajYaziyor.hidden = true;
        }
      });
    }
    setInterval(mesajlariYenile, 3000);
    mesajlariYenileDisf = mesajlariYenile;
    var ozelMetin = ozelForm.querySelector('textarea[name="metin"]');
    if (ozelMetin) ozelMetin.addEventListener('input', function () {
      post('rb_yaziyor', { oda_id: 0, karsi_id: karsiIdSayfa });
    });
    /* Özel mesaj biçim çubuğu (sohbet/yorum ile aynı araçlar) */
    if (ozelMetin) ozelForm.addEventListener('click', function (e) {
      var b = e.target.closest('[data-bicim]'); if (!b) return;
      rbBicimTikla(b, ozelMetin);
    });
  }

  /* Yorum formu biçim çubuğu (aynı araçlar) */
  var yorumFormEl = el('yorumForm');
  if (yorumFormEl) {
    var yorumMetinEl = yorumFormEl.querySelector('textarea[name="comment"]');
    if (yorumMetinEl) yorumFormEl.addEventListener('click', function (e) {
      var b = e.target.closest('[data-bicim]'); if (!b) return;
      rbBicimTikla(b, yorumMetinEl);
    });
  }

  /* ---------------- İletişim formu ---------------- */
  var iletisimForm = el('iletisimForm');
  if (iletisimForm) iletisimForm.addEventListener('submit', function (e) {
    e.preventDefault();
    post('rb_iletisim', { ad: iletisimForm.ad.value, eposta: iletisimForm.eposta.value, mesaj: iletisimForm.mesaj.value })
      .then(function (r) { bilgi(r.success ? 'İletişim' : 'Hata', r.data.mesaj || 'Mesajın gönderildi.'); if (r.success) iletisimForm.reset(); });
  });

  /* ---------------- Sohbet ---------------- */
  var sayfaSohbet = el('sayfa-sohbet');
  if (sayfaSohbet) {
    document.body.classList.add('sohbet-acik');
    var vv = window.visualViewport;
    var liste = el('mesajListe'), form = el('sohbetForm'), girdi = el('sohbetInput');
    var aktifOda = ($('.oda.secili') || {}).getAttribute ? $('.oda.secili').getAttribute('data-oda-id') : 0;
    var karsiId = 0, sonId = 0, cevap = null, yaziyorEl = null, serit = null;
    function olc() {
      var k = document.documentElement.style;
      k.setProperty('--vh', (vv ? vv.height : innerHeight) + 'px');
      k.setProperty('--ust', (vv ? vv.offsetTop : 0) + 'px');
      if (liste) liste.scrollTop = liste.scrollHeight;
    }
    if (vv) { vv.addEventListener('resize', olc); vv.addEventListener('scroll', olc); }
    addEventListener('resize', olc); olc();

    if (form) {
      yaziyorEl = document.createElement('div');
      yaziyorEl.className = 'yaziyor'; yaziyorEl.hidden = true;
      yaziyorEl.setAttribute('role', 'status');
      form.before(yaziyorEl);
      serit = document.createElement('div');
      serit.className = 'serit'; serit.hidden = true;
      form.before(serit);
      serit.addEventListener('click', function () { cevap = null; serit.hidden = true; });
    }

    function rolSimge(rol) {
      var yollar = {
        kral: '<path d="M3 18h18l-2-10-5 5-2-6-2 6-5-5z"/>',
        kalkan: '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/>',
        yildiz: '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/>',
        uye: '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>'
      };
      return '<svg viewBox="0 0 24 24">' + (yollar[rol] || yollar.uye) + '</svg>';
    }
    function mesajHTML(m) {
      var benim = m.benim;
      var islem = '<div class="mesaj-islem">' +
        '<button type="button" aria-label="Yanıtla" title="Yanıtla" data-msg-islem="yanit" data-msg-id="' + m.id + '"><svg viewBox="0 0 24 24"><path d="M9 14l-5-5 5-5M4 9h10a6 6 0 0 1 6 6v3"/></svg></button>' +
        (benim
          ? '<button type="button" aria-label="Düzenle" title="Düzenle" data-msg-islem="duzenle" data-msg-id="' + m.id + '"><svg viewBox="0 0 24 24"><path d="M4 20h4L19 9l-4-4L4 16z"/></svg></button>' +
            '<button type="button" aria-label="Sil" title="Sil" data-msg-islem="sil" data-msg-id="' + m.id + '"><svg viewBox="0 0 24 24"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/></svg></button>'
          : '') +
        '<button type="button" aria-label="Şikayet et" title="Şikayet et" data-sikayet="mesaj" data-id="' + m.id + '"><svg viewBox="0 0 24 24"><path d="M5 21V4h10l-2 4 2 4H5"/></svg></button>' +
        '</div>';
      var avatarHtml = m.avatar ? '<span class="foto"><img src="' + esc(m.avatar) + '" alt="" width="40" height="40" loading="lazy" onerror="this.onerror=null;this.src=\'' + rbAyar.homeUrl + 'wp-content/themes/galaxy-bordo/assets/img/avatar.png\'"><span class="nokta-kucuk' + (m.cevrimici ? '' : ' cevrimdisi') + '"></span></span>' : '<span class="foto"><i class="avatar-k"></i><span class="nokta-kucuk' + (m.cevrimici ? '' : ' cevrimdisi') + '"></span></span>';
      var balon = '<div class="balon"><div class="ust">' + avatarHtml + '<div><b>' + esc(m.gorunen || m.kadi) + ' <span class="seviye">' + m.seviye + '</span> <span class="rozet" title="' + esc(m.rol.ad) + '">' + rolSimge(m.rol.simge) + '</span></b><small><span class="nokta-kucuk' + (m.cevrimici ? '' : ' cevrimdisi') + '"></span>' + (m.cevrimici ? 'Çevrimiçi' : 'Çevrimdışı') + '</small></div></div>' +
        '<div class="dugmeler"><a class="dugme" href="' + rbAyar.mesajlarUrl + '?kime=' + m.user_id + '">Mesaj gönder</a><button class="dugme" type="button" data-arkadas-islem="ekle" data-user-id="' + m.user_id + '">Arkadaş ekle</button><button class="dugme" type="button" data-sikayet="kullanici" data-id="' + m.user_id + '">Şikayet et</button></div></div>';
      var alinti = '';
      if (m.ust_id) alinti = '<div class="alinti"><b>↪ Yanıt</b>' + esc(m.ust_metin || '') + '</div>';
      var avatarKucuk = m.avatar ? '<span class="foto"><img src="' + esc(m.avatar) + '" alt="" width="24" height="24" loading="lazy" onerror="this.onerror=null;this.src=\'' + rbAyar.homeUrl + 'wp-content/themes/galaxy-bordo/assets/img/avatar.png\'"><span class="nokta-kucuk' + (m.cevrimici ? '' : ' cevrimdisi') + '"></span></span>' : '<span class="foto"><i class="avatar-k"></i><span class="nokta-kucuk' + (m.cevrimici ? '' : ' cevrimdisi') + '"></span></span>';
      return '<div class="mesaj" data-msg-id="' + m.id + '" data-user-id="' + m.user_id + '">' +
        '<button class="gonderen" type="button">' + avatarKucuk + esc(m.gorunen || m.kadi) + '</button>' +
        balon +
        '<span class="zaman">' + esc(m.zaman) + '</span>' +
        (benim ? '<span class="tik" title="' + (m.tik >= 3 ? 'Karşıya ulaştı ✓✓✓' : (m.tik >= 2 ? 'Siteye ulaştı ✓✓' : 'Gönderildi ✓')) + '">' + (m.tik >= 3 ? '✓✓✓' : (m.tik >= 2 ? '✓✓' : '✓')) + '</span>' : '') +
        (m.duzenlendi ? '<small class="duzenlendi">(düzenlendi)</small>' : '') +
        alinti +
        '<p>' + rbMetinHTML(m.metin) + '</p>' + islem + '</div>';
    }
    function yeniMesajlariCek() {
      if (!liste) return;
      post('rb_yeni_mesajlar', { oda_id: aktifOda, son_id: sonId, karsi_id: karsiId }).then(function (r) {
        if (!r.success) { if (r.data && r.data.mesaj) bilgi('Sohbet', r.data.mesaj); return; }
        if (r.data.sifreli) { if (liste) liste.innerHTML = '<p style="padding:14px;font-size:14px">🔒 Bu oda şifrelidir. Odaya tıklayıp şifreni gir.</p>'; return; }
        r.data.mesajlar.forEach(function (m) {
          if (m.id > sonId) {
            sonId = m.id;
            liste.insertAdjacentHTML('beforeend', mesajHTML(m));
          }
        });
        if (yaziyorEl) {
          if (r.data.yazanlar && r.data.yazanlar.length) {
            yaziyorEl.hidden = false;
            yaziyorEl.textContent = 'Yazıyor…';
          } else yaziyorEl.hidden = true;
        }
        liste.scrollTop = liste.scrollHeight;
      });
    }
    setInterval(yeniMesajlariCek, 3000);

    /* NOT: Sohbet sayfası yalnızca GENEL (oda) sohbetidir.
       Özel konuşma burada AÇILMAZ; üye tıklaması ve "Mesaj gönder"
       kullanıcıyı Mesajlar sayfasına götürür (mesajlar?kime=ID).
       Genel sohbet ile özel mesajlar kesinlikle karıştırılmaz. */
    function odaSec(o, sifreSorulmadan) {
      $$('.oda').forEach(function (x) { x.classList.remove('secili'); });
      o.classList.add('secili');
      aktifOda = o.getAttribute('data-oda-id');
      karsiId = 0; sonId = 0;
      if (liste) liste.innerHTML = '';
      var kisiAd = el('kisiAd');
      if (kisiAd) kisiAd.textContent = o.textContent.replace('🔒', '').trim() + ' sohbet';
      yeniMesajlariCek();
    }
    $$('.oda').forEach(function (o) {
      o.addEventListener('click', function () {
        if (o.getAttribute('data-sifreli') === '1') {
          var sifre = prompt('Bu oda şifrelidir. Oda şifresini gir:');
          if (!sifre) return;
          post('rb_oda_sifre', { oda_id: o.getAttribute('data-oda-id'), sifre: sifre }).then(function (r) {
            if (r.success) odaSec(o);
            else bilgi('Sohbet', r.data.mesaj || 'Şifre yanlış.');
          });
          return;
        }
        odaSec(o);
      });
    });
    $$('.uye').forEach(function (u) {
      u.addEventListener('click', function () {
        // Üye tıklaması genel sohbeti özel konuşmaya çevirmez.
        // Mobilde üye çekmecesini kapatır; istenirse Mesajlar'a yönlendirir.
        var id = u.getAttribute('data-user-id');
        $$('.uye').forEach(function (x) { x.classList.remove('secili'); });
        u.classList.add('secili');
        if (uyeler) uyeler.classList.remove('acik');
        if (perde) perde.classList.remove('acik');
        bilgi('Mesajlar', 'Özel konuşma için Mesajlar bölümüne git. Oraya yönlendiriliyorsun…');
        setTimeout(function () { location.href = rbAyar.mesajlarUrl + '?kime=' + id; }, 600);
      });
    });

    /* Gönderen balonu */
    document.addEventListener('click', function (e) {
      var g = e.target.closest('.gonderen');
      if (g) {
        e.stopPropagation();
        var m = g.closest('.mesaj');
        var acik = m.classList.contains('acik');
        $$('.mesaj.acik').forEach(function (x) { x.classList.remove('acik'); });
        if (!acik) m.classList.add('acik');
        return;
      }
      if (!e.target.closest('.balon')) {
        $$('.mesaj.acik').forEach(function (x) { x.classList.remove('acik'); });
      }
    });

    /* Mesaj işlemleri */
    if (liste) liste.addEventListener('click', function (e) {
      var b = e.target.closest('[data-msg-islem]'); if (!b) return;
      var m = b.closest('.mesaj'), tip = b.getAttribute('data-msg-islem'), id = b.getAttribute('data-msg-id');
      var p = m.querySelector('p');
      if (tip === 'yanit') {
        cevap = { id: id, kim: m.querySelector('.gonderen').textContent.trim(), metin: p.textContent };
        if (serit) { serit.textContent = '↪ ' + cevap.kim + ': ' + cevap.metin + '  ✕'; serit.hidden = false; }
        if (girdi) girdi.focus();
      } else if (tip === 'duzenle') {
        var ac = p.contentEditable !== 'true';
        p.contentEditable = ac ? 'true' : 'false';
        b.setAttribute('aria-pressed', ac ? 'true' : 'false');
        if (ac) {
          p.focus();
          p.addEventListener('blur', function () {
            post('rb_mesaj_duzenle', { id: id, metin: p.textContent.trim() });
            p.contentEditable = 'false';
          }, { once: true });
        }
      } else if (tip === 'sil') {
        if (b.classList.contains('emin')) {
          post('rb_mesaj_sil', { id: id }).then(function (r) { if (r.success) m.remove(); });
        } else {
          b.classList.add('emin'); b.title = 'Silmek için tekrar dokun'; b.append('Sil?');
          setTimeout(function () { b.classList.remove('emin'); if (b.lastChild && b.lastChild.nodeType === 3) b.lastChild.remove(); }, 3000);
        }
      }
    });

    /* Biçim düğmeleri: paylaşılan araç çubuğu (sohbet + yorum + özel mesaj) */
    if (form) form.addEventListener('click', function (e) {
      var b = e.target.closest('[data-bicim]'); if (!b || !girdi) return;
      rbBicimTikla(b, girdi);
    });

    /* Yazıyor göstergesi */
    if (girdi) girdi.addEventListener('input', function () {
      post('rb_yaziyor', { oda_id: aktifOda, karsi_id: 0 });
    });

    /* Gönderme */
    if (form) form.addEventListener('submit', function (e) {
      e.preventDefault();
      var metin = girdi.value.trim();
      if (!metin) return;
      var ustId = cevap ? cevap.id : 0;
      // Sohbet sayfası yalnızca genel sohbet: form HER ZAMAN oda mesajı gönderir.
      if (true) {
        post('rb_mesaj_gonder', { oda_id: aktifOda, metin: metin, ust_id: ustId }).then(function (r) {
          if (r.success) {
            girdi.value = '';
            if (serit) serit.hidden = true;
            cevap = null;
            yeniMesajlariCek();
          } else bilgi('Sohbet', r.data.mesaj || 'Gönderilemedi.');
        });
      }
      girdi.focus();
    });

    /* Kendi odamı kur / düzenle / sil (sohbet bölümünden) */
    var odaKurForm = el('odaKurForm');
    if (odaKurForm) odaKurForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var ad = odaKurForm.ad.value.trim(), duyuru = odaKurForm.duyuru.value.trim();
      if (ad.length < 3) { bilgi('Oda', 'Oda adı en az 3 karakter olmalı.'); return; }
      post('rb_odam', { islem: 'kur', ad: ad, duyuru: duyuru }).then(function (r) {
        if (r.success) { bilgi('Oda', 'Odan kuruldu ve sohbet bölümüne eklendi.'); setTimeout(function () { location.reload(); }, 600); }
        else bilgi('Oda', (r.data && r.data.mesaj) || 'Oda kurulamadı.');
      });
    });
    $$('[data-oda-duzenle]').forEach(function (b) {
      b.addEventListener('click', function () {
        var satir = b.closest('.oda-sahip-satir');
        var adEl = satir ? satir.querySelector('.oda-sahip-ad') : null;
        var ad = prompt('Oda adı:', adEl ? adEl.textContent.trim() : '');
        if (ad === null) return;
        var duyuru = prompt('Oda tanıtımı:', '');
        if (duyuru === null) duyuru = '';
        post('rb_odam', { islem: 'duzenle', id: b.getAttribute('data-oda-duzenle'), ad: ad, duyuru: duyuru }).then(function (r) {
          if (r.success) location.reload(); else bilgi('Oda', (r.data && r.data.mesaj) || 'Düzenlenemedi.');
        });
      });
    });
    $$('[data-oda-sil2]').forEach(function (b) {
      b.addEventListener('click', function () {
        if (!confirm('Oda ve içindeki mesajlar silinsin mi?')) return;
        post('rb_odam', { islem: 'sil', id: b.getAttribute('data-oda-sil2') }).then(function (r) {
          if (r.success) location.reload(); else bilgi('Oda', (r.data && r.data.mesaj) || 'Silinemedi.');
        });
      });
    });

    /* Oda yönetimi düğmeleri */
    $$('[data-oda-islem]').forEach(function (b) {
      b.addEventListener('click', function () {
        var islem = b.getAttribute('data-oda-islem');
        if (islem === 'ekle') {
          var ad = prompt('Yeni oda adı:');
          if (!ad) return;
          post('rb_oda_islem', { islem: 'ekle', ad: ad }).then(function (r) {
            if (r.success) location.reload(); else bilgi('Oda', r.data.mesaj || 'Eklenemedi.');
          });
        } else if (islem === 'sil') {
          var secili = $('.oda.secili');
          if (!secili) return;
          if (confirm('Seçili oda silinsin mi?')) {
            post('rb_oda_islem', { islem: 'sil', id: secili.getAttribute('data-oda-id') }).then(function (r) {
              if (r.success) location.reload();
            });
          }
        } else if (islem === 'duzenle') {
          var sec = $('.oda.secili');
          if (!sec) return;
          var yeniAd = prompt('Oda adı:', sec.textContent.trim());
          if (yeniAd === null) return;
          post('rb_oda_islem', { islem: 'duzenle', id: sec.getAttribute('data-oda-id'), ad: yeniAd }).then(function (r) {
            if (r.success) location.reload();
          });
        }
      });
    });
  }

  /* ---------------- Konuyu mesajla paylaş: taslağa odaklan ---------------- */
  (function () {
    var taslak = el('mesajTaslak');
    if (!taslak) return;
    if (taslak.value.trim()) { taslak.focus(); taslak.setSelectionRange(taslak.value.length, taslak.value.length); }
  })();

  /* ---------------- Rastgele yazı ---------------- */
  (function () {
    var q = new URLSearchParams(location.search);
    if (q.get('rb_rastgele')) {
      post('rb_rastgele_yazi', {}).then(function (r) {
        if (r.success && r.data.url) location.href = r.data.url;
      });
    }
  })();

  /* ---------------- Canlı yayın bildirimi düğmesi ---------------- */
  document.addEventListener('click', function (e) {
    var yb = e.target.closest('[data-yayin-bildirimi]');
    if (yb) {
      post('rb_canli_bildirim', {}).then(function (r) {
        bilgi(r.success ? 'Canlı yayın' : 'Hata', r.data.mesaj || 'İşlem tamamlandı.');
        if (r.success) yb.textContent = r.data.acik ? 'Açık ✓' : 'İste';
      });
    }
    var dk = e.target.closest('[data-davet-kopyala]');
    if (dk) {
      var inp = el('davetLink');
      if (inp) {
        inp.select();
        if (navigator.clipboard) navigator.clipboard.writeText(inp.value);
        bilgi('Davet', 'Davet bağlantın kopyalandı.');
      }
    }
  });

  /* ---------------- YouTube sayfası sıralama ---------------- */
  $$('[data-sirala]').forEach(function (b) {
    b.addEventListener('click', function () {
      $$('[data-sirala]').forEach(function (x) { x.classList.remove('secili'); });
      b.classList.add('secili');
      var liste = el('videoListe'); if (!liste) return;
      var satirlar = $$('.ozellik-satir', liste);
      var alan = b.getAttribute('data-sirala') === 'izlenme' ? 'izlenme' : 'tarih';
      satirlar.sort(function (a, c) { return (parseInt(c.getAttribute('data-' + alan), 10) || 0) - (parseInt(a.getAttribute('data-' + alan), 10) || 0); });
      satirlar.forEach(function (s) { liste.appendChild(s); });
    });
  });

  durumGuncelle();

  /* ---------------- OTP: aynı kutunun içinde ---------------- */
  document.addEventListener('input', function (e) {
    var i = e.target;
    if (i.name === 'ad' && i.closest('#uyeForm, #otpKutu')) {
      if (e.isComposing) return;
      i.value = i.value.replace(/[İI]/g, 'i').toLowerCase().replace(/[^\p{L}\p{M}\p{Nd}_.]|[\u0640\u115F\u1160\u3164\uFFA0]/gu, '');
      i.maxLength = 20;
      i.title = 'Harfle başlar; harf, rakam, nokta, alt çizgi (3-20)';
    }
  });
  /* ---------------- Zil: açılır pencere ve sekmeler ---------------- */
  document.addEventListener('click', function (e) {
    var t = e.target.closest('[data-zil-sekme]');
    if (t) {
      $$('[data-zil-sekme]').forEach(function (x) { x.classList.toggle('secili', x === t); });
      $$('#sayfa-bildirim .ozellik-listesi > .ozellik-kutu').forEach(function (k) {
        var s = t.getAttribute('data-zil-sekme'); k.hidden = !!s && k.getAttribute('data-zil-grup') !== s;
      });
      return;
    }
    var acik = el('zilPencere'), zil = e.target.closest('a.zil');
    if (acik && !acik.contains(e.target)) acik.remove();
    if (!zil || !rbAyar.girisli) return;
    e.preventDefault();
    if (acik) { acik.remove(); return; }
    post('rb_bildirim_son', {}).then(function (r) {
      if (!r.success) { location.href = zil.href; return; }
      var d = document.createElement('div'); d.id = 'zilPencere';
      d.innerHTML = (r.data.liste.map(function (b) {
        return '<a class="' + (b.yeni ? 'yeni' : '') + '" href="' + esc(b.url || zil.href) + '">' + esc(b.metin) + '<small>' + esc(b.saat) + '</small></a>';
      }).join('') || '<p>Bildirim yok</p>') + '<a class="tum" href="' + esc(zil.href) + '">Tümünü gör</a>';
      document.body.appendChild(d);
    });
  });
  /* ---------------- Profil kartı ---------------- */
  document.addEventListener('click', function (e) {
    var t = e.target.closest('[data-profil-kart]'), d = el('pencere');
    if (!t || !d) return;
    e.preventDefault();
    post('rb_profil_kart', { id: t.getAttribute('data-profil-kart') }).then(function (r) {
      if (!r.success) { bilgi('Profil', r.data.mesaj); return; }
      var k = r.data;
      var ark = k.durum === 'yok' ? '<button type="button" class="ana-btn" id="kartEkle">Arkadaş ekle</button>'
        : k.durum === 'arkadas' ? '<span>Arkadaşsınız ✓</span>' : k.durum === 'gonderildi' ? '<span>İstek gönderildi</span>' : '';
      d.innerHTML = '<div class="profil-kart"><img src="' + esc(k.foto) + '" alt=""><div><b>' + esc(k.ad) + '</b><small>@' + esc(k.kadi) + '</small><small>' +
        esc(k.rutbe) + ' · Seviye ' + Number(k.seviye) + ' · ' + esc(k.katilma) + '</small></div></div>' + (k.hakkinda ? '<p>' + esc(k.hakkinda) + '</p>' : '') +
        '<div class="alt-dugme"><button type="button" data-kapat>Kapat</button>' + (k.durum === 'yok' || k.durum === 'arkadas' || k.durum === 'gonderildi' ? '<a href="' + esc(k.mesaj) + '">Mesaj</a>' : '') + ark + '</div>';
      if (!d.open) d.showModal();
      var b = el('kartEkle');
      if (b) b.onclick = function () {
        b.disabled = true;
        post('rb_arkadas', { user_id: k.id, islem: 'ekle' }).then(function (x) {
          b.textContent = x.success ? 'İstek gönderildi' : ((x.data && x.data.mesaj) || 'Gönderilemedi');
        });
      };
    });
  });
  function otpKutu(n) { return n.closest('#uyeForm, #otpKutu'); }
  function otpYukle(kutu, url, secenek) {
    url = new URL(url, location.href); url.searchParams.set('parca', '1');
    fetch(url, Object.assign({ credentials: 'same-origin' }, secenek))
      .then(function (r) { return r.text(); })
      .then(function (h) {
        if (h.indexOf('data-otp-parca') === -1) { location.href = rbAyar.homeUrl; return; }
        kutu.innerHTML = h;
        var q = kutu.querySelector('#qr');
        if (q && window.qrcode) { var k = qrcode(0, 'M'); k.addData(q.dataset.uri); k.make(); q.innerHTML = k.createSvgTag({ scalable: true }); }
      })
      .catch(function () { bilgi('Hata', 'Sunucuya ulaşılamadı.'); });
  }
  document.addEventListener('submit', function (e) {
    var f = e.target, k = otpKutu(f), adres = f.getAttribute('action') || '';
    if (!k || adres.indexOf('rb_otp=') === -1) return;
    e.preventDefault();
    otpYukle(k, adres, { method: 'POST', body: new URLSearchParams(new FormData(f)) });
  });
  document.addEventListener('click', function (e) {
    var a = e.target.closest('a[href*="rb_otp="]');
    if (a && otpKutu(a)) { e.preventDefault(); otpYukle(otpKutu(a), a.href); }
  });
  (function () { var q = document.querySelector('#otpKutu #qr'); if (q && window.qrcode) { var k = qrcode(0, 'M'); k.addData(q.dataset.uri); k.make(); q.innerHTML = k.createSvgTag({ scalable: true }); } })();

  /* ---------------- Yorumdaki giriş / kayıt düğmeleri ---------------- */
  $$('[data-uye-ac]').forEach(function (b) {
    b.addEventListener('click', function (e) {
      e.stopPropagation();
      var hedef = b.getAttribute('data-uye-ac') === 'kayit' ? (rbAyar.kayitUrl || '') : (rbAyar.girisUrl || '');
      if (hedef) {
        var don = location.pathname + location.search + location.hash;
        location.href = hedef + (hedef.indexOf('?') > -1 ? '&' : '?') + 'don=' + encodeURIComponent(don);
        return;
      }
      uyelik(b.getAttribute('data-uye-ac') === 'kayit');
      var m = el('sagMenu'), p = el('perde');
      if (m && innerWidth <= 900) { m.classList.add('acik'); if (p) p.classList.add('acik'); }
      el('uyeForm').scrollIntoView({ block: 'nearest' });
    });
  });

  /* ---------------- Konuyu arkadaşa mesajla gönder ---------------- */
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-konu-paylas]'); if (!b) return;
    var d = el('pencere'); if (!d) return;
    if (!rbAyar.girisli) { bilgi('Mesaj gönder', 'Konu göndermek için giriş yapmalısın.'); return; }
    var v = b.dataset;
    post('rb_paylas_arkadaslar', {}).then(function (r) {
      var l = (r.data && r.data.liste) || [];
      d.innerHTML = '<h2>Konuyu gönder</h2><div class="konu-kart">' + (v.resim ? '<img src="' + esc(v.resim) + '" alt="">' : '') +
        '<div><b>' + esc(v.baslik) + '</b><small>' + esc(v.ozet || '') + '</small></div></div>' +
        (l.length ? '<div class="arkadas-sec">' + l.map(function (a) {
          return '<label><input type="radio" name="rbkime" value="' + Number(a.id) + '"><img src="' + esc(a.foto) + '" alt=""><span>' + esc(a.ad) + '</span></label>';
        }).join('') + '</div><textarea id="konuNot" rows="3" placeholder="Ne söylemek istiyorsun?"></textarea>'
          : '<p>Henüz arkadaşın yok. Önce bir arkadaş ekle.</p>') +
        '<div class="alt-dugme"><button type="button" data-kapat>Vazgeç</button>' + (l.length ? '<button type="button" class="ana-btn" id="konuGonder">Gönder</button>' : '') + '</div>';
      if (!d.open) d.showModal();
      var g = el('konuGonder'); if (!g) return;
      g.onclick = function () {
        var s = d.querySelector('input[name="rbkime"]:checked');
        if (!s) { d.querySelector('.arkadas-sec').classList.add('uyari'); return; }
        g.disabled = true;
        var metin = el('konuNot').value.trim() + '\n> **' + v.baslik.replace(/[*\[\]]/g, '') + '**\n> [Konuyu aç](' + v.url + ')';
        post('rb_ozel_mesaj_gonder', { alici_id: s.value, metin: metin.trim() }).then(function (x) {
          d.close(); bilgi(x.success ? 'Gönderildi' : 'Hata', x.success ? 'Konu mesaj olarak gönderildi.' : x.data.mesaj);
        });
      };
    });
  });
})();
