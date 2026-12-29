<?php
/* Hata bildirimi metni ve paylaşım düğmeleri. */
if (!defined('ABSPATH')) { exit; }
$rb_hf = isset($rb_hf) && is_array($rb_hf) ? $rb_hf : [];
?>
<section class="rb-hata-bildir" data-tur="<?php echo esc_attr($rb_hf['tur'] ?? 'Hata'); ?>" data-bolum="<?php echo esc_attr($rb_hf['bolum'] ?? ''); ?>" data-neden="<?php echo esc_attr($rb_hf['neden'] ?? ''); ?>" data-adres="<?php echo esc_attr($rb_hf['adres'] ?? ''); ?>">
  <h2>Hata bildirimi</h2>
  <p>Oluşturulan teknik bilgileri kopyalayarak destek ekibine iletebilirsiniz.</p>
  <label class="screen-reader-text" for="rb-hata-metni">Hata bildirim metni</label>
  <textarea id="rb-hata-metni" readonly rows="8"></textarea>
  <div class="rb-hata-butonlar">
    <button type="button" class="rb-hata-kopyala">Metni kopyala</button>
    <button type="button" class="rb-hata-eposta">E-posta ile bildir</button>
    <button type="button" class="rb-hata-messenger">Messenger ile bildir</button>
  </div>
  <p class="rb-hata-durum" role="status" aria-live="polite"></p>
  <p class="rb-hata-messenger-not">Messenger üzerinden ulaşabilmek için <a href="https://www.facebook.com/RBarut33Web" target="_blank" rel="noopener noreferrer">RBarut33 Facebook sayfasını</a> takip ediyor olmanız gerekebilir.</p>
</section>
<script>
(function () {
  var box = document.currentScript && document.currentScript.previousElementSibling;
  if (!box || !box.classList.contains('rb-hata-bildir')) {
    box = document.querySelector('.rb-hata-bildir');
  }
  if (!box || box.dataset.ready === '1') return;
  box.dataset.ready = '1';
  var alan = box.querySelector('textarea');
  var durum = box.querySelector('.rb-hata-durum');
  var metin = [
    'RBarut33 hata bildirimi',
    'Hata: ' + (box.dataset.tur || 'Belirtilmedi'),
    'Bölüm: ' + (box.dataset.bolum || 'Belirtilmedi'),
    'Neden kodu: ' + (box.dataset.neden || 'bilinmiyor'),
    'Sayfa: ' + (box.dataset.adres || location.href),
    'Gelinen sayfa: ' + (document.referrer || 'Belirtilmedi'),
    'Zaman: ' + new Date().toLocaleString('tr-TR'),
    'Tarayıcı: ' + navigator.userAgent
  ].join('\n');
  alan.value = metin;
  function bildir(mesaj) { durum.textContent = mesaj; }
  function kopyala() {
    if (navigator.clipboard && navigator.clipboard.writeText) {
      return navigator.clipboard.writeText(metin).then(function () {
        bildir('Hata bildirimi metni kopyalandı.');
      }).catch(function () { alan.focus(); alan.select(); bildir('Metni seçip kopyalayabilirsiniz.'); });
    }
    alan.focus(); alan.select();
    var ok = false;
    try { ok = document.execCommand('copy'); } catch (e) {}
    bildir(ok ? 'Hata bildirimi metni kopyalandı.' : 'Metni seçip kopyalayabilirsiniz.');
    return Promise.resolve();
  }
  box.querySelector('.rb-hata-kopyala').addEventListener('click', kopyala);
  box.querySelector('.rb-hata-eposta').addEventListener('click', function () {
    var konu = 'RBarut33 hata bildirimi: ' + (box.dataset.bolum || box.dataset.tur || 'Hata');
    location.href = 'mailto:RBarut33@gmail.com?subject=' + encodeURIComponent(konu) + '&body=' + encodeURIComponent(metin);
  });
  box.querySelector('.rb-hata-messenger').addEventListener('click', function () {
    kopyala().then(function () { window.open('https://m.me/RBarut33Web', '_blank', 'noopener'); });
  });
})();
</script>
