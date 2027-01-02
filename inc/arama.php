<?php
/**
 * Sesli / görüntülü arama (temanın kendi WebRTC altyapısı, eklenti gerekmez).
 * PHP yalnızca daveti ve bağlantı bilgilerini (SDP/ICE) iletir; ses ve görüntü
 * tarayıcılar arasında akar, sunucudan geçmez ve kaydedilmez. Bağlantı
 * bilgileri arama bitince silinir.
 */
if (!defined('ABSPATH')) exit;

define('RB_ARAMA_DB', '1');
define('RB_ARAMA_CALMA', 45);   // saniye: cevapsız sayılma süresi
define('RB_ARAMA_CALAN', 45);   // çalarken arayanın sessiz kalabileceği süre
define('RB_ARAMA_KOPMA', 900);
define('RB_ARAMA_SURE_SINIR', 3600); // saniye: en uzun gorusme (1 saat)  // arka plandaki telefon yoklamayı durdurabilir   // görüşmede bir tarafın sessiz kalabileceği süre

/* ------------------------------------------------------------------ Tablolar */
add_action('init', function () {
    if (get_option('rb_arama_db') === RB_ARAMA_DB) return;
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $karakter = $wpdb->get_charset_collate();
    dbDelta("CREATE TABLE {$wpdb->prefix}rb_arama (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        arayan_id BIGINT(20) UNSIGNED NOT NULL,
        aranan_id BIGINT(20) UNSIGNED NOT NULL,
        tur VARCHAR(10) NOT NULL DEFAULT 'ses',
        durum VARCHAR(10) NOT NULL DEFAULT 'caliyor',
        neden VARCHAR(10) NOT NULL DEFAULT '',
        arayan_cihaz VARCHAR(40) NOT NULL DEFAULT '',
        aranan_cihaz VARCHAR(40) NOT NULL DEFAULT '',
        olusturma BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
        arayan_gorulme BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
        aranan_gorulme BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY  (id),
        KEY arayan_id (arayan_id),
        KEY aranan_id (aranan_id)
    ) {$karakter};");
    dbDelta("CREATE TABLE {$wpdb->prefix}rb_arama_sinyal (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        arama_id BIGINT(20) UNSIGNED NOT NULL,
        gonderen_id BIGINT(20) UNSIGNED NOT NULL,
        tip VARCHAR(10) NOT NULL,
        veri LONGTEXT NOT NULL,
        PRIMARY KEY  (id),
        KEY arama_id (arama_id)
    ) {$karakter};");
    update_option('rb_arama_db', RB_ARAMA_DB);
});

/* ------------------------------------------------------------------- Kurallar */
/** $ben, $karsi üyesini arayabilir mi? Özel mesaj kurallarıyla aynı. */
function rb_arama_izinli($ben, $karsi) {
    $ben = (int) $ben; $karsi = (int) $karsi;
    if (!$ben || !$karsi || $ben === $karsi || !get_userdata($karsi)) return false;
    $engel_karsi = array_map('intval', (array) get_user_meta($karsi, 'rb_engelliler', true));
    $engel_ben   = array_map('intval', (array) get_user_meta($ben, 'rb_engelliler', true));
    if (in_array($ben, $engel_karsi, true) || in_array($karsi, $engel_ben, true)) return false;
    return !function_exists('rb_kim_ekleyebilir') || rb_kim_ekleyebilir($karsi, $ben, 'mesaj_kim');
}
/** STUN/TURN listesi. TURN yalnızca Özelleştir'de doldurulursa eklenir. */
function rb_arama_ice() {
    $liste = array(array('urls' => array('stun:stun.l.google.com:19302', 'stun:stun.cloudflare.com:3478')));
    $turn = array_values(array_filter(array_map('trim', explode(',', (string) get_theme_mod('rb_turn_url', '')))));
    if ($turn) {
        $liste[] = array(
            'urls'       => $turn,
            'username'   => (string) get_theme_mod('rb_turn_kullanici', ''),
            'credential' => (string) get_theme_mod('rb_turn_sifre', ''),
        );
    }
    return apply_filters('rb_arama_ice', $liste);
}

