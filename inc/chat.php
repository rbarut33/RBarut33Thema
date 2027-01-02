<?php
/**
 * Sohbet: odalar (özel tablo), genel sohbet mesajları, çevrimiçi üye listesi,
 * yazıyor göstergesi, tikler. Erişim yalnızca onaylı üyelere açıktır.
 */
if (!defined('ABSPATH')) exit;

/* ------------------------------------------------------------------ Tablolar */
add_action('after_switch_theme', 'rb_chat_tablolari_olustur');
function rb_chat_tablolari_olustur() {
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $karakter = $wpdb->get_charset_collate();

    dbDelta("CREATE TABLE {$wpdb->prefix}rb_oda (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        ad VARCHAR(100) NOT NULL,
        sira INT(11) NOT NULL DEFAULT 0,
        kilitli TINYINT(1) NOT NULL DEFAULT 0,
        yavas_mod INT(11) NOT NULL DEFAULT 0,
        duyuru VARCHAR(500) DEFAULT '',
        PRIMARY KEY (id)
    ) {$karakter};");

    dbDelta("CREATE TABLE {$wpdb->prefix}rb_mesaj (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        oda_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
        user_id BIGINT(20) UNSIGNED NOT NULL,
        metin LONGTEXT NOT NULL,
        ust_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
        duzenlendi TINYINT(1) NOT NULL DEFAULT 0,
        tarih DATETIME NOT NULL,
        PRIMARY KEY (id),
        KEY oda_id (oda_id),
        KEY tarih (tarih)
    ) {$karakter};");

    dbDelta("CREATE TABLE {$wpdb->prefix}rb_ozel_mesaj (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        gonderen_id BIGINT(20) UNSIGNED NOT NULL,
        alici_id BIGINT(20) UNSIGNED NOT NULL,
        metin LONGTEXT NOT NULL,
        ust_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
        okundu TINYINT(1) NOT NULL DEFAULT 0,
        duzenlendi TINYINT(1) NOT NULL DEFAULT 0,
        tarih DATETIME NOT NULL,
        PRIMARY KEY (id),
        KEY alici_id (alici_id),
        KEY gonderen_id (gonderen_id)
    ) {$karakter};");

    dbDelta("CREATE TABLE {$wpdb->prefix}rb_bildirim (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        user_id BIGINT(20) UNSIGNED NOT NULL,
        metin VARCHAR(500) NOT NULL,
        baglanti VARCHAR(500) DEFAULT '',
        okundu TINYINT(1) NOT NULL DEFAULT 0,
        tarih DATETIME NOT NULL,
        PRIMARY KEY (id),
        KEY user_id (user_id)
    ) {$karakter};");

    dbDelta("CREATE TABLE {$wpdb->prefix}rb_sikayet (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        tip VARCHAR(20) NOT NULL,
        hedef_id BIGINT(20) UNSIGNED NOT NULL,
        bildiren_id BIGINT(20) UNSIGNED NOT NULL,
        aciklama TEXT,
        durum VARCHAR(20) NOT NULL DEFAULT 'yeni',
        tarih DATETIME NOT NULL,
        PRIMARY KEY (id)
    ) {$karakter};");

    dbDelta("CREATE TABLE {$wpdb->prefix}rb_yaziyor (
        user_id BIGINT(20) UNSIGNED NOT NULL,
        oda_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
        karsi_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
        tarih DATETIME NOT NULL,
        PRIMARY KEY (user_id, oda_id, karsi_id)
    ) {$karakter};");

    // Varsayılan odalar (önizlemedeki gibi)
    $genel = $wpdb->get_var("SELECT id FROM {$wpdb->prefix}rb_oda ORDER BY sira ASC LIMIT 1");
    if (!$genel) {
        $varsayilanlar = array('Genel', 'Müzik', 'Oyun', 'Yardım');
        foreach ($varsayilanlar as $i => $ad) {
            $wpdb->insert($wpdb->prefix . 'rb_oda', array('ad' => $ad, 'sira' => $i));
        }
    }

    // Eski kurulumlarda eksik sütunları tamamla (okundu/duzenlendi)
    foreach (array(
        array('rb_mesaj', 'duzenlendi', "ALTER TABLE {$wpdb->prefix}rb_mesaj ADD COLUMN duzenlendi TINYINT(1) NOT NULL DEFAULT 0"),
        array('rb_ozel_mesaj', 'okundu', "ALTER TABLE {$wpdb->prefix}rb_ozel_mesaj ADD COLUMN okundu TINYINT(1) NOT NULL DEFAULT 0"),
        array('rb_ozel_mesaj', 'duzenlendi', "ALTER TABLE {$wpdb->prefix}rb_ozel_mesaj ADD COLUMN duzenlendi TINYINT(1) NOT NULL DEFAULT 0"),
    ) as $s) {
        $var = $wpdb->get_var($wpdb->prepare("SHOW COLUMNS FROM {$wpdb->prefix}{$s[0]} LIKE %s", $s[1]));
        if (!$var) $wpdb->query($s[2]);
    }
}

