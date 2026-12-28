<?php
if (!defined('ABSPATH')) exit;
add_action('customize_register', function ($wp) {
    $wp->add_section('rb_settings', ['title' => 'RBarut33 Ayarları', 'priority' => 30]);
    $alanlar = [
        'rb_yt_kanal_id' => ['YouTube kanal kimliği (UC ile başlar)', 'text'],
        'rb_yt_canli' => ['YouTube canlı/son canlı bağlantısı', 'text'],
        'rb_yt_sayi' => ['YouTube abone sayısı', 'text'],
        'rb_tw_canli' => ['Twitch bağlantısı', 'text'], 'rb_tw_sayi' => ['Twitch takipçi sayısı', 'text'],
        'rb_kick_canli' => ['Kick bağlantısı', 'text'], 'rb_kick_sayi' => ['Kick takipçi sayısı', 'text'],
        'rb_fb_canli' => ['Facebook bağlantısı', 'text'], 'rb_fb_sayi' => ['Facebook takipçi sayısı', 'text'],
        'rb_ig_canli' => ['Instagram bağlantısı', 'text'], 'rb_ig_sayi' => ['Instagram takipçi sayısı', 'text'],
        'rb_tt_canli' => ['TikTok bağlantısı', 'text'], 'rb_tt_sayi' => ['TikTok takipçi sayısı', 'text'],
        'rb_giphy' => ['GIPHY API anahtarı (özel mesajda GIF arama)', 'text'],
        'rb_destek_url' => ['Bağış butonunun bağlantısı', 'text'],
        'rb_app_play_url' => ['RBarut33 Android uygulaması — Google Play bağlantısı', 'url'],
        'rb_app_apk_url' => ['RBarut33 Android uygulaması — APK indirme bağlantısı', 'url'],
        'rb_ceviri' => ['Otomatik çeviri (kişinin diline)', 'checkbox'],
        'rb_ceviri_anahtar' => ['Google Cloud Translation API anahtarı (isteğe bağlı)', 'text'],
        'rb_yasak_kelime' => ['Sohbette yıldızlanacak kelimeler (virgülle)', 'text'],
        'rb_bakim_web' => ['Web bakım modu', 'checkbox'], 'rb_bakim_chat' => ['Sohbet bakım modu', 'checkbox'],
        'rb_bakim_mesaj' => ['Bakım mesajı', 'text'], 'rb_bakim_bitis' => ['Bakım bitiş (örn. 23:00)', 'text'],
        'rb_yon_youtube' => ["/?kaynak=youtube bağlantısı sohbeti açsın", 'checkbox'],
        'rb_yon_diger' => ['Diğer sitelerden geleni özel adrese gönder', 'checkbox'],
        'rb_yon_adres' => ['Özel yönlendirme adresi', 'text'],
    ];
    $wp->add_setting('rb_kanal_foto', ['default' => '', 'sanitize_callback' => 'esc_url_raw']);
    $wp->add_control(new WP_Customize_Image_Control($wp, 'rb_kanal_foto', ['label' => 'Kanal / profil fotoğrafı', 'section' => 'rb_settings']));
    foreach ($alanlar as $id => $v) {
        $wp->add_setting($id, [
            'default' => in_array($id, ['rb_yon_youtube', 'rb_ceviri'], true) ? 1 : ($v[1] === 'checkbox' ? 0 : ''),
            'sanitize_callback' => $v[1] === 'checkbox' ? 'absint' : ($v[1] === 'url' ? 'esc_url_raw' : 'sanitize_text_field'),
        ]);
        $wp->add_control($id, ['label' => $v[0], 'section' => 'rb_settings', 'type' => $v[1]]);
    }
});
