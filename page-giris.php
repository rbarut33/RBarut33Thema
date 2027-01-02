<?php
/**
 * Tekli giriş sayfası (slug: giris): yalnızca giriş formu.
 * Yorum yaparken, sohbete girerken vb. giriş gereken yerlerden buraya yönlendirilir.
 * Giriş işlemi: WordPress wp_signon + tema authenticate filtresi
 * (e-posta doğrulaması bekleyen hesaplar engellenir, mevcut üyeler aynen girer).
 * Template Name: Giriş
 */
if (!defined('ABSPATH')) exit;

// Yönlendirmeler başlık (header) gönderilmeden önce yapılmalı.
$rb_don = '';
if (isset($_REQUEST['don'])) $rb_don = esc_url_raw(wp_unslash($_REQUEST['don']));
elseif (isset($_REQUEST['redirect_to'])) $rb_don = esc_url_raw(wp_unslash($_REQUEST['redirect_to']));

// Giris yapmis kullaniciyi profiline gonder.
if (is_user_logged_in()) {
    wp_safe_redirect(rb_sayfa_url('profil'));
    exit;
}

$rb_hata = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['rb_giris_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['rb_giris_nonce'])), 'rb_giris')) {
    $rb_krem = array(
        'user_login'    => sanitize_text_field(wp_unslash($_POST['kullanici'] ?? '')),
        'user_password' => wp_unslash($_POST['sifre'] ?? ''),
        'remember'      => !empty($_POST['beni_hatirla']),
    );
    $rb_user = wp_signon($rb_krem, false);
    if (is_wp_error($rb_user)) {
        $rb_hata = $rb_user->get_error_message();
    } else {
        wp_safe_redirect($rb_don ? wp_validate_redirect($rb_don, rb_sayfa_url('profil')) : rb_sayfa_url('profil'));
        exit;
    }
}
get_header();
?>
    <!-- KOLLAR -->
    <div class="kollar">
      <main class="sol">
        <div class="yol" id="yol">Giriş yap</div>
        <section class="sayfa" id="sayfa-giris">
          <div class="uye-kutu">
            <h2>Giriş yap</h2>
            <?php if ($rb_hata) : ?><p class="hata" role="alert"><?php echo esc_html($rb_hata); ?></p><?php endif; ?>
            <form method="post" class="iletisim-form" id="girisForm" autocomplete="on">
              <?php wp_nonce_field('rb_giris', 'rb_giris_nonce'); ?>
              <?php if ($rb_don) : ?><input type="hidden" name="don" value="<?php echo esc_url($rb_don); ?>"><?php endif; ?>
              <input type="text" name="kullanici" placeholder="Kullanıcı adı veya e-posta" aria-label="Kullanıcı adı veya e-posta" autocomplete="username" required>
              <input type="password" name="sifre" placeholder="Şifre" aria-label="Şifre" autocomplete="current-password" required>
              <label class="secenek-kutusu"><input type="checkbox" name="beni_hatirla" value="1" checked> <span>Beni hatırla</span></label>
              <div class="dugmeler" style="justify-content:flex-start"><button class="dugme" type="submit">Giriş yap</button></div>
            </form>
            <p style="font-size:14px">Şifreni mi unuttun? <a href="<?php echo esc_url(add_query_arg('sekme', 'unuttum', rb_sayfa_url('ayarlar'))); ?>">Şifre sıfırlama</a></p>
            <p style="font-size:14px">Hesabın yok mu? <a href="<?php echo esc_url(rb_sayfa_url('kayit')); ?>">Kayıt ol</a></p>
            <p style="font-size:14px"><a href="<?php echo esc_url(home_url('/?rb_otp=giris')); ?>">OTP ile giriş yap</a></p>
          </div>
        </section>
      </main>
      <?php get_template_part('template-parts/sag-menu'); ?>
    </div>
<?php get_footer(); ?>
