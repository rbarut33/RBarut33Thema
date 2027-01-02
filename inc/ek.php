<?php
/**
 * Ek işlevler: rastgele yazı yönlendirmesi, profil fotoğrafı yükleme,
 * çevrimiçi üyelerin son görülme kaydı.
 */
if (!defined('ABSPATH')) exit;

/* --------------------------------------------------------------- Rastgele yazı */
add_action('wp_ajax_rb_rastgele_yazi', 'rb_ajax_rastgele_yazi');
add_action('wp_ajax_nopriv_rb_rastgele_yazi', 'rb_ajax_rastgele_yazi');
function rb_ajax_rastgele_yazi() {
    rb_nonce_dogrula();
    $yazilar = get_posts(array(
        'posts_per_page' => 1,
        'post_status'    => 'publish',
        'orderby'        => 'rand',
        'no_found_rows'  => true,
    ));
    if (!$yazilar) wp_send_json_error(array('mesaj' => 'Yazı yok.'));
    wp_send_json_success(array('url' => get_permalink($yazilar[0])));
}

/* ---------------------------------------------------------- Profil fotoğrafı */
add_action('wp_ajax_rb_avatar_yukle', 'rb_ajax_avatar_yukle');
function rb_ajax_avatar_yukle() {
    rb_nonce_dogrula();
    $uid = get_current_user_id();
    if (empty($_FILES['rb_avatar_dosya']['tmp_name'])) {
        wp_send_json_error(array('mesaj' => 'Dosya seçilmedi.'));
    }
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $ek = media_handle_sideload(array(
        'name'     => $_FILES['rb_avatar_dosya']['name'],
        'tmp_name' => $_FILES['rb_avatar_dosya']['tmp_name'],
    ));
    if (is_wp_error($ek)) {
        wp_send_json_error(array('mesaj' => $ek->get_error_message()));
    }
    $url = wp_get_attachment_url($ek);
    update_user_meta($uid, 'rb_avatar', $url);
    wp_send_json_success(array('mesaj' => 'Fotoğraf güncellendi.', 'url' => $url));
}

/* -------------------------------------------------------- Son görülme kaydı */
add_action('wp_ajax_rb_son_gorulme', 'rb_ajax_son_gorulme');
function rb_ajax_son_gorulme() {
    rb_nonce_dogrula();
    update_user_meta(get_current_user_id(), 'rb_son_gorulme', time());
    wp_send_json_success();
}

/* ---------------------------------------------------------- Profil kaydetme */
add_action('wp_ajax_rb_profil_kaydet', 'rb_ajax_profil_kaydet');
function rb_ajax_profil_kaydet() {
    rb_nonce_dogrula();
    $uid = get_current_user_id();
    if (!$uid) wp_send_json_error(array('mesaj' => 'Giriş yapmalısın.'));
    $gorunen = sanitize_text_field(wp_unslash($_POST['gorunen_ad'] ?? ''));
    if ($gorunen !== '') {
        wp_update_user(array('ID' => $uid, 'display_name' => $gorunen));
    }
    update_user_meta($uid, 'rb_hakkinda', sanitize_textarea_field(wp_unslash($_POST['hakkinda'] ?? '')));
    $dogum = sanitize_text_field(wp_unslash($_POST['dogum'] ?? ''));
    if ($dogum !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dogum)) $dogum = '';
    update_user_meta($uid, 'rb_dogum', $dogum);
    update_user_meta($uid, 'rb_sehir', sanitize_text_field(wp_unslash($_POST['sehir'] ?? '')));
    update_user_meta($uid, 'rb_meslek', sanitize_text_field(wp_unslash($_POST['meslek'] ?? '')));
    $web = esc_url_raw(wp_unslash($_POST['web'] ?? ''));
    update_user_meta($uid, 'rb_web', $web);
    wp_send_json_success(array('mesaj' => 'Profilin kaydedildi.'));
}

/* Kullanıcı adıyla üye arama (Arkadaşlar bölümünde canlı arama) */
add_action('wp_ajax_rb_uye_ara', 'rb_ajax_uye_ara');
function rb_ajax_uye_ara() {
    rb_nonce_dogrula();
    $me = get_current_user_id();
    $sorgu = trim(sanitize_text_field(wp_unslash($_POST['kullanici'] ?? '')));
    if ($sorgu === '') wp_send_json_success(array('sonuclar' => array()));
    $adaylar = get_users(array('search' => '*' . $sorgu . '*', 'number' => 8, 'exclude' => array($me)));
    $sonuclar = array();
    foreach ((array) $adaylar as $u) {
        $sonuclar[] = array(
            'id'       => (int) $u->ID,
            'kadi'     => $u->user_login,
            'gorunen'  => $u->display_name,
            'seviye'   => rb_seviye($u->ID),
            'rol'      => rb_rol_bilgisi($u->ID),
            'avatar'   => function_exists('rb_standart_avatar_url') ? rb_standart_avatar_url($u->ID) : '',
            'cevrimici' => rb_cevrimici($u->ID),
        );
    }
    wp_send_json_success(array('sonuclar' => $sonuclar));
}
