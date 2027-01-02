<?php
/* İsme tıklayınca açılan küçük profil kartı (yalnızca herkese açık bilgiler) */
if (!defined('ABSPATH')) exit;

function rb_ajax_profil_kart() {
    rb_nonce_dogrula();
    $u = get_userdata(absint($_POST['id'] ?? 0));
    if (!$u) wp_send_json_error(array('mesaj' => 'Üye bulunamadı.'));
    $ben = get_current_user_id();
    // Misafirler yalnızca yazısı olan üyelerin kartını açabilir
    if (!$ben && !rb_yazisi_var($u->ID)) wp_send_json_error(array('mesaj' => 'Profili görmek için giriş yapmalısın.'));
    $durum = 'yok';
    if ($ben === (int) $u->ID) $durum = 'kendim';
    elseif (!$ben || rb_engelli_mi($ben, $u->ID)) $durum = 'gizli';
    elseif (in_array((int) $u->ID, rb_arkadaslar($ben), true)) $durum = 'arkadas';
    elseif (in_array($ben, array_map('intval', (array) get_user_meta($u->ID, 'rb_arkadas_istekleri', true)), true)) $durum = 'gonderildi';
    wp_send_json_success(array(
        'id' => $u->ID, 'ad' => $u->display_name, 'kadi' => $u->user_login,
        'foto' => rb_standart_avatar_url($u->ID), 'rutbe' => rb_rol_bilgisi($u->ID)['ad'], 'seviye' => (int) rb_seviye($u->ID),
        'hakkinda' => (string) get_user_meta($u->ID, 'rb_hakkinda', true), 'katilma' => rb_tarih($u->user_registered),
        'durum' => $durum, 'mesaj' => rb_mesaj_url($u->ID),
    ));
}
add_action('wp_ajax_rb_profil_kart', 'rb_ajax_profil_kart');
add_action('wp_ajax_nopriv_rb_profil_kart', 'rb_ajax_profil_kart');
