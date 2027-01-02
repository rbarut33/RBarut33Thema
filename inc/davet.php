<?php
/**
 * Referans (davet) sistemi — eski depo rbarut33/RBarut33Thema inc/davet.php'den
 * Galaxy Bordo'nun arkadaşlık/bildirim yapılarına uyarlandı:
 * ?ref=kullaniciadi bağlantısı çerezde imzalı tutulur; kayıt olunca davetçi
 * kaydedilir, yeni üyeye arkadaşlık isteği + bildirim gider.
 */
if (!defined('ABSPATH')) exit;

function rb_davet_token($id) {
    $id = absint($id);
    return $id ? $id . '.' . hash_hmac('sha256', 'rbarut33-davet-' . $id, wp_salt('auth')) : '';
}
function rb_davet_url($id) {
    $u = get_userdata(absint($id));
    if (!$u) return home_url('/');
    return add_query_arg('ref', $u->user_login, home_url('/'));
}
function rb_davet_ettiklerim($id) {
    return get_users(array(
        'meta_key' => 'rb_davet_eden', 'meta_value' => absint($id),
        'orderby' => 'registered', 'order' => 'ASC', 'number' => -1,
    ));
}
function rb_davet_istatistikleri() {
    $kayitlar = get_users(array('meta_key' => 'rb_davet_eden', 'meta_compare' => 'EXISTS', 'number' => -1, 'orderby' => 'registered', 'order' => 'ASC'));
    $sonuc = array();
    foreach ($kayitlar as $uye) {
        $davetci = absint(get_user_meta($uye->ID, 'rb_davet_eden', true));
        if (!$davetci) continue;
        if (!isset($sonuc[$davetci])) $sonuc[$davetci] = array('adet' => 0, 'uyeler' => array());
        $sonuc[$davetci]['adet']++;
        $sonuc[$davetci]['uyeler'][] = $uye;
    }
    return $sonuc;
}

add_action('init', function () {
    if (empty($_GET['ref'])) return;
    $login = sanitize_user(wp_unslash($_GET['ref']), true);
    $u = $login ? get_user_by('login', $login) : false;
    if (!$u) return;
    $ham = rb_davet_token($u->ID);
    if (is_user_logged_in() && get_current_user_id() === (int) $u->ID) return;
    setcookie('rb_davet', $ham, time() + 10 * YEAR_IN_SECONDS, COOKIEPATH ?: '/', COOKIE_DOMAIN, is_ssl(), true);
    $_COOKIE['rb_davet'] = $ham;
}, 1);

add_action('user_register', function ($uye) {
    $ham = isset($_COOKIE['rb_davet']) ? (string) $_COOKIE['rb_davet'] : '';
    if (!$ham) return;
    $parca = explode('.', $ham, 2);
    if (count($parca) !== 2) return;
    $davetci = absint($parca[0]);
    if (!$davetci || $davetci === (int) $uye || !get_userdata($davetci) || !hash_equals(rb_davet_token($davetci), $ham)) return;
    if (get_user_meta($uye, 'rb_davet_eden', true)) return;
    update_user_meta($uye, 'rb_davet_eden', $davetci);
    update_user_meta($uye, 'rb_davet_tarihi', time());

    $du = get_userdata($davetci);
    if (function_exists('rb_bildirim_ekle')) {
        rb_bildirim_ekle($davetci, ($u2 = get_userdata($uye)) ? $u2->display_name . ' davet bağlantınla üye oldu.' : 'Davet bağlantınla yeni üye katıldı.', add_query_arg('sekme', 'arkadas', rb_sayfa_url('profil')));
    }
    setcookie('rb_davet', '', time() - HOUR_IN_SECONDS, COOKIEPATH ?: '/', COOKIE_DOMAIN, is_ssl(), true);
    unset($_COOKIE['rb_davet']);
}, 20);

/* Davetle gelen üye onaylanınca davet EDENE arkadaşlık isteği düşer; onay onundur */
function rb_davet_istek_gonder($uye) {
    $davetci = absint(get_user_meta($uye, 'rb_davet_eden', true));
    if (!$davetci || !get_userdata($davetci) || get_user_meta($uye, 'rb_davet_istek', true)) return;
    if (get_user_meta($uye, 'rb_onay_durumu', true) !== 'onayli') return;
    if (in_array((int) $uye, rb_arkadaslar($davetci), true)) return;
    $istek = array_map('intval', (array) get_user_meta($davetci, 'rb_arkadas_istekleri', true));
    $istek[] = (int) $uye;
    update_user_meta($davetci, 'rb_arkadas_istekleri', array_values(array_unique(array_filter($istek))));
    update_user_meta($uye, 'rb_davet_istek', 1);
    $u = get_userdata($uye);
    if ($u && function_exists('rb_bildirim_ekle')) rb_bildirim_ekle($davetci, $u->display_name . ' arkadaşlık isteği gönderdi (davetinle üye oldu).', rb_sayfa_url('bildirim'));
}
foreach (array('added_user_meta', 'updated_user_meta') as $rb_kanca) {
    add_action($rb_kanca, function ($mid, $uye, $anahtar) { if ($anahtar === 'rb_onay_durumu') rb_davet_istek_gonder($uye); }, 10, 3);
}
/* 1.16.0'ın otomatik eklediği arkadaşlıkları geri alıp isteğe çevirir (bir kez) */
add_action('admin_init', function () {
    foreach (get_users(array('meta_key' => 'rb_davet_arkadas', 'fields' => 'ID')) as $uye) {
        $uye = (int) $uye; $davetci = absint(get_user_meta($uye, 'rb_davet_eden', true));
        update_user_meta($uye, 'rb_arkadaslar', array_values(array_diff(rb_arkadaslar($uye), array($davetci))));
        update_user_meta($davetci, 'rb_arkadaslar', array_values(array_diff(rb_arkadaslar($davetci), array($uye))));
        delete_user_meta($uye, 'rb_davet_arkadas');
        rb_davet_istek_gonder($uye);
    }
    delete_option('rb_davet_eslendi');
});