/* ------------------------------------------------------------------ Yardımcılar */
function rb_arama_getir($id) {
    global $wpdb;
    return $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}rb_arama WHERE id = %d", (int) $id));
}
function rb_arama_kapat($id, $neden) {
    global $wpdb;
    $wpdb->query($wpdb->prepare(
        "UPDATE {$wpdb->prefix}rb_arama SET durum = 'bitti', neden = %s WHERE id = %d AND durum <> 'bitti'",
        $neden, (int) $id));
    $wpdb->delete($wpdb->prefix . 'rb_arama_sinyal', array('arama_id' => (int) $id));
}
/** Süresi geçen aramaları kapatır, eski satırları siler (arama geçmişi tutulmaz). */
function rb_arama_temizle() {
    global $wpdb;
    $simdi = time();
    $eski = $wpdb->get_col($wpdb->prepare(
        "SELECT id FROM {$wpdb->prefix}rb_arama WHERE durum <> 'bitti' AND (
            (durum = 'caliyor' AND (olusturma < %d OR arayan_gorulme < %d)) OR
            (durum = 'aktif' AND (arayan_gorulme < %d OR aranan_gorulme < %d OR olusturma < %d)))",
        $simdi - RB_ARAMA_CALMA, $simdi - RB_ARAMA_CALAN, $simdi - RB_ARAMA_KOPMA, $simdi - RB_ARAMA_KOPMA, $simdi - RB_ARAMA_SURE_SINIR));
    foreach ((array) $eski as $id) rb_arama_kapat($id, 'koptu');
    $wpdb->query($wpdb->prepare(
        "DELETE FROM {$wpdb->prefix}rb_arama WHERE durum = 'bitti' AND arayan_gorulme < %d AND aranan_gorulme < %d", $simdi - 300, $simdi - 300));
}
function rb_arama_mesgul($uid) {
    global $wpdb;
    return (bool) $wpdb->get_var($wpdb->prepare(
        "SELECT id FROM {$wpdb->prefix}rb_arama WHERE durum <> 'bitti' AND (arayan_id = %d OR aranan_id = %d) LIMIT 1",
        (int) $uid, (int) $uid));
}
/** Ortak denetim; giriş yapan kullanıcının ID'sini döner. */
function rb_arama_giris() {
    rb_nonce_dogrula();
    if (!rb_sohbet_izinli()) wp_send_json_error(array('mesaj' => 'Arama için onaylı üye olmalısın.'));
    return get_current_user_id();
}
function rb_arama_cihaz() {
    return substr(preg_replace('/[^A-Za-z0-9]/', '', (string) ($_POST['cihaz'] ?? '')), 0, 40);
}
/** Bu kullanıcı + bu cihaz aramanın tarafı mı? Arama satırını ya da null döner. */
function rb_arama_tarafim($id, $uid, $cihaz) {
    $a = rb_arama_getir($id);
    if (!$a || $cihaz === '') return null;
    if ((int) $a->arayan_id === $uid && $a->arayan_cihaz === $cihaz) return $a;
    if ((int) $a->aranan_id === $uid && $a->aranan_cihaz === $cihaz) return $a;
    return null;
}

