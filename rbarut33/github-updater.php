<?php
/**
 * RBarut33Thema GitHub tema güncellemeleri.
 */
if (!defined('ABSPATH')) {
    exit;
}

function rbarut33_github_update($transient) {
    if (!is_object($transient) || empty($transient->checked['rbarut33'])) {
        return $transient;
    }
    $cache = get_site_transient('rbarut33_github_version');
    if (false === $cache) {
        $response = wp_remote_get('https://raw.githubusercontent.com/rbarut33/RBarut33Thema/master/rbarut33/style.css', array('timeout' => 10));
        if (is_wp_error($response) || 200 !== wp_remote_retrieve_response_code($response)) {
            return $transient;
        }
        $css = wp_remote_retrieve_body($response);
        if (!preg_match('/^\s*\*?\s*Version:\s*([0-9][0-9a-zA-Z.\-]*)/mi', substr($css, 0, 8192), $match)) {
            return $transient;
        }
        $cache = $match[1];
        set_site_transient('rbarut33_github_version', $cache, 6 * HOUR_IN_SECONDS);
    }
    if (version_compare($cache, $transient->checked['rbarut33'], '>')) {
        $transient->response['rbarut33'] = array(
            'theme'       => 'rbarut33',
            'new_version' => $cache,
            'url'         => 'https://github.com/rbarut33/RBarut33Thema',
            'package'     => 'https://github.com/rbarut33/RBarut33Thema/releases/latest/download/rbarut33.zip',
        );
    } else {
        unset($transient->response['rbarut33']);
    }
    return $transient;
}
add_filter('pre_set_site_transient_update_themes', 'rbarut33_github_update');

function rbarut33_github_source($source, $remote_source, $upgrader, $hook_extra = array()) {
    if (empty($hook_extra['theme']) || 'rbarut33' !== $hook_extra['theme']) {
        return $source;
    }
    global $wp_filesystem;
    $theme_source = trailingslashit($source);
    if (!$wp_filesystem->is_file($theme_source . 'style.css')) {
        $theme_source .= 'rbarut33/';
    }
    if (!$wp_filesystem->is_file($theme_source . 'style.css')) {
        return new WP_Error('rbarut33_missing_theme', 'RBarut33 tema klasörü bulunamadı.');
    }
    return $theme_source;
}
add_filter('upgrader_source_selection', 'rbarut33_github_source', 9, 4);

function rbarut33_github_clear_cache() {
    delete_site_transient('rbarut33_github_version');
}
add_action('delete_site_transient_update_themes', 'rbarut33_github_clear_cache');
