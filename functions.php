<?php
if (!defined('ABSPATH')) exit;
define('RB_VERSION', '6.24.171');
require get_template_directory().'/inc/ayarlar.php';
require get_template_directory().'/inc/social-meta.php';
require get_template_directory().'/inc/agentic.php';
require get_template_directory().'/inc/app-install.php';
require get_template_directory().'/inc/youtube.php';
require get_template_directory().'/inc/platform.php';
require get_template_directory().'/inc/foto.php';
require get_template_directory().'/inc/yetki.php';
require get_template_directory().'/inc/sohbet.php';
require get_template_directory().'/inc/gorunum.php';
require get_template_directory().'/inc/oy.php';
require get_template_directory().'/inc/sosyal.php';
require get_template_directory().'/inc/bolum.php';
require get_template_directory().'/inc/giris.php';
require get_template_directory().'/inc/kayit.php';
require get_template_directory().'/inc/ceviri.php';
require get_template_directory().'/inc/duzenle.php';
require get_template_directory().'/inc/profil.php';
require get_template_directory().'/inc/arkadaslik.php';
require get_template_directory().'/inc/davet.php';
require get_template_directory().'/inc/etiket.php';
require get_template_directory().'/inc/takip.php';
require get_template_directory().'/inc/yayin-bildirimi.php';
require get_template_directory().'/inc/update-checker.php';

add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('automatic-feed-links');
    add_theme_support('html5', ['comment-list', 'comment-form', 'search-form', 'gallery', 'caption', 'style', 'script']);
});

add_filter('body_class', function ($c) { $c[] = 'rb-tema'; return $c; });

add_action('wp_enqueue_scripts', function () {
    $u = get_template_directory_uri();
    wp_enqueue_style('rb', get_stylesheet_uri(), [], RB_VERSION);
    wp_enqueue_script('rb-app', $u.'/assets/app.js', [], RB_VERSION, true);
    wp_localize_script('rb-app', 'RB_SITE', ['oy' => esc_url_raw(add_query_arg('rest_route', '/rb/v1/oy/', home_url('/'))), 'begen' => esc_url_raw(add_query_arg('rest_route', '/rb/v1/begen/', home_url('/'))), 'nonce' => is_user_logged_in() ? wp_create_nonce('wp_rest') : '', 'giris' => esc_url_raw(wp_login_url()), 'api' => esc_url_raw(add_query_arg('rest_route', '/rb/v1/', home_url('/'))), 'yazilar' => esc_url_raw(add_query_arg('rest_route', '/wp/v2/posts', home_url('/'))), 'ana' => esc_url_raw(home_url('/')), 'dil' => is_user_logged_in() ? (string) get_user_meta(get_current_user_id(), 'rb_dil', true) : '']);
    wp_enqueue_script('rb-liste', $u.'/assets/liste.js', ['rb-app'], RB_VERSION, true);
    wp_register_script('rb-sohbet', $u.'/assets/sohbet.js', [], RB_VERSION, true);
    if (is_singular() && comments_open()) wp_enqueue_script('comment-reply');
});

function rb_url($s) {
    /* Her sunucuda açılsın diye sorgu adresi (/?rb_sayfa=chat). */
    return add_query_arg('rb_sayfa', $s, home_url('/'));
}

