<?php
/** Özel mesajda dosya paylaşımı: görsel / ekran görüntüsü, ses mesajı, ekran kaydı. */
if (!defined('ABSPATH')) exit;

add_action('wp_enqueue_scripts', function () {
    if (!is_user_logged_in()) return;
    wp_enqueue_script('rb-paylasim', get_template_directory_uri() . '/assets/js/paylasim.js', array('rbarut33'), RB_THEME_VERSION, true);
});

add_action('wp_ajax_rb_mesaj_dosya', function () {
    rb_nonce_dogrula();
    $me = get_current_user_id();
    $alici = (int) ($_POST['alici_id'] ?? 0);
    // Özel mesaj / arama ile aynı engel ve gizlilik kuralları
    if (!rb_sohbet_izinli() || !rb_arama_izinli($me, $alici)) wp_send_json_error(array('mesaj' => 'Bu üyeye gönderemezsin.'));
    $f = $_FILES['dosya'] ?? null;
    if (!$f || !empty($f['error']) || !is_uploaded_file($f['tmp_name'])) wp_send_json_error(array('mesaj' => 'Dosya alınamadı; çok büyük olabilir.'));
    if ($f['size'] > min(25 * MB_IN_BYTES, wp_max_upload_size())) wp_send_json_error(array('mesaj' => 'Dosya çok büyük.'));
    $anahtar = 'rb_dosya_' . $me;
    $say = (int) get_transient($anahtar);
    if ($say >= 40) wp_send_json_error(array('mesaj' => 'Saatlik gönderim sınırına ulaştın.'));

    $tur = sanitize_key($_POST['tur'] ?? '');
    $izin = array(
        'gorsel' => array('image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'),
        'ses'    => array('audio/webm' => 'webm', 'video/webm' => 'webm', 'audio/ogg' => 'ogg', 'application/ogg' => 'ogg', 'audio/mp4' => 'm4a', 'video/mp4' => 'm4a', 'audio/x-m4a' => 'm4a'),
        'video'  => array('video/webm' => 'webm', 'video/mp4' => 'mp4'),
    );
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!isset($izin[$tur][$mime])) wp_send_json_error(array('mesaj' => 'Bu dosya türü desteklenmiyor.'));

    $yukleme = wp_upload_dir();
    $klasor = $yukleme['basedir'] . '/rb-mesaj';
    if (!wp_mkdir_p($klasor)) wp_send_json_error(array('mesaj' => 'Klasör oluşturulamadı.'));
    if (!file_exists($klasor . '/index.html')) file_put_contents($klasor . '/index.html', '');
    $ad = 'u' . $me . '-' . bin2hex(random_bytes(16)) . '.' . $izin[$tur][$mime];
    if (!move_uploaded_file($f['tmp_name'], $klasor . '/' . $ad)) wp_send_json_error(array('mesaj' => 'Dosya kaydedilemedi.'));
    @chmod($klasor . '/' . $ad, 0644);
    set_transient($anahtar, $say + 1, HOUR_IN_SECONDS);

    $url = set_url_scheme($yukleme['baseurl'] . '/rb-mesaj/' . $ad);
    $metin = $tur === 'gorsel' ? "![görsel]({$url})" : ($tur === 'ses' ? "[ses]({$url})" : "[video]({$url})");
    rb_ozel_mesaj_gonder($me, $alici, $metin);
    $u = get_userdata($me);
    rb_bildir($alici, $u->user_login . ' sana ' . ($tur === 'gorsel' ? 'bir görsel' : ($tur === 'ses' ? 'bir ses mesajı' : 'bir video')) . ' gönderdi.', rb_sayfa_url('mesajlar'), 'mesaj');
    wp_send_json_success();
});

add_action('delete_user', function ($uid) {
    $y = wp_upload_dir();
    foreach ((array) glob($y['basedir'] . '/rb-mesaj/u' . (int) $uid . '-*') as $d) @unlink($d);
});
