<?php
if (!defined('ABSPATH')) exit;

/* ---- Takip sistemi: yazar takibi açar; takip eden üye yeni yazıda site içi bildirim alır. Abonelikten ayrıdır. ---- */
function rb_takip_acik_mi($yazar) {
    return $yazar && (bool) get_user_meta($yazar, 'rb_takip_acik', true) && user_can($yazar, 'edit_posts');
}
function rb_takip_dugmesi($yazar) {
    $ben = get_current_user_id();
    if (!$yazar || !$ben || $ben === (int) $yazar || !rb_takip_acik_mi($yazar)) return '';
    if (in_array((int) $yazar, rb_blok_ilgili($ben), true)) return '';
    $on = in_array($ben, rb_liste($yazar, 'rb_takipciler'), true);
    return '<button type="button" class="rb-cip rb-takip'.($on ? ' secili' : '').'" data-takip="'.(int) $yazar.'" aria-pressed="'.($on ? 'true' : 'false').'">'.($on ? 'Takipten çık' : 'Takip et').'</button>';
}

add_action('rest_api_init', function () {
    register_rest_route('rb/v1', '/takip/(?P<id>\d+)', ['methods' => 'POST', 'permission_callback' => 'is_user_logged_in', 'callback' => function ($q) {
        $yazar = absint($q['id']);
        $ben = get_current_user_id();
        if (!$yazar || $yazar === $ben || !rb_takip_acik_mi($yazar) || in_array($yazar, rb_blok_ilgili($ben), true)) return rb_hata('Bu yazar takibe açık değil.', 403);
        $on = !in_array($ben, rb_liste($yazar, 'rb_takipciler'), true);
        rb_liste_degistir($yazar, 'rb_takipciler', $ben, $on);
        rb_liste_degistir($ben, 'rb_takip_edilen', $yazar, $on);
        return ['secili' => $on];
    }]);
});

/* Takip edilen yazı yayınlanınca takipçilere site içi bildirim. */
add_action('transition_post_status', function ($yeni, $eski, $yazi) {
    if ($yeni !== 'publish' || $eski === 'publish' || $yazi->post_type !== 'post') return;
    $yazar = (int) $yazi->post_author;
    if (!rb_takip_acik_mi($yazar)) return;
    $ad = get_userdata($yazar)->display_name;
    $engel = rb_blok_ilgili($yazar);
    foreach (rb_liste($yazar, 'rb_takipciler') as $f) {
        if ($f !== $yazar && !in_array($f, $engel, true)) rb_bildir($f, $ad.' yeni yazı yayınladı: '.wp_strip_all_tags(get_the_title($yazi)), get_permalink($yazi));
    }
}, 10, 3);

add_action('wp_enqueue_scripts', function () {
    if (!is_user_logged_in() || !is_singular('post')) return;
    wp_enqueue_script('rb-takip', get_template_directory_uri().'/assets/takip.js', [], RB_VERSION, true);
    wp_localize_script('rb-takip', 'RB_TAKIP', ['api' => esc_url_raw(add_query_arg('rest_route', '/rb/v1/takip/', home_url('/'))), 'nonce' => wp_create_nonce('wp_rest')]);
});

/* ---- Özel mesaj izni: herkes (varsayılan), takip ettiklerim, arkadaşlarım, kimse. Yetkililer her zaman yazabilir. ---- */
function rb_mesaj_izinleri() {
    return ['herkes' => 'Herkes', 'takip' => 'Takip ettiklerim', 'arkadas' => 'Arkadaşlarım', 'kimse' => 'Kimse'];
}
function rb_mesaj_izin_var($hedef, $ben) {
    if (rb_rutbe($ben) >= 2) return true;
    $izin = get_user_meta($hedef, 'rb_mesaj_izni', true);
    if ($izin === 'kimse') return false;
    if ($izin === 'takip') return in_array($ben, rb_liste($hedef, 'rb_takip_edilen'), true);
    if ($izin === 'arkadas') return in_array($ben, rb_liste($hedef, 'rb_arkadas'), true);
    return true;
}
