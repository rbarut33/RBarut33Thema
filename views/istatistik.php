<?php
if (!defined('ABSPATH')) exit;
if (!current_user_can('edit_posts')) { wp_safe_redirect(rb_url('web')); exit; }
$ben = get_current_user_id();
$tumu = current_user_can('edit_others_posts');
$arg = ['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1, 'suppress_filters' => false];
if (!$tumu) $arg['author'] = $ben;
$yazilar = get_posts($arg);
$okunma = function ($p) { return (int) get_post_meta($p->ID, 'rb_okunma', true); };
usort($yazilar, function ($a, $b) use ($okunma) { return $okunma($b) <=> $okunma($a); });
$yazarlar = [];
foreach ($yazilar as $p) {
    $y = (int) $p->post_author;
    if (!isset($yazarlar[$y])) $yazarlar[$y] = [0, 0, 0];
    $yazarlar[$y][0]++; $yazarlar[$y][1] += $okunma($p); $yazarlar[$y][2] += (int) $p->comment_count;
}
get_header();
echo '<div class="rb-sosyal">';
echo '<section class="rb-kutu"><h3>'.($tumu ? 'İçerik sağlayıcıları' : 'İstatistiklerim').'</h3><ul>';
foreach ($yazarlar as $y => [$adet, $okuma, $yorum]) {
    $u = get_userdata($y);
    echo '<li><b>'.esc_html($u ? $u->display_name : 'Silinmiş üye').'</b><span>'.$adet.' yazı, '.number_format_i18n($okuma).' okunma, '.number_format_i18n($yorum).' yorum</span></li>';
}
if (!$yazarlar) echo '<li>Yayınlanmış yazın olunca burada görünür.</li>';
echo '</ul></section><section class="rb-kutu"><h3>Yazılar</h3><ul>';
foreach ($yazilar as $p) echo '<li><a href="'.esc_url(get_permalink($p)).'">'.esc_html(wp_strip_all_tags(get_the_title($p))).'</a><span>'.number_format_i18n($okunma($p)).' okunma, '.(int) $p->comment_count.' yorum</span></li>';
echo '</ul></section></div>';
get_footer();
