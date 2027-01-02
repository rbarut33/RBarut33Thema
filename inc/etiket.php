<?php
/* @etiket ve yanıt bildirimleri. Engelleme iki yönlü geçerlidir. */
if (!defined('ABSPATH')) exit;

function rb_engelli_mi($a, $b) {
    return in_array((int) $b, array_map('intval', (array) get_user_meta((int) $a, 'rb_engelliler', true)), true)
        || in_array((int) $a, array_map('intval', (array) get_user_meta((int) $b, 'rb_engelliler', true)), true);
}
/* Bir metin için: önce yanıtlanan kişi, sonra etiketlenenler; kişi başı tek bildirim */
function rb_etkilesim_bildir($gonderen, $metin, $baglanti, $yer, $yanitlanan = 0, $haric = array()) {
    $g = get_userdata((int) $gonderen);
    if (!$g) return;
    $gitti = array_merge(array((int) $gonderen), array_map('intval', $haric));
    $yanitlanan = (int) $yanitlanan;
    if ($yanitlanan && !in_array($yanitlanan, $gitti, true) && !rb_engelli_mi($gonderen, $yanitlanan)) {
        rb_bildir($yanitlanan, $g->user_login . ' ' . $yer . ' sana yanıt verdi.', $baglanti, 'yorum');
        $gitti[] = $yanitlanan;
    }
    preg_match_all('/(?<![\p{L}\p{N}_@.\/])@([\p{L}\p{M}\p{N}_.\-]{3,30})/u', wp_strip_all_tags((string) $metin), $e);
    foreach (array_slice(array_unique($e[1]), 0, 10) as $ad) {
        $u = get_user_by('login', rtrim($ad, '.-'));
        if (!$u || in_array((int) $u->ID, $gitti, true) || rb_engelli_mi($gonderen, $u->ID)) continue;
        rb_bildir($u->ID, $g->user_login . ' ' . $yer . ' senden bahsetti.', $baglanti, 'etiket');
        $gitti[] = (int) $u->ID;
    }
}
/* Yorumlar: yalnızca onaylanınca, bir kez */
function rb_yorum_bildirimleri($id) {
    $c = get_comment($id);
    if (!$c || !$c->user_id || $c->comment_approved !== '1' || get_comment_meta($id, 'rb_bildirildi', true)) return;
    add_comment_meta($id, 'rb_bildirildi', 1, true);
    $link = get_comment_link($c);
    $ust = $c->comment_parent ? get_comment($c->comment_parent) : null;
    $yanitlanan = $ust ? (int) $ust->user_id : 0;
    $yazar = (int) get_post_field('post_author', $c->comment_post_ID);
    $haric = array();
    if ($yazar && $yazar !== (int) $c->user_id && $yazar !== $yanitlanan && !rb_engelli_mi($c->user_id, $yazar)) {
        $u = get_userdata((int) $c->user_id);
        rb_bildir($yazar, ($u ? $u->user_login : 'Bir üye') . ' yazına yorum yaptı.', $link, 'yorum');
        $haric[] = $yazar;
    }
    rb_etkilesim_bildir($c->user_id, $c->comment_content, $link, 'bir yorumda', $yanitlanan, $haric);
}
add_action('comment_post', 'rb_yorum_bildirimleri', 10, 1);
add_action('wp_set_comment_status', 'rb_yorum_bildirimleri', 10, 1);
/* Yazılar (gönderi) içindeki etiketler */
add_action('transition_post_status', function ($yeni, $eski, $p) {
    if ($yeni !== 'publish' || $eski === 'publish' || $p->post_type !== 'post') return;
    rb_etkilesim_bildir($p->post_author, $p->post_title . ' ' . $p->post_content, get_permalink($p), 'bir yazıda');
}, 10, 3);
