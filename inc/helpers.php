<?php
/**
 * Yardımcı işlevler: seviye, rütbe rozeti, çevrimiçi durumu, sayfa bağlantıları.
 */
if (!defined('ABSPATH')) exit;

/** Sayfa slug'ına göre kalıcı bağlantı; sayfa henüz yoksa slug'ın permalink'i
 *  (WordPress sayfayı oluşturunca aynı adres çalışır, ana sayfaya düşülmez). */
/** AJAX nonce dogrulama: gecersizse ham -1/403 yerine duzgun JSON hatasi doner (sohbet 403 duzeltmesi). */
function rb_nonce_dogrula() {
    $n = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
    if ($n && wp_verify_nonce($n, 'rb_nonce')) return true;
    wp_send_json_error(array('mesaj' => 'Oturum suresi dolmus olabilir. Sayfayi yenileyip tekrar dene.'), 403);
}
/** Veri tasarrufu modu acik mi? (ayarlar > veri tasarrufu) */
function rb_veri_tasarruf_acik($user_id = 0) {
    $uid = $user_id ? (int) $user_id : get_current_user_id();
    if (!$uid) return false;
    $t = (array) get_user_meta($uid, 'rb_tercihler', true);
    return !empty($t['veri_tasarruf']);
}
/** Veri tasarrufunda buyuk gorsel yerine "Goster" dugmeli yer tutucu uretir. */
function rb_gorsel_yer_tutucu($url, $alt = '', $sinif = '') {
    return '<span class="rb-saver ' . esc_attr($sinif) . '" data-saver><button type="button" class="goster-btn" data-goster-url="' . esc_url($url) . '" data-goster-alt="' . esc_attr($alt) . '">Goster</button></span>';
}
function rb_sayfa_url($slug) {
    if ($slug === 'mesajlar') return home_url('/message/');
    if ($slug === 'sohbet') return home_url('/chat/');
    $s = get_page_by_path($slug);
    return $s ? get_permalink($s) : home_url('/' . $slug . '/');
}
function rb_sayfa_id($slug) {
    $s = get_page_by_path($slug);
    return $s ? (int) $s->ID : 0;
}

/** Platform anahtarına göre sayfa slug'ı (profil sayfası). YouTube/Facebook'un
 *  özel şablonları var; diğerleri genel platform profil şablonunu kullanır. */
function rb_platform_slug($anahtar) {
    $harita = array(
        'youtube'   => 'youtube',
        'facebook'  => 'facebook',
        'twitch'    => 'twitch',
        'kick'      => 'kick',
        'instagram' => 'instagram',
        'tiktok'    => 'tiktok',
    );
    return isset($harita[$anahtar]) ? $harita[$anahtar] : $anahtar;
}
function rb_platform_sayfa_url($anahtar) {
    return rb_sayfa_url(rb_platform_slug($anahtar));
}

