<?php
if (!defined('ABSPATH')) exit;

/**
 * İçerik sağlayıcısının yazısı yayımlandığında yazı sahibine
 * site içi bildirim ve e-posta gönderir.
 */
add_action('transition_post_status', function ($yeni, $eski, $yazi) {
    if (!$yazi instanceof WP_Post || $yazi->post_type !== 'post') return;
    if ($yeni !== 'publish' || $eski === 'publish') return;

    $yazar_id = (int) $yazi->post_author;
    $yazar = get_userdata($yazar_id);
    if (!$yazar || !array_intersect(['author', 'contributor'], (array) $yazar->roles)) return;

    // Yayın işlemini gerçekleştiren oturum açmış yönetici/editörün adı.
    $islemi_yapan_id = get_current_user_id();
    $islemi_yapan = $islemi_yapan_id ? get_userdata($islemi_yapan_id) : false;
    $imza = $islemi_yapan ? $islemi_yapan->display_name : 'RBarut33 Yönetimi';

    $baslik = wp_strip_all_tags(get_the_title($yazi));
    // Bildirim, içerik sağlayıcısının istatistiklerindeki ilgili yazı başlığına gider.
    $adres = add_query_arg('yazi', (int) $yazi->ID, rb_url('istatistik')) . '#rb-yazi-' . (int) $yazi->ID;
    $zaman = wp_date('d.m.Y H:i');

    // Site içi bildirim: mevcut zil/bildirim altyapısını kullan.
    if (!get_post_meta($yazi->ID, '_rb_yayin_site_bildirildi', true)) {
        $metin = "Yazınız yayımlanmıştır: {$baslik}\n\nSaygılarımızla,\n{$imza}";
        rb_bildir($yazar_id, $metin, $adres);
        update_post_meta($yazi->ID, '_rb_yayin_site_bildirildi', time());
    }

    // E-posta: site içi bildirimden bağımsız olarak gönderilir.
    if (!get_post_meta($yazi->ID, '_rb_yayin_eposta_gonderildi', true) && is_email($yazar->user_email)) {
        $site = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
        $konu = $site . ' - Yazınız yayımlandı';
        $govde =
            "Merhaba {$yazar->display_name},\n\n" .
            "İçerik sağlayıcısı olarak gönderdiğiniz yazı yayımlanmıştır.\n\n" .
            "Yazı başlığı: {$baslik}\n" .
            "Yayın tarihi: {$zaman}\n" .
            "Yazı bağlantısı: {$adres}\n\n" .
            "Saygılarımızla,\n{$imza}\n{$site}";

        $gonderildi = wp_mail(
            $yazar->user_email,
            $konu,
            $govde,
            ['Content-Type: text/plain; charset=UTF-8']
        );

        if ($gonderildi) {
            update_post_meta($yazi->ID, '_rb_yayin_eposta_gonderildi', time());
        }
    }
}, 20, 3);
