<?php
if (!defined('ABSPATH')) exit;

/* Rütbe: 4 yönetici (site sahibi), 3 moderatör, 2 moderatör asistanı, 1 üye */
const RB_RUTBE = [4 => 'Yönetici', 3 => 'Moderatör', 2 => 'Asistan', 1 => 'Üye'];
const RB_YETKILER = ['onay' => 'Üye onaylama', 'sil' => 'Mesaj silme ve şikayetler', 'sustur' => 'Uyarma ve susturma', 'at' => 'Sohbetten atma', 'yasak' => 'Yasaklama', 'af' => 'Af ve indirim'];
const RB_WEB_ROL = ['subscriber' => 'Abone', 'author' => 'İçerik sağlayıcı', 'editor' => 'Editör'];
const RB_YT_ROL = ['abone' => 'Abone', 'icerik' => 'İçerik sağlayıcı', 'editor' => 'Editör'];
const RB_CEZA = ['uyari' => 'Uyarı', 'sustur' => 'Susturma', 'at' => 'Atma', 'yasak' => 'Yasak', 'ip' => 'IP yasağı'];

function rb_t($ad) { global $wpdb; return $wpdb->prefix.'rb_'.$ad; }

function rb_rutbe($id) {
    if (!$id) return 0;
    if (user_can($id, 'manage_options')) return 4;
    $r = get_user_meta($id, 'rb_rutbe', true);
    return $r === 'mod' ? 3 : ($r === 'asistan' ? 2 : 1);
}
function rb_yetki($id, $yetki) {
    $r = rb_rutbe($id);
    if ($r >= 3) return !rb_ceza_aktif($id, ['yasak', 'at']);
    return $r === 2 && !rb_ceza_aktif($id, ['yasak', 'at', 'sustur']) && in_array($yetki, (array) get_user_meta($id, 'rb_yetkiler', true), true);
}
function rb_hata($m, $kod = 403) { return new WP_Error('rb', $m, ['status' => $kod]); }

function rb_kayit($yapan, $islem, $hedef = 0, $detay = '') {
    global $wpdb;
    $wpdb->insert(rb_t('kayit'), ['yapan' => $yapan, 'islem' => $islem, 'hedef' => $hedef, 'detay' => mb_substr($detay, 0, 250), 'zaman' => time()]);
}

function rb_ip() {
    $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '';
}
function rb_ip_yasakli() {
    global $wpdb;
    $t = rb_t('ceza');
    return (bool) $wpdb->get_var($wpdb->prepare("SELECT id FROM $t WHERE tur='ip' AND ip=%s AND durum='aktif' AND (bitis=0 OR bitis>%d) LIMIT 1", rb_ip(), time()));
}
function rb_ceza_aktif($id, array $turler) {
    global $wpdb;
    $t = rb_t('ceza');
    $in = "'".implode("','", array_map('esc_sql', $turler))."'";
    return $wpdb->get_row($wpdb->prepare("SELECT * FROM $t WHERE user_id=%d AND tur IN ($in) AND durum='aktif' AND (bitis=0 OR bitis>%d) ORDER BY bitis=0 DESC, bitis DESC LIMIT 1", $id, time()));
}

/* $dk: dakika, 0 = süresiz. */
function rb_ceza_ver($yapan, $hedef, $tur, $dk, $sebep) {
    global $wpdb;
    if (!isset(RB_CEZA[$tur])) return rb_hata('Bilinmeyen ceza.', 400);
    $gerek = ['uyari' => 'sustur', 'sustur' => 'sustur', 'at' => 'at', 'yasak' => 'yasak', 'ip' => 'yasak'][$tur];
    if (!rb_yetki($yapan, $gerek) || ($tur === 'ip' && rb_rutbe($yapan) < 3)) return rb_hata('Bu işlem için yetkin yok.');
    if (!get_userdata($hedef) || rb_rutbe($hedef) >= rb_rutbe($yapan)) return rb_hata('Aynı veya üst rütbeye ceza verilemez.');
    $ip = '';
    if ($tur === 'ip') {
        $ip = (string) get_user_meta($hedef, 'rb_ip', true);
        if (!$ip) return rb_hata('Bu üyenin kayıtlı IP adresi yok.', 400);
        if ($ip === rb_ip()) return rb_hata('Bu IP seninkiyle aynı; yasaklanırsa herkes etkilenebilir.', 400);
    }
    $dk = max(0, min(525600, (int) $dk));
    if ($tur === 'at') $dk = 5;
    if ($tur === 'uyari') $dk = 1440;
    $wpdb->insert(rb_t('ceza'), ['user_id' => $hedef, 'veren' => $yapan, 'tur' => $tur, 'sebep' => mb_substr($sebep, 0, 200), 'basla' => time(), 'bitis' => $dk ? time() + $dk * 60 : 0, 'ip' => $ip, 'durum' => 'aktif']);
    rb_kayit($yapan, RB_CEZA[$tur].' verdi', $hedef, ($dk ? $dk.' dk' : 'süresiz').($sebep ? ' · '.$sebep : ''));
    return true;
}

