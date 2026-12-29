<?php
if (!defined('ABSPATH')) exit;
if (!current_user_can('edit_posts')) { wp_safe_redirect(rb_url('web')); exit; }

$ben = get_current_user_id();
$bolum = sanitize_key(wp_unslash($_GET['istatistik_bolum'] ?? 'yazilar'));
if (!in_array($bolum, ['yazilar', 'davet'], true)) $bolum = 'yazilar';
$sayfa = max(1, absint($_GET['istatistik_sayfa'] ?? 1));
$limit = 10;
$taban = rb_url('istatistik');
$sekme_url = function ($ad) use ($taban) { return add_query_arg(['istatistik_bolum' => $ad], $taban); };
$sayfa_url = function ($no) use ($taban, $bolum) { return add_query_arg(['istatistik_bolum' => $bolum, 'istatistik_sayfa' => $no], $taban); };

get_header();
echo '<h1 class="screen-reader-text">İstatistikler</h1>';
echo '<h2 class="screen-reader-text">İstatistik bölümleri</h2>';
echo '<div class="rb-sosyal rb-istatistik">';
echo '<nav class="rb-istatistik-sekmeler" aria-label="İstatistik bölümleri">';
echo '<a'.($bolum === 'yazilar' ? ' class="secili" aria-current="page"' : '').' href="'.esc_url($sekme_url('yazilar')).'">Yazı istatistikleri</a>';
echo '<a'.($bolum === 'davet' ? ' class="secili" aria-current="page"' : '').' href="'.esc_url($sekme_url('davet')).'">Davet istatistikleri</a>';
echo '</nav>';

