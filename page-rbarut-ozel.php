<?php
/**
 * Özel sonuç sayfası: e-posta onay ve şifre belirleme bağlantıları
 * buraya gelir (?rb=eposta-onayla / ?rb=sifre-belirle).
 */
if (!defined('ABSPATH')) exit;
get_header();

$rb_sonuc = isset($GLOBALS['rb_ozel_sonuc']) && is_array($GLOBALS['rb_ozel_sonuc']) ? $GLOBALS['rb_ozel_sonuc'] : null;
$rb_token = isset($_GET['token']) ? sanitize_text_field(wp_unslash($_GET['token'])) : '';
$rb_tur = isset($_GET['rb']) ? sanitize_text_field(wp_unslash($_GET['rb'])) : '';
?>
    <!-- KOLLAR -->
    <div class="kollar">
      <main class="sol">
        <div class="yol" id="yol">Hesap</div>

        <section class="sayfa" id="sayfa-genel">
          <?php if ($rb_sonuc) : ?>
            <h2 style="margin:0 0 8px;font-size:18px;font-weight:500"><?php echo esc_html($rb_sonuc['baslik']); ?></h2>
            <p style="margin:0;font-size:14px;line-height:1.7"><?php echo esc_html($rb_sonuc['metin']); ?></p>
          <?php elseif ($rb_tur === 'sifre-belirle') : ?>
            <h2 style="margin:0 0 8px;font-size:18px;font-weight:500">Şifreni belirle</h2>
            <form class="iletisim-form" id="sifreBelirleForm" style="max-width:420px">
              <input type="hidden" name="token" value="<?php echo esc_attr($rb_token); ?>">
              <input type="password" name="sifre1" placeholder="Yeni şifre (en az 8 karakter)" aria-label="Yeni şifre" autocomplete="new-password" required>
              <input type="password" name="sifre2" placeholder="Yeni şifre (tekrar)" aria-label="Yeni şifre tekrar" autocomplete="new-password" required>
              <div class="dugmeler" style="justify-content:flex-start"><button class="dugme" type="submit">Şifreyi belirle</button></div>
            </form>
          <?php else : ?>
            <h2 style="margin:0 0 8px;font-size:18px;font-weight:500">Bağlantı</h2>
            <p style="margin:0;font-size:14px;line-height:1.7">Bu bağlantı geçersiz veya süresi dolmuş olabilir. <a href="<?php echo esc_url(rb_sayfa_url('ayarlar')); ?>">Ayarlar</a> sayfasından yeni bağlantı isteyebilirsin.</p>
          <?php endif; ?>
        </section>
      </main>

      <?php get_template_part('template-parts/sag-menu'); ?>
    </div>
<?php get_footer(); ?>