/* ------------------------------------------------------------------ AJAX uçları */
add_action('wp_ajax_rb_arama_baslat', function () {
    global $wpdb;
    $uid = rb_arama_giris();
    $karsi = (int) ($_POST['karsi_id'] ?? 0);
    $cihaz = rb_arama_cihaz();
    $tur = ($_POST['tur'] ?? '') === 'goruntu' ? 'goruntu' : 'ses';
    if ($cihaz === '' || !rb_arama_izinli($uid, $karsi)) wp_send_json_error(array('mesaj' => 'Bu üyeyi arayamazsın.'));
    rb_arama_temizle();
    if (rb_arama_mesgul($uid)) wp_send_json_error(array('mesaj' => 'Devam eden bir araman var.'));
    if (rb_arama_mesgul($karsi)) {
        rb_bildir($uid, ($u = get_userdata($karsi)) ? $u->display_name . ' şu an başka bir görüşmede.' : 'Üye şu an başka bir görüşmede.', rb_mesaj_url($karsi), 'mesaj');
        wp_send_json_error(array('mesaj' => 'Üye şu an başka bir görüşmede.'));
    }
    $simdi = time();
    $wpdb->insert($wpdb->prefix . 'rb_arama', array(
        'arayan_id' => $uid, 'aranan_id' => $karsi, 'tur' => $tur, 'arayan_cihaz' => $cihaz,
        'olusturma' => $simdi, 'arayan_gorulme' => $simdi,
    ));
    if (!$wpdb->insert_id) wp_send_json_error(array('mesaj' => 'Arama başlatılamadı.'));
    $yeni_id = (int) $wpdb->insert_id;
    $u = get_userdata($uid);
    rb_bildir($karsi, ($u ? $u->display_name : 'Bir üye') . ' sizi ' . ($tur === 'goruntu' ? 'görüntülü' : 'sesli') . ' arıyor.', rb_mesaj_url($uid), 'mesaj');
    wp_send_json_success(array('id' => $yeni_id, 'ice' => rb_arama_ice()));
});

add_action('wp_ajax_rb_arama_durum', function () {
    global $wpdb;
    $uid = rb_arama_giris();
    $cihaz = rb_arama_cihaz();
    $id = (int) ($_POST['arama_id'] ?? 0);
    $simdi = time();

    // Boştayken: bana gelen, hâlâ çalan bir arama var mı?
    if (!$id) {
        // Zaten bir gorusmedeysen yeni gelen cagri hic calmaz (mikrofonlar cakismaz).
        if (rb_arama_mesgul($uid)) wp_send_json_success(array('gelen' => null));
        $a = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}rb_arama WHERE aranan_id = %d AND durum = 'caliyor'
             AND olusturma >= %d AND arayan_gorulme >= %d ORDER BY id DESC LIMIT 1",
            $uid, $simdi - RB_ARAMA_CALMA, $simdi - RB_ARAMA_CALAN));
        if (!$a || !rb_arama_izinli((int) $a->arayan_id, $uid)) wp_send_json_success(array('gelen' => null));
        $u = get_userdata((int) $a->arayan_id);
        wp_send_json_success(array('gelen' => array(
            'id' => (int) $a->id, 'tur' => $a->tur, 'karsi' => (int) $a->arayan_id,
            'ad' => $u ? $u->display_name : 'Üye',
            'avatar' => rb_standart_avatar_url((int) $a->arayan_id),
            'dnd' => (bool) get_user_meta($uid, 'rb_gizlen', true),
        )));
    }

    rb_arama_temizle();
    $a = rb_arama_getir($id);
    if (!$a || ((int) $a->arayan_id !== $uid && (int) $a->aranan_id !== $uid)) {
        wp_send_json_success(array('durum' => 'bitti', 'neden' => 'koptu', 'sinyaller' => array()));
    }
    $arayan = (int) $a->arayan_id === $uid;
    $benim_cihaz = $arayan ? $a->arayan_cihaz : $a->aranan_cihaz;
    // Aynı hesabın başka cihazı/sekmesi yanıtladıysa burada çalma durur.
    if ($benim_cihaz !== '' && $benim_cihaz !== $cihaz) {
        wp_send_json_success(array('durum' => 'baska', 'neden' => '', 'sinyaller' => array()));
    }
    $sinyaller = array();
    if ($benim_cihaz === $cihaz && $a->durum !== 'bitti') {
        $wpdb->update($wpdb->prefix . 'rb_arama',
            array($arayan ? 'arayan_gorulme' : 'aranan_gorulme' => $simdi), array('id' => $id));
        $satirlar = $wpdb->get_results($wpdb->prepare(
            "SELECT id, tip, veri FROM {$wpdb->prefix}rb_arama_sinyal
             WHERE arama_id = %d AND gonderen_id <> %d AND id > %d ORDER BY id ASC LIMIT 100",
            $id, $uid, (int) ($_POST['son'] ?? 0)));
        foreach ((array) $satirlar as $s) {
            $sinyaller[] = array('id' => (int) $s->id, 'tip' => $s->tip, 'veri' => json_decode($s->veri, true));
        }
    }
    wp_send_json_success(array('durum' => $a->durum, 'neden' => $a->neden, 'sinyaller' => $sinyaller));
});

