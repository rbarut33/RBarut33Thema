<?php
if (!defined('ABSPATH')) exit;

/* Kanal fotoğrafı: Özelleştir > yoksa YouTube kanal resmi > yoksa tema amblemi. */
function rb_kanal_foto() {
    $f = get_theme_mod('rb_kanal_foto');
    if ($f) return $f;
    if (defined('RB_YT_RESIM')) return RB_YT_RESIM;
    $f = get_transient('rb_yt_foto');
    if ($f === false) {
        $f = '';
        $r = wp_remote_get(RB_YT_KANAL, ['timeout' => 5]);
        if (!is_wp_error($r) && preg_match('#<meta property="og:image" content="(https://yt3\.[^"]+)"#', wp_remote_retrieve_body($r), $m)) $f = $m[1];
        set_transient('rb_yt_foto', $f, $f ? DAY_IN_SECONDS : HOUR_IN_SECONDS);
    }
    return $f ?: get_template_directory_uri().'/assets/profil.png';
}

/* WordPress avatarları: abone ayrı, abone dışındaki bütün rol ve rütbeler ortak. */
function rb_avatar_varsayilan($id) {
    $u = get_userdata($id);
    if (!$u) return '';
    $ozel = get_user_meta($id, 'rb_foto', true);
    if ($ozel) return $ozel;

    $roller = (array) $u->roles;
    $r = get_user_meta($id, 'rb_rutbe', true);
    $ust_rutbe = user_can($id, 'manage_options') || in_array($r, ['asistan', 'mod'], true);
    $yalniz_abone = in_array('subscriber', $roller, true)
        && count(array_diff($roller, ['subscriber'])) === 0
        && !$ust_rutbe;

    $dosya = $yalniz_abone ? 'avatar.png' : 'avatar-yazar.png';
    return get_template_directory_uri().'/assets/'.$dosya;
}

/* WordPress'in profil, yorum ve diğer avatar çağrılarında aynı varsayılanı uygula. */
add_filter('pre_get_avatar_data', function ($args, $id_or_email) {
    $id = 0;
    if ($id_or_email instanceof WP_User) {
        $id = (int) $id_or_email->ID;
    } elseif ($id_or_email instanceof WP_Comment) {
        $id = (int) $id_or_email->user_id;
    } elseif (is_numeric($id_or_email)) {
        $id = (int) $id_or_email;
    } elseif (is_string($id_or_email) && is_email($id_or_email)) {
        $u = get_user_by('email', $id_or_email);
        if ($u) $id = (int) $u->ID;
    } elseif (is_object($id_or_email) && !empty($id_or_email->user_id)) {
        $id = (int) $id_or_email->user_id;
    }

    if (!$id) return $args;

    $url = rb_avatar_varsayilan($id);
    if ($url) {
        $args['url'] = $url;
        $args['found_avatar'] = true;
    }
    return $args;
}, 20, 2);

function rb_foto($id) {
    $f = rb_avatar_varsayilan((int) $id);
    return $f ?: get_avatar_url($id, ['size' => 96, 'default' => 'mystery']);
}
function rb_avatar_img($src, $sinif = '') {
    return '<img class="rb-avatar '.esc_attr($sinif).'" src="'.esc_url($src).'" alt="" data-yedek="'.esc_url(get_template_directory_uri().'/assets/profil.png').'" referrerpolicy="no-referrer">';
}
function rb_foto_kaydet($id, $url) {
    $url = esc_url_raw(trim($url), ['https']);
    if ($url) update_user_meta($id, 'rb_foto', $url);
    else delete_user_meta($id, 'rb_foto');
}
function rb_profil_alani($u) {
    echo '<h2>RBarut33 profil fotoğrafı</h2><table class="form-table"><tr><th><label for="rb_foto">Fotoğraf bağlantısı (https)</label></th><td><input type="url" class="regular-text" name="rb_foto" id="rb_foto" value="'.esc_attr(get_user_meta($u->ID, 'rb_foto', true)).'"></td></tr></table>';
}
add_action('show_user_profile', 'rb_profil_alani');
add_action('edit_user_profile', 'rb_profil_alani');
function rb_profil_kaydet($id) {
    if (current_user_can('edit_user', $id) && isset($_POST['rb_foto'])) rb_foto_kaydet($id, wp_unslash($_POST['rb_foto']));
}
add_action('personal_options_update', 'rb_profil_kaydet');
add_action('edit_user_profile_update', 'rb_profil_kaydet');
