<?php
if (!defined('ABSPATH')) exit;

add_action('init', function () {
    if (get_option('rb_db_v') === '3') return;
    global $wpdb;
    require_once ABSPATH.'wp-admin/includes/upgrade.php';
    $c = $wpdb->get_charset_collate();
    dbDelta('CREATE TABLE '.rb_t('mesaj')." (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  oda varchar(60) NOT NULL DEFAULT '',
  user_id bigint(20) unsigned NOT NULL,
  hedef bigint(20) unsigned NOT NULL DEFAULT 0,
  yanit bigint(20) unsigned NOT NULL DEFAULT 0,
  metin text NOT NULL,
  zaman int(10) unsigned NOT NULL,
  duzenlendi int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  KEY oda (oda,id),
  KEY hedef (hedef,user_id,id)
) $c;");
    dbDelta('CREATE TABLE '.rb_t('ceza')." (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL,
  veren bigint(20) unsigned NOT NULL,
  affeden bigint(20) unsigned NOT NULL DEFAULT 0,
  tur varchar(10) NOT NULL,
  sebep varchar(200) NOT NULL DEFAULT '',
  ip varchar(45) NOT NULL DEFAULT '',
  durum varchar(10) NOT NULL DEFAULT 'aktif',
  basla int(10) unsigned NOT NULL,
  bitis int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  KEY kisi (user_id,durum),
  KEY ip (ip)
) $c;");
    dbDelta('CREATE TABLE '.rb_t('kayit')." (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  yapan bigint(20) unsigned NOT NULL,
  hedef bigint(20) unsigned NOT NULL DEFAULT 0,
  islem varchar(60) NOT NULL,
  detay varchar(250) NOT NULL DEFAULT '',
  zaman int(10) unsigned NOT NULL,
  PRIMARY KEY  (id),
  KEY yapan (yapan)
) $c;");
    update_option('rb_db_v', '3');
});

function rb_odalar() {
    $s = get_theme_mod('rb_odalar') ?: 'Genel, Canlı Yayın, Oyun, Müzik';
    $o = [];
    foreach (explode(',', $s) as $ad) {
        $ad = trim($ad);
        if ($ad !== '') $o[sanitize_title($ad)] = $ad;
    }
    return $o ?: ['genel' => 'Genel'];
}
function rb_oda_ayar($oda) {
    $a = get_option('rb_oda_ayar', []);
    return array_merge(['yavas' => 0, 'kilit' => 0, 'duyuru' => ''], isset($a[$oda]) ? $a[$oda] : []);
}

function rb_engelli($id) { return (bool) rb_ceza_aktif($id, ['yasak', 'at']); }
function rb_onayli($id) {
    if (!$id) return false;
    if (rb_rutbe($id) === 4) return true;
    return get_user_meta($id, 'rb_onay', true) === '1' && !rb_engelli($id) && !rb_ip_yasakli();
}
add_action('user_register', function ($id) { add_user_meta($id, 'rb_onay', '0', true); });
add_action('delete_user', function ($id) {
    global $wpdb;
    $t = rb_t('mesaj');
    $wpdb->query($wpdb->prepare("DELETE FROM $t WHERE user_id=%d OR hedef=%d", $id, $id));
    $wpdb->delete(rb_t('ceza'), ['user_id' => $id]);
});

function rb_liste($uid, $anahtar) {
    $v = get_user_meta($uid, $anahtar, true);
    return is_array($v) ? array_values(array_unique(array_map('intval', $v))) : [];
}
function rb_liste_degistir($uid, $anahtar, $kisi, $ekle) {
    $l = array_diff(rb_liste($uid, $anahtar), [$kisi]);
    if ($ekle) $l[] = $kisi;
    update_user_meta($uid, $anahtar, array_values($l));
}
function rb_kisi($id) {
    static $c = [];
    if (isset($c[$id])) return $c[$id];
    $u = get_userdata($id);
    if (!$u) return null;
    $yt = get_user_meta($id, 'rb_yt_rol', true);
    return $c[$id] = [
        'id' => (int) $id,
        'ad' => $u->display_name,
        'bio' => mb_substr((string) get_user_meta($id, 'rb_bio', true), 0, 240),
        'foto' => rb_foto($id),
        'rutbe' => rb_rutbe($id),
        'rol' => $yt && $yt !== 'abone' ? RB_YT_ROL[$yt] : '',
        'aktif' => (int) get_user_meta($id, 'rb_son', true) > time() - 30,
    ];
}
function rb_kisiler($ids) { return array_values(array_filter(array_map('rb_kisi', $ids))); }