add_action('wp_ajax_rb_arama_kabul', function () {
    global $wpdb;
    $uid = rb_arama_giris();
    $cihaz = rb_arama_cihaz();
    $id = (int) ($_POST['arama_id'] ?? 0);
    rb_arama_temizle();
    // Tek sorguda sahiplenme: iki cihaz aynı anda kabul edemez.
    $oldu = $cihaz === '' ? 0 : $wpdb->query($wpdb->prepare(
        "UPDATE {$wpdb->prefix}rb_arama SET durum = 'aktif', aranan_cihaz = %s, aranan_gorulme = %d, arayan_gorulme = %d
         WHERE id = %d AND aranan_id = %d AND durum = 'caliyor'",
        $cihaz, time(), time(), $id, $uid));
    if (!$oldu) wp_send_json_error(array('mesaj' => 'Arama artık açık değil.'));
    wp_send_json_success(array('ice' => rb_arama_ice()));
});

add_action('wp_ajax_rb_arama_sinyal', function () {
    global $wpdb;
    $uid = rb_arama_giris();
    $id = (int) ($_POST['arama_id'] ?? 0);
    $a = rb_arama_tarafim($id, $uid, rb_arama_cihaz());
    $tip = sanitize_key($_POST['tip'] ?? '');
    $veri = (string) wp_unslash($_POST['veri'] ?? '');
    if (!$a || $a->durum === 'bitti' || !in_array($tip, array('teklif', 'yanit', 'aday', 'durum'), true)
        || strlen($veri) > 60000 || !is_array(json_decode($veri, true))) {
        wp_send_json_error(array('mesaj' => 'Geçersiz sinyal.'));
    }
    $adet = (int) $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->prefix}rb_arama_sinyal WHERE arama_id = %d AND gonderen_id = %d", $id, $uid));
    if ($adet >= 400) wp_send_json_error(array('mesaj' => 'Sinyal sınırı aşıldı.'));
    $wpdb->insert($wpdb->prefix . 'rb_arama_sinyal', array(
        'arama_id' => $id, 'gonderen_id' => $uid, 'tip' => $tip, 'veri' => $veri));
    wp_send_json_success();
});

add_action('wp_ajax_rb_arama_bitir', function () {
    $uid = rb_arama_giris();
    $id = (int) ($_POST['arama_id'] ?? 0);
    $a = rb_arama_getir($id);
    if ($a) {
        $arayan = (int) $a->arayan_id === $uid && $a->arayan_cihaz === rb_arama_cihaz();
        // Çalan aramayı aranan kişi herhangi bir cihazından reddedebilir.
        $reddeden = (int) $a->aranan_id === $uid && $a->durum === 'caliyor';
        if ($reddeden) rb_arama_kapat($id, 'red');
        elseif ($arayan && $a->durum === 'caliyor') rb_arama_kapat($id, 'iptal');
        elseif (rb_arama_tarafim($id, $uid, rb_arama_cihaz())) rb_arama_kapat($id, 'kapandi');
    }
    wp_send_json_success();
});

/* --------------------------------------------------- Betik ve arama ekranı */
add_action('wp_enqueue_scripts', function () {
    if (!rb_sohbet_izinli()) return;
    wp_enqueue_script('rb-arama', get_template_directory_uri() . '/assets/js/arama.js', array(), RB_THEME_VERSION, true);
    wp_localize_script('rb-arama', 'RB_ARAMA', array(
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'nonce'   => wp_create_nonce('rb_nonce'),
        'mesajlarUrl' => rb_sayfa_url('mesajlar'),
    ));
});

