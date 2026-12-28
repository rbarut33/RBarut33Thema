<?php
if (!defined('ABSPATH')) exit;
if (!is_user_logged_in()) { wp_safe_redirect(wp_login_url(rb_url('arkadaslar'))); exit; }
$ben = get_current_user_id();
$satir = function ($id, array $dugmeler, $link = true) {
    $u = get_userdata($id);
    if (!$u) return;
    echo '<li>'.rb_avatar_img(rb_foto($id));
    echo $link ? '<a href="'.esc_url(rb_uye_url($id)).'">'.esc_html($u->display_name).'</a>' : '<b>'.esc_html($u->display_name).'</b>';
    foreach ($dugmeler as $islem => $yazi) rb_sosyal_dugme($id, $islem, $yazi);
    echo '</li>';
};
get_header();
echo '<div class="rb-sosyal">';
foreach ([
    ['Arkadaşlık istekleri', 'rb_istek', ['kabul' => 'Kabul et', 'sil' => 'Reddet'], 'Bekleyen istek yok.'],
    ['Arkadaşlarım', 'rb_arkadas', ['sil' => 'Çıkar', 'engelle' => 'Engelle'], 'Henüz arkadaşın yok.'],
] as [$baslik, $anahtar, $dugmeler, $bos]) {
    $l = rb_liste($ben, $anahtar);
    echo '<section class="rb-kutu"><h3>'.$baslik.' ('.count($l).')</h3><ul>';
    foreach ($l as $id) $satir($id, $dugmeler, $anahtar !== 'rb_blok');
    if (!$l) echo '<li>'.$bos.'</li>';
    echo '</ul></section>';
}
echo '</div>';
get_footer();
