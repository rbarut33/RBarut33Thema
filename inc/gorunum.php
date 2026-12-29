<?php
if (!defined('ABSPATH')) exit;

function rb_ikon($ad) {
    /* Okuma listesi kutusu: tik yalnızca listeye eklenince görünür. */
    if ($ad === 'tik') return '<svg viewBox="0 0 24 24" aria-hidden="true"><path class="rb-bayrak" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round" d="M6 3h12v18l-6-4.5L6 21z"/></svg>';
    /* Bağış: ele bırakılan TL parası (kalp yok). */
    if ($ad === 'bagis') return '<svg viewBox="0 0 24 24" aria-hidden="true"><g fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="13" cy="6.8" r="5.6"/><path d="M11.7 3.9v5.8c2.1 0 3.4-1 3.8-2.8M9.9 7.1l3.9-1.7M9.9 9l3.9-1.7"/></g><path fill="currentColor" d="M1.5 14.5h3v8h-3zM5.5 15.4c1.2-1 2.4-1.4 3.8-1.4h3.6c1.7 0 1.8 2.2.2 2.4l-2.8.4v.6l4.4-.2 4.200-2c1.7-.7 2.900 1.300 1.400 2.400l-4.800 3.600c-.8.6-1.700.8-2.700.600L5.5 20.6z"/></svg>';
    /* Kategori: soy ağacı gibi dallanıp ayrılan konu grupları. */
    if ($ad === 'etiket') return '<svg viewBox="0 0 24 24" aria-hidden="true"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 7v4M6 11h12M6 11v2m12-2v2"/><rect x="9" y="2" width="6" height="5" rx="1"/><rect x="3" y="13" width="6" height="8" rx="1"/><rect x="15" y="13" width="6" height="8" rx="1"/></g></svg>';
    $p = [
        'liste' => 'M3 4h4v4H3zm6 1h12v2H9zM3 10h4v4H3zm6 1h12v2H9zM3 16h4v4H3zm6 1h12v2H9z',
        'zar' => 'M5 3h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2zm3 3.500a1.500 1.500 0 100 3 1.500 1.500 0 000-3zm8 0a1.500 1.500 0 100 3 1.500 1.500 0 000-3zm-4 4a1.500 1.500 0 100 3 1.500 1.500 0 000-3zm-4 4a1.500 1.500 0 100 3 1.500 1.500 0 000-3zm8 0a1.500 1.500 0 100 3 1.500 1.500 0 000-3z',
        'posta' => 'M3 5h18v14H3zm2 2v.5l7 5 7-5V7l-7 5z',
        'menu' => 'M3 6h18v2H3zm0 5h18v2H3zm0 5h18v2H3z',
        'oynat' => 'M3 6a2 2 0 012-2h14a2 2 0 012 2v12a2 2 0 01-2 2H5a2 2 0 01-2-2zm7 2.5v7l6-3.500z',
        'canli' => 'M12 9a3 3 0 100 6 3 3 0 000-6zM6.300 6.300a8 8 0 000 11.400l1.400-1.400a6 6 0 010-8.600zm11.400 0l-1.400 1.400a6 6 0 010 8.600l1.400 1.400a8 8 0 000-11.400z',
        'cevir' => 'M12.9 15l-2.5-2.500A17 17 0 0014 6h3V4h-7V2H8v2H1v2h11.200A16 16 0 019 11.400 16 16 0 016.700 8h-2a17 17 0 003 4.600l-5.100 5L4 19l5-5 3.100 3.100zm5.600-5h-2L12 22h2l1.100-3h4.800L21 22h2zm-2.600 7l1.600-4.300 1.600 4.300z',
        'yorum' => 'M4 4h16a1 1 0 011 1v11a1 1 0 01-1 1h-8l-5 4v-4H4a1 1 0 01-1-1V5a1 1 0 011-1zm3 5h10V7H7zm0 4h7v-2H7z',
        'sohbet' => 'M4 4h16a1 1 0 011 1v11a1 1 0 01-1 1H9l-5 4V5a1 1 0 011-1z',
        'ara' => 'M10 3a7 7 0 015.600 11.200l5.100 5.100-1.400 1.400-5.100-5.100A7 7 0 1110 3zm0 2a5 5 0 100 10 5 5 0 000-10z',
        'bag' => 'M10.600 13.400a1 1 0 010-1.400l2.800-2.800 1.400 1.400-2.800 2.800a1 1 0 01-1.400 0zM7 21a4 4 0 01-2.800-6.800l3-3 1.400 1.400-3 3a2 2 0 002.800 2.800l3-3 1.400 1.400-3 3A4 4 0 017 21zm9.800-8.200l-1.400-1.400 3-3a2 2 0 00-2.800-2.800l-3 3-1.400-1.400 3-3a4 4 0 015.600 5.600z',
        'paylas' => 'M18 16a3 3 0 00-2.200 1L9 13.200a3 3 0 000-2.400L15.800 7A3 3 0 1015 5v.800L8.200 9.600a3 3 0 100 4.800L15 18.200V19a3 3 0 103-3z',
        'gonder' => 'M3 20.500l18-8.500L3 3.500V10l12 2-12 2z',
        'yazi' => 'M6 2h9l5 5v15H6a2 2 0 01-2-2V4a2 2 0 012-2zm8 2v4h4zM8 12h8v-2H8zm0 4h8v-2H8z',
        'kisi' => 'M12 4a4 4 0 110 8 4 4 0 010-8zm0 10c4.400 0 8 2.200 8 5v1H4v-1c0-2.800 3.600-5 8-5z',
    ];
    return '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="'.($p[$ad] ?? '').'"/></svg>';
}