if ($bolum === 'yazilar') {
    $tum_yazilar = get_posts([
        'post_type' => 'post', 'post_status' => 'publish', 'author' => $ben,
        'numberposts' => -1, 'fields' => 'ids', 'suppress_filters' => false,
    ]);
    $toplam_okunma = 0;
    $toplam_yorum = 0;
    $faydali_toplam = 0;
    $faydasiz_toplam = 0;
    foreach ($tum_yazilar as $id) {
        $toplam_okunma += (int) get_post_meta($id, 'rb_okunma', true);
        $toplam_yorum += (int) get_comments_number($id);
        $faydali_toplam += count(rb_oy_listesi($id, 'faydali'));
        $faydasiz_toplam += count(rb_oy_listesi($id, 'faydasiz'));
    }
    $sorgu = new WP_Query([
        'post_type' => 'post', 'post_status' => 'publish', 'author' => $ben,
        'posts_per_page' => $limit, 'paged' => $sayfa, 'orderby' => 'date', 'order' => 'DESC',
        'no_found_rows' => false, 'ignore_sticky_posts' => true,
    ]);
    $son_sayfa = max(1, (int) $sorgu->max_num_pages);
    if ($sayfa > $son_sayfa) {
        wp_safe_redirect($sayfa_url($son_sayfa));
        exit;
    }
    echo '<section class="rb-kutu"><h3>Yazı istatistiklerim</h3>';
    echo '<p class="rb-oy-ozet"><b>Yayınlanan yazı:</b> '.number_format_i18n(count($tum_yazilar)).' · <b>Okunma:</b> '.number_format_i18n($toplam_okunma).' · <b>Yorum:</b> '.number_format_i18n($toplam_yorum).' · <b>Faydalı:</b> '.number_format_i18n($faydali_toplam).' · <b>Faydasız:</b> '.number_format_i18n($faydasiz_toplam).'</p>';
    echo '<p>'.esc_html(wp_get_current_user()->display_name).' tarafından yayınlanan yazılar.</p></section>';
    echo '<section class="rb-kutu"><h3>Yayınlanan yazılar <small>('.number_format_i18n((int) $sorgu->found_posts).')</small></h3><div class="rb-istatistik-yazilar">';
    if ($sorgu->have_posts()) {
        while ($sorgu->have_posts()) {
            $sorgu->the_post();
            $id = get_the_ID();
            $faydali = count(rb_oy_listesi($id, 'faydali'));
            $faydasiz = count(rb_oy_listesi($id, 'faydasiz'));
            echo '<article class="rb-istatistik-yazi"><h4><a href="'.esc_url(get_permalink($id)).'">'.esc_html(wp_strip_all_tags(get_the_title($id))).'</a></h4>';
            echo '<p class="rb-istatistik-tarih">Yayınlanma: <time datetime="'.esc_attr(get_the_date('c', $id)).'">'.esc_html(get_the_date('d.m.Y H:i', $id)).'</time></p>';
            echo '<p class="rb-istatistik-degerler"><span>Okunma: <b>'.number_format_i18n((int) get_post_meta($id, 'rb_okunma', true)).'</b></span><span>Yorum: <b>'.number_format_i18n((int) get_comments_number($id)).'</b></span><span>Faydalı: <b>'.number_format_i18n($faydali).'</b></span><span>Faydasız: <b>'.number_format_i18n($faydasiz).'</b></span></p></article>';
        }
        wp_reset_postdata();
    } else {
        echo '<p>Henüz yayınlanmış yazın yok.</p>';
    }
    echo '</div>';
    if ($son_sayfa > 1) {
        echo '<nav class="rb-istatistik-sayfalama" aria-label="Yazı istatistikleri sayfaları">';
        if ($sayfa > 1) echo '<a href="'.esc_url($sayfa_url($sayfa - 1)).'">‹ Önceki</a>';
        for ($i = 1; $i <= $son_sayfa; $i++) {
            if ($i === $sayfa) echo '<span class="aktif" aria-current="page">'.$i.'</span>';
            else echo '<a href="'.esc_url($sayfa_url($i)).'">'.$i.'</a>';
        }
        if ($sayfa < $son_sayfa) echo '<a href="'.esc_url($sayfa_url($sayfa + 1)).'">Sonraki ›</a>';
        echo '</nav>';
    }
    echo '</section>';
} else {
    $davet_sorgu = new WP_User_Query([
        'number' => $limit,
        'offset' => ($sayfa - 1) * $limit,
        'count_total' => true,
        'orderby' => 'registered',
        'order' => 'DESC',
        'meta_key' => 'rb_davet_eden',
        'meta_value' => $ben,
        'fields' => 'all',
    ]);
    $davetliler = $davet_sorgu->get_results();
    $toplam = (int) $davet_sorgu->get_total();
    $son_sayfa = max(1, (int) ceil($toplam / $limit));
    if ($sayfa > $son_sayfa) {
        wp_safe_redirect($sayfa_url($son_sayfa));
        exit;
    }
    echo '<section class="rb-kutu"><h3>Davet istatistiklerim</h3><p>Referans bağlantınla kayıt olan üyeler burada listelenir.</p><p><b>Toplam kayıt:</b> '.number_format_i18n($toplam).'</p></section>';
    echo '<section class="rb-kutu"><h3>Referansınla kayıt olanlar</h3><ul class="rb-istatistik-davetler">';
    if ($davetliler) {
        foreach ($davetliler as $yeni) {
            $tarih = (int) get_user_meta($yeni->ID, 'rb_davet_tarihi', true);
            if (!$tarih) $tarih = strtotime($yeni->user_registered);
            echo '<li>'.rb_avatar_img(rb_foto($yeni->ID)).'<a href="'.esc_url(rb_uye_url($yeni->ID)).'">'.esc_html($yeni->display_name).'</a><time datetime="'.esc_attr(wp_date('c', $tarih)).'">Kayıt: '.esc_html(wp_date('d.m.Y H:i', $tarih)).'</time></li>';
        }
    } else {
        echo '<li>Henüz referans bağlantınla kayıt olan üye yok.</li>';
    }
    echo '</ul>';
    if ($son_sayfa > 1) {
        echo '<nav class="rb-istatistik-sayfalama" aria-label="Davet istatistikleri sayfaları">';
        if ($sayfa > 1) echo '<a href="'.esc_url($sayfa_url($sayfa - 1)).'">‹ Önceki</a>';
        for ($i = 1; $i <= $son_sayfa; $i++) {
            if ($i === $sayfa) echo '<span class="aktif" aria-current="page">'.$i.'</span>';
            else echo '<a href="'.esc_url($sayfa_url($i)).'">'.$i.'</a>';
        }
        if ($sayfa < $son_sayfa) echo '<a href="'.esc_url($sayfa_url($sayfa + 1)).'">Sonraki ›</a>';
        echo '</nav>';
    }
    echo '</section>';
}
echo '</div>';
get_footer();
