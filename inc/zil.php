<?php
/* Zil: benzer bildirimleri gruplama ve küçük açılır pencere */
if (!defined('ABSPATH')) exit;

/* Aynı sayfa ve aynı türdeki okunmamış bildirimler tek satır olur: "ali ve 2 kişi ..." */
function rb_bildirim_grupla($satirlar) {
    $g = array();
    foreach ((array) $satirlar as $b) {
        $p = explode(' ', $b->metin, 2);
        $kisisel = isset($p[1]) && preg_match('/(mesaj gönderdi|yorum yaptı|yanıt verdi|senden bahsetti|takip etmeye)/u', $p[1]);
        $k = $kisisel ? ((int) $b->okundu) . '|' . preg_replace('/#.*$/', '', $b->baglanti) . '|' . $p[1] : 'tek' . $b->id;
        if (!isset($g[$k])) $g[$k] = array('ilk' => clone $b, 'kisiler' => array(), 'kalan' => $kisisel ? $p[1] : '');
        if ($kisisel) $g[$k]['kisiler'][$p[0]] = true;
    }
    return array_map(function ($x) {
        $n = count($x['kisiler']);
        if ($n > 1) $x['ilk']->metin = array_key_first($x['kisiler']) . ' ve ' . ($n - 1) . ' kişi: ' . $x['kalan'];
        return $x['ilk'];
    }, array_values($g));
}
add_action('wp_ajax_rb_bildirim_son', function () {
    rb_nonce_dogrula();
    global $wpdb;
    $s = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$wpdb->prefix}rb_bildirim WHERE user_id = %d ORDER BY id DESC LIMIT 30", get_current_user_id()));
    wp_send_json_success(array('liste' => array_map(function ($b) {
        return array('metin' => $b->metin, 'url' => $b->baglanti, 'saat' => rb_saat($b->tarih), 'yeni' => !(int) $b->okundu);
    }, array_slice(rb_bildirim_grupla($s), 0, 8))));
});
