<?php
if (!defined('ABSPATH')) exit;

/* Site iki ayrı bölümdür: web (yazılar) ve yt (YouTube + sohbet). */
function rb_bolum() {
    return in_array(get_query_var('rb_sayfa'), ['youtube', 'canli', 'chat', 'mesajlar'], true) ? 'yt' : 'web';
}
function rb_menu_ogeleri() {
    /* Sohbet, mesajlar ve rastgele yalnızca sağ üst ikonlarda; burada tekrarlanmaz. */
    if (rb_bolum() === 'yt') return [['youtube', 'oynat', 'Videolar'], ['canli', 'canli', 'Canlı']];
    return [['web', 'ev', 'Ana sayfa']];
}
/* Destek sayfası: Özelleştirici alanı boşsa sitenin Destekle sayfasını kullan. */
function rb_destek_url() {
    $url = trim((string) get_theme_mod('rb_destek_url'));
    return $url !== '' ? $url : 'https://rbarut33.lxi.be/?page_id=1101';
}

/* Logo açılmazsa yazı olarak görünür. */
function rb_logo() {
    return '<img src="'.esc_url(get_template_directory_uri().'/assets/logo.png?v='.RB_VERSION).'" alt="RBarut33" data-logo>';
}

/* Arama yalnızca web yazılarında. */
add_action('pre_get_posts', function ($q) {
    if (!is_admin() && $q->is_main_query() && $q->is_search()) $q->set('post_type', 'post');
});

/* Üyenin profil fotoğrafı yorumlarda da görünür. */
add_filter('pre_get_avatar_data', function ($a, $kim) {
    $id = $kim instanceof WP_Comment ? (int) $kim->user_id : 0;
    if ($id) {
        $f = get_user_meta($id, 'rb_foto', true);
        if (!$f && user_can($id, 'manage_options')) $f = rb_kanal_foto();
        if ($f) $a['url'] = $f;
    }
    return $a;
}, 10, 2);

/* ---- Yorum beğenisi ---- */
add_action('rest_api_init', function () {
    register_rest_route('rb/v1', '/begen/(?P<id>\d+)', ['methods' => 'POST', 'permission_callback' => 'is_user_logged_in', 'callback' => function ($q) {
        $c = get_comment(absint($q['id']));
        if (!$c || $c->comment_approved !== '1') return rb_hata('Yorum yok.', 404);
        $l = array_filter(array_map('intval', (array) get_comment_meta($c->comment_ID, 'rb_begenenler', true)));
        $ben = get_current_user_id();
        $l = in_array($ben, $l, true) ? array_diff($l, [$ben]) : array_merge($l, [$ben]);
        update_comment_meta($c->comment_ID, 'rb_begenenler', array_values($l));
        return ['sayi' => count($l), 'begendim' => in_array($ben, $l, true)];
    }]);
});
add_filter('comment_text', function ($metin, $c = null) {
    if (is_admin() || !$c || $c->comment_approved !== '1') return $metin;
    $l = array_filter((array) get_comment_meta($c->comment_ID, 'rb_begenenler', true));
    $var = in_array(get_current_user_id(), array_map('intval', $l), true);
    return $metin.'<button type="button" class="rb-begen'.($var ? ' secili' : '').'" data-id="'.(int) $c->comment_ID.'" aria-pressed="'.($var ? 'true' : 'false').'">👍 <span>'.count($l).'</span></button>';
}, 20, 2);

/* ---- Sohbet erişim isteği (web üyeliği sohbeti açmaz) ---- */
add_action('template_redirect', function () {
    if (($_POST['rb_erisim'] ?? '') !== '1' || !is_user_logged_in()) return;
    check_admin_referer('rb_erisim');
    update_user_meta(get_current_user_id(), 'rb_sohbet_istek', 1);
    wp_safe_redirect(rb_url('chat'));
    exit;
}, 0);
