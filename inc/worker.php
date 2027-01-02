<?php
/**
 * Worker bölümü (eski depo rbarut33/RBarut33-tema inc/worker.php'den aktarıldı):
 * Panel sayfasındaki düz metin/JSON verisini çözer; platform sayıları,
 * görseller, canlı/geçmiş yayın adresleri buradan beslenir.
 */
if (!defined('ABSPATH')) exit;

function rbarut33_worker_url() {
    if (defined('RB_WORKER_URL') && RB_WORKER_URL) return RB_WORKER_URL;
    $ozel = function_exists('get_theme_mod') ? get_theme_mod('rb_worker_url', '') : '';
    return $ozel ? $ozel : 'https://web.rbarut33.workers.dev/x7k2mq';
}

function rbarut33_worker_parse($html) {
    $s = array('platformlar' => array(), 'sayilar' => array(), 'profil' => array());
    if (!$html) return $s;
    $metin = html_entity_decode(wp_strip_all_tags((string) $html), ENT_QUOTES, 'UTF-8');

    // Platform blokları: YouTube/Twitch/Kick/Facebook satırları
    $harita = array('youtube' => 'yt', 'twitch' => 'tw', 'kick' => 'kick', 'facebook' => 'fb');
    foreach ($harita as $ad => $k) {
        if (preg_match('/' . $ad . '\s*[:\-]?\s*(https?:\/\/[^\s<]+)/i', $metin, $m)) {
            $s['platformlar'][$k] = array('key' => $k, 'ad' => ucfirst($ad), 'url' => rtrim($m[1], '.,)'));
        }
    }
    if (preg_match('/ÜYE\s*[:\-]?\s*([\d\.,]+)/i', $metin, $m)) {
        $s['sayilar']['uye'] = preg_replace('/[^\d]/', '', $m[1]);
    }
    if (preg_match('/GÖRSEL\s*[:\-]?\s*(https?:\/\/[^\s<]+)/i', $metin, $m)) {
        $s['profil']['img'] = rtrim($m[1], '.,)');
    }
    if (preg_match('/GEÇMİŞ YAYIN\s*[:\-]?\s*(https?:\/\/[^\s<]+)/i', $metin, $m)) {
        $s['profil']['gecmisUrl'] = rtrim($m[1], '.,)');
    }
    if (preg_match('/CANLI YAYIN\s*[:\-]?\s*([^\n\r]+)/i', $metin, $m)) {
        $v = trim($m[1]);
        $kapali = array('', 'yok', 'hayır', 'hayir', 'kapalı', 'kapali', 'no', 'false', '-', '—');
        $canli = !in_array(mb_strtolower($v, 'UTF-8'), $kapali, true);
        $vid = '';
        if ($canli && preg_match('/[A-Za-z0-9_-]{11}/', $v, $vm)) $vid = $vm[0];
        $s['profil']['canli'] = $canli;
        $s['profil']['videoId'] = $vid;
        if ($canli && isset($s['platformlar']['yt'])) {
            $s['platformlar']['yt']['live'] = true;
            if ($vid) $s['platformlar']['yt']['videoId'] = $vid;
        }
    }
    return $s;
}

function rbarut33_worker_from_json($j) {
    if (!is_array($j)) return array('platformlar' => array(), 'sayilar' => array(), 'profil' => array());
    $s = array(
        'platformlar' => isset($j['platformlar']) && is_array($j['platformlar']) ? $j['platformlar'] : array(),
        'sayilar'     => isset($j['sayilar']) && is_array($j['sayilar']) ? $j['sayilar'] : array(),
        'profil'      => isset($j['profil']) && is_array($j['profil']) ? $j['profil'] : array(),
    );
    return $s;
}

function rbarut33_worker_data($force = false) {
    if (!$force) {
        $c = get_transient('rb_worker_data');
        if (is_array($c) && $c) return $c;
    }
    $veri = array('platformlar' => array(), 'sayilar' => array(), 'profil' => array());
    $r = wp_remote_get(rbarut33_worker_url(), array('timeout' => 6, 'headers' => array('Accept' => 'application/json, text/html')));
    $ok = false;
    if (!is_wp_error($r) && wp_remote_retrieve_response_code($r) === 200) {
        $govde = wp_remote_retrieve_body($r);
        $json = json_decode($govde, true);
        if (is_array($json) && (isset($json['platformlar']) || isset($json['sayilar']) || isset($json['profil']))) {
            $veri = rbarut33_worker_from_json($json);
            $ok = true;
        } else {
            $veri = rbarut33_worker_parse($govde);
            $ok = !empty($veri['platformlar']) || !empty($veri['sayilar']) || !empty($veri['profil']);
        }
    }
    if ($ok) {
        update_option('rb_worker_last', $veri, false);
        update_option('rb_worker_status', array('t' => time(), 'ok' => true, 'm' => ''), false);
    } else {
        $son = get_option('rb_worker_last', array());
        if (is_array($son) && $son) $veri = $son;
        update_option('rb_worker_status', array('t' => time(), 'ok' => false, 'm' => 'Worker okunamadı, son başarılı veri kullanılıyor.'), false);
    }
    set_transient('rb_worker_data', $veri, 60);
    return $veri;
}

function rbarut33_worker_ajax() {
    $veri = rbarut33_worker_data();
    if (empty($veri['sayilar']) && empty($veri['platformlar'])) {
        $veri['wurl'] = rbarut33_worker_url();
    }
    wp_send_json($veri);
}
add_action('wp_ajax_rbarut33_pf', 'rbarut33_worker_ajax');
add_action('wp_ajax_nopriv_rbarut33_pf', 'rbarut33_worker_ajax');