/** Sohbet odaları listesi. */
function rb_odalar() {
    global $wpdb;
    return $wpdb->get_results("SELECT * FROM {$wpdb->prefix}rb_oda ORDER BY sira ASC, id ASC");
}
/** Bir odanın son mesajları. */
function rb_oda_mesajlari($oda_id, $adet = 50) {
    global $wpdb;
    return $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}rb_mesaj WHERE oda_id = %d ORDER BY id ASC LIMIT %d",
        (int) $oda_id, (int) $adet));
}
/** Sohbete katılabilir mi? (giriş yapmış + e-postası doğrulanmış + yasaklı değil) */
function rb_sohbet_izinli() {
    if (!is_user_logged_in()) return false;
    $durum = get_user_meta(get_current_user_id(), 'rb_onay_durumu', true);
    return $durum !== 'eposta_bekliyor' && $durum !== 'bekliyor' && $durum !== 'reddedildi';
}
/** Susturulmuş mu? Kalan dakika döner (0 = susturulmamış). */
function rb_susturma_kalan($user_id = 0) {
    $uid = $user_id ? (int) $user_id : get_current_user_id();
    $bitis = (int) get_user_meta($uid, 'rb_susturma_bitis', true);
    return $bitis > time() ? (int) ceil(($bitis - time()) / 60) : 0;
}

