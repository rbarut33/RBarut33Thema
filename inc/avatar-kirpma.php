<?php
/**
 * Profil fotoğrafı kırpma ve kaydetme:
 * - Görsel tarayıcıda küçük alanda (kare) kırpılır, yakınlaştırılabilir.
 * - Sunucuda en fazla 512x512 boyutuna küçültülür (dosya şişmez).
 * - Dosya uploads/Avatar/{kullanici_adi}.jpg adıyla kaydedilir; yeni yükleme
 *   eskisinin üzerine yazılır (kullanıcı başına tek dosya).
 */
if (!defined('ABSPATH')) exit;

function rb_avatar_klasoru() {
    $up = wp_upload_dir();
    $dir = trailingslashit($up['basedir']) . 'Avatar';
    if (!file_exists($dir)) wp_mkdir_p($dir);
    return $dir;
}
function rb_avatar_url($user_id) {
    $u = get_userdata((int) $user_id);
    if (!$u) return '';
    $up = wp_upload_dir();
    $ad = sanitize_file_name($u->user_login);
    $bulunan = '';
    $zaman = 0;
    // Bazı sunucular JPEG'i WebP olarak kaydeder; en yeni dosya geçerlidir.
    foreach (array('jpg', 'jpeg', 'webp', 'png', 'avif') as $uzanti) {
        $yol = rb_avatar_klasoru() . '/' . $ad . '.' . $uzanti;
        if (file_exists($yol) && filemtime($yol) > $zaman) {
            $zaman = filemtime($yol);
            $bulunan = $ad . '.' . $uzanti;
        }
    }
    if ($bulunan === '') return '';
    // ?v: aynı adla yeni fotoğraf yüklenince tarayıcı eskisini göstermesin.
    return set_url_scheme(trailingslashit($up['baseurl']) . 'Avatar/' . $bulunan) . '?v=' . $zaman;
}

add_action('wp_ajax_rb_avatar_kirp_kaydet', 'rb_ajax_avatar_kirp_kaydet');
function rb_ajax_avatar_kirp_kaydet() {
    rb_nonce_dogrula();
    $uid = get_current_user_id();
    if (!$uid) wp_send_json_error(array('mesaj' => 'Giriş yapmalısın.'));
    $u = get_userdata($uid);
    $kadi = sanitize_file_name($u->user_login);

    $data = isset($_POST['gorsel']) ? wp_unslash($_POST['gorsel']) : '';
    if (!$data || strpos($data, 'data:image/') !== 0) {
        wp_send_json_error(array('mesaj' => 'Görsel bulunamadı.'));
    }
    $b64 = substr($data, strpos($data, ',') + 1);
    $ham = base64_decode($b64, true);
    if ($ham === false || strlen($ham) > 2 * 1024 * 1024) {
        wp_send_json_error(array('mesaj' => 'Görsel çok büyük (en fazla 2 MB).'));
    }
    $tmp = wp_tempnam('rb-avatar');
    file_put_contents($tmp, $ham);

    $editor = wp_get_image_editor($tmp);
    @unlink($tmp);
    if (is_wp_error($editor)) {
        wp_send_json_error(array('mesaj' => 'Görsel okunamadı. JPG/PNG kullan.'));
    }
    // En fazla 512x512: tamamını değil, kare alana sığan kırpılmış halini kaydet
    $editor->resize(512, 512, true);
    $hedef = rb_avatar_klasoru() . '/' . $kadi . '.jpg';
    $kaydedildi = $editor->save($hedef, 'image/jpeg');
    if (is_wp_error($kaydedildi)) {
        wp_send_json_error(array('mesaj' => 'Fotoğraf kaydedilemedi.'));
    }
    $up = wp_upload_dir();
    $url = trailingslashit($up['baseurl']) . 'Avatar/' . wp_basename($kaydedildi['path']);
    update_user_meta($uid, 'rb_avatar', $url);
    wp_send_json_success(array('mesaj' => 'Fotoğraf güncellendi.', 'url' => $url));
}

/** Eski medya dosyası varsa onu da Avatar klasörüne taşıma (bir kez) */
add_action('init', function () {
    if (get_option('rb_avatar_tasima_v2')) return;
    if (!current_user_can('manage_options') && !is_admin()) return;
    $kullanicilar = get_users(array('meta_key' => 'rb_avatar', 'number' => 200, 'fields' => 'ID'));
    foreach ((array) $kullanicilar as $id) {
        $url = get_user_meta((int) $id, 'rb_avatar', true);
        if (!$url || strpos($url, '/Avatar/') !== false) continue;
        $u = get_userdata((int) $id);
        if (!$u) continue;
        $up = wp_upload_dir();
        $yol = str_replace($up['baseurl'], $up['basedir'], $url);
        if (file_exists($yol)) {
            $editor = wp_get_image_editor($yol);
            if (!is_wp_error($editor)) {
                $editor->resize(512, 512, true);
                $hedef = rb_avatar_klasoru() . '/' . sanitize_file_name($u->user_login) . '.jpg';
                $sonuc = $editor->save($hedef, 'image/jpeg');
                if (!is_wp_error($sonuc)) {
                    update_user_meta((int) $id, 'rb_avatar', trailingslashit($up['baseurl']) . 'Avatar/' . sanitize_file_name($u->user_login) . '.jpg');
                }
            }
        }
    }
    update_option('rb_avatar_tasima_v2', 1, false);
});