/* $yeni_dk = 0: tam af. > 0: kalan süreyi indirir. */
function rb_af($yapan, $ceza_id, $yeni_dk = 0) {
    global $wpdb;
    $t = rb_t('ceza');
    $c = $wpdb->get_row($wpdb->prepare("SELECT * FROM $t WHERE id=%d AND durum='aktif'", $ceza_id));
    if (!$c) return rb_hata('Aktif ceza bulunamadı.', 404);
    $r = rb_rutbe($yapan);
    if (!rb_yetki($yapan, 'af') || (int) $c->user_id === (int) $yapan) return rb_hata('Bu cezayı affedemezsin.');
    if ($r < 4 && (rb_rutbe($c->veren) > $r || rb_rutbe($c->user_id) >= $r || ($c->tur === 'ip' && $r < 3))) return rb_hata('Üst rütbenin verdiği cezaya dokunamazsın.');
    if ($yeni_dk > 0) {
        $yeni = time() + (int) $yeni_dk * 60;
        if ($c->bitis && $yeni >= $c->bitis) return rb_hata('Yeni süre kalan süreden kısa olmalı.', 400);
        $wpdb->update($t, ['bitis' => $yeni], ['id' => $c->id]);
        rb_kayit($yapan, 'İndirim yaptı', $c->user_id, RB_CEZA[$c->tur].' → '.(int) $yeni_dk.' dk');
    } else {
        $wpdb->update($t, ['durum' => 'af', 'affeden' => $yapan], ['id' => $c->id]);
        rb_kayit($yapan, 'Affetti', $c->user_id, RB_CEZA[$c->tur]);
    }
    return true;
}

function rb_asistanlar($mod) {
    return array_map('intval', get_users(['meta_key' => 'rb_amiri', 'meta_value' => $mod, 'fields' => 'ID']));
}
function rb_asistan_sil($id) {
    delete_user_meta($id, 'rb_rutbe'); delete_user_meta($id, 'rb_amiri'); delete_user_meta($id, 'rb_yetkiler');
}

/* Yalnızca yönetici moderatör atar. */
function rb_mod_ata($yapan, $hedef, $ata) {
    if (rb_rutbe($yapan) < 4) return rb_hata('Moderatörü yalnızca yönetici atar.');
    if (!get_userdata($hedef) || rb_rutbe($hedef) === 4) return rb_hata('Bu hesap değiştirilemez.', 400);
    if ($ata) {
        rb_asistan_sil($hedef);
        update_user_meta($hedef, 'rb_rutbe', 'mod');
        update_user_meta($hedef, 'rb_onay', '1');
    } else {
        foreach (rb_asistanlar($hedef) as $a) rb_asistan_sil($a);
        delete_user_meta($hedef, 'rb_rutbe');
    }
    rb_kayit($yapan, $ata ? 'Moderatör atadı' : 'Moderatörlüğü aldı', $hedef);
    return true;
}

