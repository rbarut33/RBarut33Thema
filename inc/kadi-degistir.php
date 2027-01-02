<?php
/** Üyenin kendi kullanıcı adını değiştirmesi (küçük harf, 30 günde bir). */
if (!defined('ABSPATH')) exit;

add_action('wp_ajax_rb_kadi_degistir', function () {
    rb_nonce_dogrula();
    global $wpdb;
    $uid = get_current_user_id();
    $u = get_userdata($uid);
    if (!$u) wp_send_json_error(array('mesaj' => 'Giriş yapmalısın.'));
    $hata = function ($m) { wp_send_json_error(array('mesaj' => $m)); };

    $son = (int) get_user_meta($uid, 'rb_kadi_tarih', true);
    if (!current_user_can('manage_options') && $son && time() - $son < 30 * DAY_IN_SECONDS) {
        $hata('Kullanıcı adı 30 günde bir değişir. Kalan: ' . (int) ceil(($son + 30 * DAY_IN_SECONDS - time()) / DAY_IN_SECONDS) . ' gün.');
    }
    // Kimlik doğrulama: şifreli hesapta şifre, OTP hesabında 6 haneli kod
    $gizli = (string) wp_unslash($_POST['sifre'] ?? '');
    $otp = get_user_meta($uid, 'rb_yontem', true) === 'otp';
    if ($otp ? !rb_otp_kod_dogru($uid, 'secret', trim($gizli))
             : !(wp_check_password($gizli, $u->user_pass, $uid) || wp_check_password((string) ($_POST['sifre'] ?? ''), $u->user_pass, $uid))) {
        $hata($otp ? 'Kod hatalı.' : 'Şifre yanlış.');
    }

    $yeni = rb_ad_kucult(wp_unslash($_POST['kadi'] ?? ''));
    $eski = $u->user_login;
    if ($yeni === $eski) $hata('Bu zaten senin kullanıcı adın.');
    if (!rb_ad_gecerli($yeni) || rb_ad_ayrilmis_mi($yeni)) $hata('3-20 karakter, harfle başlamalı; yalnızca harf, rakam, nokta ve alt çizgi.');
    $var = username_exists($yeni);
    if ($var && (int) $var !== $uid) $hata('Bu kullanıcı adı alınmış.');
    // Başkasının bıraktığı ad alınamaz (taklit önlemi)
    $sahip = get_users(array('meta_key' => 'rb_eski_ad', 'meta_value' => $yeni, 'fields' => 'ID', 'number' => 1));
    if ($sahip && (int) $sahip[0] !== $uid) $hata('Bu kullanıcı adı alınmış.');

    $temel = sanitize_title($yeni);
    if ($temel === '') $temel = 'uye-' . $uid;
    $nice = $temel;
    for ($i = 2; $wpdb->get_var($wpdb->prepare("SELECT ID FROM {$wpdb->users} WHERE user_nicename = %s AND ID <> %d", $nice, $uid)) || get_page_by_path($nice); $i++) {
        $nice = substr($temel, 0, 45) . '-' . $i;
    }

    // Profil fotoğrafı dosyası ada bağlı: yeni ada taşınır
    $eski_dosya = sanitize_file_name($eski);
    $yeni_dosya = sanitize_file_name($yeni);

    $veri = array('user_login' => $yeni, 'user_nicename' => $nice);
    if ($u->display_name === $eski) $veri['display_name'] = $yeni;
    if ($wpdb->update($wpdb->users, $veri, array('ID' => $uid)) === false) $hata('Kaydedilemedi.');
    clean_user_cache($u);

    foreach (array('jpg', 'jpeg', 'webp', 'png', 'avif') as $uz) {
        $y = rb_avatar_klasoru() . '/' . $eski_dosya . '.' . $uz;
        if (file_exists($y)) @rename($y, rb_avatar_klasoru() . '/' . $yeni_dosya . '.' . $uz);
    }
    $av = (string) get_user_meta($uid, 'rb_avatar', true);
    if ($av) update_user_meta($uid, 'rb_avatar', str_replace('/Avatar/' . $eski_dosya . '.', '/Avatar/' . $yeni_dosya . '.', $av));
    add_user_meta($uid, 'rb_eski_ad', $eski);
    update_user_meta($uid, 'rb_kadi_tarih', time());

    // Oturum çerezi kullanıcı adını içerir; yenilenmezse üye çıkış yapmış olur
    wp_clear_auth_cookie();
    wp_set_current_user($uid);
    wp_set_auth_cookie($uid, true);
    if (is_email($u->user_email)) {
        rb_eposta_gonder('username_changed', $u->user_email, array(
            'kullanici_adi' => $yeni,
            'eski_ad' => $eski,
            'yeni_ad' => $yeni,
            'buton_baglantisi' => rb_sayfa_url('profil'),
        ));
    }
    wp_send_json_success(array('mesaj' => 'Yeni kullanıcı adın: ' . $yeni));
});