add_action('rest_api_init', function () {
    $uye = function () { return is_user_logged_in() && rb_onayli(get_current_user_id()); };
    $yol = ['akis' => ['GET', 'rb_api_akis'], 'mesaj' => ['POST', 'rb_api_yaz'], 'ara' => ['GET', 'rb_api_ara'], 'duzenle' => ['POST', 'rb_api_duzenle'], 'sabitle' => ['POST', 'rb_api_sabitle'], 'arkadas' => ['POST', 'rb_api_arkadas'], 'yonet' => ['POST', 'rb_api_yonet'], 'sikayet' => ['POST', 'rb_api_sikayet'], 'yoksay' => ['POST', 'rb_api_yoksay']];
    foreach ($yol as $ad => $v) register_rest_route('rb/v1', '/'.$ad, ['methods' => $v[0], 'callback' => $v[1], 'permission_callback' => $uye]);
    register_rest_route('rb/v1', '/sil/(?P<id>\d+)', ['methods' => 'POST', 'callback' => 'rb_api_sil', 'permission_callback' => $uye]);
});

function rb_api_akis(WP_REST_Request $q) {
    global $wpdb;
    $t = rb_t('mesaj');
    $ben = get_current_user_id();
    update_user_meta($ben, 'rb_son', time());
    update_user_meta($ben, 'rb_ip', rb_ip());
    $son = absint($q['son']);
    $ozel = absint($q['ozel']);
    $oda = sanitize_title((string) $q['oda']);
    if (!isset(rb_odalar()[$oda])) $oda = array_key_first(rb_odalar());
    $kosul = $ozel
        ? $wpdb->prepare('((user_id=%d AND hedef=%d) OR (user_id=%d AND hedef=%d))', $ben, $ozel, $ozel, $ben)
        : $wpdb->prepare('hedef=0 AND oda=%s', $oda);
    if (!empty($q['bos'])) $kosul = '1=0';
    $satirlar = $son
        ? $wpdb->get_results($wpdb->prepare("SELECT * FROM $t WHERE $kosul AND id>%d ORDER BY id ASC LIMIT 100", $son))
        : array_reverse($wpdb->get_results("SELECT * FROM $t WHERE $kosul ORDER BY id DESC LIMIT 60"));

    $yoksay = rb_liste($ben, 'rb_yoksay');
    $mesajlar = [];
    foreach ($satirlar as $m) {
        $k = rb_kisi($m->user_id);
        if (!$k) continue;
        $x = ['id' => (int) $m->id, 'kim' => $k, 'metin' => $m->metin, 'zaman' => (int) $m->zaman, 'gizli' => in_array($k['id'], $yoksay, true)];
        if ($m->yanit) {
            $y = $wpdb->get_row($wpdb->prepare("SELECT user_id, metin FROM $t WHERE id=%d AND $kosul", $m->yanit));
            if ($y && ($yk = rb_kisi($y->user_id))) $x['yanit'] = ['ad' => $yk['ad'], 'metin' => mb_substr($y->metin, 0, 90)];
        }
        $x['duzenlendi'] = !empty($m->duzenlendi);
        $mesajlar[] = $x;
    }
    $aktif = get_users(['meta_key' => 'rb_son', 'meta_value' => time() - 30, 'meta_compare' => '>', 'meta_type' => 'NUMERIC', 'fields' => 'ID', 'number' => 100]);
    $yeni = [];
    foreach ($wpdb->get_results($wpdb->prepare("SELECT user_id, MAX(id) AS son FROM $t WHERE hedef=%d GROUP BY user_id", $ben)) as $r) {
        if (in_array((int) $r->user_id, $yoksay, true)) continue;
        $k = rb_kisi($r->user_id);
        if ($k) $yeni[] = $k + ['son' => (int) $r->son];
    }
    $ceza = rb_ceza_aktif($ben, ['sustur']);
    $uyari = rb_ceza_aktif($ben, ['uyari']);
    $uyeler = get_users(['fields' => 'ID', 'number' => 300, 'meta_query' => [['key' => 'rb_onay', 'value' => '1']]]);
    $uyeler = array_unique(array_merge(get_users(['role' => 'administrator', 'fields' => 'ID']), $uyeler));
    $liste = array_values(array_filter(rb_kisiler($uyeler), function ($k) { return !rb_engelli($k['id']); }));
    usort($liste, function ($a, $b) { return [$b['rutbe'], $b['aktif'], $a['ad']] <=> [$a['rutbe'], $a['aktif'], $b['ad']]; });
    return [
        'uyeler' => $liste,
        'mesajlar' => $mesajlar,
        'silinen' => array_values((array) get_option('rb_silinen', [])),
        'aktifler' => rb_kisiler($aktif),
        'arkadaslar' => rb_kisiler(rb_liste($ben, 'rb_arkadas')),
        'istekler' => rb_kisiler(rb_liste($ben, 'rb_istek')),
        'ozeller' => $yeni,
        'yoksay' => $yoksay,
        'oda' => rb_oda_ayar($oda),
        'susturma' => $ceza ? ['bitis' => (int) $ceza->bitis, 'sebep' => $ceza->sebep] : null,
        'uyari' => $uyari ? ['id' => (int) $uyari->id, 'sebep' => $uyari->sebep] : null,
        'sabit' => rb_sabit_mesaj($ozel ? 0 : $oda),
    ];
}

