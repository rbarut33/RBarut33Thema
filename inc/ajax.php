<?php
/**
 * AJAX işlemleri: beğeni, şikayet, arkadaşlık, engel, bildirim, özel mesaj,
 * yönetici işlemleri (onay, rütbe, ceza), iletişim formu, bakım modu.
 */
if (!defined('ABSPATH')) exit;

/* ------------------------------------------------------------- Yazı beğeni */
add_action('wp_ajax_rb_yazi_begen', 'rb_ajax_yazi_begen');
function rb_ajax_yazi_begen() {
    rb_nonce_dogrula();
    $post_id = (int) ($_POST['post_id'] ?? 0);
    $uid = get_current_user_id();
    if (!$post_id) wp_send_json_error(array('mesaj' => 'Yazı bulunamadı.'));

    $begenecek = true;
    if ($uid) {
        $begenenler = (array) get_post_meta($post_id, '_rb_begenenler', true);
        $anahtar = array_search($uid, $begenenler, true);
        if ($anahtar !== false) {
            unset($begenenler[$anahtar]);
            $begenecek = false;
        } else {
            $begenenler[] = $uid;
        }
        update_post_meta($post_id, '_rb_begenenler', array_values($begenenler));
    } else {
        $begenecek = !get_post_meta($post_id, '_rb_begen_' . get_current_ip(), true);
        update_post_meta($post_id, '_rb_begen_' . get_current_ip(), $begenecek ? 1 : 0);
    }
    $sayi = (int) get_post_meta($post_id, '_rb_begeni_sayisi', true);
    $sayi = max(0, $sayi + ($begenecek ? 1 : -1));
    update_post_meta($post_id, '_rb_begeni_sayisi', $sayi);
    wp_send_json_success(array('begenecek' => $begenecek, 'sayi' => $sayi));
}
function get_current_ip() {
    return sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

/* ----------------------------------------------------------- Yorum beğeni */
add_action('wp_ajax_rb_yorum_begen', 'rb_ajax_yorum_begen');
function rb_ajax_yorum_begen() {
    rb_nonce_dogrula();
    $cid = (int) ($_POST['comment_id'] ?? 0);
    $uid = get_current_user_id();
    if (!$cid) wp_send_json_error(array('mesaj' => 'Yorum bulunamadı.'));
    $begenecek = true;
    if ($uid) {
        $begenenler = (array) get_comment_meta($cid, '_rb_begenenler', true);
        $anahtar = array_search($uid, $begenenler, true);
        if ($anahtar !== false) { unset($begenenler[$anahtar]); $begenecek = false; }
        else { $begenenler[] = $uid; }
        update_comment_meta($cid, '_rb_begenenler', array_values($begenenler));
    } else {
        $begenecek = !get_comment_meta($cid, '_rb_begen_' . get_current_ip(), true);
        update_comment_meta($cid, '_rb_begen_' . get_current_ip(), $begenecek ? 1 : 0);
    }
    $sayi = (int) get_comment_meta($cid, '_rb_begeni_sayisi', true);
    $sayi = max(0, $sayi + ($begenecek ? 1 : -1));
    update_comment_meta($cid, '_rb_begeni_sayisi', $sayi);
    wp_send_json_success(array('begenecek' => $begenecek, 'sayi' => $sayi));
}

/* -------------------------------------------------------------- Şikayetler */
function rb_sikayet_ekle($tip, $hedef_id, $aciklama = '') {
    global $wpdb;
    $tablo = $wpdb->prefix . 'rb_sikayet';
    return $wpdb->insert($tablo, array(
        'tip'        => $tip,
        'hedef_id'   => (int) $hedef_id,
        'bildiren_id' => get_current_user_id(),
        'aciklama'   => $aciklama,
        'tarih'      => current_time('mysql'),
    ));
}
add_action('wp_ajax_rb_sikayet', 'rb_ajax_sikayet');
function rb_ajax_sikayet() {
    rb_nonce_dogrula();
    if (!is_user_logged_in()) wp_send_json_error(array('mesaj' => 'Şikayet için giriş yapmalısın.'));
    $tip = sanitize_text_field($_POST['tip'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);
    $aciklama = sanitize_textarea_field($_POST['aciklama'] ?? '');
    if (!in_array($tip, array('mesaj', 'yorum', 'yazi', 'kullanici'), true) || !$id) {
        wp_send_json_error(array('mesaj' => 'Geçersiz şikayet.'));
    }
    rb_sikayet_ekle($tip, $id, $aciklama);
    $yoneticiler = get_users(array('role' => 'administrator', 'fields' => 'ID'));
    foreach ($yoneticiler as $yid) rb_bildirim_ekle($yid, 'Yeni bir şikayet var (' . $tip . ').', rb_yonetim_url());
    wp_send_json_success(array('mesaj' => 'Şikayetin yetkililere bildirildi.'));
}

/* ------------------------------------------------------------- Arkadaşlık */
function rb_arkadaslar($user_id) {
    $liste = get_user_meta((int) $user_id, 'rb_arkadaslar', true);
    return is_array($liste) ? array_map('intval', $liste) : array();
}
/** Arkadaş isteği bildirimini alıcının bildirim listesinden siler (istek geri çekilince/kabul-red edilince). */
function rb_arkadas_bildirim_sil($alici, $gonderen) {
    global $wpdb;
    $g = get_userdata((int) $gonderen);
    if (!$g) return;
    $wpdb->delete($wpdb->prefix . 'rb_bildirim', array(
        'user_id' => (int) $alici,
        'metin'   => $g->user_login . ' seni arkadaş olarak eklemek istiyor.',
    ));
}
function rb_arkadaslik_durumu($a, $b) {
    $a = (int) $a; $b = (int) $b;
    $istekler = (array) get_user_meta($a, 'rb_arkadas_istekleri', true);
    if (in_array($b, $istekler, true)) return 'istek_var';
    if (in_array($b, rb_arkadaslar($a), true)) return 'arkadas';
    return 'yok';
}
add_action('wp_ajax_rb_arkadas', 'rb_ajax_arkadas');
function rb_ajax_arkadas() {
    rb_nonce_dogrula();
    $me = get_current_user_id();
    $diger = rb_kullanici_id_bul($_POST['user_id'] ?? ($_POST['kullanici'] ?? ''));
    $islem = sanitize_text_field($_POST['islem'] ?? '');
    if (!$diger || $diger === $me) wp_send_json_error(array('mesaj' => 'Geçersiz üye.'));
    $u = get_userdata($diger);
    if (!$u) wp_send_json_error(array('mesaj' => 'Üye bulunamadı.'));

    if ($islem === 'ekle') {
        if (function_exists('rb_kim_ekleyebilir') && !rb_kim_ekleyebilir($diger, $me, 'arkadas_kim')) {
            wp_send_json_error(array('mesaj' => 'Bu üye arkadaşlık isteğini kapatmış.'));
        }
        $istekler = (array) get_user_meta($diger, 'rb_arkadas_istekleri', true);
        if (!in_array($me, $istekler, true)) $istekler[] = $me;
        update_user_meta($diger, 'rb_arkadas_istekleri', $istekler);
        $ben = get_userdata($me);
        if (function_exists('rb_bildir')) rb_bildir($diger, ($ben ? $ben->user_login : 'Bir üye') . ' seni arkadaş olarak eklemek istiyor.', rb_sayfa_url('bildirim'), 'arkadas');
        else rb_bildirim_ekle($diger, ($ben ? $ben->user_login : 'Bir üye') . ' seni arkadaş olarak eklemek istiyor.', rb_sayfa_url('bildirim'));
        wp_send_json_success(array('mesaj' => 'Arkadaşlık isteği gönderildi.'));
    } elseif ($islem === 'kabul') {
        $istekler = (array) get_user_meta($me, 'rb_arkadas_istekleri', true);
        $istekler = array_diff($istekler, array($diger));
        update_user_meta($me, 'rb_arkadas_istekleri', array_values($istekler));
        rb_arkadas_bildirim_sil($me, $diger);
        $benim = rb_arkadaslar($me); if (!in_array($diger, $benim, true)) $benim[] = $diger;
        update_user_meta($me, 'rb_arkadaslar', $benim);
        $onun = rb_arkadaslar($diger); if (!in_array($me, $onun, true)) $onun[] = $me;
        update_user_meta($diger, 'rb_arkadaslar', $onun);
        wp_send_json_success(array('mesaj' => 'Arkadaşlık kabul edildi.'));
    } elseif ($islem === 'reddet') {
        $istekler = (array) get_user_meta($me, 'rb_arkadas_istekleri', true);
        update_user_meta($me, 'rb_arkadas_istekleri', array_values(array_diff($istekler, array($diger))));
        rb_arkadas_bildirim_sil($me, $diger);
        wp_send_json_success(array('mesaj' => 'İstek yoksayıldı.'));
    } elseif ($islem === 'cikar') {
        update_user_meta($me, 'rb_arkadaslar', array_values(array_diff(rb_arkadaslar($me), array($diger))));
        update_user_meta($diger, 'rb_arkadaslar', array_values(array_diff(rb_arkadaslar($diger), array($me))));
        wp_send_json_success(array('mesaj' => 'Arkadaşlıktan çıkarıldı.'));
    } elseif ($islem === 'iptal') {
        // Bekleyen istek varsa geri çek; istek yoksa ve arkadaşsanız arkadaşlığı kaldır
        $istekler = array_map('intval', (array) get_user_meta($diger, 'rb_arkadas_istekleri', true));
        if (in_array($me, $istekler, true)) {
            update_user_meta($diger, 'rb_arkadas_istekleri', array_values(array_diff($istekler, array($me))));
            rb_arkadas_bildirim_sil($diger, $me);
            wp_send_json_success(array('mesaj' => 'Arkadaşlık isteği geri çekildi.'));
        }
        if (in_array($diger, rb_arkadaslar($me), true)) {
            update_user_meta($me, 'rb_arkadaslar', array_values(array_diff(rb_arkadaslar($me), array($diger))));
            update_user_meta($diger, 'rb_arkadaslar', array_values(array_diff(rb_arkadaslar($diger), array($me))));
            wp_send_json_success(array('mesaj' => 'Arkadaşlıktan çıkarıldı.'));
        }
        wp_send_json_error(array('mesaj' => 'Geri çekilecek bir istek ya da arkadaşlık yok.'));
    }
    wp_send_json_error(array('mesaj' => 'Bilinmeyen işlem.'));
}

/* ------------------------------------------------------------------ Engel */
add_action('wp_ajax_rb_engel', 'rb_ajax_engel');
function rb_ajax_engel() {
    rb_nonce_dogrula();
    $me = get_current_user_id();
    $diger = rb_kullanici_id_bul($_POST['user_id'] ?? ($_POST['kullanici'] ?? ''));
    $islem = sanitize_text_field($_POST['islem'] ?? '');
    if (!$diger || $diger === $me) wp_send_json_error(array('mesaj' => 'Geçersiz üye.'));
    $liste = (array) get_user_meta($me, 'rb_engelliler', true);
    if ($islem === 'ekle') {
        if (!in_array($diger, $liste, true)) $liste[] = $diger;
        update_user_meta($me, 'rb_engelliler', $liste);
        wp_send_json_success(array('mesaj' => 'Üye engellendi.'));
    } elseif ($islem === 'kaldir') {
        update_user_meta($me, 'rb_engelliler', array_values(array_diff($liste, array($diger))));
        wp_send_json_success(array('mesaj' => 'Engel kaldırıldı.'));
    }
    wp_send_json_error(array('mesaj' => 'Bilinmeyen işlem.'));
}

/* --------------------------------------------------------------- Bildirimler */
add_action('wp_ajax_rb_bildirim_okundu', 'rb_ajax_bildirim_okundu');
function rb_ajax_bildirim_okundu() {
    rb_nonce_dogrula();
    global $wpdb;
    $tablo = $wpdb->prefix . 'rb_bildirim';
    $wpdb->update($tablo, array('okundu' => 1), array('user_id' => get_current_user_id()));
    wp_send_json_success();
}
/* Tümünü temizle: bildirimleri okundu işaretle VE listeden sil */
add_action('wp_ajax_rb_bildirim_temizle', 'rb_ajax_bildirim_temizle');
function rb_ajax_bildirim_temizle() {
    rb_nonce_dogrula();
    global $wpdb;
    $tablo = $wpdb->prefix . 'rb_bildirim';
    $wpdb->delete($tablo, array('user_id' => get_current_user_id()));
    wp_send_json_success(array('mesaj' => 'Tüm bildirimler temizlendi.'));
}

/* ------------------------------------------------------------- Özel mesajlar */
function rb_ozel_mesaj_gonder($gonderen, $alici, $metin, $ust_id = 0) {
    global $wpdb;
    $tablo = $wpdb->prefix . 'rb_ozel_mesaj';
    $wpdb->insert($tablo, array(
        'gonderen_id' => (int) $gonderen,
        'alici_id'    => (int) $alici,
        'metin'       => $metin,
        'ust_id'      => (int) $ust_id,
        'tarih'       => current_time('mysql'),
    ));
    return $wpdb->insert_id;
}
add_action('wp_ajax_rb_ozel_mesaj_gonder', 'rb_ajax_ozel_mesaj_gonder');
function rb_ajax_ozel_mesaj_gonder() {
    rb_nonce_dogrula();
    $me = get_current_user_id();
    $alici = (int) ($_POST['alici_id'] ?? 0);
    $metin = trim(sanitize_textarea_field($_POST['metin'] ?? ''));
    if (!$alici || $metin === '') wp_send_json_error(array('mesaj' => 'Alıcı ve mesaj gerekli.'));
    $engelliler = (array) get_user_meta($alici, 'rb_engelliler', true);
    if (in_array($me, $engelliler, true) || rb_engelli_mi($me, $alici)) {
        wp_send_json_error(array('mesaj' => 'Bu üyeye mesaj gönderemezsin.'));
    }
    if (function_exists('rb_kim_ekleyebilir') && !rb_kim_ekleyebilir($alici, $me, 'mesaj_kim')) {
        wp_send_json_error(array('mesaj' => 'Bu üye özel mesajları kapatmış ya da yalnızca arkadaşlarına açık.'));
    }
    $id = rb_ozel_mesaj_gonder($me, $alici, $metin);
    $u = get_userdata($me);
    if (function_exists('rb_bildir')) rb_bildir($alici, ($u ? $u->user_login : 'Bir üye') . ' sana mesaj gönderdi.', rb_sayfa_url('mesajlar'), 'mesaj');
    else rb_bildirim_ekle($alici, ($u ? $u->user_login : 'Bir üye') . ' sana mesaj gönderdi.', rb_sayfa_url('mesajlar'));
    wp_send_json_success(array('id' => $id, 'zaman' => rb_saat()));
}

/* ---------------------------------------------------- Yönetici işlemleri */
function rb_yetki_kontrol($rol = null) {
    if (!is_user_logged_in()) return false;
    if (current_user_can('manage_options')) return true;
    $u = wp_get_current_user();
    if ($rol === 'asistan') {
        return in_array('asistan', (array) $u->roles, true) || in_array('editor', (array) $u->roles, true);
    }
    return false;
}
add_action('wp_ajax_rb_admin', 'rb_ajax_admin');
function rb_ajax_admin() {
    rb_nonce_dogrula();
    $islem = sanitize_text_field($_POST['islem'] ?? '');
    $hedef = (int) ($_POST['user_id'] ?? 0);
    $deger = sanitize_text_field($_POST['deger'] ?? '');

    if ($islem === 'bakim') {
        if (!current_user_can('manage_options')) wp_send_json_error(array('mesaj' => 'Yetkin yok.'));
        $aktif = get_option('rb_bakim_aktif');
        update_option('rb_bakim_aktif', $aktif ? 0 : 1);
        wp_send_json_success(array('aktif' => $aktif ? 0 : 1));
    }

    $asistan_islemleri = array('uyari', 'sustur', 'atma', 'yasak', 'ip_yasak', 'af', 'indirim', 'onayla', 'reddet');
    if (in_array($islem, $asistan_islemleri, true)) {
        if (!rb_yetki_kontrol('asistan')) wp_send_json_error(array('mesaj' => 'Bu işlemi yapmak için yetkin yok.'));
    } else {
        if (!current_user_can('manage_options')) wp_send_json_error(array('mesaj' => 'Bu işlemi yalnızca yöneticiler yapar.'));
    }
    if (!$hedef) wp_send_json_error(array('mesaj' => 'Üye seçilmedi.'));
    $u = get_userdata($hedef);
    if (!$u) wp_send_json_error(array('mesaj' => 'Üye bulunamadı.'));

    switch ($islem) {
        case 'onayla':
            update_user_meta($hedef, 'rb_onay_durumu', 'onayli');
            rb_bildirim_ekle($hedef, 'Hesabın onaylandı, giriş yapabilirsin.', home_url('/'));
            break;
        case 'reddet':
            update_user_meta($hedef, 'rb_onay_durumu', 'reddedildi');
            break;
        case 'rol':
            $izinli = array('subscriber', 'asistan', 'editor', 'administrator');
            if (!in_array($deger, $izinli, true)) wp_send_json_error(array('mesaj' => 'Geçersiz rol.'));
            $u->set_role($deger);
            rb_bildirim_ekle($hedef, 'Rütben güncellendi.', home_url('/'));
            break;
        case 'uyari':
            rb_bildirim_ekle($hedef, 'Yöneticiden uyarı aldın: ' . $deger, '');
            break;
        case 'sustur':
            $dakika = max(1, (int) $deger);
            update_user_meta($hedef, 'rb_susturma_bitis', time() + $dakika * 60);
            rb_bildirim_ekle($hedef, 'Sohbette ' . $dakika . ' dakika susturuldun.', rb_sayfa_url('sohbet'));
            break;
        case 'atma':
            update_user_meta($hedef, 'rb_son_gorulme', time() - 1000);
            rb_bildirim_ekle($hedef, 'Sohbetten atıldın.', rb_sayfa_url('sohbet'));
            break;
        case 'yasak':
            update_user_meta($hedef, 'rb_onay_durumu', 'reddedildi');
            break;
        case 'ip_yasak':
            $ip = get_user_meta($hedef, 'last_ip', true);
            if ($ip) {
                $yasaklar = (array) get_option('rb_ip_yasaklari', array());
                if (!in_array($ip, $yasaklar, true)) $yasaklar[] = $ip;
                update_option('rb_ip_yasaklari', $yasaklar);
            }
            break;
        case 'af':
            $susturulmustu = (int) get_user_meta($hedef, 'rb_susturma_bitis', true) > time();
            update_user_meta($hedef, 'rb_susturma_bitis', 0);
            if (get_user_meta($hedef, 'rb_onay_durumu', true) === 'reddedildi') {
                update_user_meta($hedef, 'rb_onay_durumu', 'onayli');
                rb_bildirim_ekle($hedef, 'Affedildin: hesabın yeniden açıldı.', home_url('/'));
            } else {
                rb_bildirim_ekle($hedef, $susturulmustu ? 'Affedildin: susturman kaldırıldı.' : 'Affedildin.', rb_sayfa_url('sohbet'));
            }
            break;
        case 'indirim':
            $bitis = (int) get_user_meta($hedef, 'rb_susturma_bitis', true);
            if ($bitis > time()) {
                update_user_meta($hedef, 'rb_susturma_bitis', (int) (($bitis + time()) / 2));
                rb_bildirim_ekle($hedef, 'Susturma süren yarıya indirildi.', rb_sayfa_url('sohbet'));
            }
            break;
        default:
            wp_send_json_error(array('mesaj' => 'Bilinmeyen işlem.'));
    }
    wp_send_json_success(array('mesaj' => 'İşlem tamamlandı.'));
}

/* ------------------------------------------------------------- İletişim formu */
add_action('wp_ajax_rb_iletisim', 'rb_ajax_iletisim');
add_action('wp_ajax_nopriv_rb_iletisim', 'rb_ajax_iletisim');
function rb_ajax_iletisim() {
    rb_nonce_dogrula();
    $ad = sanitize_text_field($_POST['ad'] ?? '');
    $eposta = sanitize_email($_POST['eposta'] ?? '');
    $mesaj = sanitize_textarea_field($_POST['mesaj'] ?? '');
    if (!$ad || !is_email($eposta) || !$mesaj) {
        wp_send_json_error(array('mesaj' => 'Tüm alanları doldur ve geçerli bir e-posta yaz.'));
    }
    $alici = get_option('admin_email');
    rb_eposta_gonder('admin_notice', $alici, array(
        'kullanici_adi' => get_bloginfo('name'),
        'mesaj' => "Gönderen: {$ad} <{$eposta}>\n\n{$mesaj}",
    ), array('Reply-To: ' . $eposta));
    wp_send_json_success(array('mesaj' => 'Mesajın gönderildi.'));
}

/* --------------------------------------------------------------- IP yasağı denetimi */
add_action('init', function () {
    $yasaklar = (array) get_option('rb_ip_yasaklari', array());
    if ($yasaklar && in_array(get_current_ip(), $yasaklar, true) && !current_user_can('manage_options')) {
        status_header(403);
        exit('Bu adresten erişim engellendi.');
    }
});

add_action('wp_ajax_rb_paylas_arkadaslar', function () {
    rb_nonce_dogrula();
    $liste = array();
    foreach (rb_arkadaslar(get_current_user_id()) as $id) {
        $u = get_userdata((int) $id);
        if ($u) $liste[] = array('id' => $u->ID, 'ad' => $u->display_name, 'foto' => rb_standart_avatar_url($u->ID));
    }
    wp_send_json_success(array('liste' => $liste));
});
