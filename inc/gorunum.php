<?php
if (!defined('ABSPATH')) exit;

function rb_ikon($ad) {
    $p = [
        'zar' => 'M5 3h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2zm3 3.500a1.500 1.500 0 100 3 1.500 1.500 0 000-3zm8 0a1.500 1.500 0 100 3 1.500 1.500 0 000-3zm-4 4a1.500 1.500 0 100 3 1.500 1.500 0 000-3zm-4 4a1.500 1.500 0 100 3 1.500 1.500 0 000-3zm8 0a1.500 1.500 0 100 3 1.500 1.500 0 000-3z',
        'posta' => 'M3 5h18v14H3zm2 2v.5l7 5 7-5V7l-7 5z',
        'menu' => 'M3 6h18v2H3zm0 5h18v2H3zm0 5h18v2H3z',
        'ev' => 'M4 11l8-7 8 7v9h-5v-6H9v6H4z',
        'oynat' => 'M3 6a2 2 0 012-2h14a2 2 0 012 2v12a2 2 0 01-2 2H5a2 2 0 01-2-2zm7 2.5v7l6-3.500z',
        'canli' => 'M12 9a3 3 0 100 6 3 3 0 000-6zM6.300 6.300a8 8 0 000 11.400l1.400-1.400a6 6 0 010-8.600zm11.400 0l-1.400 1.400a6 6 0 010 8.600l1.400 1.400a8 8 0 000-11.400z',
        'sohbet' => 'M4 4h16a1 1 0 011 1v11a1 1 0 01-1 1H9l-5 4V5a1 1 0 011-1z',
        'ara' => 'M10 3a7 7 0 015.600 11.200l5.100 5.100-1.400 1.400-5.100-5.100A7 7 0 1110 3zm0 2a5 5 0 100 10 5 5 0 000-10z',
        'para' => 'M12 2a10 10 0 100 20 10 10 0 000-20zm0 2a8 8 0 110 16 8 8 0 010-16zm1 3v1.1c1.3.2 2.2 1 2.2 2.2h-2c0-.5-.4-.8-1.2-.8-.7 0-1.1.3-1.1.7 0 .5.6.7 1.6 1 1.5.4 2.8 1 2.8 2.7 0 1.4-.9 2.3-2.3 2.6V17h-2v-1.1c-1.5-.2-2.5-1.1-2.5-2.5h2c0 .6.5 1 1.4 1 .8 0 1.3-.3 1.3-.8 0-.5-.5-.7-1.7-1-1.5-.4-2.7-1-2.7-2.6 0-1.3.9-2.2 2.2-2.5V7h2z',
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
    echo '<article class="rb-video"><a class="rb-kapak" href="'.esc_url($url).'"><img loading="lazy" src="'.esc_url('https://i.ytimg.com/vi/'.$v['id'].'/hqdefault.jpg').'" alt=""></a>';
    echo '<div class="rb-meta">'.rb_avatar_img(rb_kanal_foto()).'<div><h3><a href="'.esc_url($url).'">'.esc_html($v['baslik']).'</a></h3><p>RBarut33<br>';
    if ($v['izlenme']) echo esc_html(number_format_i18n($v['izlenme'])).' görüntülenme · ';
    echo esc_html(human_time_diff($v['tarih'])).' önce</p></div></div></article>';
}

function rb_yazi_karti() {
    echo '<article class="rb-video"><a class="rb-kapak" href="'.esc_url(get_permalink()).'">';
    if (has_post_thumbnail()) the_post_thumbnail('medium_large', ['loading' => 'lazy']);
    else echo '<span class="rb-bos-kapak">'.esc_html(mb_substr(wp_strip_all_tags(get_the_title()), 0, 1)).'</span>';
    echo '</a><div class="rb-meta">'.rb_avatar_img(rb_foto((int) get_the_author_meta('ID'))).'<div>';
    echo '<h3><a href="'.esc_url(get_permalink()).'">'.esc_html(wp_strip_all_tags(get_the_title())).'</a></h3>';
    echo '<p>'.esc_html(get_the_author()).'<br>'.esc_html(get_the_date()).'</p></div></div></article>';
}
