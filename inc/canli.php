<?php
/**
 * Canlı yayın + YouTube bölümü (eski depo rbarut33/RBarut33Thema inc/sosyal.php,
 * inc/youtube.php, inc/platform.php mantığından Galaxy Bordo'ya uyarlandı):
 * - Canlı durumu: YouTube /live sayfası + Worker JSON yedeği + elle canlı modu
 * - Videolar: kanal RSS akışı (15 dk önbellek, son başarılı liste yedeği)
 * - Yayın bildirimi: canlı oturumu değişince abone üyelere bildirim
 * - REST rb/v1/durum: bildirim betiğinin (bildirim.js) yokladığı uç
 */
if (!defined('ABSPATH')) exit;

if (!defined('RB_CANLI_KAYNAK')) define('RB_CANLI_KAYNAK', 'https://web.rbarut33.workers.dev/x7k2mq');
if (!defined('RB_YT_KIMLIK')) define('RB_YT_KIMLIK', 'UCf0i4BAP7zvwmQ2qKAXR8xw');
if (!defined('RB_YT_RESIM')) define('RB_YT_RESIM', 'https://yt3.ggpht.com/aawqv-RwYG_i6A5ocQWt6akpkVWLHxav1DqEEeDawyPgw-wO1bDP09ShHxav1DqEEeDawyPgw-wO1bDP09ShhsIUbTElIIFG5FBpNw=s240-c-k-c0x00ffffff-no-rj');

function rb_yt_id($url) {
    $url = (string) $url;
    if (preg_match('/[A-Za-z0-9_-]{11}/', $url, $m)) return $m[0];
    return '';
}
function rb_yt_kanal_id() {
    $ozel = get_theme_mod('rb_youtube_kanal', '');
    if ($ozel && preg_match('/UC[A-Za-z0-9_-]{20,}/', $ozel, $m)) return $m[0];
    return RB_YT_KIMLIK;
}
function rb_yt_kanal_url() {
    $ozel = get_theme_mod('rb_platform_youtube', '');
    if ($ozel) return $ozel;
    return 'https://www.youtube.com/channel/' . rb_yt_kanal_id();
}
function rb_json_canli($j) {
    if (!is_array($j)) return false;
    foreach ((array) ($j['platformlar'] ?? array()) as $p) {
        if (!is_array($p)) continue;
        $url = strtolower((string) ($p['canliUrl'] ?? $p['url'] ?? ''));
        $cok = isset($j['platformlar']) && count($j['platformlar']) > 1 && strpos($url, 'youtube') === false;
        if (!empty($p['live']) && !$cok && (strpos($url, 'youtube') !== false || strpos(strtolower((string) ($p['key'] ?? '')), 'yt') !== false)) return true;
    }
    if (!empty($j['profil']['canli'])) return true;
    return false;
}

function rb_canli_durum($tazele = false) {
    $elle = (int) get_option('rb_canli_elle', 0);
    $onbellek = get_transient('rb_canli');
    if ($tazele && $onbellek === false) {
        $onbellek = array('canli' => false, 'vid' => '');
        $r = wp_remote_get('https://www.youtube.com/channel/' . rb_yt_kanal_id() . '/live', array('timeout' => 5, 'headers' => array('Accept-Language' => 'tr')));
        if (!is_wp_error($r)) {
            $b = wp_remote_retrieve_body($r);
            if (strpos($b, '"isLiveNow":true') !== false && preg_match('#<link rel="canonical" href="https://www\.youtube\.com/watch\?v=([\w-]{11})"#', $b, $m)) {
                $onbellek = array('canli' => true, 'vid' => $m[1]);
            }
        }
        if (!$onbellek['canli']) {
            $r = wp_remote_get(RB_CANLI_KAYNAK, array('timeout' => 4));
            if (!is_wp_error($r) && rb_json_canli(json_decode(wp_remote_retrieve_body($r), true))) $onbellek['canli'] = true;
        }
        if (!$onbellek['canli'] && function_exists('rbarut33_worker_data')) {
            $w = rbarut33_worker_data();
            if (!empty($w['profil']['canli'])) {
                $onbellek['canli'] = true;
                if (!empty($w['profil']['videoId'])) $onbellek['vid'] = $w['profil']['videoId'];
            }
        }
        set_transient('rb_canli', $onbellek, 60);
    }
    $d = is_array($onbellek) ? $onbellek : array('canli' => false, 'vid' => '');
    // Worker'daki canlı durumu (en fazla 60 sn önbellekli)
    if (function_exists('rbarut33_worker_data')) {
        foreach ((array) (rbarut33_worker_data()['platformlar'] ?? array()) as $p) {
            if (empty($p['live'])) continue;
            $d['canli'] = true;
            if (($p['key'] ?? '') === 'youtube' && !empty($p['videoId'])) $d['vid'] = $p['videoId'];
        }
    }
    if ($elle > time()) {
        $d['canli'] = true;
        if (empty($d['vid'])) $d['vid'] = rb_yt_id(get_theme_mod('rb_yt_canli', ''));
    }
    $d['oturum'] = $elle > time() ? 'e' . $elle : ($d['vid'] ?: gmdate('Ymd'));
    return $d;
}

