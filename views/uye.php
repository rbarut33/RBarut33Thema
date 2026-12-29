<?php
if (!defined('ABSPATH')) exit;
$ben = get_current_user_id();
$kisi = absint($_GET['kisi'] ?? 0);
$u = $kisi ? get_userdata($kisi) : false;
get_header();
echo '<div class="rb-sosyal">';
if (!$u) echo '<section class="rb-s-uyari"><h1>Üye bulunamadı</h1></section>';
elseif ($ben && rb_blok_var($kisi, $ben)) echo '<section class="rb-s-uyari"><h1>Bu kişi sizi engelledi</h1></section>';
elseif ($ben && rb_blok_var($ben, $kisi)) echo '<section class="rb-s-uyari"><h1>Bu kişiyi engellediniz</h1><a href="'.esc_url(rb_url('engellenenler')).'">Engeli kaldırmak için Engellenenler sayfasına git</a></section>';
else {
    $gorur = rb_profil_gorur($kisi, $ben);
    echo '<section class="rb-s-kart">'.rb_avatar_img(rb_foto($kisi), 'rb-buyuk').'<h1>'.esc_html($u->display_name).'</h1><h2 class="screen-reader-text">Profil bilgileri</h2><p><b>'.esc_html(rb_rol_adi($kisi)).'</b></p>';
    echo '<p>'.esc_html($gorur ? $u->description : 'Bu profil herkese açık değil.').'</p><div class="rb-s-sira">';
    if (!$ben) echo '<a href="'.esc_url(wp_login_url(rb_uye_url($kisi))).'">👤+ Arkadaş eklemek için oturum aç</a>';
    elseif ($ben !== $kisi) {
        if (in_array($kisi, rb_liste($ben, 'rb_arkadas'), true)) rb_sosyal_dugme($kisi, 'sil', 'Arkadaşlıktan çıkar');
        elseif (in_array($kisi, rb_liste($ben, 'rb_istek'), true)) rb_sosyal_dugme($kisi, 'kabul', 'İsteği kabul et');
        elseif (in_array($ben, rb_liste($kisi, 'rb_istek'), true)) echo '<span>İstek gönderildi</span>';
        else rb_sosyal_dugme($kisi, 'iste', '👤+ Arkadaş ekle');
        if ($gorur) echo '<a class="rb-s-btn" href="'.esc_url(add_query_arg('kisi', $kisi, rb_url('mesajlar'))).'">✉ Mesaj yaz</a>';
        if (rb_rutbe($kisi) < 2) rb_sosyal_dugme($kisi, 'engelle', 'Engelle');
    }
    echo '</div></section>';
    $yazilar = $gorur ? get_posts(['author' => $kisi, 'numberposts' => 20, 'suppress_filters' => false]) : [];
    if ($yazilar) {
        echo '<section class="rb-kutu"><h3>Yazıları</h3><ul>';
        foreach ($yazilar as $p) echo '<li><a href="'.esc_url(get_permalink($p)).'">'.esc_html(wp_strip_all_tags(get_the_title($p))).'</a></li>';
        echo '</ul></section>';
    }
}
echo '</div>';
get_footer();
