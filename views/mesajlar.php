<?php
if (!defined('ABSPATH')) exit;
if (!isset($_GET['onizle']) && is_user_logged_in() && rb_onayli(get_current_user_id())) {
    get_header();
    echo '<h1 class="screen-reader-text">Özel mesajlar</h1>';
    echo '<h2 class="screen-reader-text">Mesajlaşma alanı</h2>';
    rb_sohbet_kutusu(true, 'ozel');
    get_footer();
    return;
}
include get_template_directory().'/views/giris.php';