/* --------------------------------------------------------------- AJAX uçları */
add_action('wp_ajax_rb_mesaj_gonder', 'rb_ajax_mesaj_gonder');
function rb_ajax_mesaj_gonder() {
    rb_nonce_dogrula();
    global $wpdb;
    $uid = get_current_user_id();
    if (!rb_sohbet_izinli()) wp_send_json_error(array('mesaj' => 'Sohbete katılmak için giriş yapmalısın.'));
    $kalan = rb_susturma_kalan();
    if ($kalan > 0) wp_send_json_error(array('mesaj' => 'Susturuldun. Kalan süre: ' . $kalan . ' dakika.'));

    $oda_id = (int) ($_POST['oda_id'] ?? 0);
    if (function_exists('rb_oda_sifre_gerekli')) {
        $rb_kontrol_oda = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}rb_oda WHERE id = %d", $oda_id));
        if ($rb_kontrol_oda && rb_oda_sifre_gerekli($rb_kontrol_oda)) wp_send_json_error(array('mesaj' => 'Bu oda şifreli. Önce şifreyi gir.', 'sifreli' => 1));
    }
    $metin = trim(sanitize_textarea_field($_POST['metin'] ?? ''));
    $ust_id = (int) ($_POST['ust_id'] ?? 0);
    if ($metin === '') wp_send_json_error(array('mesaj' => 'Boş mesaj gönderilemez.'));

    $oda = $oda_id ? $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}rb_oda WHERE id = %d", $oda_id)) : null;
    if (!$oda_id) {
        $oda = $wpdb->get_row("SELECT * FROM {$wpdb->prefix}rb_oda ORDER BY sira ASC, id ASC LIMIT 1");
        $oda_id = $oda ? (int) $oda->id : 0;
    }
    if ($oda && $oda->kilitli && !current_user_can('manage_options')) {
        wp_send_json_error(array('mesaj' => 'Bu oda şu an kilitli.'));
    }
    if ($oda && (int) $oda->yavas_mod > 0) {
        $son = get_user_meta($uid, 'rb_son_mesaj_' . $oda_id, true);
        if ($son && time() - (int) $son < (int) $oda->yavas_mod && !current_user_can('manage_options')) {
            wp_send_json_error(array('mesaj' => 'Yavaş mod açık. Biraz bekle.'));
        }
    }

    $wpdb->insert($wpdb->prefix . 'rb_mesaj', array(
        'oda_id'  => $oda_id,
        'user_id' => $uid,
        'metin'   => $metin,
        'ust_id'  => $ust_id,
        'tarih'   => current_time('mysql'),
    ));
    $id = (int) $wpdb->insert_id;
    $yanitlanan = $ust_id ? (int) $wpdb->get_var($wpdb->prepare("SELECT user_id FROM {$wpdb->prefix}rb_mesaj WHERE id = %d", $ust_id)) : 0;
    if ($id) rb_etkilesim_bildir($uid, $metin, rb_sayfa_url('sohbet'), 'sohbette', $yanitlanan);
    update_user_meta($uid, 'rb_son_mesaj_' . $oda_id, time());
    update_user_meta($uid, 'rb_son_gorulme', time());

    wp_send_json_success(array(
        'id'     => $id,
        'zaman'  => rb_saat(),
        'kullanici' => get_userdata($uid)->user_login,
    ));
}

add_action('wp_ajax_rb_mesaj_sil', 'rb_ajax_mesaj_sil');
function rb_ajax_mesaj_sil() {
    rb_nonce_dogrula();
    global $wpdb;
    $id = (int) ($_POST['id'] ?? 0);
    $mesaj = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}rb_mesaj WHERE id = %d", $id));
    if (!$mesaj) wp_send_json_error(array('mesaj' => 'Mesaj bulunamadı.'));
    $benim = (int) $mesaj->user_id === get_current_user_id();
    if (!$benim && !rb_yetki_kontrol('asistan')) {
        wp_send_json_error(array('mesaj' => 'Bu mesajı silme yetkin yok.'));
    }
    $wpdb->delete($wpdb->prefix . 'rb_mesaj', array('id' => $id));
    wp_send_json_success();
}

add_action('wp_ajax_rb_mesaj_duzenle', 'rb_ajax_mesaj_duzenle');
function rb_ajax_mesaj_duzenle() {
    rb_nonce_dogrula();
    global $wpdb;
    $id = (int) ($_POST['id'] ?? 0);
    $metin = trim(sanitize_textarea_field($_POST['metin'] ?? ''));
    $mesaj = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}rb_mesaj WHERE id = %d", $id));
    if (!$mesaj) wp_send_json_error(array('mesaj' => 'Mesaj bulunamadı.'));
    if ((int) $mesaj->user_id !== get_current_user_id()) {
        wp_send_json_error(array('mesaj' => 'Yalnızca kendi mesajını düzenleyebilirsin.'));
    }
    if ($metin === '') wp_send_json_error(array('mesaj' => 'Mesaj boş olamaz.'));
    $wpdb->update($wpdb->prefix . 'rb_mesaj', array('metin' => $metin, 'duzenlendi' => 1), array('id' => $id));
    wp_send_json_success();
}

