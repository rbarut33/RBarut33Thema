/* @ yazınca üye önerisi (engelliler listede çıkmaz) */
(function () {
  if (!window.RB_ETIKET) return;
  var kutu = null, zaman = null;
  function kapat() { if (kutu) kutu.remove(); kutu = null; }
  document.addEventListener('input', function (e) {
    var t = e.target;
    if (!t.matches('textarea#comment, #rb-metin')) return;
    clearTimeout(zaman);
    var m = t.value.slice(0, t.selectionStart).match(/(^|\s)@([^\s@]*)$/);
    if (!m) return kapat();
    zaman = setTimeout(function () {
      var u = RB_ETIKET.api + (RB_ETIKET.api.indexOf('?') < 0 ? '?' : '&') + 'q=' + encodeURIComponent(m[2]);
      fetch(u, { credentials: 'same-origin', headers: { 'X-WP-Nonce': RB_ETIKET.nonce } })
        .then(function (r) { if (!r.ok) throw r; return r.json(); })
        .then(function (l) {
          kapat();
          if (!l.length) return;
          kutu = document.createElement('div'); kutu.className = 'rb-etiket-oneri';
          l.forEach(function (k) {
            var b = document.createElement('button'); b.type = 'button'; b.textContent = k.ad + ' @' + k.etiket;
            b.onclick = function () {
              var son = t.selectionStart, bas = son - m[2].length - 1;
              t.value = t.value.slice(0, bas) + '@' + k.etiket + ' ' + t.value.slice(son);
              kapat(); t.focus();
            };
            kutu.appendChild(b);
          });
          var yer = t.closest('form') || t.parentNode;
          yer.parentNode.insertBefore(kutu, yer);
        }).catch(kapat);
    }, 250);
  });
})();