function rb_yt_videolar($adet = 15) {
    $adet = max(1, min(30, (int) $adet));
    $c = get_transient('rb_yt_liste');
    if (is_array($c) && $c) return array_slice($c, 0, $adet);
    $liste = array();
    $r = wp_remote_get('https://www.youtube.com/feeds/videos.xml?channel_id=' . rb_yt_kanal_id(), array('timeout' => 8));
    if (!is_wp_error($r) && wp_remote_retrieve_response_code($r) === 200) {
        $xml = @simplexml_load_string(wp_remote_retrieve_body($r));
        if ($xml) {
            $ns = $xml->getNamespaces(true);
            foreach ($xml->children($ns['atom'] ?? null) as $e) {
                $id = '';
                if (isset($e->children($ns['yt'] ?? null)->videoId)) $id = (string) $e->children($ns['yt'] ?? null)->videoId;
                if (!$id && isset($e->id)) $id = basename((string) $e->id);
                $liste[] = array(
                    'id'     => $id,
                    'baslik' => isset($e->title) ? (string) $e->title : '',
                    'tarih'  => isset($e->published) ? strtotime((string) $e->published) : 0,
                    'izlenme' => 0,
                );
            }
        }
    }
    if ($liste) {
        update_option('rb_yt_yedek', $liste, false);
        set_transient('rb_yt_liste', $liste, 15 * MINUTE_IN_SECONDS);
    } else {
        $liste = (array) get_option('rb_yt_yedek', array());
    }
    return array_slice($liste, 0, $adet);
}
add_action('customize_save_after', function () { delete_transient('rb_yt_liste'); delete_transient('rb_canli'); });

function rb_kanal_foto() {
    $ozel = get_theme_mod('rb_kanal_foto', '');
    if ($ozel) return $ozel;
    if (function_exists('rbarut33_worker_data')) {
        $w = rbarut33_worker_data();
        if (!empty($w['profil']['img'])) return $w['profil']['img'];
        foreach ((array) $w['platformlar'] as $p) {
            if (is_array($p) && !empty($p['img']) && strpos(strtolower((string) ($p['url'] ?? '')), 'youtube') !== false) return $p['img'];
        }
    }
    return RB_YT_RESIM;
}

/* Yayın bildirimi aboneliği (profil sayfasındaki "Canlı yayın bildirimi" düğmesi) */
add_action('wp_ajax_rb_canli_bildirim', function () {
    rb_nonce_dogrula();
    $uid = get_current_user_id();
    if (!$uid) wp_send_json_error(array('mesaj' => 'Giriş yapmalısın.'));
    $acik = get_user_meta($uid, 'rb_canli_bildirim', true) === '0' ? '1' : '0';
    update_user_meta($uid, 'rb_canli_bildirim', $acik);
    wp_send_json_success(array('acik' => $acik === '1', 'mesaj' => $acik === '1' ? 'Canlı yayın bildirimi açıldı. Yayın başlayınca haber vereceğiz.' : 'Canlı yayın bildirimi kapatıldı.'));
});

/* Bildirimi kapatmamış tüm onaylı üyeler (ve yöneticiler) */
function rb_yayin_aliciler() {
    $liste = array();
    foreach (get_users(array('fields' => 'ID', 'number' => -1)) as $id) {
        if (get_user_meta($id, 'rb_canli_bildirim', true) === '0') continue;
        $onay = get_user_meta($id, 'rb_onay_durumu', true);
        if ($onay === '' || $onay === 'onayli') $liste[] = (int) $id;
    }
    return $liste;
}

