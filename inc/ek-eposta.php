<?php
/**
 * Ek (kurtarma) e-postaları: bir hesaba sınırsız sayıda adres eklenir.
 * Doğrulanan her adres aynı şifreyle giriş yapar ve şifre kurtarmada kullanılır.
 * Her adres ayrı bir 'rb_ek_eposta' kullanıcı meta satırıdır.
 */
if (!defined('ABSPATH')) exit;

function rb_ek_epostalar($uid) {
    return array_values(array_filter((array) get_user_meta((int) $uid, 'rb_ek_eposta', false), 'is_email'));
}
/** Ek adresin sahibi olan üyenin ID'si; yoksa 0. */
function rb_ek_sahibi($eposta) {
    $eposta = strtolower(trim((string) $eposta));
    if (!is_email($eposta)) return 0;
    $ids = get_users(array('meta_key' => 'rb_ek_eposta', 'meta_value' => $eposta, 'fields' => 'ID', 'number' => 1, 'blog_id' => 0));
    return $ids ? (int) $ids[0] : 0;
}
/** Adres herhangi bir hesapta (ana ya da ek) kayıtlı mı? */
function rb_eposta_kullanimda($eposta) {
    return email_exists($eposta) || rb_ek_sahibi($eposta);
}

/* Ek adresle giriş (şifre hesabın şifresidir). Onay denetimi 30. öncelikte ayrıca çalışır. */
add_filter('authenticate', function ($user, $username, $password) {
    if ($user instanceof WP_User || $password === '' || !is_email($username)) return $user;
    $u = get_userdata(rb_ek_sahibi($username));
    if ($u && wp_check_password($password, $u->user_pass, $u->ID)) return $u;
    return $user;
}, 25, 3);

/* WordPress'in kendi "Parolanızı mı unuttunuz?" ekranı da ek adresi tanısın */
add_filter('lostpassword_user_data', function ($u) {
    if ($u || empty($_POST['user_login'])) return $u;
    $id = rb_ek_sahibi(sanitize_email(wp_unslash($_POST['user_login'])));
    return $id ? get_userdata($id) : $u;
});

/* Yönetim panelinden de başkasının ek adresi ana adres yapılamasın */
add_action('user_profile_update_errors', function ($errors, $update, $user) {
    if (empty($user->user_email)) return;
    $sahip = rb_ek_sahibi($user->user_email);
    if ($sahip && $sahip !== (int) ($user->ID ?? 0)) $errors->add('rb_ek_eposta', 'Bu e-posta başka bir hesapta ek adres olarak kayıtlı.');
}, 10, 3);

/** Ayar işlemleri için ortak denetim: oturum + mevcut şifre. */
function rb_ek_dogrula_istek() {
    rb_nonce_dogrula();
    $u = wp_get_current_user();
    if (!$u->ID) wp_send_json_error(array('mesaj' => 'Giriş yapmalısın.'));
    if (!wp_check_password((string) wp_unslash($_POST['sifre'] ?? ''), $u->user_pass, $u->ID)) {
        // wp_signon şifreyi eğik çizgili haliyle denetler; her iki biçim de kabul edilir.
        if (!wp_check_password((string) ($_POST['sifre'] ?? ''), $u->user_pass, $u->ID)) {
            wp_send_json_error(array('mesaj' => 'Şifre yanlış.'));
        }
    }
    return $u;
}

add_action('wp_ajax_rb_ek_ekle', 'rb_ajax_ek_ekle');
function rb_ajax_ek_ekle() {
    $u = rb_ek_dogrula_istek();
    $yeni = strtolower(sanitize_email(wp_unslash($_POST['eposta'] ?? '')));
    if (!is_email($yeni)) wp_send_json_error(array('mesaj' => 'Geçerli bir e-posta yaz.'));
    if (rb_eposta_kullanimda($yeni)) wp_send_json_error(array('mesaj' => 'Bu e-posta zaten kullanılıyor.'));
    // Adres sayısı sınırsız; yalnızca art arda e-posta yağdırılması engellenir.
    $anahtar = 'rb_ek_say_' . $u->ID;
    $say = (int) get_transient($anahtar);
    if ($say >= 10) wp_send_json_error(array('mesaj' => 'Çok sık denedin. Bir saat sonra devam et.'));
    set_transient($anahtar, $say + 1, HOUR_IN_SECONDS);

    $token = rb_token_uret('ek-eposta', $u->ID, $yeni);
    rb_token_kaydet($token, 'ek-eposta', $u->ID, $yeni);
    $link = add_query_arg(array('rb' => 'ek-onayla', 'token' => $token), home_url('/'));
    if (!rb_eposta_gonder('extra_email_verify', $yeni, array(
        'kullanici_adi' => $u->user_login,
        'yeni_eposta' => $yeni,
        'dogrulama_baglantisi' => $link,
        'baglanti_son_gecerlilik' => wp_date('d.m.Y H:i', time() + DAY_IN_SECONDS),
        'buton_baglantisi' => $link,
    ))) {
        wp_send_json_error(array('mesaj' => 'Doğrulama e-postası gönderilemedi. Biraz sonra tekrar dene.'));
    }
    rb_eposta_gonder('extra_email_request', $u->user_email, array(
        'kullanici_adi' => $u->user_login,
        'yeni_eposta' => $yeni,
        'buton_baglantisi' => rb_sayfa_url('ayarlar'),
    ));
    wp_send_json_success(array('mesaj' => 'Doğrulama bağlantısı ' . $yeni . ' adresine gönderildi. Onaylayınca listeye eklenecek.'));
}