/** Platform marka ikonu (SVG yolu). */
function rb_platform_ikon($anahtar) {
    $ikonlar = array(
        'youtube'   => '<path d="M23 12s0-3.8-.5-5.5a2.8 2.8 0 0 0-2-2C18.9 4 12 4 12 4s-6.9 0-8.5.5a2.8 2.8 0 0 0-2 2C1 8.2 1 12 1 12s0 3.8.5 5.5a2.8 2.8 0 0 0 2 2c1.6.5 8.5.5 8.5.5s6.9 0 8.5-.5a2.8 2.8 0 0 0 2-2c.5-1.7.5-5.5.5-5.5zM9.8 15.5v-7l6 3.5-6 3.5z"/>',
        'twitch'    => '<path d="M4.3 2 2.5 6.4v15.1h5.5V24h3l2.5-2.5h3.9L22.5 16V2H4.3zm16.5 13.2-2.7 2.7h-5.6l-2 2v-2H5V3.6h15.8v11.6zM16.4 7.6h-1.9v5.2h1.9V7.6zm-5.2 0H9.3v5.2h1.9V7.6z"/>',
        'kick'      => '<path d="M5.4 2v20h3.4v-7.9l3.9 4.4 3.7-4.2-3.8-4.6 3.6-4.4-3.8-3.2-3.6 4.4V2H5.4zm13.9 3.1h2.5v3.7h-2.5V5.1zm0 5.5h2.5v3.7h-2.5v-3.7zm0 5.5h2.5v3.7h-2.5v-3.7z"/>',
        'facebook'  => '<path d="M22 12a10 10 0 1 0-11.6 9.9v-7H7.9V12h2.5V9.8c0-2.5 1.5-3.9 3.8-3.9 1.1 0 2.2.2 2.2.2v2.5h-1.3c-1.2 0-1.6.8-1.6 1.6V12h2.8l-.4 2.9h-2.4v7A10 10 0 0 0 22 12z"/>',
        'instagram' => '<path d="M12 2.2c3.2 0 3.6 0 4.9.1 3.3.1 4.8 1.7 4.9 4.9.1 1.3.1 1.6.1 4.8s0 3.6-.1 4.8c-.1 3.2-1.7 4.8-4.9 4.9-1.3.1-1.6.1-4.9.1s-3.6 0-4.9-.1c-3.3-.1-4.8-1.7-4.9-4.9-.1-1.3-.1-1.6-.1-4.8s0-3.6.1-4.8C2.4 4 4 2.4 7.2 2.3c1.3-.1 1.6-.1 4.8-.1zM12 0C8.7 0 8.3 0 7.1.1 2.7.3.3 2.7.1 7.1 0 8.3 0 8.7 0 12s0 3.7.1 4.9c.2 4.4 2.6 6.8 7 7 1.2.1 1.6.1 4.9.1s3.7 0 4.9-.1c4.4-.2 6.8-2.6 7-7 .1-1.2.1-1.6.1-4.9s0-3.7-.1-4.9c-.2-4.4-2.6-6.8-7-7C15.7 0 15.3 0 12 0zm0 5.9A6.1 6.1 0 1 0 18.1 12 6.1 6.1 0 0 0 12 5.9zm0 10.1A4 4 0 1 1 16 12a4 4 0 0 1-4 4zm6.4-11.8a1.4 1.4 0 1 0 1.4 1.4 1.4 1.4 0 0 0-1.4-1.4z"/>',
        'tiktok'    => '<path d="M19.6 5.8a4.8 4.8 0 0 1-3.5-4.6h-3.5v13.7a2.9 2.9 0 1 1-2.9-2.9c.3 0 .6 0 .9.1V8.4a6.3 6.3 0 1 0 5.5 6.3V8.1a8.3 8.3 0 0 0 4.7 1.4V6a4.8 4.8 0 0 1-1.2-.2z"/>',
    );
    return isset($ikonlar[$anahtar]) ? $ikonlar[$anahtar] : '';
}

/** Kimlik (ID) ya da kullanıcı adı/e-posta ile kullanıcı ID bulur; bulunamazsa 0. */
function rb_kullanici_id_bul($deger) {
    $deger = trim((string) $deger);
    if ($deger === '') return 0;
    if (is_numeric($deger)) {
        $id = (int) $deger;
        return get_userdata($id) ? $id : 0;
    }
    $u = get_user_by('login', $deger);
    if (!$u) $u = get_user_by('email', $deger);
    return $u ? (int) $u->ID : rb_ek_sahibi($deger);
}

/** Üye seviyesi: yazı ve yorum sayısına göre hesaplanır. */
function rb_seviye($user_id) {
    $user_id = (int) $user_id;
    if (!$user_id) return 1;
    $cache_key = 'rb_seviye_' . $user_id;
    $seviye = wp_cache_get($cache_key, 'rbarut33');
    if ($seviye !== false) return (int) $seviye;

    global $wpdb;
    $yorum = (int) $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->comments} WHERE user_id = %d AND comment_approved = 1", $user_id));
    $yazi = (int) count_user_posts($user_id, 'post');
    $puan = $yorum + $yazi * 5;
    $seviye = max(1, (int) floor($puan / 5) + 1);
    if ($seviye > 99) $seviye = 99;
    wp_cache_set($cache_key, $seviye, 'rbarut33', 300);
    return $seviye;
}