add_action('wp_ajax_rb_yeni_mesajlar', 'rb_ajax_yeni_mesajlar');
function rb_ajax_yeni_mesajlar() {
    rb_nonce_dogrula();
    global $wpdb;
    $oda_id = (int) ($_POST['oda_id'] ?? 0);
    if (function_exists('rb_oda_sifre_gerekli')) {
        $rb_kontrol_oda2 = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}rb_oda WHERE id = %d", $oda_id));
        if ($rb_kontrol_oda2 && rb_oda_sifre_gerekli($rb_kontrol_oda2)) wp_send_json_success(array('mesajlar' => array(), 'yazanlar' => array(), 'sifreli' => 1));
    }
    $son_id = (int) ($_POST['son_id'] ?? 0);
    $karsi_id = (int) ($_POST['karsi_id'] ?? 0);
    $me = get_current_user_id();
    if (!$me) wp_send_json_error(array('mesaj' => 'Mesajlari gormek icin giris yapmalisin.'));
    if ($karsi_id && !rb_sohbet_izinli()) wp_send_json_error(array('mesaj' => 'Hesabin henuz onaylanmadi.'));

    if ($karsi_id) {
        // Karşı tarafın bana gönderdiği mesajları okundu işaretle (3. tik için)
        if (function_exists('rb_okundu_isaretle')) rb_okundu_isaretle($me, $karsi_id);
        // Özel mesajlar: iki yön de
        $satirlar = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}rb_ozel_mesaj
             WHERE id > %d AND ((gonderen_id = %d AND alici_id = %d) OR (gonderen_id = %d AND alici_id = %d))
             ORDER BY id ASC LIMIT 50",
            $son_id, $karsi_id, $me, $me, $karsi_id));
    } else {
        $satirlar = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}rb_mesaj WHERE oda_id = %d AND id > %d ORDER BY id ASC LIMIT 50",
            $oda_id, $son_id));
    }

    $mesajlar = array();
    foreach ((array) $satirlar as $m) {
        $uid = isset($m->user_id) ? (int) $m->user_id : (int) $m->gonderen_id;
        $u = get_userdata($uid);
        // Tik kuralı: kendi mesajında görünür.
        // 1 tik = benden çıktı, 2 tik = siteye ulaştı, 3 tik = karşıya ulaştı (özel mesajda okundu)
        $tik = 0;
        if ($uid === $me) {
            $tik = 2;
            if ($karsi_id && !empty($m->okundu)) $tik = 3;
        }
        $mesajlar[] = array(
            'id'       => (int) $m->id,
            'user_id'  => $uid,
            'kadi'     => $u ? $u->user_login : '',
            'gorunen'  => $u ? $u->display_name : '',
            'seviye'   => rb_seviye($uid),
            'rol'      => rb_rol_bilgisi($uid),
            'cevrimici' => rb_cevrimici($uid),
            'avatar'   => $uid ? rb_standart_avatar_url($uid) : '',
            'metin'    => $m->metin,
            'ust_id'   => (int) $m->ust_id,
            'zaman'    => rb_saat($m->tarih),
            'benim'    => $uid === $me,
            'tik'      => $tik,
            'duzenlendi' => !empty($m->duzenlendi) ? 1 : 0,
        );
    }

    // Yazıyor göstergesi
    $yazanlar = array();
    if ($karsi_id) {
        $yazanlar = $wpdb->get_col($wpdb->prepare(
            "SELECT user_id FROM {$wpdb->prefix}rb_yaziyor
             WHERE karsi_id = %d AND tarih > %s",
            $me, date('Y-m-d H:i:s', time() - 5)));
    } else {
        $yazanlar = $wpdb->get_col($wpdb->prepare(
            "SELECT user_id FROM {$wpdb->prefix}rb_yaziyor
             WHERE oda_id = %d AND user_id != %d AND tarih > %s",
            $oda_id, $me, date('Y-m-d H:i:s', time() - 5)));
    }

    wp_send_json_success(array(
        'mesajlar' => $mesajlar,
        'yazanlar' => array_map('intval', (array) $yazanlar),
    ));
}

