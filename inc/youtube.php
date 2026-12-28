<?php
if (!defined('ABSPATH')) exit;
define('RB_YT_KANAL', 'https://www.youtube.com/@RBarut33');

function rb_yt_kanal_id() {
    $id = trim((string) get_theme_mod('rb_yt_kanal_id'));
    if (preg_match('/^UC[\w-]{22}$/', $id)) return $id;
    if (defined('RB_YT_KIMLIK')) return RB_YT_KIMLIK;
    $id = get_transient('rb_yt_kid');
    if ($id === false) {
        $r = wp_remote_get(RB_YT_KANAL, ['timeout' => 5]);
        $id = '';
        if (!is_wp_error($r) && preg_match('#youtube\.com/channel/(UC[\w-]{22})#', wp_remote_retrieve_body($r), $m)) $id = $m[1];
        set_transient('rb_yt_kid', $id, $id ? DAY_IN_SECONDS : 10 * MINUTE_IN_SECONDS);
    }
    return $id;
}

/* Kanalın son videoları (RSS, API anahtarı gerekmez). */
function rb_yt_videolar($adet = 15) {
    $liste = get_transient('rb_yt_liste');
    if ($liste === false) {
        $liste = [];
        $kid = rb_yt_kanal_id();
        if ($kid) {
            $r = wp_remote_get('https://www.youtube.com/feeds/videos.xml?channel_id='.$kid, ['timeout' => 6]);
            if (!is_wp_error($r) && wp_remote_retrieve_response_code($r) === 200 && function_exists('simplexml_load_string')) {
                $x = simplexml_load_string(wp_remote_retrieve_body($r), 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOERROR);
                if ($x) foreach ($x->entry as $e) {
                    $yt = $e->children('http://www.youtube.com/xml/schemas/2015');
                    $g = $e->children('http://search.yahoo.com/mrss/')->group;
                    $iz = 0;
                    if ($g && isset($g->community->statistics)) $iz = (int) $g->community->statistics->attributes()->views;
                    $liste[] = ['id' => (string) $yt->videoId, 'baslik' => (string) $e->title, 'tarih' => strtotime((string) $e->published), 'izlenme' => $iz];
                }
            }
        }
        if ($liste) update_option('rb_yt_yedek', $liste, false);
        else $liste = get_option('rb_yt_yedek', []);
        set_transient('rb_yt_liste', $liste, 15 * MINUTE_IN_SECONDS);
    }
    return array_slice($liste, 0, $adet);
}
add_action('customize_save_after', function () { delete_transient('rb_yt_liste'); delete_transient('rb_yt_kid'); delete_transient('rb_yt_foto'); });

function rb_yt_id($url) {
    return preg_match('#(?:youtu\.be/|[?&]v=|/live/|/embed/|/shorts/)([\w-]{11})(?![\w-])#', (string) $url, $m) ? $m[1] : '';
}

/* ---- Canlı yayın ve yeni video bildirimi (zil) ---- */
function rb_yayin_ekle($vid, $metin, $url, $zaman) {
    $l = (array) get_option('rb_yayin_bildirim', []);
    array_unshift($l, ['vid' => $vid, 'metin' => $metin, 'url' => $url, 'zaman' => $zaman]);
    update_option('rb_yayin_bildirim', array_slice($l, 0, 15), false);
}
function rb_yayin_kontrol() {
    if (get_transient('rb_yayin_bekle')) return;
    set_transient('rb_yayin_bekle', 1, 2 * MINUTE_IN_SECONDS);
    $gorulen = get_option('rb_yayin_gorulen', false);
    $ilk = !is_array($gorulen);
    if ($ilk) $gorulen = [];
    $c = rb_canli_durum(true);
    if (!empty($c['canli'])) {
        $anahtar = 'canli:'.($c['vid'] ?: $c['oturum']);
        if (!in_array($anahtar, $gorulen, true)) {
            rb_yayin_ekle($c['vid'], '🔴 RBarut33 canlı yayında', $c['vid'] ? 'https://www.youtube.com/watch?v='.$c['vid'] : RB_YT_KANAL.'/live', time());
            $gorulen[] = $anahtar;
            if ($c['vid']) $gorulen[] = $c['vid'];
        }
    }
    $videolar = rb_yt_videolar(5);
    foreach (array_reverse($videolar) as $v) {
        if (in_array($v['id'], $gorulen, true)) continue;
        $gorulen[] = $v['id'];
        if (!$ilk && $v['tarih'] > time() - 3 * DAY_IN_SECONDS) rb_yayin_ekle($v['id'], '▶ Yeni video: '.$v['baslik'], 'https://www.youtube.com/watch?v='.$v['id'], $v['tarih']);
    }
    /* Video listesi alınamadıysa ilk kayıt sayılmaz, eski videolar yeni sanılmasın. */
    if (!$ilk || $videolar) update_option('rb_yayin_gorulen', array_slice($gorulen, -100), false);
}
add_filter('cron_schedules', function ($s) { $s['rb_bes'] = ['interval' => 300, 'display' => '5 dakikada bir']; return $s; });
add_action('init', function () { if (!wp_next_scheduled('rb_yayin_cron')) wp_schedule_event(time(), 'rb_bes', 'rb_yayin_cron'); });
add_action('rb_yayin_cron', 'rb_yayin_kontrol');