function rb_sabit_mesaj($oda) {
    if (!$oda) return null;
    global $wpdb;
    $id = absint(get_option('rb_sabit_'.$oda, 0));
    if (!$id) return null;
    $m = $wpdb->get_row($wpdb->prepare('SELECT id,user_id,metin,zaman FROM '.rb_t('mesaj').' WHERE id=%d AND hedef=0 AND oda=%s', $id, $oda));
    if (!$m) return null;
    $u = get_userdata($m->user_id);
    return ['id' => (int) $m->id, 'ad' => $u ? $u->display_name : 'Üye', 'metin' => mb_substr($m->metin, 0, 180)];
}

function rb_api_ara(WP_REST_Request $q) {
    global $wpdb;
    $ben = get_current_user_id();
    $aranan = trim(sanitize_text_field((string) $q['q']));
    if (mb_strlen($aranan) < 2) return rb_hata('Arama için en az 2 karakter yaz.', 400);
    $oda = sanitize_title((string) $q['oda']);
    $ozel = absint($q['ozel']);
    $like = '%'.$wpdb->esc_like($aranan).'%';
    if ($ozel) {
        if ($ozel === $ben || !rb_onayli($ozel)) return rb_hata('Özel sohbet bulunamadı.', 404);
        $where = $wpdb->prepare('((user_id=%d AND hedef=%d) OR (user_id=%d AND hedef=%d))', $ben, $ozel, $ozel, $ben);
    } else {
        if (!isset(rb_odalar()[$oda])) return rb_hata('Oda bulunamadı.', 404);
        $where = $wpdb->prepare('hedef=0 AND oda=%s', $oda);
    }
    $rows = $wpdb->get_results($wpdb->prepare('SELECT id,user_id,metin,zaman FROM '.rb_t('mesaj').' WHERE '.$where.' AND metin LIKE %s ORDER BY id DESC LIMIT 30', $like));
    $out = [];
    foreach ($rows as $m) {
        $u = get_userdata($m->user_id);
        $out[] = ['id' => (int) $m->id, 'ad' => $u ? $u->display_name : 'Üye', 'metin' => mb_substr($m->metin, 0, 180), 'zaman' => (int) $m->zaman];
    }
    return ['sonuclar' => $out];
}

function rb_api_duzenle(WP_REST_Request $q) {
    global $wpdb;
    $ben = get_current_user_id();
    $id = absint($q['id']);
    $metin = rb_temizle_metin($q['metin']);
    if (!$id || $metin === '') return rb_hata('Mesaj ve metin gerekli.', 400);
    $t = rb_t('mesaj');
    $m = $wpdb->get_row($wpdb->prepare("SELECT * FROM $t WHERE id=%d", $id));
    if (!$m || (int) $m->user_id !== $ben) return rb_hata('Yalnızca kendi mesajını düzenleyebilirsin.', 403);
    if (time() - (int) $m->zaman > 900) return rb_hata('Mesaj düzenleme süresi 15 dakika ile sınırlı.', 403);
    $wpdb->update($t, ['metin' => $metin, 'duzenlendi' => time()], ['id' => $id]);
    return ['ok' => true, 'metin' => $metin, 'duzenlendi' => true];
}

