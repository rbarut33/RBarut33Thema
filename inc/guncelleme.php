<?php
/**
 * Galaxy Bordo - GitHub guncelleme denetimi.
 * Depo: rbarut33/RBarut33Thema (master). Tema surumu style.css'teki Version satirindan okunur.
 * Yeni surum varsa WordPress tema guncellemesi olarak sunulur.
 */
if (!defined('ABSPATH')) exit;

define('RB_GUNCELLEME_REPO', 'rbarut33/RBarut33Thema');
define('RB_GUNCELLEME_BRANCH', 'master');

function rb_guncelleme_uzak_surum() {
    $url = 'https://raw.githubusercontent.com/' . RB_GUNCELLEME_REPO . '/' . RB_GUNCELLEME_BRANCH . '/style.css';
    $resp = wp_remote_get($url, array('timeout' => 10, 'redirection' => 2));
    if (is_wp_error($resp) || (int) wp_remote_retrieve_response_code($resp) !== 200) return '';
    $css = (string) wp_remote_retrieve_body($resp);
    if (preg_match('/^Version:\s*([0-9]+\.[0-9]+\.[0-9]+)/m', $css, $m)) return trim($m[1]);
    return '';
}

add_filter('pre_set_site_transient_update_themes', function ($transient) {
    if (empty($transient->checked)) return $transient;
    $slug = get_stylesheet();
    if (!isset($transient->checked[$slug])) return $transient;
    $mevcut = $transient->checked[$slug];
    $uzak = rb_guncelleme_uzak_surum();
    if ($uzak && version_compare($uzak, $mevcut, '>')) {
        $transient->response[$slug] = array(
            'theme' => $slug,
            'version' => $uzak,
            'url' => 'https://github.com/' . RB_GUNCELLEME_REPO . '/releases',
            'package' => 'https://github.com/' . RB_GUNCELLEME_REPO . '/archive/refs/heads/' . RB_GUNCELLEME_BRANCH . '.zip',
            'requires' => '6.0',
            'tested' => '6.7',
        );
    }
    return $transient;
});

add_filter('site_transient_update_themes', function ($transient) {
    if (empty($transient->checked)) return $transient;
    $slug = get_stylesheet();
    if (isset($transient->checked[$slug]) && ($t = get_transient('rb_guncelleme_' . $slug)) && $t) {
        if (!isset($transient->response[$slug])) {
            $transient->response[$slug] = array(
                'theme' => $slug,
                'version' => $t,
                'url' => 'https://github.com/' . RB_GUNCELLEME_REPO . '/releases',
                'package' => 'https://github.com/' . RB_GUNCELLEME_REPO . '/archive/refs/heads/' . RB_GUNCELLEME_BRANCH . '.zip',
            );
        }
    }
    return $transient;
});

add_action('init', function () {
    if (!current_user_can('update_themes')) return;
    if (get_transient('rb_guncelleme_kontrol')) return;
    set_transient('rb_guncelleme_kontrol', 1, DAY_IN_SECONDS);
    $uzak = rb_guncelleme_uzak_surum();
    if ($uzak && version_compare($uzak, RB_THEME_VERSION, '>')) {
        set_transient('rb_guncelleme_' . get_stylesheet(), $uzak, DAY_IN_SECONDS);
    }
});
