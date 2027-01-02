/* Galaxy Bordo bildirim yoklaması (eski depo bildirim.js'ten uyarlandı).
   REST rb/v1/durum'u yoklar: yeni özel mesaj + canlı yayın + bildirim sayısı. */
(function () {
  var C = window.RB_BILDIRIM; if (!C || !C.ben) return;
  C.ben = +C.ben;
  function oku(k, v) { try { var x = JSON.parse(localStorage.getItem(k)); return x == null ? v : x; } catch (e) { return v; } }
  function yaz(k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} }
  var ses;
  document.addEventListener('pointerdown', function () {
    var A = window.AudioContext || window.webkitAudioContext;
    if (!ses && A) ses = new A();
    if (ses && ses.state === 'suspended') ses.resume();
  });
  var SESLER = { sohbet: [[520, 0, .12]], ozel: [[880, 0, .14], [1320, .17, .22]], canli: [[1046, 0, .35], [784, .3, .35], [1046, .6, .35], [1568, .9, .6]] };
  function cal(tur) {
    if (!ses || !oku('rb_ses_' + tur, true)) return;
    (SESLER[tur] || []).forEach(function (n) {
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
    a.style.cssText = 'position:fixed;left:50%;transform:translateX(-50%);bottom:18px;z-index:9999;background:#8a1f36;color:#fff;padding:10px 16px;border-radius:10px;font-size:14px;text-decoration:none;box-shadow:0 4px 18px rgba(0,0,0,.25)';
    document.body.appendChild(a); setTimeout(function () { a.remove(); }, 7000);
  }
  var bilinen = null, canliOturum = null;
  function cek() {
    fetch(C.api, { credentials: 'same-origin', cache: 'no-store', headers: C.nonce ? { 'X-WP-Nonce': C.nonce } : {} })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (j) {
        if (!j) return;
        var gorulen = oku('rb_gorulen_' + C.ben, {}), sayi = 0, yeni = null;
        (j.ozeller || []).forEach(function (o) {
          if (o.son > (gorulen[o.id] || 0)) sayi++;
          if (bilinen && o.son > (bilinen[o.id] || 0)) yeni = o;
        });
        bilinen = {}; (j.ozeller || []).forEach(function (o) { bilinen[o.id] = o.son; });
        document.querySelectorAll('[data-rozet=mesajlar]').forEach(function (e) { e.textContent = sayi; e.hidden = !sayi; });
        var bEl = document.querySelector('.bas-sag .zil-badge') || document.querySelector('.bas-sag .sayac');
        if (bEl && typeof j.bildirimSayi === 'number') { bEl.textContent = j.bildirimSayi; bEl.style.display = j.bildirimSayi ? '' : 'none'; }
        if (yeni && !j.dnd && oku('rb_ses_ozel', true)) { cal('ozel'); bildiri('✉️ ' + yeni.ad + ' sana mesaj gönderdi', C.mesajUrl + '?kime=' + yeni.id); }
        if (j.canli && j.canli.canli) {
          var oturum = j.canli.oturum || '';
          if (canliOturum && oturum && canliOturum !== oturum && !j.dnd) {
            cal('canli'); bildiri('🔴 Canlı yayın başladı! İzlemek için dokun.', C.canliUrl);
          }
          canliOturum = oturum;
        }
      }).catch(function () {})
      .then(function () { setTimeout(cek, document.hidden ? 30000 : 8000); });
  }
  cek();
})();