function rb_api_sabitle(WP_REST_Request $q) {
    $ben = get_current_user_id();
    if (!rb_yetki($ben, 'sil')) return rb_hata('Bu işlem için yetkin yok.', 403);
    $oda = sanitize_title((string) $q['oda']);
    $id = absint($q['id']);
    if (!isset(rb_odalar()[$oda])) return rb_hata('Oda bulunamadı.', 400);
    if ($id) {
        global $wpdb;
        $m = $wpdb->get_row($wpdb->prepare('SELECT id FROM '.rb_t('mesaj').' WHERE id=%d AND hedef=0 AND oda=%s', $id, $oda));
        if (!$m) return rb_hata('Sabitlenecek mesaj bulunamadı.', 404);
    }
    update_option('rb_sabit_'.$oda, $id, false);
    return ['ok' => true, 'sabit' => $id];
}

function rb_temizle_metin($m) {
    $m = trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', wp_check_invalid_utf8((string) $m)));
    return mb_substr($m, 0, 500);
}

function rb_api_yaz(WP_REST_Request $q) {
    global $wpdb;
    $ben = get_current_user_id();
    $metin = rb_temizle_metin($q['metin']);
    if ($metin === '') return rb_hata('Boş mesaj.', 400);
    if (rb_ceza_aktif($ben, ['sustur'])) return rb_hata('Susturuldun, şu an yazamazsın.');
    foreach (array_filter(array_map('trim', explode(',', (string) get_theme_mod('rb_yasak_kelime')))) as $k) {
        $metin = preg_replace('/(?<![\p{L}\p{N}])'.preg_quote($k, '/').'(?![\p{L}\p{N}])/iu', '***', $metin);
    }
    $hedef = absint($q['ozel']);
    $oda = '';
    $bekle = 1;
    if ($hedef) {
        if ($hedef === $ben || !rb_onayli($hedef) || in_array($ben, rb_liste($hedef, 'rb_yoksay'), true)) return rb_hata('Bu kişiye yazılamaz.', 400);
    } else {
        $oda = sanitize_title((string) $q['oda']);
        if (!isset(rb_odalar()[$oda])) return rb_hata('Oda bulunamadı.', 400);
        $a = rb_oda_ayar($oda);
        if (rb_rutbe($ben) < 2) {
            if ($a['kilit']) return rb_hata('Bu oda şu an yalnızca yetkililere açık.');
            $bekle = max(1, (int) $a['yavas']);
        }
    }
    $fark = microtime(true) - (float) get_user_meta($ben, 'rb_hiz', true);
    if ($fark < $bekle) return rb_hata($bekle > 1 ? 'Yavaş mod: '.ceil($bekle - $fark).' sn bekle.' : 'Biraz yavaş yaz.', 429);
    update_user_meta($ben, 'rb_hiz', microtime(true));
    $wpdb->insert(rb_t('mesaj'), ['oda' => $oda, 'user_id' => $ben, 'hedef' => $hedef, 'yanit' => absint($q['yanit']), 'metin' => $metin, 'zaman' => time()]);
    return ['id' => (int) $wpdb->insert_id];
}

function rb_silindi(array $ids) {
    update_option('rb_silinen', array_slice(array_merge((array) get_option('rb_silinen', []), $ids), -200), false);
}
function rb_api_sil(WP_REST_Request $q) {
    global $wpdb;
    $t = rb_t('mesaj');
    $ben = get_current_user_id();
    $m = $wpdb->get_row($wpdb->prepare("SELECT * FROM $t WHERE id=%d", absint($q['id'])));
    if (!$m) return rb_hata('Mesaj yok.', 404);
    if ((int) $m->user_id !== $ben) {
        if ($m->hedef || !rb_yetki($ben, 'sil') || rb_rutbe($m->user_id) >= rb_rutbe($ben)) return rb_hata('Yetkin yok.');
        rb_kayit($ben, 'Mesaj sildi', $m->user_id, $m->metin);
    }
    $wpdb->delete($t, ['id' => $m->id]);
    rb_silindi([(int) $m->id]);
    return ['ok' => true];
}

function rb_api_sikayet(WP_REST_Request $q) {
    global $wpdb;
    $t = rb_t('mesaj');
    $ben = get_current_user_id();
    $m = $wpdb->get_row($wpdb->prepare("SELECT * FROM $t WHERE id=%d AND (hedef=0 OR hedef=%d)", absint($q['id']), $ben));
    if (!$m || (int) $m->user_id === $ben) return rb_hata('Şikayet edilemez.', 400);
    $s = (array) get_option('rb_sikayet', []);
    $s[$m->id.'-'.$ben] = ['eden' => $ben, 'kim' => (int) $m->user_id, 'mesaj' => (int) $m->id, 'metin' => $m->metin, 'zaman' => time()];
    update_option('rb_sikayet', array_slice($s, -100, null, true), false);
    return ['ok' => true];
}

