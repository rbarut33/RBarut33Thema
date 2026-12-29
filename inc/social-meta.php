<?php
if (!defined('ABSPATH')) exit;

/* Sayfa bazlı sosyal paylaşım önizlemeleri. */
add_filter('jetpack_enable_opengraph', '__return_false');

function rb_paylasim_bilgisi() {
    $sayfa = sanitize_key(get_query_var('rb_sayfa'));
    if (!$sayfa && isset($_GET['rb_sayfa'])) $sayfa = sanitize_key(wp_unslash($_GET['rb_sayfa']));

    $basliklar = [
        'web' => 'Web İçerikleri',
        'chat' => 'YouTube Sohbet Girişi',
        'youtube' => 'YouTube',
        'canli' => 'Canlı Yayın',
        'panel' => 'Üye Paneli',
        'mesajlar' => 'Mesajlar',
        'arkadaslar' => 'Arkadaşlar',
        'engellenenler' => 'Engellenenler',
        'istatistik' => 'İstatistikler',
        'uye' => 'Üye Profili',
        'giris' => 'Üye Girişi',
    ];
    $site = get_bloginfo('name');
    $baslik = '';
    $aciklama = '';
    $resim = '';

    if (is_singular()) {
        $id = get_queried_object_id();
        $baslik = get_the_title($id);
        $aciklama = has_excerpt($id) ? get_the_excerpt($id) : wp_trim_words(wp_strip_all_tags(strip_shortcodes(get_post_field('post_content', $id))), 32, '…');
        if (has_post_thumbnail($id)) $resim = get_the_post_thumbnail_url($id, 'full');
    } elseif (is_category() || is_tag() || is_tax()) {
        $term = get_queried_object();
        $baslik = single_term_title('', false);
        $aciklama = !empty($term->description) ? wp_strip_all_tags($term->description) : $baslik . ' kategorisindeki içerikler.';
    } elseif (is_search()) {
        $baslik = 'Arama: ' . get_search_query(false);
        $aciklama = 'RBarut33 sitesinde arama sonuçları.';
    } elseif ($sayfa && isset($basliklar[$sayfa])) {
        $baslik = $basliklar[$sayfa];
        $aciklamalar = [
            'web' => 'RBarut33 web içerikleri, yazılar ve kaynaklar.',
            'chat' => 'RBarut33 YouTube sohbet alanı.',
            'youtube' => 'RBarut33 YouTube videoları ve içerikleri.',
            'canli' => 'RBarut33 canlı yayın alanı.',
            'panel' => 'RBarut33 üye hesap ve profil paneli.',
            'mesajlar' => 'RBarut33 özel mesajlaşma alanı.',
            'arkadaslar' => 'RBarut33 arkadaşlık ve üye bağlantıları.',
            'engellenenler' => 'RBarut33 engellenen üyeler sayfası.',
            'istatistik' => 'RBarut33 istatistik sayfası.',
            'uye' => 'RBarut33 üye profili.',
            'giris' => 'RBarut33 üye giriş sayfası.',
        ];
        $aciklama = $aciklamalar[$sayfa] ?? $site;
    } else {
        $baslik = $site; // wp_get_document_title() burada çağrılmaz; pre_get_document_title filtresini yeniden tetikleyerek sonsuz döngü oluşturur.
        $aciklama = get_bloginfo('description');
    }

    if (!$baslik) $baslik = $site;
    if (!$aciklama) $aciklama = get_bloginfo('description') ?: $site;
    /* Sosyal paylaşım görseli yatay logo olmalı; site ikonu favicon olarak ayrı kalır. */
    if (!$resim) $resim = get_template_directory_uri() . '/assets/logo-wide.png';

    $url = is_singular() ? get_permalink() : home_url(add_query_arg([], $GLOBALS['wp']->request ?? ''));
    if ($sayfa && isset($basliklar[$sayfa])) $url = add_query_arg('rb_sayfa', $sayfa, home_url('/'));

    return [
        'title' => wp_strip_all_tags($baslik),
        'description' => wp_trim_words(wp_strip_all_tags($aciklama), 38, '…'),
        'image' => esc_url($resim),
        'url' => esc_url($url ?: home_url('/')),
    ];
}

add_filter('pre_get_document_title', function ($title) {
    $info = rb_paylasim_bilgisi();
    return $info['title'] . ' | ' . get_bloginfo('name');
}, 20);

add_action('wp_head', function () {
    if (is_admin() || is_feed()) return;
    $m = rb_paylasim_bilgisi();
    echo "\n<!-- RBarut33 page-specific social metadata -->\n";
    echo '<meta name="description" content="' . esc_attr($m['description']) . '">' . "\n";
    echo '<meta property="og:type" content="' . (is_singular('post') ? 'article' : 'website') . '">' . "\n";
    echo '<meta property="og:site_name" content="' . esc_attr(get_bloginfo('name')) . '">' . "\n";
    echo '<meta property="og:title" content="' . esc_attr($m['title']) . '">' . "\n";
    echo '<meta property="og:description" content="' . esc_attr($m['description']) . '">' . "\n";
    echo '<meta property="og:url" content="' . esc_url($m['url']) . '">' . "\n";
    echo '<meta property="og:image" content="' . esc_url($m['image']) . '">' . "\n";
    echo '<meta property="og:image:alt" content="' . esc_attr($m['title']) . '">' . "\n";
    echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
    echo '<meta name="twitter:title" content="' . esc_attr($m['title']) . '">' . "\n";
    echo '<meta name="twitter:description" content="' . esc_attr($m['description']) . '">' . "\n";
    echo '<meta name="twitter:image" content="' . esc_url($m['image']) . '">' . "\n";
}, 1);