/** Özel mesajları okundu işaretler (karşı tarafa 3. tik olarak görünür). */
function rb_okundu_isaretle($ben, $karsi) {
    global $wpdb;
    $wpdb->update($wpdb->prefix . 'rb_ozel_mesaj', array('okundu' => 1), array('gonderen_id' => (int) $karsi, 'alici_id' => (int) $ben, 'okundu' => 0));
}

add_action('wp_ajax_rb_yaziyor', 'rb_ajax_yaziyor');
function rb_ajax_yaziyor() {
    rb_nonce_dogrula();
    global $wpdb;
    $uid = get_current_user_id();
    $oda_id = (int) ($_POST['oda_id'] ?? 0);
    $karsi_id = (int) ($_POST['karsi_id'] ?? 0);
    $wpdb->replace($wpdb->prefix . 'rb_yaziyor', array(
        'user_id'   => $uid,
        'oda_id'    => $oda_id,
        'karsi_id'  => $karsi_id,
        'tarih'     => current_time('mysql'),
    ));
    wp_send_json_success();
}

add_action('wp_ajax_rb_uye_listesi', 'rb_ajax_uye_listesi');
function rb_ajax_uye_listesi() {
    rb_nonce_dogrula();
    $kullanicilar = get_users(array('number' => 200, 'orderby' => 'user_login', 'order' => 'ASC'));
    $cevrimici = array(); $cevrimdisi = array();
    foreach ($kullanicilar as $u) {
        $veri = array(
            'id'        => $u->ID,
            'ad'        => $u->display_name,
            'kadi'      => $u->user_login,
            'seviye'    => rb_seviye($u->ID),
            'rol'       => rb_rol_bilgisi($u->ID),
            'avatar'    => rb_standart_avatar_url($u->ID),
            'katilma'   => rb_tarih($u->user_registered),
        );
        if (rb_cevrimici($u->ID)) $cevrimici[] = $veri; else $cevrimdisi[] = $veri;
    }
    wp_send_json_success(array('cevrimici' => $cevrimici, 'cevrimdisi' => $cevrimdisi));
}

/* --------------------------------------------------------- Oda yönetimi (admin) */
add_action('wp_ajax_rb_oda_islem', 'rb_ajax_oda_islem');
function rb_ajax_oda_islem() {
    rb_nonce_dogrula();
    if (!rb_yetki_kontrol('asistan')) wp_send_json_error(array('mesaj' => 'Yetkin yok.'));
    global $wpdb;
    $islem = sanitize_text_field($_POST['islem'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);
    $ad = sanitize_text_field($_POST['ad'] ?? '');

    if ($islem === 'ekle') {
        if ($ad === '') wp_send_json_error(array('mesaj' => 'Oda adı gerekli.'));
        $sira = (int) $wpdb->get_var("SELECT COALESCE(MAX(sira), -1) + 1 FROM {$wpdb->prefix}rb_oda");
        $wpdb->insert($wpdb->prefix . 'rb_oda', array('ad' => $ad, 'sira' => $sira));
        wp_send_json_success(array('id' => (int) $wpdb->insert_id));
    } elseif ($islem === 'duzenle') {
        $veri = array();
        if ($ad !== '') $veri['ad'] = $ad;
        if (isset($_POST['kilitli'])) $veri['kilitli'] = !empty($_POST['kilitli']) ? 1 : 0;
        if (isset($_POST['yavas_mod'])) $veri['yavas_mod'] = max(0, (int) $_POST['yavas_mod']);
        if (isset($_POST['duyuru'])) $veri['duyuru'] = sanitize_text_field($_POST['duyuru']);
        if ($veri) $wpdb->update($wpdb->prefix . 'rb_oda', $veri, array('id' => $id));
        wp_send_json_success();
    } elseif ($islem === 'sil') {
        $wpdb->delete($wpdb->prefix . 'rb_oda', array('id' => $id));
        $wpdb->delete($wpdb->prefix . 'rb_mesaj', array('oda_id' => $id));
        wp_send_json_success();
    }
    wp_send_json_error(array('mesaj' => 'Bilinmeyen işlem.'));
}