/* Worker'daki her platform için yayın başlayınca bir kez bildirim; yeni YouTube videosu ayrıca */
function rb_yayin_kontrol() {
    if (get_transient('rb_yayin_bekle')) return;
    set_transient('rb_yayin_bekle', 1, 120);
    $w = function_exists('rbarut33_worker_data') ? rbarut33_worker_data() : array();
    $adlar = array('youtube' => 'YouTube', 'twitch' => 'Twitch', 'kick' => 'Kick', 'facebook' => 'Facebook');
    $durum = (array) get_option('rb_plat_yayin', array());
    foreach ((array) ($w['platformlar'] ?? array()) as $p) {
        $k = $p['key'] ?? '';
        if (!isset($adlar[$k])) continue;
        $onceki = (array) ($durum[$k] ?? array()) + array('canli' => false, 'zaman' => 0);
        $canli = !empty($p['live']);
        // Kısa kopmalarda tekrar bildirim gitmesin: en az 30 dakika ara
        if ($canli && !$onceki['canli'] && time() - $onceki['zaman'] > 1800) {
            $metin = $adlar[$k] . ' canlı yayını başladı' . (!empty($p['baslik']) ? ': ' . sanitize_text_field($p['baslik']) : '!');
            foreach (rb_yayin_aliciler() as $id) rb_bildir($id, $metin, esc_url_raw($p['canliUrl'] ?? rb_sayfa_url('canli')), 'canli');
            $onceki['zaman'] = time();
        }
        $onceki['canli'] = $canli;
        $durum[$k] = $onceki;
    }
    update_option('rb_plat_yayin', $durum, false);

    $videolar = function_exists('rb_yt_videolar') ? rb_yt_videolar(1) : array();
    if ($videolar) {
        $v = $videolar[0];
        $vid = $v['id'] ?? '';
        if ($vid && get_option('rb_video_son_duyuru') !== $vid) {
            $ilk = get_option('rb_video_son_duyuru') === false;   // ilk kurulumda eski videoyu duyurma
            update_option('rb_video_son_duyuru', $vid, false);
            if (!$ilk) foreach (rb_yayin_aliciler() as $id) rb_bildir($id, 'Yeni video yayınlandı: ' . ($v['baslik'] ?? 'Video'), rb_sayfa_url('youtube'), 'video');
        }
    }
}
add_action('rb_yayin_cron', 'rb_yayin_kontrol');
add_action('init', function () {
    if (!wp_next_scheduled('rb_yayin_cron')) wp_schedule_event(time(), 'rb_bes', 'rb_yayin_cron');
});
add_filter('cron_schedules', function ($s) { $s['rb_bes'] = array('interval' => 300, 'display' => '5 dakika'); return $s; });

/* REST: bildirim betiği yoklaması (eski depo rb/v1/durum, Galaxy tablolarına uyarlı) */
add_action('rest_api_init', function () {
    register_rest_route('rb/v1', '/durum', array(
        'methods' => 'GET',
        'permission_callback' => '__return_true',
        'callback' => function () {
            global $wpdb;
            $c = array('canli' => rb_canli_durum(true), 'ozeller' => array(), 'dnd' => false, 'bildirimSayi' => 0);
            rb_yayin_kontrol();
            $ben = get_current_user_id();
            if ($ben) {
                update_user_meta($ben, 'rb_son_gorulme', time());
                $c['dnd'] = (bool) get_user_meta($ben, 'rb_gizlen', true);
                $c['bildirimSayi'] = function_exists('rb_okunmamis_bildirim') ? rb_okunmamis_bildirim($ben) : 0;
                $t = $wpdb->prefix . 'rb_ozel_mesaj';
                $satirlar = $wpdb->get_results($wpdb->prepare(
                    "SELECT gonderen_id AS id, MAX(id) AS son FROM {$t} WHERE alici_id = %d GROUP BY gonderen_id", $ben));
                foreach ((array) $satirlar as $r) {
                    $u = get_userdata((int) $r->id);
                    $c['ozeller'][] = array('id' => (int) $r->id, 'ad' => $u ? $u->display_name : 'Üye', 'son' => (int) $r->son);
                }
            }
            return rest_ensure_response($c);
        },
    ));
});
