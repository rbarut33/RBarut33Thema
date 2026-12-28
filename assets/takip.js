/* Yazar takip düğmesi: tıklanınca takip durumunu değiştirir. */
(function () {
  if (!window.RB_TAKIP) return;
  document.addEventListener('click', function (e) {
    var b = e.target.closest('.rb-takip');
    if (!b) return;
    e.preventDefault();
    b.disabled = true;
    fetch(RB_TAKIP.api + b.getAttribute('data-takip'), { method: 'POST', credentials: 'same-origin', headers: { 'X-WP-Nonce': RB_TAKIP.nonce } })
      .then(function (r) { if (!r.ok) throw r; return r.json(); })
      .then(function (d) {
        var on = !!d.secili;
        b.classList.toggle('secili', on);
        b.setAttribute('aria-pressed', on ? 'true' : 'false');
        b.textContent = on ? 'Takipten çık' : 'Takip et';
      })
      .catch(function () { b.textContent = 'Olmadı, tekrar dene'; })
      .then(function () { b.disabled = false; });
  });
})();
