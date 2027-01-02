<?php
/**
 * Sosyal ayarlar: bildirim tercihleri, arkadaş isteği ve mesaj gizliliği,
 * takip sistemi. Tüm tercihler kullanıcı metasında tutulur; bildirim
 * gönderilmeden önce alıcının tercihi kontrol edilir.
 */
if (!defined('ABSPATH')) exit;

/* --------------------------------------------------------------- Tercihler */
function rb_tercihler($user_id = 0) {
    $user_id = (int) ($user_id ?: get_current_user_id());
    $v = (array) get_user_meta($user_id, 'rb_tercihler', true);
    $varsayilan = array(
        'b_arkadas'  => 1,   // arkadaş isteği bildirimi
        'b_mesaj'    => 1,   // özel mesaj bildirimi
        'b_canli'    => 1,   // canlı yayın bildirimi
        'b_video'    => 1,   // yeni video bildirimi
        'b_yorum'    => 1,   // yorum bildirimi
        'b_ses'      => 1,   // bildirim sesi
        'veri_tasarruf' => 0, // veri tasarrufu: buyuk gorselleri gosterme dugmesiyle ac
        'arkadas_kim' => 'herkes', // herkes | arkadaslar | kimse
        'mesaj_kim'   => 'herkes', // herkes | arkadaslar | kimse
        'takip_kim'   => 'herkes', // herkes | arkadaslar | kimse
    );
    return array_merge($varsayilan, $v);
}
function rb_bildirim_izinli($kime, $tur) {
    $t = rb_tercihler((int) $kime);
    $anahtarlar = array(
        'arkadas' => 'b_arkadas', 'mesaj' => 'b_mesaj', 'canli' => 'b_canli',
        'video' => 'b_video', 'yorum' => 'b_yorum',
    );
    if (isset($anahtarlar[$tur])) return !empty($t[$anahtarlar[$tur]]);
    return true;
}
/**
 * Tercihe uygun bildirim gönderir. $tur: arkadas|mesaj|canli|video|yorum|diger
 */
function rb_bildir($kime, $metin, $baglanti = '', $tur = 'diger') {
    $kime = (int) $kime;
    if (!$kime || $kime === get_current_user_id() && in_array($tur, array('arkadas', 'mesaj'), true)) return;
    if ($tur !== 'diger' && !rb_bildirim_izinli($kime, $tur)) return;
    if (function_exists('rb_bildirim_ekle')) rb_bildirim_ekle($kime, $metin, $baglanti);
}
/** Kimler bu üyeye arkadaş isteği / mesaj / takip gönderebilir? */
function rb_kim_ekleyebilir($hedef, $gonderen, $alan) {
    // $alan: 'arkadas_kim' | 'mesaj_kim' | 'takip_kim'
    if (function_exists('rb_engelli_mi') && rb_engelli_mi($hedef, $gonderen)) return false;   // engel: istek, mesaj, takip yok
    $t = rb_tercihler((int) $hedef);
    $kim = $t[$alan] ?? 'herkes';
    // Arkadaşlık isteği: "yalnızca arkadaşlar" mantıksız (arkadaş olmadan istek atılamaz).
    // Eski kayıtlı 'arkadaslar' değeri de herkes gibi davranır; yalnızca 'kimse' engeller.
    if ($alan === 'arkadas_kim' && $kim === 'arkadaslar') $kim = 'herkes';
    if ($kim === 'herkes') return true;
    if ($kim === 'kimse') return false;
    // arkadaslar: yalnızca karşılıklı arkadaşlar
    $ark = function_exists('rb_arkadaslar') ? rb_arkadaslar((int) $hedef) : array();
    return in_array((int) $gonderen, array_map('intval', $ark), true);
}

/* --------------------------------------------------------------- Tercih kaydetme */
add_action('wp_ajax_rb_tercih_kaydet', 'rb_ajax_tercih_kaydet');
function rb_ajax_tercih_kaydet() {
    rb_nonce_dogrula();
    $uid = get_current_user_id();
    if (!$uid) wp_send_json_error(array('mesaj' => 'Giriş yapmalısın.'));
    $izinli = array('b_arkadas', 'b_mesaj', 'b_canli', 'b_video', 'b_yorum', 'b_ses', 'veri_tasarruf');
    $t = rb_tercihler($uid);
    foreach ($izinli as $k) {
        if (isset($_POST[$k])) $t[$k] = !empty($_POST[$k]) ? 1 : 0;
    }
    foreach (array('arkadas_kim', 'mesaj_kim', 'takip_kim') as $k) {
        if (isset($_POST[$k])) {
            $v = sanitize_text_field($_POST[$k]);
            if (in_array($v, array('herkes', 'arkadaslar', 'kimse'), true)) $t[$k] = $v;
        }
    }
    update_user_meta($uid, 'rb_tercihler', $t);
    wp_send_json_success(array('mesaj' => 'Ayarların kaydedildi.', 'tercihler' => $t, 'veri_tasarruf' => !empty($t['veri_tasarruf'])));
}