/* Her moderatör en fazla 2 asistan atar. */
function rb_asistan_ata($yapan, $hedef, array $yetkiler, $mod = 0) {
    $r = rb_rutbe($yapan);
    if ($r < 3) return rb_hata('Asistanı moderatör veya yönetici atar.');
    $mod = ($r === 4 && $mod) ? (int) $mod : (int) $yapan;
    if ($r === 4 && rb_rutbe($mod) < 3) return rb_hata('Bağlı olacağı moderatörü seç.', 400);
    $hr = rb_rutbe($hedef);
    if (!get_userdata($hedef) || $hr >= 3) return rb_hata('Bu hesap asistan yapılamaz.', 400);
    $amir = (int) get_user_meta($hedef, 'rb_amiri', true);
    if ($hr === 2 && $r < 4 && $amir !== (int) $yapan) return rb_hata('Bu kişi başka moderatörün asistanı.');
    if (count(array_diff(rb_asistanlar($mod), [(int) $hedef])) >= 2) return rb_hata('Bir moderatörün en fazla 2 asistanı olur.', 400);
    $yetkiler = array_values(array_intersect($yetkiler, array_keys(RB_YETKILER)));
    update_user_meta($hedef, 'rb_rutbe', 'asistan');
    update_user_meta($hedef, 'rb_amiri', $mod);
    update_user_meta($hedef, 'rb_yetkiler', $yetkiler);
    update_user_meta($hedef, 'rb_onay', '1');
    rb_kayit($yapan, 'Asistan yetkisi verdi', $hedef, implode(', ', $yetkiler));
    return true;
}
function rb_asistan_al($yapan, $hedef) {
    if (rb_rutbe($hedef) !== 2 || rb_rutbe($yapan) < 3 || (rb_rutbe($yapan) < 4 && (int) get_user_meta($hedef, 'rb_amiri', true) !== (int) $yapan)) return rb_hata('Yetkin yok.');
    rb_asistan_sil($hedef);
    rb_kayit($yapan, 'Asistanlığı aldı', $hedef);
    return true;
}

/* Web (WordPress) rolü ve YouTube bölümü rolü. Yönetici hesabına ve yönetici rolüne dokunulamaz. */
function rb_rol_ver($yapan, $hedef, $web, $yt) {
    $r = rb_rutbe($yapan);
    $u = get_userdata($hedef);
    if ($r < 3 || !rb_yetki($yapan, 'onay')) return rb_hata('Rol vermek için moderatör olmalısın.');
    if (!$u || (int) $hedef === (int) $yapan || rb_rutbe($hedef) >= $r) return rb_hata('Bu hesabın rolünü değiştiremezsin.');
    if ($web !== '' && isset(RB_WEB_ROL[$web]) && !in_array($web, $u->roles, true)) {
        if (array_diff($u->roles, ['subscriber', 'contributor', 'author', 'editor'])) return rb_hata('Bu hesabın özel bir WordPress rolü var; panelden değiştir.');
        $u->set_role($web);
        rb_kayit($yapan, 'Web rolü verdi', $hedef, RB_WEB_ROL[$web]);
    }
    if (isset(RB_YT_ROL[$yt]) && $yt !== (get_user_meta($hedef, 'rb_yt_rol', true) ?: 'abone')) {
        update_user_meta($hedef, 'rb_yt_rol', $yt);
        rb_kayit($yapan, 'YouTube rolü verdi', $hedef, RB_YT_ROL[$yt]);
    }
    return true;
}
function rb_yt_yonetebilir($id) {
    return $id && !rb_ceza_aktif($id, ['yasak', 'at', 'sustur']) && (rb_rutbe($id) >= 3 || in_array(get_user_meta($id, 'rb_yt_rol', true), ['editor', 'icerik'], true));
}

function rb_uyelik($yapan, $hedef, $onay) {
    if (!rb_yetki($yapan, 'onay') || !get_userdata($hedef) || rb_rutbe($hedef) >= rb_rutbe($yapan)) return rb_hata('Yetkin yok.');
    update_user_meta($hedef, 'rb_onay', $onay ? '1' : 'red');
    rb_kayit($yapan, $onay ? 'Üyeliği onayladı' : 'Üyeliği reddetti', $hedef);
    return true;
}

/* IP yasaklıysa yeni üyelik açılamaz. */
add_filter('registration_errors', function ($e) {
    if (rb_ip_yasakli()) $e->add('rb_ip', 'Bu bağlantıdan üyelik açılamıyor.');
    return $e;
});
