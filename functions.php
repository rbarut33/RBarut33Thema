<?php
if (!defined('ABSPATH')) exit;
define('RB_VERSION', '6.1.0');
require get_template_directory().'/inc/ayarlar.php';
require get_template_directory().'/inc/youtube.php';
require get_template_directory().'/inc/platform.php';
require get_template_directory().'/inc/foto.php';
require get_template_directory().'/inc/yetki.php';
require get_template_directory().'/inc/sohbet.php';
require get_template_directory().'/inc/gorunum.php';
require get_template_directory().'/inc/sosyal.php';
require get_template_directory().'/inc/bolum.php';
require get_template_directory().'/inc/giris.php';
require get_template_directory().'/inc/update-checker.php';
require get_template_directory().'/inc/gelistirmeler.php';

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
    wp_localize_script('rb-app', 'RB_SITE', ['begen' => esc_url_raw(add_query_arg('rest_route', '/rb/v1/begen/', home_url('/'))), 'tercih' => esc_url_raw(add_query_arg('rest_route', '/rb/v1/tercih', home_url('/'))), 'nonce' => is_user_logged_in() ? wp_create_nonce('wp_rest') : '', 'boyut' => is_user_logged_in() ? (int) get_user_meta(get_current_user_id(), 'rb_okuma_boyutu', true) : 0, 'giris' => esc_url_raw(wp_login_url())]);
    wp_register_script('rb-sohbet', $u.'/assets/sohbet.js', [], RB_VERSION, true);
    if (is_singular() && comments_open()) wp_enqueue_script('comment-reply');
});

function rb_url($s) {
    /* Her sunucuda açılsın diye sorgu adresi (/?rb_sayfa=chat). */
    return add_query_arg('rb_sayfa', $s, home_url('/'));
}

add_action('init', function () {
    add_rewrite_rule('^(web|chat|youtube|canli|panel|mesajlar|rastgele|giris)/?$', 'index.php?rb_sayfa=$matches[1]', 'top');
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
    if (!get_theme_mod('rb_yon_youtube', 1)) return false;
    if (isset($_GET['kaynak']) && $_GET['kaynak'] === 'youtube') return true;
    return (bool) preg_match('#(^|\.)(youtube\.com|youtu\.be)$#i', rb_dis_kaynak());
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

    $gorunum = ['chat' => 'sohbet', 'canli' => 'canli', 'youtube' => 'youtube', 'panel' => 'panel', 'mesajlar' => 'mesajlar'];
    if (isset($gorunum[$s])) {
        if ($sohbet) nocache_headers();
        status_header(200);
        include get_template_directory().'/views/'.$gorunum[$s].'.php';
        exit;
    }
}, 1);
