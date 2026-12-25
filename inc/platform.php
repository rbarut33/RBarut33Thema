<?php
if (!defined('ABSPATH')) exit;
define('RB_YT_KIMLIK', 'UCf0i4BAP7zvwmQ2qKAXR8xw');
define('RB_YT_RESIM', 'https://yt3.ggpht.com/aawqv-RwYG_i6A5ocQWt6akpkVWLHxav1DqEEeDawyPgw-wO1bDP09ShhsIUbTElIIFG5FBpNw=s240-c-k-c0x00ffffff-no-rj');

/* Varsayılanlar; sayı ve bağlantı Özelleştir > RBarut33 Ayarları'ndan değiştirilebilir. */
function rb_platform_listesi() {
    $yt = 'https://www.youtube.com/channel/'.RB_YT_KIMLIK;
    $p = [
        'yt' => ['YouTube', 'RBarut33', $yt, '1900', 'abone', RB_YT_RESIM, $yt.'/live', $yt.'/streams'],
        'tw' => ['Twitch', 'RabornEluno', 'https://www.twitch.tv/raborneluno', '1695', 'takipçi', 'https://static-cdn.jtvnw.net/jtv_user_pictures/648ff6d5-b41e-42ee-a37c-b0f91aba2295-profile_image-300x300.png', 'https://www.twitch.tv/raborneluno', 'https://www.twitch.tv/raborneluno/videos?filter=archives'],
        'kick' => ['Kick', 'Raborneluno', 'https://kick.com/raborneluno', '296', 'takipçi', 'https://files.kick.com/images/user/19599108/profile_image/conversion/c6f33884-0027-4c8e-afa1-7a41c317a470-medium.webp', 'https://kick.com/raborneluno', 'https://kick.com/raborneluno/videos'],
        'fb' => ['Facebook', 'Facebook', 'https://www.facebook.com/922600214280150', '', 'takipçi', 'https://graph.facebook.com/922600214280150/picture?type=large', 'https://www.facebook.com/922600214280150/live', 'https://www.facebook.com/922600214280150/videos'],
        'ig' => ['Instagram', 'Instagram', '', '', 'takipçi', '', '', ''],
        'tt' => ['TikTok', 'TikTok', '', '', 'takipçi', '', '', ''],
    ];
    $liste = [];
    foreach ($p as $k => $v) {
        $ozel = $k === 'yt' ? '' : get_theme_mod('rb_'.$k.'_canli');
        $link = $ozel ?: $v[2];
        if (!$link) continue;
        $sayi = get_theme_mod('rb_'.$k.'_sayi') ?: $v[3];
        $liste[$k] = [
            'ad' => $v[0], 'kanal' => $v[1], 'link' => $link,
            'sayi' => ctype_digit((string) $sayi) ? number_format_i18n((int) $sayi) : $sayi,
            'birim' => $v[4], 'resim' => $v[5] ?: get_template_directory_uri().'/assets/profil.png',
            'canli' => $ozel ? '' : $v[6], 'gecmis' => $ozel ? '' : $v[7],
        ];
    }
    return $liste;
}

function rb_platform_resmi($p) {
    return '<img src="'.esc_url($p['resim']).'" data-yedek="'.esc_url(get_template_directory_uri().'/assets/profil.png').'" alt="" loading="lazy" referrerpolicy="no-referrer">';
}

/* Yan menü satırları. */
function rb_platformlar() {
    $out = '';
    foreach (rb_platform_listesi() as $k => $p) {
        $out .= '<a class="rb-p-'.esc_attr($k).'" href="'.esc_url($p['link']).'" target="_blank" rel="noopener">'.rb_platform_resmi($p).'<span>'.esc_html($p['ad']).'</span>';
        if ($p['sayi']) $out .= '<small>'.esc_html($p['sayi']).'</small>';
        $out .= '</a>';
    }
    return $out;
}
