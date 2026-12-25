<?php
if (!defined('ABSPATH')) exit;
if (!isset($_GET['onizle']) && is_user_logged_in() && rb_onayli(get_current_user_id())) {
    get_header();
    rb_sohbet_kutusu(true, 'ozel');
    get_footer();
    return;
}
include get_template_directory().'/views/giris.php';