function rb_aktif_sayfa() {
    $s = get_query_var('rb_sayfa');
    return $s ?: ((is_home() || is_front_page()) ? 'web' : '');
}

function rb_video_karti($v) {
    $url = add_query_arg('v', $v['id'], rb_url('canli'));
    echo '<article class="rb-video"><a class="rb-kapak" href="'.esc_url($url).'"><img loading="lazy" src="'.esc_url('https://i.ytimg.com/vi/'.$v['id'].'/hqdefault.jpg').'" alt="'.esc_attr(wp_strip_all_tags($v['baslik'])).'"></a>';
    echo '<div class="rb-meta">'.rb_avatar_img(rb_kanal_foto()).'<div><h3><a href="'.esc_url($url).'">'.esc_html($v['baslik']).'</a></h3><p>RBarut33<br>';
    if ($v['izlenme']) echo esc_html(number_format_i18n($v['izlenme'])).' görüntülenme · ';
    echo esc_html(human_time_diff($v['tarih'])).' önce</p></div></div></article>';
}

function rb_orta_logo() {
    return '<a class="rb-orta-logo" href="'.esc_url(rb_url('web')).'" title="Ana sayfa" aria-label="Ana sayfa">'.rb_logo().'</a>';
}
/* Solda daha yeni, sağda daha eski konunun başlığı; ortada ana sayfa logosu. */
function rb_yeni_eski($yeni, $eski) {
    echo '<nav class="rb-yeni-eski" aria-label="Önceki ve sonraki konu">';
    if ($yeni) {
        $b = wp_strip_all_tags(get_the_title($yeni));
        echo '<a class="yeni" href="'.esc_url(get_permalink($yeni)).'" title="'.esc_attr($b).'" aria-label="'.esc_attr($b).'"><b>‹</b><span class="rb-pencerecik"><span class="rb-kayan" data-cevir="b" data-id="'.(int) $yeni->ID.'">'.esc_html($b).'</span></span></a>';
    } else {
        echo '<span class="rb-yok yeni" aria-hidden="true"><b>‹</b><span class="rb-pencerecik"></span></span>';
    }
    echo rb_orta_logo();
    if ($eski) {
        $b = wp_strip_all_tags(get_the_title($eski));
        echo '<a class="eski" href="'.esc_url(get_permalink($eski)).'" title="'.esc_attr($b).'" aria-label="'.esc_attr($b).'"><b>›</b><span class="rb-pencerecik"><span class="rb-kayan" data-cevir="b" data-id="'.(int) $eski->ID.'">'.esc_html($b).'</span></span></a>';
    } else {
        echo '<span class="rb-yok eski" aria-hidden="true"><b>›</b><span class="rb-pencerecik"></span></span>';
    }
    echo '</nav>';
}

/* Okuma listesine ekle/çıkar. Liste bu cihazda saklanır. */
function rb_liste_dugmesi($id, $sinif = '') {
    return '<button type="button" class="rb-listeye '.esc_attr($sinif).'" data-liste="'.(int) $id.'" data-baslik="'.esc_attr(wp_strip_all_tags(get_the_title($id))).'" data-adres="'.esc_url(get_permalink($id)).'" title="Okuma listesine ekle" aria-label="Okuma listesine ekle" aria-pressed="false">'.rb_ikon('tik').'</button>';
}

