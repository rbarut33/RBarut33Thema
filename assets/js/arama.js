/* Galaxy Bordo sesli / görüntülü arama (WebRTC).
   Davet ve bağlantı bilgileri admin-ajax.php üzerinden yoklanır;
   ses ve görüntü iki tarayıcı arasında akar. Kayıt yapılmaz.
   Kamera, ilk teklifte ayrılan video kanalına replaceTrack ile takılıp
   çıkarılır; yeniden pazarlık gerekmez. */
(function () {
  'use strict';
  // Arama küçükken gezilen sayfa çerçevede açılır; orada ikinci bir arama betiği çalışmaz.
  try { if (window.parent !== window && window.parent.RB_ARAMA_ACIK) return; } catch (e) {}
  var A = window.RB_ARAMA;
  var ekran = document.getElementById('aramaEkrani');
  if (!A || !ekran) return;

  function el(i) { return document.getElementById(i); }
  var turE = el('aramaTurEtiket'), avatarE = ekran.querySelector('#aramaAvatar img'), avatarKutu = el('aramaAvatar'),
    adE = el('aramaAd'), durumE = el('aramaDurum'), videoAlani = el('aramaVideoAlani'),
    uzakV = el('aramaUzakVideo'), yerelV = el('aramaYerelVideo'), uzakS = el('aramaUzakSes'),
    sesAcB = el('aramaSesAc'), kabulB = el('aramaKabul'), sessizB = el('aramaSessiz'),
    kameraB = el('aramaKamera'), bitirB = el('aramaBitir'),
    ekranV = el('aramaEkranVideo'), ekranS = el('aramaUzakEkranSes'), payB = el('aramaEkranPay');
  var payDestek = !!(navigator.mediaDevices && navigator.mediaDevices.getDisplayMedia);
  // Gelen kutusu ve bildirim sayfasında çalan arama küçük kart olarak görünür.
  var kartSayfa = !!document.querySelector('#sayfa-mesajlar, #sayfa-bildirim');

  var cihaz = (Date.now().toString(36) + Math.random().toString(36).slice(2, 12)).slice(0, 40);
  var o = null;            // etkin arama oturumu
  var yoklaZaman = null, yoklaSurer = false, reddedilen = {};

  function post(action, veri) {
    var fd = new FormData();
    fd.append('action', action);
    fd.append('nonce', A.nonce);
    fd.append('cihaz', cihaz);
    Object.keys(veri || {}).forEach(function (k) { fd.append(k, veri[k]); });
    return fetch(A.ajaxUrl, { method: 'POST', credentials: 'same-origin', cache: 'no-store', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (!j || typeof j !== 'object') throw new Error('Oturum süresi dolmuş. Sayfayı yenile.');
        if (!j.success) throw new Error((j.data && j.data.mesaj) || 'İşlem yapılamadı.');
        return j.data || {};
      });
  }

  /* ------------------------------------------------------------ Ekran */
  function yazi(m) { durumE.textContent = m; }
  function ekranAc(s) {
    var d = el('pencere'); if (d && d.open) d.close();
    ekran.hidden = false;
    ekran.classList.remove('kucuk', 'tam');
    var kart = kartSayfa && s.yon === 'gelen';
    ekran.classList.toggle('gelen-kart', kart);
    ekran.setAttribute('aria-modal', kart ? 'false' : 'true');
    adE.textContent = s.ad;
    avatarE.src = s.avatar || '';
    turE.textContent = s.tur === 'goruntu' ? 'Görüntülü arama' : 'Sesli arama';
    kabulB.disabled = false;
    videoAlani.hidden = true; avatarKutu.hidden = false; yerelV.hidden = true; sesAcB.hidden = true;
    dugmeler(s);
  }
  function dugmeler(s) {
    var gelenCaliyor = s.yon === 'gelen' && !s.kabul;
    kabulB.hidden = !gelenCaliyor;
    if (!gelenCaliyor) ekran.classList.remove('gelen-kart');
    payB.hidden = !(payDestek && s.ekranGonder && s.kabul);
    payB.setAttribute('aria-pressed', s.ekranIz ? 'true' : 'false');
    payB.title = s.ekranIz ? 'Paylaşımı durdur' : 'Ekranı paylaş';
    payB.setAttribute('aria-label', payB.title);
    pencereB.hidden = gelenCaliyor || !s.akis;
    sohbetB.hidden = buyutB.hidden = gelenCaliyor || !s.akis;
    window.RB_ARAMA_ACIK = !gelenCaliyor;
    sessizB.hidden = kameraB.hidden = gelenCaliyor || !s.akis;
    bitirB.setAttribute('aria-label', gelenCaliyor ? 'Reddet' : 'Aramayı bitir');
    bitirB.title = gelenCaliyor ? 'Reddet' : 'Aramayı bitir';
    var ses = s.akis && s.akis.getAudioTracks()[0];
    var sessiz = !!(ses && !ses.enabled);
    sessizB.setAttribute('aria-pressed', sessiz ? 'true' : 'false');
    sessizB.title = sessiz ? 'Sesi geri aç' : 'Sessize al';
    sessizB.setAttribute('aria-label', sessizB.title);
    kameraB.setAttribute('aria-pressed', s.kamera ? 'true' : 'false');
    kameraB.title = s.kamera ? 'Kamerayı kapat' : 'Kamerayı aç';
    kameraB.setAttribute('aria-label', kameraB.title);
  }
  function videoGuncelle(s) {
    if (o !== s) return;
    // Ekran paylaşırken kendi görüntün gösterilmez (paylaşılan ekrana girmesin).
    var kendim = !!(s.kamera && !s.ekranIz);
    var goster = !!(kendim || s.uzakKamera || s.uzakEkran);
    videoAlani.hidden = !goster;
    videoAlani.classList.toggle('ekran-var', !!s.uzakEkran);
    turE.textContent = s.uzakEkran ? 'Ekran paylaşımı' : s.ekranIz ? 'Ekranını paylaşıyorsun' : goster ? 'Görüntülü arama' : 'Sesli arama';
    avatarKutu.hidden = goster;
    ekranV.hidden = !s.uzakEkran;
    if (s.uzakEkran) oynat(ekranV);
    uzakV.style.visibility = s.uzakKamera ? 'visible' : 'hidden';
    yerelV.hidden = !kendim;
    if (kendim) { yerelV.srcObject = new MediaStream([s.kamera]); oynat(yerelV); }
    else yerelV.srcObject = null;
    if (s.uzakKamera) oynat(uzakV);
    pipB.hidden = !(s.uzakKamera && pipDestek());
    if (!s.uzakKamera) pipKapat();
  }
  function oynat(m) {
    var p = m.play();
    if (p && p.catch) p.catch(function (e) {
      if (m === uzakS && e.name === 'NotAllowedError') sesAcB.hidden = false;
    });
  }
  sesAcB.addEventListener('click', function () { sesAcB.hidden = true; oynat(uzakS); });

  /* ------------------------------------------------ Tam ekran, küçültme, PiP */
  var pencereB = el('aramaPencere'), kucultB = el('aramaKucult'), pipB = el('aramaPip'), tamB = el('aramaTam'), cerceve = null;
  function tamEkran(ac) {
    ekran.classList.toggle('tam', ac);
    tamB.title = ac ? 'Tam ekrandan çık' : 'Tam ekran';
    tamB.setAttribute('aria-label', tamB.title);
    // iPhone öğeleri gerçek tam ekran yapamaz; orada .tam sınıfı ekranı kaplar.
    try {
      var p = null;
      if (ac && ekran.requestFullscreen) p = ekran.requestFullscreen();
      else if (!ac && document.fullscreenElement) p = document.exitFullscreen();
      if (p && p.catch) p.catch(function () {});
    } catch (e) {}
  }
  function kucult(ac) {
    if (ac) tamEkran(false);
    ekran.classList.toggle('kucuk', ac);
    ekran.setAttribute('aria-modal', ac ? 'false' : 'true');
  }
  function pipDestek() {
    return !!((document.pictureInPictureEnabled && uzakV.requestPictureInPicture) ||
      (uzakV.webkitSupportsPresentationMode && uzakV.webkitSupportsPresentationMode('picture-in-picture')));
  }
  function pipAc() {
    if (!o || !o.uzakKamera || !pipDestek()) return;
    try {
      if (uzakV.requestPictureInPicture) {
        if (document.pictureInPictureElement === uzakV) return;
        uzakV.requestPictureInPicture().then(function () { kucult(true); }).catch(function () {});
      } else { uzakV.webkitSetPresentationMode('picture-in-picture'); kucult(true); }
    } catch (e) {}
  }
  function pipKapat() {
    try {
      if (document.pictureInPictureElement === uzakV) document.exitPictureInPicture().catch(function () {});
      else if (uzakV.webkitPresentationMode === 'picture-in-picture') uzakV.webkitSetPresentationMode('inline');
    } catch (e) {}
  }
  /* Destekleyen tarayıcılar uygulama değişince PiP'e kendiliğinden geçer. */
  uzakV.autoPictureInPicture = true;
  function medyaOturumu(eylem, is) {
    try { navigator.mediaSession.setActionHandler(eylem, is); } catch (e) {}
  }
  medyaOturumu('enterpictureinpicture', pipAc);
  medyaOturumu('hangup', function () { if (o) bitir(); });
  medyaOturumu('togglemicrophone', function () { sessizB.click(); });
  medyaOturumu('togglecamera', function () { kameraB.click(); });
  uzakV.addEventListener('leavepictureinpicture', function () { if (o) oynat(uzakV); });
  var sohbetB = el('aramaSohbet'), buyutB = el('aramaBuyut');
  sohbetB.addEventListener('click', function () {
    if (!o || !o.karsi) return;
    var u = new URL(A.mesajlarUrl, location.href);
    u.searchParams.set('kime', o.karsi);
    kucult(true);
    // Görüşme kesilmesin diye sohbet, sayfa yenilenmeden çerçevede açılır.
    if (cerceve || u.href !== location.href) cercevedeAc(u.href);
  });
  buyutB.addEventListener('click', function (e) { e.stopPropagation(); kucult(false); });
  el('aramaCarpi').addEventListener('click', function () { bitir(); });
  kucultB.addEventListener('click', function (e) { e.stopPropagation(); kucult(true); });
  pipB.addEventListener('click', pipAc);
  tamB.addEventListener('click', function () { tamEkran(!ekran.classList.contains('tam')); });
  document.addEventListener('fullscreenchange', function () { if (!document.fullscreenElement) ekran.classList.remove('tam'); });
  ekran.addEventListener('click', function (e) {
    if (ekran.classList.contains('kucuk') && !e.target.closest('button')) kucult(false);
  });

  /* Arama küçükken site bağlantıları çerçevede açılır; sayfa yenilenmediği için görüşme sürer. */
  function cercevedeAc(adres) {
    if (!cerceve) {
      cerceve = document.createElement('iframe');
      cerceve.className = 'arama-cerceve';
      cerceve.title = 'Site';
      document.body.appendChild(cerceve);
    }
    cerceve.src = adres;
  }
  function cerceveBitir() {
    if (!cerceve || o) return;
    var adres = cerceve.src;
    try { adres = cerceve.contentWindow.location.href; } catch (e) {}
    location.assign(adres);
  }
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[href]');
    if (!a || !o || !ekran.classList.contains('kucuk') || a.hasAttribute('download')) return;
    var u = new URL(a.href, location.href);
    if (u.origin !== location.origin || /wp-login|wp-admin/.test(u.pathname)) { a.target = '_blank'; a.rel = 'noopener'; return; }
    if (u.pathname === location.pathname && u.search === location.search && u.hash) return;
    e.preventDefault(); e.stopPropagation();
    cercevedeAc(u.href);
  }, true);
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (!o || !ekran.classList.contains('kucuk') || f.getAttribute('role') !== 'search') return;
    e.preventDefault();
    cercevedeAc(f.action + '?' + new URLSearchParams(new FormData(f)).toString());
  }, true);

  /* ------------------------------------------------------------ Zil sesi */
  var zil = null;
  function zilBasla(sessiz) {
    zilDur();
    function cal() {
      if (sessiz) return;
      zilSesi();
      if (window.RB_SES) window.RB_SES.cal('canli');
      if (navigator.vibrate) { try { navigator.vibrate([400, 200, 400]); } catch (e) {} }
    }
    cal(); zil = setInterval(cal, 2500);
  }
  function zilDur() { clearInterval(zil); zil = null; if (navigator.vibrate) { try { navigator.vibrate(0); } catch (e) {} } }
  /* Arama sesleri: Web Audio ile uretilir (dosya gerekmez).
     zil = gelen arama cagrisi sesi, bip = giden aramada calan ses,
     baglandi = karsi taraf kabul edince bip, bitti = gorusme bitis sesi. */
  var sesBaglam = null;
  function sesTon(frekanslar, sure, aralik) {
    try {
      var AC = window.AudioContext || window.webkitAudioContext;
      if (!AC) return;
      sesBaglam = sesBaglam || new AC();
      if (sesBaglam.state === 'suspended') sesBaglam.resume().catch(function () {});
      var t = sesBaglam.currentTime;
      frekanslar.forEach(function (f, i) {
        var o = sesBaglam.createOscillator(), g = sesBaglam.createGain();
        o.type = 'sine'; o.frequency.value = f;
        g.gain.setValueAtTime(0.0001, t + i * (aralik || 0));
        g.gain.exponentialRampToValueAtTime(0.18, t + i * (aralik || 0) + 0.02);
        g.gain.exponentialRampToValueAtTime(0.0001, t + i * (aralik || 0) + sure);
        o.connect(g); g.connect(sesBaglam.destination);
        o.start(t + i * (aralik || 0)); o.stop(t + i * (aralik || 0) + sure + 0.05);
      });
    } catch (e) {}
  }
  function zilSesi() { sesTon([440, 480], 0.9, 0.45); }
  function bipSesi() { sesTon([440], 0.8, 0); }
  function baglandiSesi() { sesTon([880], 0.25, 0); }
  function bittiSesi() { sesTon([660, 440], 0.3, 0.22); }

  /* ------------------------------------------------------------ Oturum */
  function yeniOturum(v) {
    var s = { id: 0, yon: 'giden', tur: 'ses', ad: '', avatar: '', kabul: false, son: 0, akis: null,
      kamera: null, uzakKamera: false, uzakEkran: false, ekranIz: null, ekranSes: null, ekranGonder: null, ekranSesGonder: null, pc: null, video: null, adaylar: [], gonderim: Promise.resolve(),
      bekci: null, sayac: null, baslangic: 0, deneme: 0, kopuk: null, hata: 0 };
    Object.keys(v).forEach(function (k) { s[k] = v[k]; });
    return s;
  }
  function birak(s) {
    clearTimeout(s.bekci); clearTimeout(s.kopuk); clearInterval(s.sayac);
    if (s.pc) { s.pc.onicecandidate = s.pc.ontrack = s.pc.onconnectionstatechange = null; s.pc.close(); s.pc = null; }
    if (s.akis) s.akis.getTracks().forEach(function (t) { t.stop(); });
    if (s.kamera) s.kamera.stop();
    ekranBirak(s);
    s.akis = s.kamera = null;
  }
  /* Aramayı yerelde kapatır; mesaj verilirse kısa süre ekranda kalır. */
  function kapat(mesaj) {
    var s = o;
    if (!s) return;
    o = null;
    window.RB_ARAMA_ACIK = false;
    pipKapat(); tamEkran(false); kucult(false);
    pencereB.hidden = pipB.hidden = sohbetB.hidden = buyutB.hidden = true;
    zilDur(); birak(s);
    uzakS.srcObject = uzakV.srcObject = yerelV.srcObject = ekranS.srcObject = ekranV.srcObject = null;
    payB.hidden = true; ekran.classList.remove('gelen-kart');
    videoAlani.hidden = true; avatarKutu.hidden = false; sesAcB.hidden = true;
    kabulB.hidden = sessizB.hidden = kameraB.hidden = true;
    if (mesaj) {
      yazi(mesaj);
      setTimeout(function () { if (!o) { ekran.hidden = true; cerceveBitir(); } }, mesaj.length > 60 ? 7000 : 2500);
    } else { ekran.hidden = true; cerceveBitir(); }
    planla(1500);
  }
  function bitir(mesaj) {
    var s = o;
    if (s && s.id) { reddedilen[s.id] = true; post('rb_arama_bitir', { arama_id: s.id }).catch(function () {}); }
    kapat(mesaj);
  }

  /* ------------------------------------------------------------ Medya */
  var KAMERA = { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } };
  var SES = { echoCancellation: true, noiseSuppression: true, autoGainControl: true };
  function destekVar() { return !!(window.RTCPeerConnection && navigator.mediaDevices && navigator.mediaDevices.getUserMedia); }
  function destekHatasi() {
    return window.isSecureContext ? 'Bu tarayıcı aramayı desteklemiyor. Chrome veya Safari ile aç.' : 'Arama için site https:// ile açılmalı.';
  }
  function izinHatasi(e) {
    if (e && e.name === 'NotAllowedError') return 'Mikrofon izni verilmedi. Tarayıcının site ayarlarından izin ver.';
    if (e && e.name === 'NotFoundError') return 'Mikrofon bulunamadı.';
    return 'Mikrofon açılamadı. Başka bir uygulama kullanıyor olabilir.';
  }
  function medyaAl(s) {
    return navigator.mediaDevices.getUserMedia({ audio: SES }).then(function (ses) {
      if (o !== s) { ses.getTracks().forEach(function (t) { t.stop(); }); throw new Error('iptal'); }
      s.akis = ses;
      if (s.tur !== 'goruntu') return;
      // Kamera açılamazsa arama sesli sürer.
      return navigator.mediaDevices.getUserMedia({ video: KAMERA }).then(function (g) {
        if (o !== s) { g.getTracks().forEach(function (t) { t.stop(); }); throw new Error('iptal'); }
        s.kamera = g.getVideoTracks()[0];
      }, function () {});
    });
  }
  /* Kullanıcı dokunuşu sırasında çağrılır: mobil tarayıcılar sesi sonradan engellemesin. */
  function sesHazirla(s) {
    // Sıra: mikrofon, kamera, ekran görüntüsü, ekran sesi
    s.uzak = [new MediaStream(), new MediaStream(), new MediaStream(), new MediaStream()];
    uzakS.srcObject = s.uzak[0]; ekranS.srcObject = s.uzak[3];
    oynat(uzakS); oynat(ekranS);
  }

  /* ------------------------------------------------------------ Bağlantı */
  function gonder(s, tip, veri) {
    var govde = { arama_id: s.id, tip: tip, veri: JSON.stringify(veri) };
    s.gonderim = s.gonderim.then(function () {
      if (o !== s) return;
      return post('rb_arama_sinyal', govde).catch(function () {
        return new Promise(function (r) { setTimeout(r, 1000); }).then(function () { return post('rb_arama_sinyal', govde); });
      });
    }).catch(function () {});
  }
  function durumBildir(s) { gonder(s, 'durum', { kamera: !!s.kamera, ekran: !!s.ekranIz }); }

  function baglantiKur(s, ice) {
    var pc = s.pc = new RTCPeerConnection({ iceServers: ice });
    pc.onicecandidate = function (e) { if (e.candidate && o === s) gonder(s, 'aday', e.candidate.toJSON()); };
    pc.ontrack = function (e) {
      var i = pc.getTransceivers().indexOf(e.transceiver);
      if (i < 0 || i > 3) return;
      s.uzak[i].addTrack(e.track);
      var m = [uzakS, uzakV, ekranV, ekranS][i];
      m.srcObject = s.uzak[i];
      oynat(m);
    };
    pc.onconnectionstatechange = function () {
      if (o !== s) return;
      var d = pc.connectionState;
      if (d === 'connected') {
        clearTimeout(s.bekci); clearTimeout(s.kopuk); s.bekci = null; s.deneme = 0;
        if (!s.baslangic) s.baslangic = Date.now();
        clearInterval(s.sayac); sureYaz(s); s.sayac = setInterval(function () { sureYaz(s); }, 1000);
      } else if (d === 'disconnected' || d === 'failed') {
        clearInterval(s.sayac); yazi('Bağlantı zayıf, yeniden bağlanılıyor…');
        bekciKur(s);
        clearTimeout(s.kopuk);
        s.kopuk = setTimeout(function () { yenidenBaglan(s); }, d === 'failed' ? 0 : 4000);
      }
    };
  }
  function sureYaz(s) {
    var t = Math.floor((Date.now() - s.baslangic) / 1000), dk = Math.floor(t / 60), sn = t % 60;
    yazi('Görüşme sürüyor · ' + dk + ':' + (sn < 10 ? '0' : '') + sn);
    // En uzun gorusme 1 saat: son 5 dakikada bir hatirlat, dolunca bitir.
    if (t >= 3600) { bitir('Görüşme süresi doldu (1 saat).'); return; }
    if (t === 3300 && o === s) yazi('Görüşme 5 dakika içinde otomatik bitecek · ' + dk + ':' + (sn < 10 ? '0' : '') + sn);
  }
  function bekciKur(s) {
    if (s.bekci) return;
    s.bekci = setTimeout(function () {
      // Arka plandayken kurulmuş görüşmeyi kapatma; öne dönünce yeniden sayılır.
      if (o === s && document.hidden && s.baslangic) { s.bekci = null; bekciKur(s); return; }
      if (o === s) bitir('Bağlantı kurulamadı. Bu ağlar doğrudan bağlantıya izin vermiyor olabilir (TURN sunucusu gerekir).');
    }, 30000);
  }
  function teklifGonder(s, yeniden) {
    return s.pc.createOffer(yeniden ? { iceRestart: true } : {}).then(function (t) {
      return s.pc.setLocalDescription(t);
    }).then(function () {
      if (o === s) gonder(s, 'teklif', { type: 'offer', sdp: s.pc.localDescription.sdp });
    });
  }
  /* Wi-Fi / mobil veri değişiminde: yalnızca arayan yeni teklif üretir. */
  function yenidenBaglan(s) {
    if (o !== s || !s.pc || s.yon !== 'giden' || s.deneme >= 2 || s.pc.connectionState === 'connected') return;
    s.deneme++;
    teklifGonder(s, true).catch(function () {});
  }
  function adaylariEkle(s) {
    var liste = s.adaylar.splice(0);
    liste.forEach(function (a) { s.pc.addIceCandidate(a).catch(function () {}); });
  }
  function sinyalIsle(s, m) {
    if (o !== s || !s.pc || !m.veri) return Promise.resolve();
    var pc = s.pc;
    if (m.tip === 'durum') { s.uzakKamera = !!m.veri.kamera; s.uzakEkran = !!m.veri.ekran; videoGuncelle(s); return Promise.resolve(); }
    if (m.tip === 'aday') {
      s.adaylar.push(m.veri);
      if (pc.remoteDescription) adaylariEkle(s);
      return Promise.resolve();
    }
    if (m.tip === 'yanit' && s.yon === 'giden' && pc.signalingState === 'have-local-offer') {
      return pc.setRemoteDescription(m.veri).then(function () { adaylariEkle(s); });
    }
    if (m.tip === 'teklif' && s.yon === 'gelen') {
      return pc.setRemoteDescription(m.veri).then(function () {
        var isler = pc.getTransceivers().slice(0, 4).map(function (t, i) {
          t.direction = 'sendrecv';
          if (i === 1) s.video = t.sender;
          if (i === 2) s.ekranGonder = t.sender;
          if (i === 3) s.ekranSesGonder = t.sender;
          return t.sender.replaceTrack([s.akis.getAudioTracks()[0], s.kamera, s.ekranIz, s.ekranSes][i]);
        });
        return Promise.all(isler);
      }).then(function () { return pc.createAnswer(); })
        .then(function (y) { return pc.setLocalDescription(y); })
        .then(function () {
          adaylariEkle(s);
          gonder(s, 'yanit', { type: 'answer', sdp: pc.localDescription.sdp });
          durumBildir(s); dugmeler(s);
        });
    }
    return Promise.resolve();
  }

  /* ------------------------------------------------------------ Yoklama */
  function planla(ms) {
    clearTimeout(yoklaZaman);
    yoklaZaman = setTimeout(yokla, ms);
  }
  function aralik() {
    if (!o) return document.hidden ? 10000 : 3500;
    return o.pc && o.pc.connectionState === 'connected' ? 2500 : 1000;
  }
  function yokla() {
    if (yoklaSurer) return planla(500);
    yoklaSurer = true;
    var s = o, is;
    if (s && !s.id) is = Promise.resolve();
    else if (!s) {
      is = post('rb_arama_durum', {}).then(function (d) {
        if (o || !d.gelen || reddedilen[d.gelen.id]) return;
        o = yeniOturum({ id: d.gelen.id, yon: 'gelen', tur: d.gelen.tur, karsi: d.gelen.karsi, ad: d.gelen.ad, avatar: d.gelen.avatar });
        ekranAc(o);
        yazi('Sizi ' + (d.gelen.tur === 'goruntu' ? 'görüntülü' : 'sesli') + ' arıyor…');
        zilBasla(d.gelen.dnd);
      });
    } else {
      is = post('rb_arama_durum', { arama_id: s.id, son: s.son }).then(function (d) {
        if (o !== s) return;
        s.hata = 0;
        if (d.durum === 'baska') return kapat(s.kabul ? 'Görüşme başka bir cihazda.' : 'Arama başka bir cihazda yanıtlandı.');
        if (d.durum === 'bitti') {
          if (s.kabul) bittiSesi();
          return kapat({ red: 'Arama reddedildi.', iptal: 'Arama iptal edildi.', kapandi: 'Görüşme bitti.' }[d.neden]
            || (s.kabul ? 'Bağlantı koptu.' : 'Cevap yok.'));
        }
        if (d.durum === 'aktif' && s.yon === 'giden' && !s.kabul) {
          s.kabul = true; baglandiSesi(); yazi('Bağlanıyor…'); bekciKur(s); dugmeler(s);
        }
        return d.sinyaller.reduce(function (z, m) {
          return z.then(function () {
            s.son = Math.max(s.son, m.id);
            return sinyalIsle(s, m).catch(function () {});
          });
        }, Promise.resolve());
      }).catch(function () {
        // Kısa kesintilerde görüşme sürer; bağlantı kurulmadıysa bekçi kapatır.
        if (o === s && ++s.hata > 20 && (!s.pc || s.pc.connectionState !== 'connected')) kapat('Sunucuya ulaşılamıyor.');
      });
    }
    is.catch(function () {}).then(function () { yoklaSurer = false; planla(aralik()); });
  }

  /* ------------------------------------------------------------ Arama başlat */
  function ara(b) {
    if (o) return;
    var s = o = yeniOturum({ yon: 'giden', tur: b.getAttribute('data-arama-ac') === 'goruntu' ? 'goruntu' : 'ses',
      karsi: b.getAttribute('data-karsi-id'), ad: b.getAttribute('data-karsi-ad') || 'Üye', avatar: b.getAttribute('data-karsi-avatar') || '' });
    ekranAc(s);
    if (!destekVar()) return kapat(destekHatasi());
    sesHazirla(s);
    yazi('Mikrofon izni bekleniyor…');
    medyaAl(s).then(function () {
      if (o !== s) return;
      yazi('Aranıyor…'); bipSesi(); dugmeler(s); videoGuncelle(s);
      return post('rb_arama_baslat', { karsi_id: b.getAttribute('data-karsi-id'), tur: s.tur }).then(function (d) {
        if (o !== s) { post('rb_arama_bitir', { arama_id: d.id }).catch(function () {}); return; }
        s.id = d.id;
        baglantiKur(s, d.ice);
        s.pc.addTransceiver(s.akis.getAudioTracks()[0], { direction: 'sendrecv', streams: [s.akis] });
        var v = s.pc.addTransceiver('video', { direction: 'sendrecv', streams: [s.akis] });
        s.video = v.sender;
        s.ekranGonder = s.pc.addTransceiver('video', { direction: 'sendrecv' }).sender;
        s.ekranSesGonder = s.pc.addTransceiver('audio', { direction: 'sendrecv' }).sender;
        return s.video.replaceTrack(s.kamera).then(function () { return teklifGonder(s); }).then(function () {
          durumBildir(s); planla(500);
        });
      }).catch(function (e) { if (o === s) bitir(e.message); });
    }, function (e) { if (o === s) kapat(izinHatasi(e)); });
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-arama-ac]');
    if (b) ara(b);
  });

  /* ------------------------------------------------------------ Düğmeler */
  kabulB.addEventListener('click', function () {
    var s = o;
    if (!s || s.yon !== 'gelen' || s.kabul) return;
    if (!destekVar()) { yazi(destekHatasi()); return; }
    kabulB.disabled = true;
    zilDur();
    sesHazirla(s);
    yazi('Mikrofon izni bekleniyor…');
    medyaAl(s).then(function () {
      return post('rb_arama_kabul', { arama_id: s.id }).then(function (d) {
        if (o !== s) { post('rb_arama_bitir', { arama_id: s.id }).catch(function () {}); return; }
        s.kabul = true;
        baglandiSesi();
        baglantiKur(s, d.ice);
        bekciKur(s);
        yazi('Bağlanıyor…'); dugmeler(s); videoGuncelle(s);
        planla(0);
      }).catch(function (err) { if (o === s) kapat(err.message); });
    }, function (err) {
      if (o !== s) return;
      kabulB.disabled = false;
      yazi(izinHatasi(err));
    });
  });
  bitirB.addEventListener('click', function () {
    if (!o) { ekran.hidden = true; return; }
    bitir();
  });
  sessizB.addEventListener('click', function () {
    if (!o || !o.akis) return;
    o.akis.getAudioTracks().forEach(function (t) { t.enabled = !t.enabled; });
    dugmeler(o);
  });
  kameraB.addEventListener('click', function () {
    var s = o;
    if (!s || !s.akis) return;
    function uygula() {
      var p = s.video ? s.video.replaceTrack(s.kamera) : Promise.resolve();
      p.catch(function () {}).then(function () {
        if (o !== s) return;
        kameraB.disabled = false;
        dugmeler(s); videoGuncelle(s);
        if (s.video) durumBildir(s);
      });
    }
    kameraB.disabled = true;
    if (s.kamera) { s.kamera.stop(); s.kamera = null; uygula(); return; }
    navigator.mediaDevices.getUserMedia({ video: KAMERA }).then(function (g) {
      if (o !== s) { g.getTracks().forEach(function (t) { t.stop(); }); kameraB.disabled = false; return; }
      s.kamera = g.getVideoTracks()[0];
      uygula();
    }, function () {
      kameraB.disabled = false;
      if (o === s) yazi('Kamera açılamadı. Kamera iznini kontrol et.');
    });
  });

  /* ------------------------------------------------------------ Ekran paylaşımı */
  function ekranBirak(s) {
    [s.ekranIz, s.ekranSes].forEach(function (t) { if (t) { t.onended = null; t.stop(); } });
    s.ekranIz = s.ekranSes = null;
  }
  function ekranGuncelle(s) {
    Promise.all([s.ekranGonder.replaceTrack(s.ekranIz), s.ekranSesGonder.replaceTrack(s.ekranSes)])
      .catch(function () {}).then(function () {
        if (o !== s) return;
        dugmeler(s); videoGuncelle(s); durumBildir(s);
      });
  }
  payB.addEventListener('click', function () {
    var s = o;
    if (!s || !s.ekranGonder) return;
    if (s.ekranIz) { ekranBirak(s); ekranGuncelle(s); return; }
    if (!navigator.mediaDevices.getDisplayMedia) { yazi('Bu cihazda ekran paylaşımı desteklenmiyor.'); return; }
    navigator.mediaDevices.getDisplayMedia({ video: { frameRate: 15 }, audio: true, selfBrowserSurface: 'exclude', systemAudio: 'include' }).then(function (g) {
      if (o !== s) { g.getTracks().forEach(function (t) { t.stop(); }); return; }
      s.ekranIz = g.getVideoTracks()[0];
      s.ekranSes = g.getAudioTracks()[0] || null;
      s.ekranIz.onended = function () { if (o === s) { ekranBirak(s); ekranGuncelle(s); } };
      ekranGuncelle(s);
      if (!s.ekranSes) yazi('Ekran sesi paylaşılmadı.');
    }, function () { yazi('Ekran paylaşımı başlatılamadı. İzni kontrol et.'); });
  });

  /* Görüşme sürerken sayfadan çıkılırsa karşı taraf boşta beklemesin. */
  window.addEventListener('beforeunload', function (e) {
    if (o && (o.kabul || o.yon === 'giden')) { e.preventDefault(); e.returnValue = ''; }
  });
  window.addEventListener('pagehide', function () {
    if (!o || !o.id || (o.yon === 'gelen' && !o.kabul)) return;
    var fd = new FormData();
    fd.append('action', 'rb_arama_bitir'); fd.append('nonce', A.nonce);
    fd.append('cihaz', cihaz); fd.append('arama_id', o.id);
    navigator.sendBeacon(A.ajaxUrl, fd);
    kapat();
  });
  document.addEventListener('visibilitychange', function () {
    if (document.hidden) return;
    planla(0);
    var s = o;
    if (!s || !s.pc) return;
    if (s.pc.connectionState !== 'connected' && s.baslangic) {
      clearTimeout(s.bekci); s.bekci = null; bekciKur(s); yenidenBaglan(s);
    }
    oynat(uzakS); oynat(ekranS); if (s.uzakKamera) oynat(uzakV); if (s.uzakEkran) oynat(ekranV);
  });

  planla(800);
})();
