<?php
if (!isset($_GET['onizle']) && is_user_logged_in() && rb_onayli(get_current_user_id())) {
    get_header();
    echo '<h1 class="screen-reader-text">Sohbet</h1>';
    rb_sohbet_kutusu(true);
    get_footer();
    return;
}
include get_template_directory().'/views/giris.php';
