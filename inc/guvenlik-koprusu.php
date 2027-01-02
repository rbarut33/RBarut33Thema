<?php
/**
 * Galaxy Bordo — Guvenlik koprusu (tema <-> mu-plugin).
 *
 * Guvenlik sistemi sunucuda wp-content/mu-plugins/rbarut33-guvenlik.php olarak
 * calisir (tema degisse/guncellense bile koruma surer). Tema bu dosyayi:
 *  - ilk kurulumda ve surum degisiminde mu-plugins klasorune otomatik kopyalar,
 *  - durumunu Yonetim panelinde gosterir,
 *  - kendi ozel kayit formunu (AJAX) mu-plugin'in matematik/honeypot korumasina baglar.
 *
 * Kaynak dosya: inc/guvenlik/rbarut33-guvenlik-mu.php
 */
if (!defined('ABSPATH')) exit;

define('RB_GUVENLIK_MU_ADI', 'rbarut33-guvenlik.php');

/** Mu-plugin dosya yolu (yoksa bos). */
function rb_guvenlik_mu_yolu() {
    if (!defined('WPMU_PLUGIN_DIR')) return '';
    return trailingslashit(WPMU_PLUGIN_DIR) . RB_GUVENLIK_MU_ADI;
}

/** Guvenlik mu-plugin'i kurulu ve yuklu mu? */
function rb_guvenlik_aktif() {
    return function_exists('rbarut33_security_aktif') && rbarut33_security_aktif();
}

/** Guvenlik durumu (yonetim paneli icin). */
function rb_guvenlik_durumu() {
    $durum = array('kurulu' => false, 'yuklu' => false, 'yazilabilir' => false, 'surum' => '');
    $yol = rb_guvenlik_mu_yolu();
    if ($yol && file_exists($yol)) {
        $durum['kurulu'] = true;
        $durum['yazilabilir'] = is_writable(dirname($yol));
        $bas = @file_get_contents($yol, false, null, 0, 2048);
        if ($bas && preg_match('/Version:\s*([0-9.]+)/', $bas, $m)) $durum['surum'] = $m[1];
    }
    $durum['yuklu'] = rb_guvenlik_aktif();
    if (function_exists('rbarut33_security_durum')) {
        $durum['detay'] = rbarut33_security_durum();
    }
    $durum['yetkili_muaf'] = !empty($durum['detay']['yetkili_baglanti_muaf']);
    return $durum;
}

/**
 * Mu-plugin'i mu-plugins klasorune kopyalar (varsa ve icerik ayniysa dokunmaz).
 * Basarisiz olursa sessizce gecilir; tema guvenlik olmadan da calisir (sadece uyari gosterilir).
 */
function rb_guvenlik_mu_kur() {
    $hedef = rb_guvenlik_mu_yolu();
    if (!$hedef) return false;
    $kaynak = get_template_directory() . '/inc/guvenlik/rbarut33-guvenlik-mu.php';
    if (!file_exists($kaynak)) return false;
    $icerik = @file_get_contents($kaynak);
    if ($icerik === false || $icerik === '') return false;
    if (file_exists($hedef)) {
        $mevcut = @file_get_contents($hedef);
        if ($mevcut === $icerik) return true; // ayni surum, dokunma
    }
    $klasor = dirname($hedef);
    if (!is_dir($klasor) && !@mkdir($klasor, 0755, true) && !is_dir($klasor)) return false;
    return (bool) @file_put_contents($hedef, $icerik, LOCK_EX);
}

/* Kurulum: tema etkinlesince + surum degisince mu-plugin'i yerlestir. */
add_action('after_switch_theme', 'rb_guvenlik_mu_kur');
add_action('init', function () {
    static $yapildi = false;
    if ($yapildi) return;
    $yapildi = true;
    // Dosya yoksa kur; varsa surum kontrolu functions.php kurulum blogunda yapilir.
    $yol = rb_guvenlik_mu_yolu();
    if (!$yol || !file_exists($yol)) rb_guvenlik_mu_kur();
}, 5);

/* ------------------------------------------------------------------ */
/* Ozel kayit formu koprusu: mu-plugin'in matematik + honeypot      */
/* korumasini tema AJAX kaydina baglar.                              */
/* ------------------------------------------------------------------ */

/**
 * Kayit formunda gosterilecek guvenlik alanlari (matematik sorusu + honeypot).
 * Mu-plugin yoksa bos string doner (tema yine de calisir).
 */
function rb_guvenlik_kayit_alanlari_html() {
    if (!function_exists('rbarut33_security_registration_form_fields')) return '';
    ob_start();
    rbarut33_security_registration_form_fields();
    return ob_get_clean();
}

/**
 * AJAX kayitta guvenlik dogrulamasi. Mu-plugin'in dogrulayicisini cagirir.
 * Donus: true = gecti, WP_Error = basarisiz (mesaj kullaniciya gosterilir).
 */
function rb_guvenlik_kayit_dogrula() {
    if (!function_exists('rbarut33_security_validate_registration')) return true;
    $hata = new WP_Error();
    $sonuc = rbarut33_security_validate_registration($hata, '', '');
    if (is_wp_error($sonuc) && $sonuc->has_errors()) return $sonuc;
    return true;
}