/** Rolün Türkçe adı ve rozet simgesi (önizlemedeki SVG'lerle aynı). */
/* Yayımlanmış yazısı olan üye */
function rb_yazisi_var($user_id) {
    static $onbellek = array();
    $id = (int) $user_id;
    if (!isset($onbellek[$id])) $onbellek[$id] = $id && (int) count_user_posts($id, 'post', true) > 0;
    return $onbellek[$id];
}
function rb_rol_bilgisi($user_id) {
    $u = get_userdata((int) $user_id);
    if (!$u) return array('ad' => 'Üye', 'simge' => 'uye');
    $roller = (array) $u->roles;
    if (in_array('administrator', $roller, true)) return array('ad' => 'Yönetici', 'simge' => 'kral');
    if (in_array('editor', $roller, true)) return array('ad' => 'Moderatör', 'simge' => 'kalkan');
    if (in_array('asistan', $roller, true)) return array('ad' => 'Asistan', 'simge' => 'yildiz');
    if (in_array('author', $roller, true)) return array('ad' => 'Yazar', 'simge' => 'yildiz');
    if (in_array('contributor', $roller, true)) return array('ad' => 'İçerik Üreticisi', 'simge' => 'yildiz');
    // Yazısı olmak tek başına "Yazar" yapmaz; yalnızca Yazar rolü bu ada sahip olur
    return array('ad' => 'Üye', 'simge' => 'uye');
}
function rb_rozet_svg($simge) {
    $yollar = array(
        'kral'   => '<path d="M3 18h18l-2-10-5 5-2-6-2 6-5-5z"/>',
        'kalkan' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/>',
        'yildiz' => '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/>',
        'uye'    => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
    );
    $yol = isset($yollar[$simge]) ? $yollar[$simge] : $yollar['uye'];
    return '<svg viewBox="0 0 24 24">' . $yol . '</svg>';
}
/** Rozet HTML'i: <span class="rozet" title="...">svg</span> */
function rb_rozet($user_id, $sinif = 'rozet') {
    $r = rb_rol_bilgisi($user_id);
    return '<span class="' . esc_attr($sinif) . '" title="' . esc_attr($r['ad']) . '">' . rb_rozet_svg($r['simge']) . '</span>';
}
/** Rütbe etiketi: simge + rütbe adı metni (kullanıcı adının sağında görünür). */
function rb_rutbe($user_id) {
    $u = get_userdata((int) $user_id);
    if (!$u) return '';
    $yetkili = array_intersect(array('administrator', 'editor', 'asistan'), (array) $u->roles);
    if (!$yetkili) return ''; // yazar / içerik sağlayıcı / üye rütbe rozeti almaz
    $r = rb_rol_bilgisi($user_id);
    return '<span class="rutbe" title="' . esc_attr($r['ad']) . '">' . rb_rozet_svg($r['simge']) . esc_html($r['ad']) . '</span>';
}
/** Seviye etiketi: "Seviye X" metni (kullanıcı adının solunda görünür). */
function rb_seviye_etiket($user_id) {
    return '<span class="seviye-etiket" title="Üye seviyesi">Seviye ' . (int) rb_seviye($user_id) . '</span>';
}

