<?php
if (!defined('ABSPATH')) exit;

// Plugin Update Checker v6 requires PHP 7.4+. Keep the theme usable on older PHP,
// but only enable GitHub updates when the runtime supports the bundled library.
if (PHP_VERSION_ID < 70400) return;

$rb_puc_loader = get_template_directory() . '/inc/plugin-update-checker/plugin-update-checker.php';
if (!is_readable($rb_puc_loader)) return;
require_once $rb_puc_loader;

if (class_exists('YahnisElsts\\PluginUpdateChecker\\v6\\PucFactory')) {
    $rb_update_checker = YahnisElsts\PluginUpdateChecker\v6\PucFactory::buildUpdateChecker(
        'https://github.com/rbarut33/RBarut33Thema/',
        get_template_directory() . '/functions.php',
        basename(get_template_directory())
    );
    $rb_update_checker->setBranch('master');
}
