<?php
if (!defined('ABSPATH')) exit;

/* Sitenin kendi giriş / üyelik / parola paneli (/?rb_sayfa=giris). wp-login.php yedek olarak açık kalır. */
function rb_giris_url($don = '', $islem = 'giris') {
    $a = [];
    if ($don) $a['redirect_to'] = rawurlencode($don);
    if ($islem !== 'giris') $a['islem'] = $islem;
    return add_query_arg($a, rb_url('giris'));
}
function rb_giris_donus() {
    $d = isset($_REQUEST['redirect_to']) ? esc_url_raw(wp_unslash($_REQUEST['redirect_to'])) : '';
    $bu = get_query_var('rb_sayfa');
    $yedek = rb_url($bu && $bu !== 'giris' ? $bu : 'web');
    return $d ? wp_validate_redirect($d, $yedek) : $yedek;
}
/* Yönetim paneli tarafı (oturum yenileme penceresi vb.) WordPress'in kendi ekranında kalır. */
add_filter('login_url', function ($url, $don, $tekrar) {
    return (is_admin() || $tekrar) ? $url : rb_giris_url($don);
}, 10, 3);
add_filter('register_url', function ($url) { return is_admin() ? $url : rb_giris_url('', 'kayit'); });
add_filter('lostpassword_url', function ($url, $don) { return is_admin() ? $url : rb_giris_url($don, 'parola'); }, 10, 2);

function rb_giris_not($metin = null, $iyi = false) {
    static $n = null;
    if ($metin !== null) $n = [$metin, $iyi];
    return $n;
}

add_action('template_redirect', function () {
    $islem = isset($_POST['rb_giris_islem']) ? sanitize_key($_POST['rb_giris_islem']) : '';
    if (!$islem) return;
    nocache_headers();
    if (!wp_verify_nonce($_POST['_wpnonce'] ?? '', 'rb_giris')) { rb_giris_not('Sayfanın süresi dolmuş, tekrar dene.'); return; }
    $ad = trim((string) wp_unslash($_POST['rb_ad'] ?? ''));

    if ($islem === 'giris') {
        $k = wp_signon(['user_login' => $ad, 'user_password' => (string) ($_POST['rb_parola'] ?? ''), 'remember' => !empty($_POST['rb_hatirla'])]);
        if (is_wp_error($k)) { rb_giris_not('Kullanıcı adı veya parola hatalı.'); return; }
        wp_safe_redirect(rb_giris_donus());
        exit;
    }
    if ($islem === 'kayit' && get_option('users_can_register')) {
        $s = register_new_user(sanitize_user($ad), sanitize_email(wp_unslash($_POST['rb_eposta'] ?? '')));
        if (is_wp_error($s)) rb_giris_not(wp_strip_all_tags($s->get_error_message()));
        else rb_giris_not('Üyeliğin açıldı. Parolanı belirlemek için e-postana bak.', true);
    }
    if ($islem === 'parola') {
        if ($ad !== '') retrieve_password($ad);
        rb_giris_not('Böyle bir hesap varsa parola bağlantısı e-postana gönderildi.', true);
    }
}, 0);