function rb_api_yoksay(WP_REST_Request $q) {
    $ben = get_current_user_id();
    $kisi = absint($q['id']);
    if (!$kisi || $kisi === $ben || rb_rutbe($kisi) >= 2) return rb_hata('Yetkililer yok sayılamaz.', 400);
    rb_liste_degistir($ben, 'rb_yoksay', $kisi, !in_array($kisi, rb_liste($ben, 'rb_yoksay'), true));
    return ['ok' => true];
}

function rb_api_arkadas(WP_REST_Request $q) {
    $ben = get_current_user_id();
    $kisi = absint($q['id']);
    if (!$kisi || $kisi === $ben || !rb_onayli($kisi)) return rb_hata('Kişi bulunamadı.', 400);
    $islem = (string) $q['islem'];
    $bana_istek = in_array($kisi, rb_liste($ben, 'rb_istek'), true);
    if ($islem === 'iste' && !in_array($kisi, rb_liste($ben, 'rb_arkadas'), true)) {
        if ($bana_istek) $islem = 'kabul';
        elseif (!in_array($ben, rb_liste($kisi, 'rb_yoksay'), true)) rb_liste_degistir($kisi, 'rb_istek', $ben, true);
    }
    if ($islem === 'kabul' && $bana_istek) {
        rb_liste_degistir($ben, 'rb_arkadas', $kisi, true);
        rb_liste_degistir($kisi, 'rb_arkadas', $ben, true);
        rb_liste_degistir($ben, 'rb_istek', $kisi, false);
    }
    if ($islem === 'sil') {
        rb_liste_degistir($ben, 'rb_arkadas', $kisi, false);
        rb_liste_degistir($kisi, 'rb_arkadas', $ben, false);
        rb_liste_degistir($ben, 'rb_istek', $kisi, false);
    }
    return ['ok' => true];
}

function rb_api_yonet(WP_REST_Request $q) {
    $r = rb_ceza_ver(get_current_user_id(), absint($q['id']), (string) $q['islem'], absint($q['dk']), sanitize_text_field((string) $q['sebep']));
    return is_wp_error($r) ? $r : ['ok' => true];
}

add_filter('manage_users_columns', function ($c) { $c['rb_durum'] = 'Sohbet'; return $c; });
add_filter('manage_users_custom_column', function ($v, $c, $id) {
    if ($c !== 'rb_durum') return $v;
    $d = rb_engelli($id) ? 'Yasaklı' : (rb_onayli($id) ? 'Onaylı' : 'Bekliyor');
    return esc_html(RB_RUTBE[rb_rutbe($id)].' · '.$d);
}, 10, 3);

/* Sohbet kutusu: tam sayfada ve canlı yayın sayfasında kullanılır. */
function rb_sohbet_kutusu($tam = true, $mod = 'oda') {
    $odalar = rb_odalar();
    $ilk = $tam ? array_key_first($odalar) : (isset($odalar['canli-yayin']) ? 'canli-yayin' : array_key_first($odalar));
    $ben = get_current_user_id();
    $y = [];
    foreach (array_keys(RB_YETKILER) as $k) if (rb_yetki($ben, $k)) $y[] = $k;
    wp_enqueue_script('rb-sohbet');
    wp_localize_script('rb-sohbet', 'RB_SOHBET', [
        /* Sorgu biçimi: sunucuda yönlendirme kapalı olsa da çalışır. */
        'api' => esc_url_raw(add_query_arg('rest_route', '/rb/v1/', home_url('/'))),
        'nonce' => wp_create_nonce('wp_rest'),
        'ben' => $ben,
        'ad' => wp_get_current_user()->display_name,
        'rutbe' => rb_rutbe($ben),
        'yetkiler' => $y,
        'odalar' => $odalar,
        'oda' => $ilk,
        'mod' => $mod,
        'mesajUrl' => esc_url_raw(rb_url('mesajlar')),
        'kisi' => $mod === 'ozel' ? absint($_GET['kisi'] ?? 0) : 0,
        'tercih' => (array) get_user_meta($ben, 'rb_bildirim_tercih', true),
    ]);
    include get_template_directory().'/views/sohbet-kutusu.php';
}