add_action('template_redirect', function () {
    if (!isset($_GET['rb'], $_GET['token']) || $_GET['rb'] !== 'ek-onayla') return;
    $token = sanitize_text_field(wp_unslash($_GET['token']));
    $veri = rb_token_oku($token);
    if (!$veri || $veri['amac'] !== 'ek-eposta') return;
    rb_token_sil($token);
    $u = get_userdata((int) $veri['user']);
    if (!$u || rb_eposta_kullanimda($veri['ek'])) return;
    add_user_meta($u->ID, 'rb_ek_eposta', $veri['ek']);
    $GLOBALS['rb_ozel_sonuc'] = array(
        'baslik' => 'Ek e-postan doğrulandı',
        'metin'  => 'Artık bu adresle de aynı şifreyle giriş yapabilir ve şifreni kurtarabilirsin.',
    );
});

add_action('wp_ajax_rb_ek_sil', function () {
    $u = rb_ek_dogrula_istek();
    $adres = strtolower(sanitize_email(wp_unslash($_POST['eposta'] ?? '')));
    $ekler = rb_ek_epostalar($u->ID);
    $bildir = $u->user_email;
    if ($adres !== '' && $adres === strtolower($u->user_email)) {
        // Hesapta en az bir adres kalır: ana adres silinirse ilk ek adres ana olur
        if (!$ekler) wp_send_json_error(array('mesaj' => 'Hesapta en az bir e-posta kalmalı.'));
        $yeni_ana = $ekler[0];
        delete_user_meta($u->ID, 'rb_ek_eposta', $yeni_ana);
        $sonuc = wp_update_user(array('ID' => $u->ID, 'user_email' => $yeni_ana));
        if (is_wp_error($sonuc)) {
            add_user_meta($u->ID, 'rb_ek_eposta', $yeni_ana);
            wp_send_json_error(array('mesaj' => $sonuc->get_error_message()));
        }
    } elseif (in_array($adres, $ekler, true)) {
        delete_user_meta($u->ID, 'rb_ek_eposta', $adres);
    } else {
        wp_send_json_error(array('mesaj' => 'Adres bulunamadı.'));
    }
    rb_eposta_gonder('extra_email_removed', $bildir, array(
        'kullanici_adi' => $u->user_login,
        'yeni_eposta' => $adres,
        'buton_baglantisi' => rb_sayfa_url('ayarlar'),
    ));
    wp_send_json_success(array('mesaj' => 'Adres kaldırıldı.'));
});

/* Ek adresi ana adres yap; eski ana adres ek listesine geçer */
add_action('wp_ajax_rb_ek_asil', function () {
    $u = rb_ek_dogrula_istek();
    $adres = strtolower(sanitize_email(wp_unslash($_POST['eposta'] ?? '')));
    if (!in_array($adres, rb_ek_epostalar($u->ID), true)) wp_send_json_error(array('mesaj' => 'Adres bulunamadı.'));
    $eski = strtolower($u->user_email);
    delete_user_meta($u->ID, 'rb_ek_eposta', $adres);
    $sonuc = wp_update_user(array('ID' => $u->ID, 'user_email' => $adres));
    if (is_wp_error($sonuc)) {
        add_user_meta($u->ID, 'rb_ek_eposta', $adres);
        wp_send_json_error(array('mesaj' => $sonuc->get_error_message()));
    }
    if (is_email($eski)) add_user_meta($u->ID, 'rb_ek_eposta', $eski);
    wp_send_json_success(array('mesaj' => 'Ana e-postan ' . $adres . ' oldu.'));
});
