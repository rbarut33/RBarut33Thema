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
    $w = rb_worker();
    foreach ($p as $k => $v) {
        /* Worker'da varsa o geçerli; alttaki yazılı değerler yalnızca worker'a ulaşılamazsa kullanılır. */
        foreach (['ad' => 1, 'url' => 2, 'img' => 5, 'canliUrl' => 6, 'gecmisUrl' => 7] as $alan => $sira) {
            if (!empty($w[$k][$alan])) $v[$sira] = $w[$k][$alan];
        }
        $ozel = $k === 'yt' ? '' : get_theme_mod('rb_'.$k.'_canli');
        $link = $ozel ?: $v[2];
        if (!$link) continue;
        $sayi = $w[$k]['takipci'] ?? (get_theme_mod('rb_'.$k.'_sayi') ?: $v[3]);
        $liste[$k] = [
            'ad' => $v[0], 'kanal' => $v[1], 'link' => $link,
            'sayi' => ctype_digit((string) $sayi) ? number_format_i18n((int) $sayi) : $sayi,
            'birim' => $v[4], 'resim' => $v[5] ?: get_template_directory_uri().'/assets/profil.png',
            'canli' => $ozel ? '' : $v[6], 'gecmis' => $ozel ? '' : $v[7],
        ];
    }
    return $liste;
}

/* Sayılar, adlar, resimler ve bağlantılar worker'daki JSON'dan okunur (10 dakikada bir). */
function rb_worker() {
    $s = get_transient('rb_worker');
    if ($s !== false) return $s;
    $r = wp_remote_get(RB_CANLI_KAYNAK, ['timeout' => 4]);
    $s = (!is_wp_error($r) && wp_remote_retrieve_response_code($r) === 200) ? rb_worker_coz(json_decode(wp_remote_retrieve_body($r), true)) : [];
    if ($s) update_option('rb_worker_yedek', $s, false);
    else $s = (array) get_option('rb_worker_yedek', []);
    set_transient('rb_worker', $s, 10 * MINUTE_IN_SECONDS);
    return $s;
}
function rb_worker_coz($d) {
    if (!is_array($d)) return [];
    $adlar = ['yt' => 'youtube', 'tw' => 'twitch', 'kick' => 'kick', 'fb' => 'facebook'];
    $c = [];
    foreach ((array) ($d['platformlar'] ?? []) as $p) {
        if (!is_array($p)) continue;
        $kim = strtolower(($p['key'] ?? '').' '.($p['url'] ?? ''));
        foreach ($adlar as $k => $ad) {
            if (($p['key'] ?? '') !== $k && strpos($kim, $ad) === false) continue;
            foreach (['ad', 'img', 'url', 'canliUrl', 'gecmisUrl', 'takipci'] as $alan) {
                if (isset($p[$alan]) && is_scalar($p[$alan]) && $p[$alan] !== '') $c[$k][$alan] = (string) $p[$alan];
            }
            break;
        }
    }
    foreach ($adlar as $k => $ad) {
        if (isset($d['sayilar'][$ad]) && is_numeric($d['sayilar'][$ad])) $c[$k]['takipci'] = (string) $d['sayilar'][$ad];
    }
    return $c;
}

function rb_platform_resmi($p) {
    return '<img src="'.esc_url($p['resim']).'" data-yedek="'.esc_url(get_template_directory_uri().'/assets/profil.png').'" alt="" loading="lazy" referrerpolicy="no-referrer">';
}

/* Yan menü satırları. */
function rb_platformlar($haric = []) {
    $out = '';
    foreach (rb_platform_listesi() as $k => $p) {
        if (in_array($k, (array) $haric, true)) continue;
        /* YouTube ve Facebook önce sitenin kendi kanal sayfasını açar. */
        $ic = ['yt' => rb_url('youtube'), 'fb' => rb_url('facebook')];
        $href = $ic[$k] ?? $p['link'];
        $dis = isset($ic[$k]) ? '' : ' target="_blank" rel="noopener"';
        $out .= '<a class="rb-p-'.esc_attr($k).'" href="'.esc_url($href).'"'.$dis.' title="'.esc_attr($p['ad']).'" aria-label="'.esc_attr($p['ad']).'">'.rb_platform_resmi($p).'<span>'.esc_html($p['kanal'] ?: $p['ad']).'</span>';
        if ($p['sayi'] !== '') $out .= '<small>'.esc_html($p['sayi'].' '.$p['birim']).'</small>';
        $out .= '</a>';
    }
    return $out;
}