/** Doğum tarihinden burç adı (tarih boş/geçersizse ''). */
function rb_burc($tarih) {
    if (!$tarih || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string) $tarih, $m)) return '';
    $ay = (int) $m[2]; $gun = (int) $m[3];
    $sinirlar = array(
        array(1, 20, 'Oğlak'), array(2, 19, 'Kova'), array(3, 21, 'Balık'),
        array(4, 20, 'Koç'), array(5, 21, 'Boğa'), array(6, 21, 'İkizler'),
        array(7, 23, 'Yengeç'), array(8, 23, 'Aslan'), array(9, 23, 'Başak'),
        array(10, 23, 'Terazi'), array(11, 22, 'Akrep'), array(12, 22, 'Yay'),
    );
    foreach ($sinirlar as $s) {
        if ($ay === $s[0]) return $gun <= $s[1] ? $s[2] : $sinirlar[$ay % 12][2];
    }
    return 'Oğlak';
}
/** Doğum tarihinden yaş (boş/geçersizse 0). */
function rb_yas($tarih) {
    if (!$tarih || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string) $tarih, $m)) return 0;
    $simdi = current_time('timestamp');
    $dogum = mktime(0, 0, 0, (int) $m[2], (int) $m[3], (int) $m[1]);
    if (!$dogum || $dogum > $simdi) return 0;
    return (int) floor((date('Y', $simdi) - (int) $m[1]) - ((date('md', $simdi) < $m[2] . $m[3]) ? 1 : 0));
}
/** Profil detay alanları: doğum tarihi, yaş, burç, şehir, meslek, web sitesi. */
function rb_profil_detay($user_id) {
    $user_id = (int) $user_id;
    $dogum = $user_id ? (string) get_user_meta($user_id, 'rb_dogum', true) : '';
    return array(
        'hakkinda' => $user_id ? (string) get_user_meta($user_id, 'rb_hakkinda', true) : '',
        'dogum'    => $dogum,
        'yas'      => rb_yas($dogum),
        'burc'     => rb_burc($dogum),
        'sehir'    => $user_id ? (string) get_user_meta($user_id, 'rb_sehir', true) : '',
        'meslek'   => $user_id ? (string) get_user_meta($user_id, 'rb_meslek', true) : '',
        'web'      => $user_id ? (string) get_user_meta($user_id, 'rb_web', true) : '',
    );
}

/** Çevrimiçi mi? Son görülme 2 dakikadan yeni ve "gizli" modu kapalıysa. */
function rb_cevrimici($user_id) {
    $user_id = (int) $user_id;
    if (!$user_id) return false;
    if (get_user_meta($user_id, 'rb_gizlen', true)) return false;
    $son = (int) get_user_meta($user_id, 'rb_son_gorulme', true);
    return $son && (time() - $son < 120);
}
/** Küçük durum noktası HTML'i. */
function rb_nokta($user_id, $sinif = 'nokta-kucuk') {
    $cev = rb_cevrimici($user_id) ? '' : ' cevrimdisi';
    return '<span class="' . esc_attr($sinif . $cev) . '"></span>';
}
/** Fotoğraf + nokta sarmalı (önizlemedeki .foto yapısı). */
function rb_foto($user_id, $boyut = 36, $sinif = '') {
    $user_id = (int) $user_id;
    // get_avatar yerine doğrudan rb_avatar_img: kırık özel fotoğraf URL'sinde
    // bile onerror ile tema varsayılan avatarına düşer (boş kare görünmez).
    $avatar = $user_id ? rb_avatar_img($user_id, $boyut) : '<i class="avatar-k"></i>';
    return '<span class="foto">' . $avatar . rb_nokta($user_id) . '</span>';
}

/** Kullanıcı adı (@kullaniciadi biçimi, önizlemedeki gibi). */
function rb_kadi($user_id) {
    $u = get_userdata((int) $user_id);
    return $u ? '@' . $u->user_login : '';
}

/** Tarihi gün.ay.yıl biçiminde gösterir. */
function rb_tarih($tarih = null) {
    $ts = $tarih ? strtotime($tarih) : current_time('timestamp');
    return date_i18n('d.m.Y', $ts);
}
function rb_saat($tarih = null) {
    $ts = $tarih ? strtotime($tarih) : current_time('timestamp');
    return date_i18n('H:i', $ts);
}

/**
 * Sohbet / özel mesaj / yorum metnini güvenli HTML'e çevirir.
 * Biçimler: **kalın**, *italik*, ~~üstü çizili~~, `kod`, satır başı > alıntı,
 * [metin](https://bağlantı), ![görsel](https://görsel-adresi).
 * Görsel yalnızca bağlantıdan (URL) gösterilir; dosya yükleme yoktur.
 */
