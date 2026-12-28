<?php
if (!defined('ABSPATH')) exit;

/* Kanal fotoğrafı: Özelleştir > yoksa YouTube kanal resmi > yoksa tema amblemi. */
function rb_kanal_foto() {
    $f = get_theme_mod('rb_kanal_foto');
    if ($f) return $f;
    $w = rb_worker();
    if (!empty($w['yt']['img'])) return $w['yt']['img'];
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
function rb_foto($id) {
    $f = get_user_meta($id, 'rb_foto', true);
    if ($f) return $f;
    if (user_can($id, 'manage_options')) return rb_kanal_foto();
    return rb_standart_avatar($id);
}
/* Standart avatarlar: aboneler parmağını kaldıran görseli, diğer roller tüy kalem ve defterli görseli kullanır. */
function rb_standart_avatar($id) {
    $diger = $id && (user_can($id, 'edit_posts') || rb_rutbe($id) >= 2);
    return get_template_directory_uri().'/assets/'.($diger ? 'avatar-yazar.png' : 'avatar.png');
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

/* Bağış bağlantısı: yazarın kendi bağlantısı, yoksa Özelleştir'deki bağlantı. Temaya gömülü adres yoktur. */
function rb_bagis_url($id) {
    $url = get_user_meta($id, 'rb_bagis', true) ?: get_theme_mod('rb_destek_url');
    if ($url) return $url;
    /* Bağlantı seçilmemişse düğme yine görünür; yönetici ayarın olduğu yere gider. */
    return current_user_can('manage_options') ? admin_url('customize.php?autofocus[control]=rb_destek_url') : '#';
}
function rb_bagis_kaydet($id, $url) {
    $url = esc_url_raw(trim($url), ['http', 'https']);
    if ($url) update_user_meta($id, 'rb_bagis', $url);
    else delete_user_meta($id, 'rb_bagis');
}
function rb_bagis_alani($u) {
    echo '<h2>RBarut33 bağış düğmesi</h2><table class="form-table"><tr><th><label for="rb_bagis">Bağış bağlantısı</label></th><td><input type="url" class="regular-text" name="rb_bagis" id="rb_bagis" value="'.esc_attr(get_user_meta($u->ID, 'rb_bagis', true)).'"><p class="description">Boş bırakılırsa Özelleştir’deki bağış bağlantısı kullanılır.</p></td></tr></table>';
}
add_action('show_user_profile', 'rb_bagis_alani');
add_action('edit_user_profile', 'rb_bagis_alani');
function rb_bagis_profil_kaydet($id) {
    if (current_user_can('edit_user', $id) && isset($_POST['rb_bagis'])) rb_bagis_kaydet($id, wp_unslash($_POST['rb_bagis']));
}
add_action('personal_options_update', 'rb_bagis_profil_kaydet');
add_action('edit_user_profile_update', 'rb_bagis_profil_kaydet');
