<?php
if (!defined('ABSPATH')) exit;

/* Kullanıcı adına bağlı, imzalı davet bağlantısı. */
function rb_davet_token($id) {
    $id = absint($id);
    return $id ? $id.'.'.hash_hmac('sha256', 'rbarut33-davet-'.$id, wp_salt('auth')) : '';
}
function rb_davet_url($id) {
    $u = get_userdata(absint($id));
    return $u ? add_query_arg('ref', rawurlencode($u->user_login), home_url('/')) : home_url('/');
}
add_action('init', function () {
    $ham = '';
    if (!empty($_GET['ref'])) {
        $login = sanitize_user(wp_unslash($_GET['ref']), true);
        $u = $login ? get_user_by('login', $login) : false;
        if ($u) $ham = rb_davet_token($u->ID);
    } elseif (!empty($_GET['davet'])) {
        /* Önceki sürümün davet bağlantıları da çalışmaya devam eder. */
        $parca = explode('.', sanitize_text_field(wp_unslash($_GET['davet'])), 2);
        if (count($parca) === 2) {
            $id = absint($parca[0]);
            if ($id && get_userdata($id) && hash_equals(rb_davet_token($id), $parca[0].'.'.$parca[1])) $ham = $parca[0].'.'.$parca[1];
        }
    }
    if (!$ham) return;
    $id = absint(explode('.', $ham, 2)[0]);
    if (is_user_logged_in() && get_current_user_id() === $id) return;
    setcookie('rb_davet', $ham, time() + 30 * DAY_IN_SECONDS, COOKIEPATH ?: '/', COOKIE_DOMAIN, is_ssl(), true);
    $_COOKIE['rb_davet'] = $ham;
}, 1);

/* Kayıt tamamlandığında daveti kaydet ve davetçiden arkadaşlık isteği oluştur. */
add_action('user_register', function ($uye) {
    $ham = (string) ($_COOKIE['rb_davet'] ?? '');
    if (!$ham) return;
    $parca = explode('.', $ham, 2);
    if (count($parca) !== 2) return;
    $davetci = absint($parca[0]);
    if (!$davetci || $davetci === (int) $uye || !get_userdata($davetci) || !hash_equals(rb_davet_token($davetci), $ham)) return;
    if (get_user_meta($uye, 'rb_davet_eden', true)) return;
    update_user_meta($uye, 'rb_davet_eden', $davetci);
    update_user_meta($uye, 'rb_davet_tarihi', time());
    if (function_exists('rb_liste_degistir') && function_exists('rb_bildir')
        && !in_array($davetci, rb_liste($uye, 'rb_istek'), true)
        && !in_array($davetci, rb_liste($uye, 'rb_arkadas'), true)) {
        rb_liste_degistir($uye, 'rb_istek', $davetci, true);
        $ad = get_userdata($davetci)->display_name;
        rb_bildir($uye, $ad.' seni davet etti ve arkadaşlık isteği gönderdi.', rb_arkadas_url());
    }
    setcookie('rb_davet', '', time() - HOUR_IN_SECONDS, COOKIEPATH ?: '/', COOKIE_DOMAIN, is_ssl(), true);
    unset($_COOKIE['rb_davet']);
}, 20);

/* Yönetim istatistikleri için davet kayıtlarını davetçi bazında grupla. */
function rb_davet_istatistikleri() {
    $uyeler = get_users(['meta_key' => 'rb_davet_eden', 'meta_compare' => 'EXISTS', 'number' => -1, 'orderby' => 'registered', 'order' => 'DESC']);
    $liste = [];
    foreach ($uyeler as $u) {
        $eden = absint(get_user_meta($u->ID, 'rb_davet_eden', true));
        if (!$eden) continue;
        if (!isset($liste[$eden])) $liste[$eden] = ['adet' => 0, 'uyeler' => []];
        $liste[$eden]['adet']++;
        $liste[$eden]['uyeler'][] = $u;
    }
    uasort($liste, function ($a, $b) { return $b['adet'] <=> $a['adet']; });
    return $liste;
}