add_action('init', function () {
    add_rewrite_rule('^(web|chat|youtube|canli|facebook|panel|mesajlar|arkadaslar|engellenenler|uye|istatistik|arsiv|rastgele|giris|hata)/?
    add_rewrite_rule('^web/page/([0-9]+)/?$', 'index.php?rb_sayfa=web&paged=$matches[1]', 'top');
    if (get_option('rb_kural_v') !== RB_VERSION) {
        flush_rewrite_rules(false);
        update_option('rb_kural_v', RB_VERSION);
    }
});
add_action('after_switch_theme', function () { delete_option('rb_kural_v'); });
add_filter('query_vars', function ($v) { $v[] = 'rb_sayfa'; return $v; });
add_filter('excerpt_length', function () { return 18; });
add_filter('excerpt_more', function () { return '…'; });

function rb_dis_kaynak() {
    $host = isset($_SERVER['HTTP_REFERER']) ? wp_parse_url(esc_url_raw(wp_unslash($_SERVER['HTTP_REFERER'])), PHP_URL_HOST) : '';
    return ($host && $host !== wp_parse_url(home_url(), PHP_URL_HOST)) ? $host : '';
}
function rb_youtubedan_mi() {
    /* Yalnızca bilerek paylaşılan /?kaynak=youtube bağlantısı sohbeti açar; yönlendiren siteye bakılmaz. */
    return get_theme_mod('rb_yon_youtube', 1) && isset($_GET['kaynak']) && $_GET['kaynak'] === 'youtube';
}

add_action('template_redirect', function () {
    if (is_admin() || wp_doing_ajax() || is_feed() || is_robots()) return;
    $s = get_query_var('rb_sayfa');
    if (!$s && isset($_GET['chat'])) $s = 'chat';
    if (!$s && isset($_GET['web'])) $s = 'web';

    /* Hata sayfası: aynı tasarım /hata adresinde ve 404 şablonunda kullanılır. */
    if ($s === 'hata') {
        $kod = sanitize_key(wp_unslash($_GET['neden'] ?? 'bilinmiyor'));
        $kodlar = ['feed'=>502, 'ag'=>0, 'sunucu'=>503, 'yasak'=>403, '404'=>404, '500'=>500, '502'=>502, '503'=>503, '504'=>504];
        $durum = $kodlar[$kod] ?? 500;
        if ($durum > 0) status_header($durum);
        nocache_headers();
        get_header();
        include get_template_directory().'/pages/hata.php';
        get_footer();
        exit;
    }

    $anasayfa = !$s && is_front_page() && !is_search() && !is_paged();

    if ($anasayfa) {
        $adres = get_theme_mod('rb_yon_adres');
        if (get_theme_mod('rb_yon_diger') && $adres && rb_dis_kaynak() && !rb_youtubedan_mi()) {
            wp_redirect(esc_url_raw($adres));
            exit;
        }
        $s = rb_youtubedan_mi() ? 'chat' : 'web';
    }

    if ($s === 'rastgele' && !get_theme_mod('rb_bakim_web')) rb_rastgele_git();
    $sohbet = in_array($s, ['chat', 'canli', 'panel', 'mesajlar'], true);
    if ($s === 'giris') {
        nocache_headers();
        if (is_user_logged_in()) { wp_safe_redirect(rb_giris_donus()); exit; }
        status_header(200);
        include get_template_directory().'/views/giris.php';
        exit;
    }
    if (get_theme_mod($sohbet ? 'rb_bakim_chat' : 'rb_bakim_web') && !current_user_can('manage_options')) {
        status_header(503);
        nocache_headers();
        include get_template_directory().'/views/bakim.php';
        exit;
    }

    $gorunum = ['chat' => 'sohbet', 'canli' => 'canli', 'youtube' => 'youtube', 'facebook' => 'facebook', 'panel' => 'panel', 'mesajlar' => 'mesajlar', 'arkadaslar' => 'arkadaslar', 'istatistik' => 'istatistik', 'arsiv' => 'arsiv', 'engellenenler' => 'engellenenler', 'uye' => 'uye'];
    if (isset($gorunum[$s])) {
        if ($sohbet || $s === 'arkadaslar' || in_array($s, ['istatistik', 'engellenenler', 'uye'], true)) nocache_headers();
        status_header(200);
        include get_template_directory().'/views/'.$gorunum[$s].'.php';
        exit;
    }
}, 1);
, 'index.php?rb_sayfa=$matches[1]', 'top');
    add_rewrite_rule('^web/page/([0-9]+)/?$', 'index.php?rb_sayfa=web&paged=$matches[1]', 'top');
    if (get_option('rb_kural_v') !== RB_VERSION) {
        flush_rewrite_rules(false);
        update_option('rb_kural_v', RB_VERSION);
    }
});
add_action('after_switch_theme', function () { delete_option('rb_kural_v'); });
add_filter('query_vars', function ($v) { $v[] = 'rb_sayfa'; return $v; });
add_filter('excerpt_length', function () { return 18; });
add_filter('excerpt_more', function () { return '…'; });

function rb_dis_kaynak() {
    $host = isset($_SERVER['HTTP_REFERER']) ? wp_parse_url(esc_url_raw(wp_unslash($_SERVER['HTTP_REFERER'])), PHP_URL_HOST) : '';
    return ($host && $host !== wp_parse_url(home_url(), PHP_URL_HOST)) ? $host : '';
}
function rb_youtubedan_mi() {
    /* Yalnızca bilerek paylaşılan /?kaynak=youtube bağlantısı sohbeti açar; yönlendiren siteye bakılmaz. */
    return get_theme_mod('rb_yon_youtube', 1) && isset($_GET['kaynak']) && $_GET['kaynak'] === 'youtube';
}

add_action('template_redirect', function () {
    if (is_admin() || wp_doing_ajax() || is_feed() || is_robots()) return;
    $s = get_query_var('rb_sayfa');
    if (!$s && isset($_GET['chat'])) $s = 'chat';
    if (!$s && isset($_GET['web'])) $s = 'web';
    $anasayfa = !$s && is_front_page() && !is_search() && !is_paged();

    if ($anasayfa) {
        $adres = get_theme_mod('rb_yon_adres');
        if (get_theme_mod('rb_yon_diger') && $adres && rb_dis_kaynak() && !rb_youtubedan_mi()) {
            wp_redirect(esc_url_raw($adres));
            exit;
        }
        $s = rb_youtubedan_mi() ? 'chat' : 'web';
    }

    if ($s === 'rastgele' && !get_theme_mod('rb_bakim_web')) rb_rastgele_git();
    $sohbet = in_array($s, ['chat', 'canli', 'panel', 'mesajlar'], true);
    if ($s === 'giris') {
        nocache_headers();
        if (is_user_logged_in()) { wp_safe_redirect(rb_giris_donus()); exit; }
        status_header(200);
        include get_template_directory().'/views/giris.php';
        exit;
    }
    if (get_theme_mod($sohbet ? 'rb_bakim_chat' : 'rb_bakim_web') && !current_user_can('manage_options')) {
        status_header(503);
        nocache_headers();
        include get_template_directory().'/views/bakim.php';
        exit;
    }

    $gorunum = ['chat' => 'sohbet', 'canli' => 'canli', 'youtube' => 'youtube', 'facebook' => 'facebook', 'panel' => 'panel', 'mesajlar' => 'mesajlar', 'arkadaslar' => 'arkadaslar', 'istatistik' => 'istatistik', 'arsiv' => 'arsiv', 'engellenenler' => 'engellenenler', 'uye' => 'uye'];
    if (isset($gorunum[$s])) {
        if ($sohbet || $s === 'arkadaslar' || in_array($s, ['istatistik', 'engellenenler', 'uye'], true)) nocache_headers();
        status_header(200);
        include get_template_directory().'/views/'.$gorunum[$s].'.php';
        exit;
    }
}, 1);
