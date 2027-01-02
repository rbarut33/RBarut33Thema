/* Özel mesaj paylaşımı + profil oda formları.
   Tarayıcının desteklemediği özelliğin düğmesi hiç oluşturulmaz. */
(function () {
  'use strict';
  var A = window.rbAyar;
  if (!A) return;

  function gonder(veri) {
    var fd = new FormData();
    fd.append('nonce', A.nonce);
    Object.keys(veri).forEach(function (k) {
      if (k === 'dosya') fd.append(k, veri[k], 'dosya'); else fd.append(k, veri[k]);
    });
    return fetch(A.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (j) { if (!j.success) throw new Error((j.data && j.data.mesaj) || 'İşlem yapılamadı.'); return j.data || {}; });
  }

  /* ---- Profil: oda kur / düzenle / sil ---- */
  function oda(veri) {
    veri.action = 'rb_odam';
    gonder(veri).then(function (d) {
      alert(d.mesaj);
      var u = new URL(location.href); u.searchParams.set('sekme', 'odalar'); location.href = u.href;
    }).catch(function (e) { alert(e.message); });
  }
  document.addEventListener('submit', function (e) {
    var f = e.target.closest('.oda-form');
    if (!f) return;
    e.preventDefault();
    var id = f.getAttribute('data-id');
    oda({ islem: id === '0' ? 'kur' : 'duzenle', id: id, ad: f.elements.ad.value, duyuru: f.elements.duyuru.value });
  });
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-oda-sil]');
    if (b && confirm('Oda ve içindeki mesajlar silinsin mi?')) oda({ islem: 'sil', id: b.closest('.oda-form').getAttribute('data-id') });
  });

  /* ---- Profil: canlı önizleme + kullanıcı adı ---- */
  var pf = document.getElementById('profilForm'), on = document.getElementById('profilOnizleme'), kf = document.getElementById('kadiForm');
  function goster(k, v) { var e = on && on.querySelector('[data-o="' + k + '"]'); if (e) e.textContent = v; }
  function sayac() { var s = pf.querySelector('[data-sayac]'); if (s) s.textContent = pf.elements.hakkinda.value.length + '/300'; }
  if (pf && on) {
    pf.addEventListener('input', function (e) { goster(e.target.name, e.target.value); sayac(); });
    sayac();
  }
  if (kf) {
    kf.elements.kadi.addEventListener('input', function () {
      var k = this.value.replace(/[İI]/g, 'i').toLocaleLowerCase('tr').replace(/\s/g, '');
      if (k !== this.value) this.value = k;
      goster('kadi', k);
    });
    kf.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!confirm('Kullanıcı adın "' + kf.elements.kadi.value + '" olsun mu? 30 gün boyunca tekrar değiştiremezsin.')) return;
      gonder({ action: 'rb_kadi_degistir', kadi: kf.elements.kadi.value, sifre: kf.elements.sifre.value }).then(function (d) {
        alert(d.mesaj);
        var u = new URL(location.href); u.searchParams.set('sekme', 'duzenle'); location.href = u.href;
      }).catch(function (x) { alert(x.message); });
    });
  }

  /* ---- Sohbet: ?oda=ID ile doğrudan odaya gir ---- */
  var istenen = parseInt(new URLSearchParams(location.search).get('oda'), 10);
  if (istenen) {
    var d = document.querySelector('.oda[data-oda-id="' + istenen + '"]');
    if (d) setTimeout(function () { d.click(); }, 0);
  }

  /* ---- Özel mesaj: paylaşım çubuğu ---- */
  var form = document.getElementById('ozelMesajForm');
  if (!form) return;
  var md = navigator.mediaDevices || {};
  var kayitVar = !!(window.MediaRecorder && md.getUserMedia);
  var ekranVar = !!md.getDisplayMedia;

  var cubuk = document.createElement('div');
  cubuk.className = 'paylas-cubuk';
  var durum = document.createElement('small');
  durum.setAttribute('role', 'status');
  form.insertBefore(cubuk, form.firstChild);
  cubuk.after(durum);

  function dugme(simge, yazi) {
    var b = document.createElement('button');
    b.type = 'button'; b.className = 'dugme';
    b.innerHTML = '<span aria-hidden="true">' + simge + '</span> ' + yazi;
    cubuk.appendChild(b);
    return b;
  }
  function yolla(blob, tur) {
    durum.textContent = 'Gönderiliyor…';
    gonder({ action: 'rb_mesaj_dosya', alici_id: form.alici_id.value, tur: tur, dosya: blob })
      .then(function () { durum.textContent = 'Gönderildi ✓'; })
      .catch(function (e) { durum.textContent = e.message; });
  }

  var secici = document.createElement('input');
  secici.type = 'file'; secici.accept = 'image/*'; secici.hidden = true;
  form.appendChild(secici);
  dugme('🖼', 'Görsel').addEventListener('click', function () { secici.click(); });
  secici.addEventListener('change', function () {
    if (secici.files[0]) yolla(secici.files[0], 'gorsel');
    secici.value = '';
  });

  if (ekranVar) dugme('📸', 'Ekran görüntüsü').addEventListener('click', function () {
    md.getDisplayMedia({ video: true, selfBrowserSurface: 'exclude' }).then(function (akis) {
      var v = document.createElement('video');
      v.muted = true; v.srcObject = akis;
      return v.play().then(function () { return new Promise(function (r) { setTimeout(r, 400); }); }).then(function () {
        var c = document.createElement('canvas');
        var o = Math.min(1, 1920 / v.videoWidth);
        c.width = v.videoWidth * o; c.height = v.videoHeight * o;
        c.getContext('2d').drawImage(v, 0, 0, c.width, c.height);
        akis.getTracks().forEach(function (t) { t.stop(); });
        c.toBlob(function (b) { if (b) yolla(b, 'gorsel'); }, 'image/jpeg', 0.9);
      });
    }).catch(function () { durum.textContent = 'Ekran görüntüsü alınmadı.'; });
  });

  var aktif = null; // { rec, dugme, eski }
  function tipSec(liste) {
    for (var i = 0; i < liste.length; i++) if (MediaRecorder.isTypeSupported(liste[i])) return liste[i];
    return '';
  }
  function kaydet(b, akis, tur, akislar, ac, azami) {
    var tip = tipSec(tur === 'ses'
      ? ['audio/mp4;codecs=mp4a.40.2', 'audio/webm;codecs=opus', 'audio/webm', 'audio/ogg']
      : ['video/mp4;codecs=avc1.42E01E,mp4a.40.2', 'video/webm;codecs=vp8,opus', 'video/webm']);
    var ayar = { audioBitsPerSecond: 64000, videoBitsPerSecond: 800000 };
    if (tip) ayar.mimeType = tip;
    var rec = new MediaRecorder(akis, ayar), parcalar = [];
    var eski = b.innerHTML, sure = setTimeout(function () { if (rec.state !== 'inactive') rec.stop(); }, azami);
    rec.ondataavailable = function (e) { if (e.data.size) parcalar.push(e.data); };
    rec.onstop = function () {
      clearTimeout(sure);
      akislar.forEach(function (s) { s.getTracks().forEach(function (t) { t.stop(); }); });
      if (ac) ac.close();
      b.innerHTML = eski; aktif = null; durum.textContent = '';
      yolla(new Blob(parcalar, { type: rec.mimeType }), tur);
    };
    rec.start(1000);
    aktif = { rec: rec, dugme: b };
    b.textContent = '⏹ Bitir ve gönder';
    durum.textContent = 'Kaydediliyor…';
  }

  if (kayitVar) {
    var sesB = dugme('🎤', 'Ses mesajı');
    sesB.addEventListener('click', function () {
      if (aktif) { if (aktif.dugme === sesB) aktif.rec.stop(); return; }
      md.getUserMedia({ audio: true }).then(function (m) { kaydet(sesB, m, 'ses', [m], null, 5 * 60000); })
        .catch(function () { durum.textContent = 'Mikrofon izni verilmedi.'; });
    });
  }
  if (kayitVar && ekranVar) {
    var ekB = dugme('⏺', 'Ekran kaydı');
    ekB.addEventListener('click', function () {
      if (aktif) { if (aktif.dugme === ekB) aktif.rec.stop(); return; }
      // Ses karıştırıcı dokunuş sırasında açılır
      var AC = window.AudioContext || window.webkitAudioContext, ac = AC ? new AC() : null;
      md.getDisplayMedia({ video: { frameRate: 15 }, audio: true, selfBrowserSurface: 'exclude', systemAudio: 'include' }).then(function (ekran) {
        return md.getUserMedia({ audio: true }).catch(function () { return null; }).then(function (mik) {
          var izler = ekran.getVideoTracks().slice(), sesli = [ekran, mik].filter(function (s) { return s && s.getAudioTracks().length; });
          if (ac && sesli.length) {
            var hedef = ac.createMediaStreamDestination();
            sesli.forEach(function (s) { ac.createMediaStreamSource(s).connect(hedef); });
            izler.push(hedef.stream.getAudioTracks()[0]);
          }
          var ekranSesi = ekran.getAudioTracks().length;
          kaydet(ekB, new MediaStream(izler), 'video', mik ? [ekran, mik] : [ekran], ac, 3 * 60000);
          if (!ekranSesi) durum.textContent = 'Kaydediliyor… (ekran sesi paylaşılmadı)';
          ekran.getVideoTracks()[0].onended = function () { if (aktif && aktif.dugme === ekB) aktif.rec.stop(); };
        });
      }).catch(function () { if (ac) ac.close(); durum.textContent = 'Ekran kaydı başlatılmadı.'; });
    });
  }
})();
