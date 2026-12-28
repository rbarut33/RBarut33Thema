<?php
if (!defined('ABSPATH')) exit;

/* E-posta doğrulamalı üyelik: e-postaya 6 haneli kod ve onay bağlantısı gider.
   "bilet" yalnızca formu dolduran sayfada, "anahtar" yalnızca e-postada bulunur. */
function rb_kyt($tur, $gizli) { return 'rb_kyt_'.$tur.'_'.substr(hash('sha256', (string) $gizli), 0, 40); }
function rb_kyt_sinir($ne, $en) {
    $k = rb_kyt('s', $ne);
    $n = (int) get_transient($k);
    if ($n >= $en) return false;
    set_transient($k, $n + 1, HOUR_IN_SECONDS);
    return true;
}
function rb_kyt_ayni_site() {
    $o = isset($_SERVER['HTTP_ORIGIN']) ? wp_parse_url(esc_url_raw(wp_unslash($_SERVER['HTTP_ORIGIN'])), PHP_URL_HOST) : '';
    return !$o || $o === wp_parse_url(home_url(), PHP_URL_HOST);
}
/* Doğrulama e-postasının tasarımı. E-posta programları için stiller satır içinde. */
function rb_kyt_eposta($ad, $kod, $bag, $site) {
    return '<div style="background:#f4e9c3;padding:24px 12px;font-family:Arial,sans-serif">'
        .'<div style="max-width:420px;margin:0 auto;background:#fbf4d8;border:2px solid #e8b75a;color:#24140f;text-align:center">'
        .'<div style="background:#8e0e2b;color:#f6d58e;padding:16px;font-size:22px;font-weight:bold">'.esc_html($site).'</div>'
        .'<div style="padding:22px 18px"><p style="margin:0 0 12px;font-size:16px">Merhaba <b>'.esc_html($ad).'</b>, doğrulama kodun:</p>'
        .'<div style="font-size:34px;letter-spacing:8px;font-weight:bold;color:#8e0e2b;background:#fdf8e6;border:1px solid #ddcc97;padding:12px;user-select:all;-webkit-user-select:all">'.esc_html($kod).'</div>'
        .'<p style="margin:20px 0"><a href="'.esc_url($bag).'" style="display:inline-block;background:#8e0e2b;color:#fdf8e6;text-decoration:none;padding:13px 26px;font-weight:bold">Hesabımı doğrula</a></p>'
        .'<p style="margin:0;font-size:12px;color:#6b5344">Kod 30 dakika geçerli. Bu kaydı sen yapmadıysan hiçbir şey yapma.</p></div></div></div>';
}
/* "bilet" yalnızca formu dolduran pencerede bulunur; doğrulanınca orada bir kez oturum açılır. */
function rb_kyt_giris($bilet) {
    $k = rb_kyt('ok', $bilet);
    $id = (int) get_transient($k);
    if (!$id) return false;
    delete_transient($k);
    wp_set_auth_cookie($id, true);
    return true;
}
function rb_kyt_olustur($bilet) {
    global $wpdb;
    $k = get_transient(rb_kyt('b', $bilet));
    if (!$k) return rb_hata('Sürenin dolmuş. Formu yeniden gönder.', 400);
    delete_transient(rb_kyt('b', $bilet));
    $id = wp_insert_user(['user_login' => $k['ad'], 'user_email' => $k['eposta'], 'user_pass' => wp_generate_password(32), 'role' => get_option('default_role', 'subscriber')]);
    if (is_wp_error($id)) return rb_hata(wp_strip_all_tags($id->get_error_message()), 400);
    $wpdb->update($wpdb->users, ['user_pass' => $k['parola']], ['ID' => $id]);
    clean_user_cache($id);
    /* Burada oturum açılmaz: giriş yalnızca kayıt formunun doldurulduğu pencerede olur. */
    set_transient(rb_kyt('ok', $bilet), $id, 30 * MINUTE_IN_SECONDS);
    wp_new_user_notification($id, null, 'admin');
    return $id;
}
add_action('rest_api_init', function () {
    $acik = function () { return (bool) get_option('users_can_register') && rb_kyt_ayni_site(); };
    register_rest_route('rb/v1', '/kayit', ['methods' => 'POST', 'permission_callback' => $acik, 'callback' => function ($q) {
        $ad = sanitize_user((string) $q['ad'], true);
        $eposta = sanitize_email((string) $q['eposta']);
        $parola = (string) $q['parola'];
        if (strlen($ad) < 3 || strlen($ad) > 40 || !validate_username($ad)) return rb_hata('Kullanıcı adı en az 3 harf olmalı; Türkçe karakter ve işaret kullanma.', 400);
        if (!is_email($eposta)) return rb_hata('E-posta adresi geçersiz.', 400);
        if (strlen($parola) < 8) return rb_hata('Parola en az 8 karakter olmalı.', 400);
        if (username_exists($ad)) return rb_hata('Bu kullanıcı adı alınmış.', 400);
        if (email_exists($eposta)) return rb_hata('Bu e-posta ile zaten üyelik var.', 400);
        $h = apply_filters('registration_errors', new WP_Error(), $ad, $eposta);
        if ($h->has_errors()) return rb_hata(wp_strip_all_tags($h->get_error_message()), 400);
        $ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
        if (!rb_kyt_sinir('ip'.$ip, 8) || !rb_kyt_sinir('e'.strtolower($eposta), 3)) return rb_hata('Çok fazla deneme. Bir saat sonra tekrar dene.', 429);
        $bilet = wp_generate_password(40, false);
        $anahtar = wp_generate_password(40, false);
        $kod = (string) random_int(100000, 999999);
        set_transient(rb_kyt('b', $bilet), ['ad' => $ad, 'eposta' => $eposta, 'parola' => wp_hash_password($parola), 'kod' => wp_hash($kod), 'deneme' => 0], 30 * MINUTE_IN_SECONDS);
        set_transient(rb_kyt('a', $anahtar), $bilet, 30 * MINUTE_IN_SECONDS);
        $bag = add_query_arg(['islem' => 'onay', 'a' => $anahtar], rb_url('giris'));
        $site = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
        if (!wp_mail($eposta, $site.' doğrulama kodu: '.$kod, rb_kyt_eposta($ad, $kod, $bag, $site), ['Content-Type: text/html; charset=UTF-8'])) {
            return rb_hata('E-posta gönderilemedi. Site yöneticisine haber ver.', 500);
        }
        return ['bilet' => $bilet];
    }]);
    register_rest_route('rb/v1', '/kayit-kod', ['methods' => 'POST', 'permission_callback' => $acik, 'callback' => function ($q) {
        $bilet = (string) $q['bilet'];
        $k = get_transient(rb_kyt('b', $bilet));
        if (!$k && rb_kyt_giris($bilet)) return ['tamam' => true];
        if (!$k) return rb_hata('Sürenin dolmuş. Formu yeniden gönder.', 400);
        if (!hash_equals($k['kod'], wp_hash(preg_replace('/\D/', '', (string) $q['kod'])))) {
            if (++$k['deneme'] >= 5) { delete_transient(rb_kyt('b', $bilet)); return rb_hata('Çok fazla yanlış kod. Formu yeniden gönder.', 400); }
            set_transient(rb_kyt('b', $bilet), $k, 30 * MINUTE_IN_SECONDS);
            return rb_hata('Kod yanlış.', 400);
        }
        $s = rb_kyt_olustur($bilet);
        if (is_wp_error($s)) return $s;
        rb_kyt_giris($bilet);
        return ['tamam' => true];
    }]);
    register_rest_route('rb/v1', '/kayit-durum', ['methods' => 'POST', 'permission_callback' => $acik, 'callback' => function ($q) {
        return ['onaylandi' => rb_kyt_giris((string) $q['bilet'])];
    }]);
});