/* Arama ekranı her sayfaya eklenir: gelen arama nerede olursan ol görünür. */
add_action('wp_footer', function () {
    if (!rb_sohbet_izinli()) return;
    $tel = '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 2 .7 2.9a2 2 0 0 1-.5 2.1L8.1 10a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.9.5 2.9.7a2 2 0 0 1 1.6 1.9z"/>';
    ?>
<div class="arama-ekrani" id="aramaEkrani" hidden role="dialog" aria-modal="true" aria-label="Arama ekranı">
  <div class="arama-kutu">
    <div class="arama-pencere" id="aramaPencere" hidden>
      <button type="button" id="aramaKucult" aria-label="Arka plana al" title="Arka plana al"><svg viewBox="0 0 24 24"><path d="M6 9l6 6 6-6"/></svg></button>
      <button type="button" id="aramaPip" hidden aria-label="Pencere içinde pencere" title="Pencere içinde pencere"><svg viewBox="0 0 24 24"><rect x="2" y="4" width="20" height="16" rx="2"/><rect x="12" y="12" width="7" height="5"/></svg></button>
      <button type="button" id="aramaTam" aria-label="Tam ekran" title="Tam ekran"><svg viewBox="0 0 24 24"><path d="M8 3H3v5M16 3h5v5M8 21H3v-5M16 21h5v-5"/></svg></button>
      <button type="button" id="aramaCarpi" aria-label="Aramayı sonlandır" title="Aramayı sonlandır"><svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
    </div>
    <span class="arama-tur-etiket" id="aramaTurEtiket">Sesli arama</span>
    <div class="arama-avatar" id="aramaAvatar"><img src="" alt="" width="96" height="96"></div>
    <h3 id="aramaAd"></h3>
    <p class="arama-durum-yazi" id="aramaDurum" role="status"></p>
    <div class="arama-video-alani" id="aramaVideoAlani" hidden>
      <video id="aramaEkranVideo" autoplay playsinline muted hidden></video>
      <video id="aramaUzakVideo" autoplay playsinline muted></video>
      <video id="aramaYerelVideo" autoplay playsinline muted hidden></video>
    </div>
    <audio id="aramaUzakSes" autoplay></audio>
    <audio id="aramaUzakEkranSes" autoplay></audio>
    <button class="dugme" type="button" id="aramaSesAc" hidden>Sesi aç</button>
    <div class="arama-dugmeler">
      <button class="arama-dugme kabul" type="button" id="aramaKabul" hidden aria-label="Kabul et" title="Kabul et"><svg viewBox="0 0 24 24"><?php echo $tel; ?></svg></button>
      <button class="arama-dugme ara" type="button" id="aramaSessiz" hidden aria-pressed="false" aria-label="Sessize al" title="Sessize al"><svg viewBox="0 0 24 24"><rect x="9" y="2" width="6" height="12" rx="3"/><path d="M5 10a7 7 0 0 0 14 0M12 17v5"/><path class="cizik" d="M3 3l18 18"/></svg></button>
      <button class="arama-dugme ara" type="button" id="aramaKamera" hidden aria-pressed="false" aria-label="Kamerayı aç" title="Kamerayı aç"><svg viewBox="0 0 24 24"><path d="M23 7l-7 5 7 5V7z"/><rect x="1" y="5" width="15" height="14" rx="2"/><path class="cizik" d="M3 3l18 18"/></svg></button>
      <button class="arama-dugme ara" type="button" id="aramaEkranPay" hidden aria-pressed="false" aria-label="Ekranı paylaş" title="Ekranı paylaş"><svg viewBox="0 0 24 24"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4M12 14V7M9 10l3-3 3 3"/></svg></button>
      <button class="arama-dugme ara" type="button" id="aramaSohbet" hidden aria-label="Sohbeti aç" title="Sohbeti aç"><svg viewBox="0 0 24 24"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/></svg></button>
      <button class="arama-dugme ara" type="button" id="aramaBuyut" hidden aria-label="Büyüt" title="Büyüt"><svg viewBox="0 0 24 24"><path d="M14 4h6v6M20 4l-7 7M10 20H4v-6M4 20l7-7"/></svg></button>
      <button class="arama-dugme kapat" type="button" id="aramaBitir" aria-label="Aramayı bitir" title="Aramayı bitir"><svg class="tel" viewBox="0 0 24 24"><?php echo $tel; ?></svg><svg class="carpi" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
    </div>
  </div>
</div>
    <?php
});