function rb_yazi_karti() {
    $baslik = wp_strip_all_tags(get_the_title());
    $url = get_permalink();
    echo '<article class="rb-video rb-kart"><a class="rb-kapak" href="'.esc_url($url).'">';
    if (has_post_thumbnail()) the_post_thumbnail('medium_large', ['loading' => 'lazy', 'alt' => $baslik]);
    else echo '<span class="rb-bos-kapak">'.esc_html(mb_substr($baslik, 0, 1)).'</span>';
    echo '</a><div class="rb-kart-icerik"><div class="rb-meta"><div><h2>'.rb_liste_dugmesi(get_the_ID()).'<a data-cevir="b" data-id="'.get_the_ID().'" href="'.esc_url($url).'">'.esc_html($baslik).'</a></h2></div></div>';
    echo '<div class="rb-tarih rb-kart-meta"><span class="rb-kart-byline"><span class="rb-kart-yazar">'.esc_html(get_the_author()).'</span><span aria-hidden="true">·</span><time class="rb-kart-tarih" datetime="'.esc_attr(get_the_date('c')).'">'.esc_html(get_the_date('j M Y')).'</time></span></div>';
    $yorum = (int) get_comments_number();
    $kategoriler = array_slice((array) get_the_category(), 0, 2);
    echo '<div class="rb-kart-alt"><span class="rb-kart-kategoriler">';
    if ($kategoriler) echo '<span class="rb-kategori-simgesi" aria-hidden="true">'.rb_ikon('etiket').'</span>';
    foreach ($kategoriler as $c) echo '<a href="'.esc_url(get_category_link($c)).'">'.esc_html($c->name).'</a>';
    echo '</span><span class="rb-kart-actions">';
    echo '<a class="rb-kart-icon rb-kart-yorum" href="'.esc_url($url.'#comments').'" aria-label="'.$yorum.' yorum" title="'.$yorum.' yorum">'.rb_ikon('yorum').'<span>'.esc_html(number_format_i18n($yorum)).'</span></a>';
    echo rb_gonder_dugmesi(add_query_arg('p', get_the_ID(), home_url('/')), $baslik, 'rb-kart-icon rb-kart-gonder');
    echo '<button type="button" class="rb-kart-icon rb-kart-paylas" data-paylas="'.esc_url($url).'" data-baslik="'.esc_attr($baslik).'" title="Paylaş" aria-label="Yazıyı paylaş">'.rb_ikon('paylas').'</button></span></div></div></article>';
}

/* Yalnızca onaylı üyeler özel mesajla gönderebilir. */
function rb_gonder_dugmesi($adres, $baslik, $sinif = '') {
    if (!is_user_logged_in() || !rb_onayli(get_current_user_id())) return '';
    return '<button type="button"'.($sinif ? ' class="'.esc_attr($sinif).'"' : '').' data-gonder="'.esc_url($adres).'" data-baslik="'.esc_attr($baslik).'" title="Arkadaşa gönder" aria-label="Arkadaşa gönder">'.rb_ikon('gonder').'</button>';
}

/* İçerik listesi: sabit Yeni / Eski etiketleri; olmayan sayfa bağlantısı gösterilmez. */
function rb_sayfa_oklari() {
    global $wp_query, $paged;
    $sayfa = max(1, (int) $paged);
    $son = (int) $wp_query->max_num_pages;
    echo '<nav class="rb-yeni-eski rb-icerik-oklari" aria-label="Konu listesi sayfaları">';
    foreach ([
        [$sayfa > 1, $sayfa - 1, 'yeni', '‹', 'Yeni', 'Daha yeni konular'],
        [$sayfa < $son, $sayfa + 1, 'eski', '›', 'Eski', 'Daha eski konular']
    ] as [$var, $no, $sinif, $simge, $etiket, $aciklama]) {
        if ($sinif === 'eski') echo rb_orta_logo();
        if (!$var) continue;
        echo '<a class="'.$sinif.'" href="'.esc_url(get_pagenum_link($no, false)).'" title="'.esc_attr($aciklama).'" aria-label="'.esc_attr($aciklama).'"><b>'.$simge.'</b><span class="rb-sabit-etiket">'.$etiket.'</span></a>';
    }
    echo '</nav>';
}
