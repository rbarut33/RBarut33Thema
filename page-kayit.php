<?php
/**
 * Tekli kayıt sayfası (slug: kayit): yalnızca kayıt formu.
 * Yorum yaparken, sohbete girerken vb. kayıt gereken yerlerden buraya yönlendirilir.
 * Kayıt işlemi: mevcut tema AJAX akışı (rb_kayit) + güvenlik mu-plugin matematik/honeypot koruması.
 * Kaydedilen kullanıcı WordPress'in wp_users tablosuna gider; diğer giriş ekranlarıyla aynı hesaptır.
 * Template Name: Kayıt
 */
if (!defined('ABSPATH')) exit;

// Giris yapmis kullaniciyi profiline gonder (baslik gonderilmeden once).
if (is_user_logged_in()) {
    wp_safe_redirect(rb_sayfa_url('profil'));
    exit;
}
get_header();
?>
    <!-- KOLLAR -->
    <div class="kollar">
      <main class="sol">
        <div class="yol" id="yol">Kayıt ol</div>
        <section class="sayfa" id="sayfa-kayit">
          <div class="uye-kutu">
            <h2>Kayıt ol</h2>
            <p style="font-size:14px;line-height:1.6">Birkaç saniyede hesabını oluştur, aramıza katıl. Kayıt olunca e-postana bir doğrulama bağlantısı gönderilir; bağlantıya dokunarak hesabını doğrularsın.</p>
            <form method="post" class="iletisim-form" id="tekilKayitForm" autocomplete="on">
              <input type="text" name="ad" placeholder="Kullanıcı adı" aria-label="Kullanıcı adı" autocomplete="username" required>
              <input type="email" name="eposta" placeholder="E-posta" aria-label="E-posta" autocomplete="email" required>
              <?php echo function_exists('rb_guvenlik_kayit_alanlari_html') ? rb_guvenlik_kayit_alanlari_html() : ''; ?>
              <p class="hata" id="tekilKayitHata" role="alert" hidden></p>
              <div class="dugmeler" style="justify-content:flex-start"><button class="dugme" type="submit" id="tekilKayitBtn">Kayıt ol</button></div>
            </form>
            <p style="font-size:14px">Zaten üye misin? <a href="<?php echo esc_url(rb_sayfa_url('giris')); ?>">Giriş yap</a></p>
            <p style="font-size:14px"><a href="<?php echo esc_url(home_url('/?rb_otp=kayit')); ?>">OTP ile kayıt ol</a></p>
          </div>
        </section>
      </main>
      <?php get_template_part('template-parts/sag-menu'); ?>
    </div>
<?php get_footer(); ?>
