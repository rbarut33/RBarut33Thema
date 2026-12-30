<?php
if (!defined('ABSPATH')) exit;

add_action('init', function () {
    if (get_option('rb_db_v') === '2') return;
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
    update_option('rb_db_v', '2');
});

function rb_odalar() {
    /* Panelden kaydedilen liste; anahtar sabit kalır, ad değişse de mesajlar kaybolmaz. */
    $k = get_option('rb_oda_liste');
    if (is_array($k) && $k) return $k;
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
    /* Üye olan hemen katılır; yalnızca yetkilinin reddettiği, yasakladığı veya attığı giremez. */
    return get_user_meta($id, 'rb_onay', true) !== 'red' && !rb_engelli($id) && !rb_ip_yasakli();
}
function rb_sohbet_uye_ids() {
    $ids = get_transient('rb_sohbet_uye_ids');
    if (is_array($ids)) return $ids;
    $uyeler = get_users(['fields' => 'ID', 'number' => 300, 'orderby' => 'registered', 'order' => 'DESC']);
    $yoneticiler = get_users(['role' => 'administrator', 'fields' => 'ID']);
    $ids = array_values(array_unique(array_map('intval', array_merge($yoneticiler, $uyeler))));
    set_transient('rb_sohbet_uye_ids', $ids, 30);
    return $ids;
}
add_action('user_register', function ($id) {
    add_user_meta($id, 'rb_onay', '0', true);
    delete_transient('rb_sohbet_uye_ids');
});
add_action('delete_user', function ($id) {
    global $wpdb;
    $t = rb_t('mesaj');
    $wpdb->query($wpdb->prepare("DELETE FROM $t WHERE user_id=%d OR hedef=%d", $id, $id));
    $wpdb->delete(rb_t('ceza'), ['user_id' => $id]);
    delete_transient('rb_sohbet_uye_ids');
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
function rb_durum($id) {
    $tercih = sanitize_key((string) get_user_meta($id, 'rb_durum', true));
    if ($tercih === 'offline') return 'offline';
    if ($tercih === 'dnd') return 'dnd';
    return (int) get_user_meta($id, 'rb_son', true) > time() - 30 ? 'online' : 'offline';
}
function rb_durum_html($id) {
    $durum = rb_durum($id);
    $etiket = ['online' => 'Çevrim içi', 'offline' => 'Çevrimdışı', 'dnd' => 'Rahatsız etmeyin'][$durum];
    return '<i class="rb-durum-nokta rb-durum-'.esc_attr($durum).'" role="img" aria-label="'.esc_attr($etiket).'"></i>';
}
function rb_kisi($id) {
    static $c = [];
    if (isset($c[$id])) return $c[$id];
    $u = get_userdata($id);
    if (!$u) return null;
    $yt = get_user_meta($id, 'rb_yt_rol', true);
    $durum = rb_durum($id);
    return $c[$id] = [
        'id' => (int) $id,
        'ad' => $u->display_name,
        'etiket' => $u->user_nicename,
        'foto' => rb_foto($id),
        'rutbe' => rb_rutbe($id),
        'rol' => $yt && $yt !== 'abone' ? RB_YT_ROL[$yt] : '',
        'aktif' => $durum !== 'offline',
        'durum' => $durum,
    ];
}
function rb_kisiler($ids) { return array_values(array_filter(array_map('rb_kisi', $ids))); }

add_action('rest_api_init', function () {
    $uye = function () { return is_user_logged_in() && rb_onayli(get_current_user_id()); };
    $yol = ['yukle' => ['POST', 'rb_api_yukle'], 'kisiler' => ['GET', 'rb_api_kisiler'], 'akis' => ['GET', 'rb_api_akis'], 'mesaj' => ['POST', 'rb_api_yaz'], 'konusma' => ['POST', 'rb_api_konusma'], 'arkadas' => ['POST', 'rb_api_arkadas'], 'yonet' => ['POST', 'rb_api_yonet'], 'sikayet' => ['POST', 'rb_api_sikayet'], 'durum' => ['POST', 'rb_api_durum'], 'yoksay' => ['POST', 'rb_api_yoksay']];
    foreach ($yol as $ad => $v) register_rest_route('rb/v1', '/'.$ad, ['methods' => $v[0], 'callback' => $v[1], 'permission_callback' => $uye]);
    register_rest_route('rb/v1', '/sil/(?P<id>\d+)', ['methods' => 'POST', 'callback' => 'rb_api_sil', 'permission_callback' => $uye]);
});

function rb_api_durum(WP_REST_Request $q) {
    $durum = sanitize_key((string) $q->get_param('durum'));
    if (!in_array($durum, ['oto', 'dnd', 'offline'], true)) return rb_hata('Geçersiz aktiflik durumu.', 400);
    update_user_meta(get_current_user_id(), 'rb_durum', $durum);
    return ['ok' => true, 'tercih' => $durum, 'durum' => rb_durum(get_current_user_id())];
}

function rb_api_akis(WP_REST_Request $q) {
    global $wpdb;
    $t = rb_t('mesaj');
    $ben = get_current_user_id();
    update_user_meta($ben, 'rb_son', time());
    update_user_meta($ben, 'rb_ip', rb_ip());
    $son = absint($q['son']);
    $ozel = absint($q['ozel']);
    $silinen_konusmalar = (array) get_user_meta($ben, 'rb_silinmis_konusmalar', true);
    $silme_esigi = $ozel ? absint($silinen_konusmalar[$ozel] ?? 0) : 0;
    $son = max($son, $silme_esigi);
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
    $blok = rb_blok_ilgili($ben);
    $mesajlar = [];
    foreach ($satirlar as $m) {
        $k = rb_kisi($m->user_id);
        if (!$k || in_array($k['id'], $blok, true)) continue;
        $x = ['id' => (int) $m->id, 'kim' => $k, 'metin' => $m->metin, 'zaman' => (int) $m->zaman, 'gizli' => in_array($k['id'], $yoksay, true)];
        if ($m->yanit) {
            $y = $wpdb->get_row($wpdb->prepare("SELECT user_id, metin FROM $t WHERE id=%d AND $kosul", $m->yanit));
            if ($y && ($yk = rb_kisi($y->user_id))) $x['yanit'] = ['ad' => $yk['ad'], 'metin' => mb_substr($y->metin, 0, 90)];
        }
        $mesajlar[] = $x;
    }
    $aktif = get_users(['meta_key' => 'rb_son', 'meta_value' => time() - 30, 'meta_compare' => '>', 'meta_type' => 'NUMERIC', 'fields' => 'ID', 'number' => 100]);
    $yeni = [];
    $gizliler = [];
    $gizli_ids = rb_liste($ben, 'rb_gizli_konusmalar');
    $konusmalar = $wpdb->get_results($wpdb->prepare("SELECT IF(user_id=%d, hedef, user_id) AS kisi, MAX(IF(hedef=%d, id, 0)) AS son, MAX(id) AS en_son FROM $t WHERE hedef=%d OR (user_id=%d AND hedef>0) GROUP BY kisi ORDER BY en_son DESC", $ben, $ben, $ben, $ben));
    foreach ($konusmalar as $r) {
        if (in_array((int) $r->kisi, $yoksay, true) || in_array((int) $r->kisi, $blok, true)) continue;
        if ((int) $r->en_son <= absint($silinen_konusmalar[(int) $r->kisi] ?? 0)) continue;
        $k = rb_kisi($r->kisi);
        if ($k) {
            $son_mesaj = $wpdb->get_row($wpdb->prepare("SELECT user_id, metin FROM $t WHERE id=%d", (int) $r->en_son));
            $k['son'] = (int) $r->son;
            $k['en_son'] = (int) $r->en_son;
            $k['son_gonderen_id'] = $son_mesaj ? (int) $son_mesaj->user_id : 0;
            $k['son_gonderen'] = !$son_mesaj || (int) $son_mesaj->user_id === $ben ? 'Sen' : $k['ad'];
            $k['son_metni'] = $son_mesaj ? mb_substr(wp_strip_all_tags($son_mesaj->metin), 0, 120) : '';
            $k['sira'] = $son_mesaj && (int) $son_mesaj->user_id !== $ben ? 'Sıra sende' : 'Sıra onda';
            if (in_array((int) $r->kisi, $gizli_ids, true)) $gizliler[] = $k;
            else $yeni[] = $k;
        }
    }
    $ceza = rb_ceza_aktif($ben, ['sustur']);
    $uyari = rb_ceza_aktif($ben, ['uyari']);
    $uyeler = rb_sohbet_uye_ids();
    $liste = array_values(array_filter(rb_kisiler($uyeler), function ($k) { return rb_onayli($k['id']); }));
    usort($liste, function ($a, $b) { $sirala = ['online' => 0, 'dnd' => 1, 'offline' => 2]; return [$sirala[$a['durum']] ?? 2, $a['rutbe'], $a['ad']] <=> [$sirala[$b['durum']] ?? 2, $b['rutbe'], $b['ad']]; });
    /* Görebildiğim mesajlardan sonradan düzenlenenler. */
    $duzenlenen = [];
    $d = array_keys((array) get_option('rb_duzenlenen', []));
    if ($d) foreach ($wpdb->get_results("SELECT id, metin FROM $t WHERE $kosul AND id IN (".implode(',', array_map('intval', $d)).')') as $x) $duzenlenen[] = ['id' => (int) $x->id, 'metin' => $x->metin];
    $gorunur = function ($l) use ($blok) { return array_values(array_filter($l, function ($k) use ($blok) { return !in_array($k['id'], $blok, true); })); };
    $liste = $gorunur($liste);
    return [
        'duzenlenen' => $duzenlenen,
        'uyeler' => $liste,
        'mesajlar' => $mesajlar,
        'silinen' => array_values((array) get_option('rb_silinen', [])),
        'aktifler' => $gorunur(rb_kisiler($aktif)),
        'arkadaslar' => rb_kisiler(rb_liste($ben, 'rb_arkadas')),
        'istekler' => rb_kisiler(rb_liste($ben, 'rb_istek')),
        'ozeller' => $yeni,
        'gizliler' => $gizliler,
        'yoksay' => $yoksay,
        'oda' => rb_oda_ayar($oda),
        'durum' => rb_durum($ben),
        'susturma' => $ceza ? ['bitis' => (int) $ceza->bitis, 'sebep' => $ceza->sebep] : null,
        'uyari' => $uyari ? ['id' => (int) $uyari->id, 'sebep' => $uyari->sebep] : null,
    ];
}

/* "Arkadaşa gönder" listesi: önce arkadaşlar, sonra diğer onaylı üyeler. */
function rb_api_kisiler() {
    $ben = get_current_user_id();
    $arkadas = rb_liste($ben, 'rb_arkadas');
    $blok = rb_blok_ilgili($ben);
    $ids = array_values(array_unique(array_merge($arkadas, rb_sohbet_uye_ids())));
    $liste = [];
    foreach (rb_kisiler($ids) as $k) {
        if ($k['id'] === $ben || in_array($k['id'], $blok, true) || !rb_onayli($k['id']) || in_array($ben, rb_liste($k['id'], 'rb_yoksay'), true)) continue;
        $liste[] = $k + ['arkadas' => in_array($k['id'], $arkadas, true)];
    }
    return $liste;
}

/* Özel mesaja foto, GIF, video yükleme. Ortam kütüphanesine eklenmez; adı tahmin edilemez. */
function rb_api_yukle(WP_REST_Request $q) {
    $ben = get_current_user_id();
    if (rb_ceza_aktif($ben, ['sustur'])) return rb_hata('Susturuldun, dosya gönderemezsin.');
    $f = $q->get_file_params()['dosya'] ?? null;
    if (!$f || !empty($f['error'])) return rb_hata('Dosya alınamadı; çok büyük olabilir.', 400);
    if ($f['size'] > min(8 * MB_IN_BYTES, wp_max_upload_size())) return rb_hata('Dosya en fazla '.size_format(min(8 * MB_IN_BYTES, wp_max_upload_size())).' olabilir.', 400);
    if (time() - (int) get_user_meta($ben, 'rb_yukle_son', true) < 10) return rb_hata('Biraz bekleyip tekrar yükle.', 429);
    update_user_meta($ben, 'rb_yukle_son', time());
    require_once ABSPATH.'wp-admin/includes/file.php';
    $klasor = function ($d) {
        $d['subdir'] = '/rb-mesaj';
        $d['path'] = $d['basedir'].'/rb-mesaj';
        $d['url'] = $d['baseurl'].'/rb-mesaj';
        return $d;
    };
    add_filter('upload_dir', $klasor);
    $s = wp_handle_upload($f, [
        'test_form' => false,
        'mimes' => ['jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp', 'mp4' => 'video/mp4', 'webm' => 'video/webm'],
        'unique_filename_callback' => function ($dizin, $ad, $uzanti) use ($ben) { return $ben.'-'.wp_generate_password(24, false).strtolower($uzanti); },
    ]);
    remove_filter('upload_dir', $klasor);
    if (empty($s['url'])) return rb_hata('Yalnızca foto, GIF, MP4 veya WebM gönderilebilir.', 400);
    $bos = dirname($s['file']).'/index.html';
    if (!file_exists($bos)) file_put_contents($bos, '');
    return ['url' => is_ssl() ? set_url_scheme($s['url'], 'https') : $s['url']];
}

/* Mesaj silinince, başka mesajda kullanılmıyorsa dosyası da silinir. */
function rb_dosya_temizle($m) {
    global $wpdb;
    if (!preg_match_all('#/rb-mesaj/('.(int) $m->user_id.'-[A-Za-z0-9]{24}\.(?:jpe?g|png|gif|webp|mp4|webm))#', $m->metin, $es)) return;
    $t = rb_t('mesaj');
    foreach ($es[1] as $ad) {
        if ($wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $t WHERE metin LIKE %s", '%'.$wpdb->esc_like($ad).'%'))) continue;
        wp_delete_file(wp_upload_dir()['basedir'].'/rb-mesaj/'.$ad);
    }
}

function rb_temizle_metin($m) {
    $m = trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', wp_check_invalid_utf8((string) $m)));
    return mb_substr($m, 0, 500);
}

function rb_yildizla($metin) {
    foreach (array_filter(array_map('trim', explode(',', (string) get_theme_mod('rb_yasak_kelime')))) as $k) {
        $metin = preg_replace('/(?<![\p{L}\p{N}])'.preg_quote($k, '/').'(?![\p{L}\p{N}])/iu', '***', $metin);
    }
    return $metin;
}

function rb_api_yaz(WP_REST_Request $q) {
    global $wpdb;
    $ben = get_current_user_id();
    $metin = rb_temizle_metin($q['metin']);
    if ($metin === '') return rb_hata('Boş mesaj.', 400);
    if (rb_ceza_aktif($ben, ['sustur'])) return rb_hata('Susturuldun, şu an yazamazsın.');
    $metin = rb_yildizla($metin);
    if (rb_etiket_engelli_mi($metin, $ben)) return rb_hata('Engellediğiniz ya da sizi engelleyen birini etiketleyemezsiniz.', 400);
    $hedef = absint($q['ozel']);
    $oda = '';
    $bekle = 0.3;
    if ($hedef) {
        if (!rb_mesaj_izin_var($hedef, $ben)) return rb_hata('Bu kişi sana mesaj göndermeye izin vermiyor.', 403);
        if ($hedef === $ben || in_array($hedef, rb_blok_ilgili($ben), true) || !rb_onayli($hedef) || in_array($ben, rb_liste($hedef, 'rb_yoksay'), true)) return rb_hata('Bu kişiye yazılamaz.', 400);
    } else {
        $oda = sanitize_title((string) $q['oda']);
        if (!isset(rb_odalar()[$oda])) return rb_hata('Oda bulunamadı.', 400);
        $a = rb_oda_ayar($oda);
        if (rb_rutbe($ben) < 2) {
            if ($a['kilit']) return rb_hata('Bu oda şu an yalnızca yetkililere açık.');
            $bekle = max(0.3, (int) $a['yavas']);
        }
    }
    $fark = microtime(true) - (float) get_user_meta($ben, 'rb_hiz', true);
    if ($fark < $bekle) return rb_hata($bekle > 1 ? 'Yavaş mod: '.ceil($bekle - $fark).' sn bekle.' : 'Biraz yavaş yaz.', 429);
    update_user_meta($ben, 'rb_hiz', microtime(true));
    $wpdb->insert(rb_t('mesaj'), ['oda' => $oda, 'user_id' => $ben, 'hedef' => $hedef, 'yanit' => absint($q['yanit']), 'metin' => $metin, 'zaman' => time()]);
    $yeni_id = (int) $wpdb->insert_id;
    /* Özel mesajda yalnızca karşıdaki kişi bildirim alır. */
    if (!$hedef) rb_etiket_bildir($metin, $ben, rb_url('chat'));
    return ['id' => $yeni_id];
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
    rb_dosya_temizle($m);
    rb_silindi([(int) $m->id]);
    return ['ok' => true];
}

/* Konuşmayı yalnızca bu kullanıcının listesinde gizle veya sil; karşı tarafın kopyasına dokunulmaz. */
function rb_api_konusma(WP_REST_Request $q) {
    global $wpdb;
    $ben = get_current_user_id();
    $kisi = absint($q['id']);
    $islem = sanitize_key((string) $q['islem']);
    if (!$kisi || $kisi === $ben || !get_userdata($kisi) || !in_array($islem, ['gizle', 'ac', 'sil'], true)) return rb_hata('Konuşma işlemi geçersiz.', 400);
    $t = rb_t('mesaj');
    $kosul = $wpdb->prepare('((user_id=%d AND hedef=%d) OR (user_id=%d AND hedef=%d))', $ben, $kisi, $kisi, $ben);
    $en_son = (int) $wpdb->get_var("SELECT MAX(id) FROM $t WHERE $kosul");
    if (!$en_son) return rb_hata('Konuşma bulunamadı.', 404);
    if ($islem === 'gizle') rb_liste_degistir($ben, 'rb_gizli_konusmalar', $kisi, true);
    elseif ($islem === 'ac') rb_liste_degistir($ben, 'rb_gizli_konusmalar', $kisi, false);
    else {
        $silinen = (array) get_user_meta($ben, 'rb_silinmis_konusmalar', true);
        $silinen[$kisi] = max(absint($silinen[$kisi] ?? 0), $en_son);
        update_user_meta($ben, 'rb_silinmis_konusmalar', $silinen);
        rb_liste_degistir($ben, 'rb_gizli_konusmalar', $kisi, false);
    }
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
    $kisi = absint($q['id']);
    if (!$kisi || !rb_onayli($kisi)) return rb_hata('Kişi bulunamadı.', 400);
    rb_arkadas_islem(get_current_user_id(), $kisi, sanitize_key((string) $q['islem']));
    return ['ok' => true];
}

function rb_api_yonet(WP_REST_Request $q) {
    $r = rb_ceza_ver(get_current_user_id(), absint($q['id']), (string) $q['islem'], absint($q['dk']), sanitize_text_field((string) $q['sebep']));
    return is_wp_error($r) ? $r : ['ok' => true];
}

add_filter('manage_users_columns', function ($c) { $c['rb_durum'] = 'Sohbet'; return $c; });
add_filter('manage_users_custom_column', function ($v, $c, $id) {
    if ($c !== 'rb_durum') return $v;
    $d = rb_engelli($id) ? 'Yasaklı' : (rb_onayli($id) ? 'Aktif' : 'Kapalı');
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
        'foto' => rb_foto($ben),
        'ad' => wp_get_current_user()->display_name,
        'etiket' => wp_get_current_user()->user_nicename,
        'rutbe' => rb_rutbe($ben),
        'yetkiler' => $y,
        'odalar' => $odalar,
        'oda' => $ilk,
        'mod' => $mod,
        'giphy' => $mod === 'ozel' ? (string) get_theme_mod('rb_giphy') : '',
        'mesajUrl' => esc_url_raw(rb_url('mesajlar')),
        'kisi' => $mod === 'ozel' ? absint($_GET['kisi'] ?? 0) : 0,
        'durum' => rb_durum($ben),
    ]);
    include get_template_directory().'/views/sohbet-kutusu.php';
}
