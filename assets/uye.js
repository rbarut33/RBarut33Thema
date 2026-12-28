(function () {
  var pencere = document.getElementById('rb-uye-pencere');
  var ac = document.getElementById('rb-uye-ac');
  if (pencere && ac && pencere.showModal) {
    ac.addEventListener('click', function (e) { e.preventDefault(); pencere.showModal(); });
    pencere.addEventListener('click', function (e) { if (e.target === pencere || e.target.closest('[data-kapat]')) pencere.close(); });
  }
  document.querySelectorAll('.rb-uyelik').forEach(function (kutu) {
    var kayit = kutu.querySelector('.rb-kayit'), kodForm = kutu.querySelector('.rb-kod');
    kutu.querySelectorAll('[data-uyelik]').forEach(function (d) {
      d.addEventListener('click', function () {
        kutu.querySelectorAll('[data-uyelik]').forEach(function (o) { o.setAttribute('aria-selected', o === d); });
        kutu.querySelectorAll('[data-pano]').forEach(function (p) { p.hidden = p.dataset.pano !== d.dataset.uyelik; });
      });
    });
    if (!kayit) return;
    var not = kutu.querySelector('[data-pano=kayit] .rb-giris-not'), bilet = '', saat = 0;
    function hata(m) { not.textContent = m || ''; not.hidden = !m; }
    function gonder(yol, veri) {
      return fetch(window.RB_UYE.api + yol, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(veri) })
        .then(function (r) { return r.json().then(function (j) { if (!r.ok) throw new Error(j.message || 'İşlem yapılamadı.'); return j; }); });
    }
    /* Kodu almak için uygulama değiştirince sekme yenilenirse kod kutusu geri gelir. */
    function sakla(v) { try { if (v) sessionStorage.setItem('rb_bilet', v); else sessionStorage.removeItem('rb_bilet'); } catch (e) {} }
    function kodBekle() { kayit.hidden = true; kodForm.hidden = false; clearInterval(saat); saat = setInterval(yokla, 4000); }
    function tamam() {
      clearInterval(saat); sakla(''); bilet = '';
      var p = kodForm.querySelector('.rb-onay-durum');
      p.classList.add('tamam'); p.querySelector('span').textContent = 'Hesabınız doğrulandı. Giriş yapılıyor…';
      setTimeout(function () { location.href = kutu.dataset.don; }, 1200);
    }
    function yokla() {
      if (bilet && !document.hidden) gonder('kayit-durum', { bilet: bilet }).then(function (j) { if (j.onaylandi) tamam(); }).catch(function () {});
    }
    document.addEventListener('visibilitychange', yokla);
    kayit.addEventListener('submit', function (e) {
      e.preventDefault(); hata();
      var d = kayit.querySelector('button'); d.disabled = true;
      gonder('kayit', { ad: kayit.elements.ad.value, eposta: kayit.elements.eposta.value, parola: kayit.elements.parola.value })
        .then(function (j) { bilet = j.bilet; sakla(bilet); kodBekle(); })
        .catch(function (x) { hata(x.message); }).then(function () { d.disabled = false; });
    });
    kodForm.addEventListener('submit', function (e) {
      e.preventDefault(); hata();
      gonder('kayit-kod', { bilet: bilet, kod: kodForm.elements.kod.value }).then(tamam).catch(function (x) { hata(x.message); if (/yeniden gönder/.test(x.message)) { sakla(''); bilet = ''; clearInterval(saat); kodForm.hidden = true; kayit.hidden = false; } });
    });
    var eski = ''; try { eski = sessionStorage.getItem('rb_bilet') || ''; } catch (e) {}
    if (eski) {
      bilet = eski; kodBekle(); yokla();
      var sekme = kutu.querySelector('[data-uyelik=kayit]'); if (sekme) sekme.click();
      var ev = kutu.closest('dialog'); if (ev && ev.showModal && !ev.open) ev.showModal();
    }
  });
})();
