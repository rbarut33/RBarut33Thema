<?php
if (!defined('ABSPATH')) exit;

/* ---- Konu oyu: faydalı / faydasız. Üye başına tek oy; aynı ele tekrar basmak oyu geri alır. ---- */
function rb_oy_listesi($id, $tur) {
    return array_values(array_filter(array_map('intval', (array) get_post_meta($id, 'rb_'.$tur, true))));
}
function rb_oy_kutusu($id) {
    $ben = get_current_user_id();
    /* Kollar ortada birleşir: soldaki el yukarı, sağdaki el aşağı ve ters yöne bakar. */
    $el = [
        'faydali' => ['Faydalı', '<g transform="translate(24 -3) scale(-1 1)"><path d="M23 10c0-1.1-.9-2-2-2h-6.3l1-4.6v-.3c0-.4-.2-.8-.4-1.1L14.200 1 7.600 7.600C7.200 8 7 8.500 7 9v10c0 1.100.9 2 2 2h9c.8 0 1.500-.5 1.800-1.200l3-7.100c.1-.2.200-.5.200-.7z"/></g><path d="M5 6h23v12H5z"/>'],
        'faydasiz' => ['Faydasız', '<g transform="translate(28 3) scale(-1 1)"><path d="M15 3H6c-.8 0-1.500.5-1.800 1.200l-3 7.100c-.1.200-.2.5-.2.7v2c0 1.100.9 2 2 2h6.300l-1 4.600v.3c0 .4.2.8.4 1.100L9.800 23l6.600-6.600c.4-.4.600-.9.600-1.400V5c0-1.100-.9-2-2-2z"/></g><path d="M0 6h12v12H0z"/>'],
    ];
    $html = '<div class="rb-oy" data-id="'.(int) $id.'">';
    foreach ($el as $tur => $x) {
        $liste = rb_oy_listesi($id, $tur);
        $var = $ben && in_array($ben, $liste, true);
        $sayi = number_format_i18n(count($liste));
        $html .= '<button type="button" class="rb-oy-'.$tur.($var ? ' secili' : '').'" data-oy="'.$tur.'" aria-pressed="'.($var ? 'true' : 'false').'" title="'.$x[0].'" aria-label="'.$x[0].'"><svg viewBox="0 -3 28 30" aria-hidden="true" fill="currentColor">'.$x[1].'</svg><span class="rb-oy-sayi" aria-live="polite">'.$sayi.'</span></button>';
    }
    return $html.'</div>';
}
add_action('rest_api_init', function () {
    register_rest_route('rb/v1', '/oy/(?P<id>\d+)/(?P<tur>faydali|faydasiz)', ['methods' => 'POST', 'permission_callback' => 'is_user_logged_in', 'callback' => function ($q) {
        $p = get_post(absint($q['id']));
        if (!$p || $p->post_type !== 'post' || $p->post_status !== 'publish' || post_password_required($p)) return rb_hata('Konu yok.', 404);
        $ben = get_current_user_id();
        $tur = $q['tur'];
        $secildi = !in_array($ben, rb_oy_listesi($p->ID, $tur), true);
        foreach (['faydali', 'faydasiz'] as $t) {
            $l = array_values(array_diff(rb_oy_listesi($p->ID, $t), [$ben]));
            if ($t === $tur && $secildi) $l[] = $ben;
            update_post_meta($p->ID, 'rb_'.$t, $l);
        }
        return ['secili' => $secildi ? $tur : '', 'sayilar' => ['faydali' => count(rb_oy_listesi($p->ID, 'faydali')), 'faydasiz' => count(rb_oy_listesi($p->ID, 'faydasiz'))]];
    }]);
});
