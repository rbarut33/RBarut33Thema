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