function rb_metin_html($metin) {
    $m = (string) $metin;
    // Görsel bağlantıları (markdown ![]() ve BBCode [img]) önce yer tutucuya al.
    $gorseller = array();
    $m = preg_replace_callback('/!\[([^\]]*)\]\((https?:\/\/[^\s)]+)\)/', function ($es) use (&$gorseller) {
        $id = count($gorseller);
        $gorseller[] = array('alt' => $es[1], 'url' => $es[2]);
        return "\x01IMG{$id}\x01";
    }, $m);
    $m = preg_replace_callback('/\[img\](https?:\/\/[^\s\[]+)\[\/img\]/i', function ($es) use (&$gorseller) {
        $id = count($gorseller);
        $gorseller[] = array('alt' => '', 'url' => $es[1]);
        return "\x01IMG{$id}\x01";
    }, $m);
    $m = esc_html($m);
    // Paylaşılan ses ve video (yalnızca mesaj klasöründekiler oynatılır)
    $m = preg_replace('/\[(ses|video)\]\((https?:\/\/[^\s)]+\/rb-mesaj\/u\d+-[a-f0-9]+\.(?:webm|ogg|m4a|mp4))\)/', '<$1 class="mesaj-medya" controls preload="metadata" playsinline src="$2"></$1>', $m);
    $m = str_replace(array('<ses ', '</ses>'), array('<audio ', '</audio>'), $m);
    // Bağlantılar
    $m = preg_replace('/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/', '<a href="$2" target="_blank" rel="noopener nofollow">$1</a>', $m);
    // Kalın / italik / üstü çizili / kod
    $m = preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $m);
    $m = preg_replace('/\*([^*]+)\*/', '<em>$1</em>', $m);
    $m = preg_replace('/~~([^~]+)~~/', '<s>$1</s>', $m);
    $m = preg_replace('/`([^`]+)`/', '<code>$1</code>', $m);
    // Alıntı satırları ve satır sonları
    $m = preg_replace('/^&gt; ?(.*)$/m', '<blockquote>$1</blockquote>', $m);
    $m = nl2br($m);
    // Görselleri yerleştir (yalnızca http/https)
    foreach ($gorseller as $i => $g) {
        $img = rb_veri_tasarruf_acik()
            ? rb_gorsel_yer_tutucu($g['url'], $g['alt'], 'mesaj-gorsel-saver')
            : '<img class="mesaj-gorsel" src="' . esc_url($g['url']) . '" alt="' . esc_attr($g['alt']) . '" loading="lazy" referrerpolicy="no-referrer">';
        $m = str_replace("\x01IMG{$i}\x01", $img, $m);
    }
    return $m;
}

/** Bildirim oluşturur. */
function rb_bildirim_ekle($user_id, $metin, $baglanti = '') {
    global $wpdb;
    $user_id = (int) $user_id;
    if (!$user_id) return;
    $tablo = $wpdb->prefix . 'rb_bildirim';
    $wpdb->insert($tablo, array(
        'user_id'  => $user_id,
        'metin'    => $metin,
        'baglanti' => $baglanti,
        'tarih'    => current_time('mysql'),
    ));
}
function rb_okunmamis_bildirim($user_id) {
    global $wpdb;
    $tablo = $wpdb->prefix . 'rb_bildirim';
    return (int) $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$tablo} WHERE user_id = %d AND okundu = 0", (int) $user_id));
}

