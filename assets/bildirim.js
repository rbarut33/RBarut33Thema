(function () {
  var C = window.RB_BILDIRIM; if (!C) return;
  C.ben = +C.ben;
  function oku(k, v) { try { var x = JSON.parse(localStorage.getItem(k)); return x == null ? v : x; } catch (e) { return v; } }
  function yaz(k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} }
  var ses;
  document.addEventListener('pointerdown', function () {
    var A = window.AudioContext || window.webkitAudioContext;
    if (!ses && A) ses = new A();
    if (ses && ses.state === 'suspended') ses.resume();
  });
  /* Üç ayrı ses: sohbet (tek pes tık), özel (yükselen çift), canlı (zil). */
  var SESLER = { sohbet: [[520, 0, .12]], ozel: [[880, 0, .14], [1320, .17, .22]], canli: [[1046, 0, .35], [784, .3, .35], [1046, .6, .35], [1568, .9, .6]] };
  function cal(tur) {
    if (!ses || !oku('rb_ses_' + tur, true)) return;
    if (tur === 'sohbet' && C.tercih && C.tercih.sohbet === false) return;
    if (tur === 'ozel' && C.tercih && C.tercih.ozel === false) return;
    SESLER[tur].forEach(function (n) {
      var o = ses.createOscillator(), g = ses.createGain(), t = ses.currentTime + n[1];
      o.type = tur === 'canli' ? 'triangle' : 'sine'; o.frequency.value = n[0];
      g.gain.setValueAtTime(.12, t); g.gain.exponentialRampToValueAtTime(.001, t + n[2]);
      o.connect(g); g.connect(ses.destination); o.start(t); o.stop(t + n[2]);
    });
  }
  window.RB_SES = { cal: cal, oku: oku, yaz: yaz };

  function bildiri(yazi, adres) {
    var eski = document.getElementById('rb-toast'); if (eski) eski.remove();
    var a = document.createElement('a'); a.id = 'rb-toast'; a.href = adres; a.textContent = yazi;
    document.body.appendChild(a); setTimeout(function () { a.remove(); }, 7000);
  }
  var bilinen = null;
  function cek() {
    fetch(C.api, { credentials: 'same-origin', cache: 'no-store', headers: C.nonce ? { 'X-WP-Nonce': C.nonce } : {} })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (j) {
        if (!j) return;
        var rozet = document.getElementById('rb-canli-rozet');
        if (rozet) rozet.hidden = !j.canli.canli;
        if (j.canli.canli && oku('rb_canli_son', '') !== j.canli.oturum && ses) {
          yaz('rb_canli_son', j.canli.oturum);
          cal('canli'); bildiri('🔴 RBarut33 canlı yayında!', C.canliUrl);
        }
        if (!C.ben) return;
        var gorulen = oku('rb_gorulen_' + C.ben, {}), sayi = 0, yeni = null;
        j.ozeller.forEach(function (o) {
          if (o.son > (gorulen[o.id] || 0)) sayi++;
          if (bilinen && o.son > (bilinen[o.id] || 0)) yeni = o;
        });
        bilinen = {}; j.ozeller.forEach(function (o) { bilinen[o.id] = o.son; });
        document.querySelectorAll('[data-rozet=mesajlar]').forEach(function (e) { e.textContent = sayi; e.hidden = !sayi; });
        if (yeni && oku('rb_ses_ozel', true) && !(C.tercih && C.tercih.ozel === false)) { cal('ozel'); bildiri('✉️ ' + yeni.ad + ' sana mesaj gönderdi', C.mesajUrl + '&kisi=' + yeni.id); }
      }).catch(function () {})
      .then(function () { setTimeout(cek, document.hidden ? 30000 : 8000); });
  }
  cek();
})();