/* --------------------------------------------------------------- Takip sistemi */
function rb_takip_ediyor_mu($a, $b) {
    $liste = (array) get_user_meta((int) $a, 'rb_takip', true);
    return in_array((int) $b, array_map('intval', $liste), true);
}
function rb_takipciler($user_id) {
    $ids = get_users(array('meta_key' => 'rb_takip', 'fields' => 'ID', 'number' => -1));
    $sonuc = array();
    foreach ((array) $ids as $id) {
        if (rb_takip_ediyor_mu((int) $id, (int) $user_id)) $sonuc[] = (int) $id;
    }
    return $sonuc;
}
add_action('wp_ajax_rb_takip', 'rb_ajax_takip');
function rb_ajax_takip() {
    rb_nonce_dogrula();
    $me = get_current_user_id();
    $diger = rb_kullanici_id_bul($_POST['user_id'] ?? ($_POST['kullanici'] ?? ''));
    if (!$me || !$diger || $diger === $me) wp_send_json_error(array('mesaj' => 'Geçersiz üye.'));
    $u = get_userdata($diger);
    if (!$u) wp_send_json_error(array('mesaj' => 'Üye bulunamadı.'));
    if (!rb_kim_ekleyebilir($diger, $me, 'takip_kim')) {
        wp_send_json_error(array('mesaj' => 'Bu üye takip isteğini kapatmış.'));
    }
    $liste = array_map('intval', (array) get_user_meta($me, 'rb_takip', true));
    if (in_array($diger, $liste, true)) {
        update_user_meta($me, 'rb_takip', array_values(array_diff($liste, array($diger))));
        wp_send_json_success(array('takip' => false, 'mesaj' => 'Takipten çıkıldı.'));
    }
    $liste[] = $diger;
    update_user_meta($me, 'rb_takip', $liste);
    $ben = get_userdata($me);
    rb_bildir($diger, ($ben ? $ben->user_login : 'Bir üye') . ' seni takip etmeye başladı.', rb_sayfa_url('bildirim'), 'arkadas');
    wp_send_json_success(array('takip' => true, 'mesaj' => 'Takip etmeye başladın.'));
}

/* --------------------------------------------------------------- Kullanıcı adıyla arkadaş ekleme */
add_action('wp_ajax_rb_arkadas_ara', 'rb_ajax_arkadas_ara');
function rb_ajax_arkadas_ara() {
    rb_nonce_dogrula();
    $me = get_current_user_id();
    if (!$me) wp_send_json_error(array('mesaj' => 'Giriş yapmalısın.'));
    $sorgu = trim(sanitize_text_field($_POST['kullanici'] ?? ''));
    if ($sorgu === '') wp_send_json_error(array('mesaj' => 'Kullanıcı adı yaz.'));
    $u = get_user_by('login', $sorgu);
    if (!$u) $u = get_user_by('email', $sorgu);
    if (!$u) {
        $adaylar = get_users(array('search' => '*' . $sorgu . '*', 'number' => 5));
        if ($adaylar) $u = $adaylar[0];
    }
    if (!$u || (int) $u->ID === $me) wp_send_json_error(array('mesaj' => 'Üye bulunamadı.'));
    if (!rb_kim_ekleyebilir((int) $u->ID, $me, 'arkadas_kim')) {
        wp_send_json_error(array('mesaj' => 'Bu üye arkadaşlık isteğini kapatmış.'));
    }
    $istekler = array_map('intval', (array) get_user_meta((int) $u->ID, 'rb_arkadas_istekleri', true));
    if (!in_array($me, $istekler, true)) $istekler[] = $me;
    update_user_meta((int) $u->ID, 'rb_arkadas_istekleri', $istekler);
    $ben = get_userdata($me);
    rb_bildir((int) $u->ID, ($ben ? $ben->user_login : 'Bir üye') . ' seni arkadaş olarak eklemek istiyor.', rb_sayfa_url('bildirim'), 'arkadas');
    wp_send_json_success(array('mesaj' => 'Arkadaşlık isteği ' . $u->user_login . ' kullanıcısına gönderildi.'));
}

/* --------------------------------------------------------------- Yorum bildirimi */