/** Popüler yazılar (görüntülenme sayısına göre). */
function rb_populer_yazilar($adet = 2) {
    return get_posts(array(
        'posts_per_page' => $adet,
        'post_status'    => 'publish',
        'meta_key'       => '_rb_goruntuleme',
        'orderby'        => 'meta_value_num',
        'order'          => 'DESC',
        'no_found_rows'  => true,
    ));
}
/** En çok yorumlanan yazılar. */
function rb_cok_yorumlanan($adet = 2) {
    return get_posts(array(
        'posts_per_page' => $adet,
        'post_status'    => 'publish',
        'orderby'        => 'comment_count',
        'order'          => 'DESC',
        'no_found_rows'  => true,
    ));
}
/** En çok yorum yapan üyeler: [user_id => yorum sayısı] */
function rb_cok_yorum_yapan($adet = 3) {
    global $wpdb;
    $satirlar = $wpdb->get_results(
        "SELECT user_id, COUNT(*) AS sayi FROM {$wpdb->comments}
         WHERE user_id > 0 AND comment_approved = 1
         GROUP BY user_id ORDER BY sayi DESC LIMIT " . (int) $adet);
    $sonuc = array();
    foreach ((array) $satirlar as $s) $sonuc[(int) $s->user_id] = (int) $s->sayi;
    return $sonuc;
}

/** Eski depodaki varsayılan avatar: admin kanal fotosu, yazar/yetkili yazar avatarı, üye standart avatar. */
function rb_standart_avatar_url($user_id) {
    $user_id = (int) $user_id;
    // Yüklü avatar dosyası (Avatar/{kullanici}.jpg) her zaman öncelikli:
    // meta kaybolmuş olsa bile dosya varsa o gösterilir.
    if ($user_id && function_exists('rb_avatar_url')) {
        $dosya_url = rb_avatar_url($user_id);
        if ($dosya_url) return $dosya_url;
    }
    $ozel = $user_id ? get_user_meta($user_id, 'rb_avatar', true) : '';
    if ($ozel) {
        // Meta kayıtlı ama dosya silinmiş olabilir (Avatar/{kullanici}.jpg).
        // Dosya yoksa kırık görsel yerine rol bazlı varsayılana düş.
        if (strpos($ozel, '/Avatar/') !== false && function_exists('rb_avatar_url')) {
            $dosya_url = rb_avatar_url($user_id);
            if ($dosya_url) return $dosya_url;
        } else {
            return $ozel;
        }
    }
    $base = get_template_directory_uri() . '/assets/img/';
    $u = $user_id ? get_userdata($user_id) : null;
    // Yoneticide kanal fotografi (yazi sayfasindaki yazar gorseli) oncelikli:
    // yoksa uyesel varsayilan avatar gosterilmez, yazar avatarina dusulur.
    if ($u && in_array('administrator', (array) $u->roles, true) && function_exists('rb_kanal_foto')) {
        $kanal = rb_kanal_foto();
        if ($kanal) return $kanal;
    }
    if ($u && (user_can($user_id, 'edit_posts') || in_array('asistan', (array) $u->roles, true) || rb_yazisi_var($user_id))) {
        return $base . 'avatar-yazar.png';
    }
    return $base . 'avatar.png';
}
function rb_avatar_img($user_id, $boyut = 36) {
    $boyut = (int) $boyut;
    return '<img src="' . esc_url(rb_standart_avatar_url($user_id)) . '" alt="" width="' . $boyut . '" height="' . $boyut . '" loading="lazy" onerror="this.onerror=null;this.src=\'' . esc_url(get_template_directory_uri() . '/assets/img/avatar.png') . '\'">';
}

/** Liste altı geçiş: solda daha yeni, sağda daha eski yazılar. Sayfa numarası yazılmaz. */
function rb_yeni_eski() {
    global $wp_query;
    $toplam = (int) $wp_query->max_num_pages;
    if ($toplam < 2) return;
    $no = max(1, (int) get_query_var('paged'));
    echo '<nav class="gecis yeni-eski" aria-label="Yazı listesi">';
    if ($no > 1) echo '<a class="yan sol" href="' . esc_url(get_pagenum_link($no - 1)) . '"><svg class="ok" viewBox="0 0 24 24"><path d="M15 6l-6 6 6 6"/></svg><span><b>Yeni</b></span></a>';
    else echo '<span class="yan sol bos"></span>';
    echo '<span class="orta"></span>';
    if ($no < $toplam) echo '<a class="yan ileri" href="' . esc_url(get_pagenum_link($no + 1)) . '"><span><b>Eski</b></span><svg class="ok" viewBox="0 0 24 24"><path d="M9 6l6 6-6 6"/></svg></a>';
    else echo '<span class="yan ileri bos"></span>';
    echo '</nav>';
}
