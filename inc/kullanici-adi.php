<?php
/* Kullanıcı adı: her dilin harfleri serbest (3-20). Boşluk, görünmez, şekilli/taklit karakter yasak. */
if (!defined('ABSPATH')) exit;

/* Boş görünen harfler, şekilli/tam genişlik/sunum biçimleri, küçük büyük harf taklitleri, Arapça uzatma */
const RB_YASAK_KARAKTER = '/[\x{034F}\x{0640}\x{115F}\x{1160}\x{17B4}\x{17B5}\x{180B}-\x{180F}\x{3164}\x{FFA0}\x{FE00}-\x{FE0F}\x{02B0}-\x{02FF}\x{1D00}-\x{1DBF}\x{2070}-\x{218F}\x{2460}-\x{24FF}\x{3200}-\x{33FF}\x{FB00}-\x{FDFF}\x{FE70}-\x{FFEF}\x{1D400}-\x{1D7FF}\x{1EE00}-\x{1EEFF}\x{1F100}-\x{1F1FF}\x{E0100}-\x{E01EF}]/u';

function rb_ad_kucult($ad) { return mb_strtolower(str_replace(array('İ', 'I'), 'i', trim((string) $ad)), 'UTF-8'); }
function rb_ad_gecerli($ad) {
    $a = rb_ad_kucult($ad);
    return mb_check_encoding($a, 'UTF-8')
        && preg_match('/^\p{L}[\p{L}\p{M}\p{Nd}_.]{2,19}$/uD', $a)     // harfle başlar
        && !preg_match(RB_YASAK_KARAKTER, $a)
        && !preg_match('/\p{M}{3,}/u', $a)                             // üst üste yığılmış işaret
        // Latin ile Kiril/Yunan karışımı (taklit ad) yasak
        && !(preg_match('/\p{Latin}/u', $a) && preg_match('/[\p{Cyrillic}\p{Greek}]/u', $a));
}
/* Site kökünde ayrılmış adlar: sayfa, site bölümü ve sistem yolları kullanıcı adı olamaz */
function rb_ayrilmis_adlar() {
    return array('wp-admin', 'wp-login', 'wp-content', 'wp-json', 'feed', 'page', 'category', 'tag', 'author', 'search',
        'destekle', 'hakkinda', 'iletisim', 'profil', 'mesajlar', 'sohbet', 'ayarlar', 'bildirim', 'youtube',
        'facebook', 'canli', 'platformlar', 'yonetim', 'sitemap', 'admin', 'giris', 'kayit', 'cikis', 'message', 'chat');
}
function rb_ad_ayrilmis_mi($ad) {
    $a = rb_ad_kucult($ad);
    return in_array($a, rb_ayrilmis_adlar(), true) || (bool) get_page_by_path($a);
}
add_filter('validate_username', function ($gecerli, $ad) { return rb_ad_gecerli($ad) && !rb_ad_ayrilmis_mi($ad); }, 10, 2);

/* Yazar/içerik sağlayıcı adresi: /yazar/ klasörü olmadan doğrudan /kullanici-adi */
add_action('init', function () {
    global $wp_rewrite;
    $wp_rewrite->author_base = '';
    $wp_rewrite->author_structure = '/%author%';
}, 1);
/* Kök adres yazar kuralı sayfa adreslerini (sohbet, mesajlar vb.) yakalamasın: sayfa varsa sayfa açılır */
add_filter('request', function ($qv) {
    if (empty($qv['author_name'])) return $qv;
    $ad = sanitize_title($qv['author_name']);
    if (get_page_by_path($ad)) {
        unset($qv['author_name']);
        $qv['pagename'] = $ad;
    }
    return $qv;
});
/* Adresler: /message/kullaniciadi (özel mesaj, karşı tarafın kullanıcı adı) ve /sohbet/odaadi (sohbet odası) */
add_action('init', function () {
    add_rewrite_rule('^message/?$', 'index.php?pagename=mesajlar', 'top');
    add_rewrite_rule('^message/new/?$', 'index.php?pagename=mesajlar&rb_yeni=1', 'top');
    add_rewrite_rule('^message/([^/]+)/?$', 'index.php?pagename=mesajlar&rb_kime=$matches[1]', 'top');
    add_rewrite_rule('^chat/([^/]+)/?$', 'index.php?pagename=sohbet&rb_oda=$matches[1]', 'top');
}, 5);
add_filter('query_vars', function ($v) { $v[] = 'rb_kime'; $v[] = 'rb_oda'; $v[] = 'rb_yeni'; return $v; });
function rb_mesaj_url($uid) {
    $u = get_userdata((int) $uid);
    return $u ? home_url('/message/' . rawurlencode($u->user_login)) : '';
}
add_action('init', function () {
    if (get_option('rb_kok_adres') === 'v3') return;
    flush_rewrite_rules(false);
    update_option('rb_kok_adres', 'v3', false);
}, 99);
/* WordPress Latin dışı harfleri siler; kurala uyan adları olduğu gibi koru */
add_filter('sanitize_user', function ($temiz, $ham) {
    return rb_ad_gecerli($ham) ? rb_ad_kucult($ham) : $temiz;
}, 10, 2);
add_filter('pre_user_login', 'rb_ad_kucult');
add_filter('registration_errors', function ($hatalar, $ad) {
    if (!rb_ad_gecerli($ad)) $hatalar->add('rb_ad', 'Kullanıcı adı 3-20 karakter olmalı, harfle başlamalı; boşluk ve şekilli karakter kullanılamaz.');
    return $hatalar;
}, 10, 2);
add_filter('pre_user_display_name', function ($ad) {
    $t = preg_replace(RB_YASAK_KARAKTER, '', (string) $ad);
    $t = preg_replace('/[^\p{L}\p{M}\p{Nd} _.\-]/u', '', $t);
    $t = preg_replace('/(\p{M}{2})\p{M}+/u', '$1', $t);
    $t = trim(preg_replace('/ {2,}/', ' ', $t));
    return preg_match('/[\p{L}\p{Nd}]/u', $t) ? mb_substr($t, 0, 30) : 'uye';
});
