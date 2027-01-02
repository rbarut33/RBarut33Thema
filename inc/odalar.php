<?php
/** Üye odaları: onaylı üyeler kendi sohbet odasını kurar; oda profilde yayımlanır. */
if (!defined('ABSPATH')) exit;
define('RB_ODA_SINIR', 3); // üye başına oda (yetkililer sınırsız)

add_action('init', function () {
    if (get_option('rb_oda_surum') === '2') return;
    global $wpdb;
    $t = $wpdb->prefix . 'rb_oda';
    if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $t)) !== $t) {
        if (!function_exists('rb_chat_tablolari_olustur')) return;
        rb_chat_tablolari_olustur();
    }
    if (!$wpdb->get_var("SHOW COLUMNS FROM {$t} LIKE 'sahip_id'")) {
        $wpdb->query("ALTER TABLE {$t} ADD COLUMN sahip_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0");
    }
    if ($wpdb->get_var("SHOW COLUMNS FROM {$t} LIKE 'sahip_id'")) update_option('rb_oda_surum', '2');
});

function rb_uye_odalari($uid) {
    global $wpdb;
    if (get_option('rb_oda_surum') !== '2') return array();
    return (array) $wpdb->get_results($wpdb->prepare("SELECT * FROM {$wpdb->prefix}rb_oda WHERE sahip_id = %d ORDER BY id ASC", (int) $uid));
}
function rb_oda_url($id) { return add_query_arg('oda', (int) $id, rb_sayfa_url('sohbet')); }

add_action('wp_ajax_rb_odam', function () {
    rb_nonce_dogrula();
    if (!rb_sohbet_izinli()) wp_send_json_error(array('mesaj' => 'Oda işlemi için onaylı üye olmalısın.'));
    global $wpdb;
    $t = $wpdb->prefix . 'rb_oda';
    $uid = get_current_user_id();
    $islem = sanitize_key($_POST['islem'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);
    $ad = trim(sanitize_text_field(wp_unslash($_POST['ad'] ?? '')));
    $duyuru = mb_substr(sanitize_text_field(wp_unslash($_POST['duyuru'] ?? '')), 0, 300);

    if ($islem === 'sil' || $islem === 'duzenle') {
        $oda = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$t} WHERE id = %d", $id));
        if (!$oda || ((int) $oda->sahip_id !== $uid && !rb_yetki_kontrol('asistan'))) wp_send_json_error(array('mesaj' => 'Bu oda senin değil.'));
        if ($islem === 'sil') {
            $wpdb->delete($t, array('id' => $id));
            $wpdb->delete($wpdb->prefix . 'rb_mesaj', array('oda_id' => $id));
            wp_send_json_success(array('mesaj' => 'Oda silindi.'));
        }
    }
    if ($islem !== 'kur' && $islem !== 'duzenle') wp_send_json_error(array('mesaj' => 'Bilinmeyen işlem.'));
    if (mb_strlen($ad) < 3 || mb_strlen($ad) > 30) wp_send_json_error(array('mesaj' => 'Oda adı 3-30 karakter olmalı.'));
    if ($wpdb->get_var($wpdb->prepare("SELECT id FROM {$t} WHERE ad = %s AND id <> %d", $ad, $islem === 'duzenle' ? $id : 0))) {
        wp_send_json_error(array('mesaj' => 'Bu adda bir oda zaten var.'));
    }
    if ($islem === 'duzenle') {
        $wpdb->update($t, array('ad' => $ad, 'duyuru' => $duyuru), array('id' => $id));
        wp_send_json_success(array('mesaj' => 'Oda güncellendi.'));
    }
    if (!rb_yetki_kontrol('asistan') && count(rb_uye_odalari($uid)) >= RB_ODA_SINIR) {
        wp_send_json_error(array('mesaj' => 'En fazla ' . RB_ODA_SINIR . ' oda kurabilirsin.'));
    }
    $sira = (int) $wpdb->get_var("SELECT COALESCE(MAX(sira), -1) + 1 FROM {$t}");
    if (!$wpdb->insert($t, array('ad' => $ad, 'sira' => $sira, 'duyuru' => $duyuru, 'sahip_id' => $uid))) {
        wp_send_json_error(array('mesaj' => 'Oda kurulamadı.'));
    }
    wp_send_json_success(array('mesaj' => 'Odan kuruldu ve profilinde yayımlandı.'));
});

add_action('delete_user', function ($uid) {
    global $wpdb;
    foreach (rb_uye_odalari($uid) as $o) {
        $wpdb->delete($wpdb->prefix . 'rb_mesaj', array('oda_id' => $o->id));
        $wpdb->delete($wpdb->prefix . 'rb_oda', array('id' => $o->id));
    }
});
