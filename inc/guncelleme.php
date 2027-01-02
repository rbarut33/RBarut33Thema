<?php
/**
 * Galaxy Bordo - GitHub guncelleme denetimi.
 * Depo: rbarut33/RBarut33Thema. Guncelleme, depodaki en son Release'in
 * galaxy-bordo zip ekinden (yoksa master dali zip'inden) alinir.
 * Surum, Release etiketi (vX.Y.Z) veya style.css Version satirindan okunur.
 */
if (!defined('ABSPATH')) exit;

define('RB_GUNCELLEME_REPO', 'rbarut33/RBarut33Thema');

function rb_guncelleme_bilgisi() {
    $onbellek = get_transient('rb_guncelleme_bilgi');
    if (is_array($onbellek) && isset($onbellek['version'])) return $onbellek;
    $bilgi = array('version' => '', 'package' => '');
    $resp = wp_remote_get('https://api.github.com/repos/' . RB_GUNCELLEME_REPO . '/releases/latest', array(
        'timeout' => 12,
        'headers' => array('Accept' => 'application/vnd.github+json', 'User-Agent' => 'GalaxyBordo/' . RB_THEME_VERSION),
    ));
    if (!is_wp_error($resp) && (int) wp_remote_retrieve_response_code($resp) === 200) {
        $veri = json_decode((string) wp_remote_retrieve_body($resp), true);
        if (is_array($veri)) {
            $etiket = isset($veri['tag_name']) ? ltrim((string) $veri['tag_name'], 'vV') : '';
            if ($etiket && preg_match('/^[0-9]+\.[0-9]+\.[0-9]+$/', $etiket)) $bilgi['version'] = $etiket;
            if (!empty($veri['assets']) && is_array($veri['assets'])) {
                foreach ($veri['assets'] as $ek) {
                    $ad = isset($ek['name']) ? (string) $ek['name'] : '';
                    if (substr(strtolower($ad), -4) === '.zip' && strpos($ad, 'galaxy') !== false && !empty($ek['browser_download_url'])) {
                        $bilgi['package'] = (string) $ek['browser_download_url'];
                        break;
                    }
                }
            }
        }
    }
    if (!$bilgi['version']) {
        $css_resp = wp_remote_get('https://raw.githubusercontent.com/' . RB_GUNCELLEME_REPO . '/master/style.css', array('timeout' => 10));
        if (!is_wp_error($css_resp) && (int) wp_remote_retrieve_response_code($css_resp) === 200
            && preg_match('/^Version:\s*([0-9]+\.[0-9]+\.[0-9]+)/m', (string) wp_remote_retrieve_body($css_resp), $m)) {
            $bilgi['version'] = trim($m[1]);
        }
    }
    if (!$bilgi['package'] && $bilgi['version']) {
        $bilgi['package'] = 'https://github.com/' . RB_GUNCELLEME_REPO . '/releases/download/v' . $bilgi['version'] . '/galaxy-bordo-v' . $bilgi['version'] . '.zip';
    }
    if ($bilgi['version']) set_transient('rb_guncelleme_bilgi', $bilgi, 12 * HOUR_IN_SECONDS);
    return $bilgi;
}

add_filter('pre_set_site_transient_update_themes', function ($transient) {
    if (empty($transient->checked)) return $transient;
    $slug = get_stylesheet();
    if (!isset($transient->checked[$slug])) return $transient;
    $bilgi = rb_guncelleme_bilgisi();
    if (!empty($bilgi['version']) && version_compare($bilgi['version'], $transient->checked[$slug], '>')) {
        $transient->response[$slug] = array(
            'theme' => $slug,
            'version' => $bilgi['version'],
            'url' => 'https://github.com/' . RB_GUNCELLEME_REPO . '/releases',
            'package' => $bilgi['package'],
            'requires' => '6.0',
            'tested' => '6.7',
        );
    }
    return $transient;
});
