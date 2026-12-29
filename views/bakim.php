<?php
if (!defined('ABSPATH')) { exit; }
$rb_hata_neden = '503';
$rb_bakim_mesaji = get_theme_mod('rb_bakim_mesaj') ?: 'Kısa bir bakım yapıyoruz. Lütfen biraz sonra yeniden deneyin.';
get_header();
include get_template_directory() . '/pages/hata.php';
get_footer();
