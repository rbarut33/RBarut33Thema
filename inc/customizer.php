<?php
/**
 * Özelleştirici ayarları: logo, sohbet erişim isteği, bağış, platform
 * bağlantıları, YouTube, bakım ve alt bilgi metinleri.
 * (Görünüm > Özelleştir içinden yönetilir; tasarım birebir korunur.)
 */
if (!defined('ABSPATH')) exit;

add_action('customize_register', function ($wp_customize) {
    $wp_customize->add_section('rb_genel', array(
        'title' => 'RBarut33 — Genel',
        'priority' => 30,
    ));

    // Logo yazısı (başlıktaki "LOGO")
    $wp_customize->add_setting('rb_logo_yazi', array('default' => 'LOGO', 'sanitize_callback' => 'sanitize_text_field'));
    $wp_customize->add_control('rb_logo_yazi', array(
        'label' => 'Logo yazısı', 'section' => 'rb_genel', 'type' => 'text',
        'description' => 'Başlığın sol üstünde görünür.',
    ));

    // Logo görseli (boş bırakılırsa temadaki eski depo logosu kullanılır)
    $wp_customize->add_setting('rb_logo_gorsel', array('default' => '', 'sanitize_callback' => 'esc_url_raw'));
    $wp_customize->add_control('rb_logo_gorsel', array(
        'label' => 'Logo görseli adresi', 'section' => 'rb_genel', 'type' => 'url',
        'description' => 'Boş bırakılırsa temadaki logo-wide.png kullanılır.',
    ));

    // Worker adresi (platform sayıları ve canlı durumu buradan okunur)
    $wp_customize->add_setting('rb_worker_url', array('default' => '', 'sanitize_callback' => 'esc_url_raw'));
    $wp_customize->add_control('rb_worker_url', array(
        'label' => 'Worker adresi', 'section' => 'rb_genel', 'type' => 'url',
        'description' => 'Boş bırakılırsa varsayılan Worker adresi kullanılır.',
    ));

    // Arama: isteğe bağlı TURN sunucusu (doğrudan bağlantı kurulamayan ağlar için)
    foreach (array(
        'rb_turn_url'       => array('Arama: TURN adresi (isteğe bağlı)', 'Örnek: turn:sunucu.com:3478. Boşsa yalnızca doğrudan bağlantı denenir.'),
        'rb_turn_kullanici' => array('Arama: TURN kullanıcı adı', ''),
        'rb_turn_sifre'     => array('Arama: TURN şifresi', 'Giriş yapan üyelerin tarayıcısına gönderilir; başka yerde kullandığın bir şifre yazma.'),
    ) as $anahtar => $b) {
        $wp_customize->add_setting($anahtar, array('default' => '', 'sanitize_callback' => 'sanitize_text_field'));
        $wp_customize->add_control($anahtar, array('label' => $b[0], 'section' => 'rb_genel', 'type' => 'text', 'description' => $b[1]));
    }

    // Sohbet erişim isteği metni
    $wp_customize->add_setting('rb_sohbet_erisim_metni', array(
        'default' => 'Sohbete katılmak için giriş yapman ve hesabının onaylanması gerekir.',
        'sanitize_callback' => 'sanitize_textarea_field',
    ));
    $wp_customize->add_control('rb_sohbet_erisim_metni', array(
        'label' => 'Sohbet erişim uyarısı', 'section' => 'rb_genel', 'type' => 'textarea',
    ));

    // Bağış bağlantısı ve metni
    $wp_customize->add_setting('rb_bagis_baglanti', array('default' => '', 'sanitize_callback' => 'esc_url_raw'));
    $wp_customize->add_control('rb_bagis_baglanti', array(
        'label' => 'Bağış bağlantısı', 'section' => 'rb_genel', 'type' => 'url',
    ));
    $wp_customize->add_setting('rb_bagis_metni', array(
        'default' => 'Siteyi desteklemek için bağış yapabilirsin. Bağış metni ve bağış yöntemleri burada yer alır.',
        'sanitize_callback' => 'sanitize_textarea_field',
    ));
    $wp_customize->add_control('rb_bagis_metni', array(
        'label' => 'Bağış sayfası metni', 'section' => 'rb_genel', 'type' => 'textarea',
    ));

    // Platform bağlantıları (varsayılanlar eski depo temalarındaki gerçek değerlerdir;
    // kullanıcı hiç ayar yapmasa bile sağ menüde sosyal bağlantılar ve sayılar görünür)
    $platform_varsayilan = array(
        'youtube'   => array('https://www.youtube.com/channel/UCf0i4BAP7zvwmQ2qKAXR8xw', ''),
        'twitch'    => array('https://www.twitch.tv/raborneluno', ''),
        'kick'      => array('https://kick.com/raborneluno', ''),
        'facebook'  => array('https://www.facebook.com/922600214280150', ''),
        'instagram' => array('', ''),
        'tiktok'    => array('', ''),
    );
    $platformlar = array(
        'youtube'   => 'YouTube',
        'twitch'    => 'Twitch',
        'kick'      => 'Kick',
        'facebook'  => 'Facebook',
        'instagram' => 'Instagram',
        'tiktok'    => 'TikTok',
    );
    foreach ($platformlar as $anahtar => $ad) {
        $v = $platform_varsayilan[$anahtar];
        $wp_customize->add_setting('rb_platform_' . $anahtar, array('default' => $v[0], 'sanitize_callback' => 'esc_url_raw'));
        $wp_customize->add_control('rb_platform_' . $anahtar, array(
            'label' => $ad . ' bağlantısı', 'section' => 'rb_genel', 'type' => 'url',
        ));
        $wp_customize->add_setting('rb_platform_' . $anahtar . '_sayi', array('default' => $v[1], 'sanitize_callback' => 'sanitize_text_field'));
        $wp_customize->add_control('rb_platform_' . $anahtar . '_sayi', array(
            'label' => $ad . ' abone/takipçi sayısı (sağ menüde görünür)', 'section' => 'rb_genel', 'type' => 'text',
        ));
    }

    // YouTube kanal kimliği (canlı yayın durumu ve videolar için)
    $wp_customize->add_setting('rb_youtube_kanal', array('default' => 'UCf0i4BAP7zvwmQ2qKAXR8xw', 'sanitize_callback' => 'sanitize_text_field'));
    $wp_customize->add_control('rb_youtube_kanal', array(
        'label' => 'YouTube kanal kimliği (UC...)', 'section' => 'rb_genel', 'type' => 'text',
        'description' => 'Boş bırakılırsa canlı yayın durumu gösterilmez.',
    ));

    // Bakım modu
    $wp_customize->add_setting('rb_bakim_metni', array(
        'default' => 'Site şu an bakımda. Kısa süre sonra geri döneceğiz.',
        'sanitize_callback' => 'sanitize_textarea_field',
    ));
    $wp_customize->add_control('rb_bakim_metni', array(
        'label' => 'Bakım ekranı metni', 'section' => 'rb_genel', 'type' => 'textarea',
    ));

    // Alt bilgi metinleri
    $wp_customize->add_setting('rb_ayak_sag', array('default' => 'RBarut33', 'sanitize_callback' => 'sanitize_text_field'));
    $wp_customize->add_control('rb_ayak_sag', array(
        'label' => 'Alt bilgi sağ metin', 'section' => 'rb_genel', 'type' => 'text',
    ));
    $wp_customize->add_setting('rb_iletisim_eposta', array('default' => 'rbarut33@gmail.com', 'sanitize_callback' => 'sanitize_email'));
    $wp_customize->add_control('rb_iletisim_eposta', array(
        'label' => 'İletişim e-postası', 'section' => 'rb_genel', 'type' => 'email',
    ));
});

/**
 * Platform bağlantılarını dizi olarak döner: [anahtar => ['ad'=>..,'url'=>..,'sayi'=>..,'img'=>..,'canliUrl'=>..]]
 * Sayılar ve görseller Worker'dan okunur (canlı takipçi sayıları); Özelleştir'deki
 * elle yazılan değer yalnızca Worker verisi yoksa kullanılır.
 */
function rb_platformlar() {
    // Depo varsayılanları: Özelleştir'den hiç ayar yapılmasa bile sosyal bağlantılar görünür.
    $varsayilanlar = array(
        'youtube'  => array('url' => 'https://www.youtube.com/channel/UCf0i4BAP7zvwmQ2qKAXR8xw', 'sayi' => ''),
        'twitch'   => array('url' => 'https://www.twitch.tv/raborneluno', 'sayi' => ''),
        'kick'     => array('url' => 'https://kick.com/raborneluno', 'sayi' => ''),
        'facebook' => array('url' => 'https://www.facebook.com/922600214280150', 'sayi' => ''),
    );
    $platformlar = array(
        'youtube'   => 'YouTube',
        'twitch'    => 'Twitch',
        'kick'      => 'Kick',
        'facebook'  => 'Facebook',
        'instagram' => 'Instagram',
        'tiktok'    => 'TikTok',
    );
    $worker = function_exists('rbarut33_worker_data') ? rbarut33_worker_data() : array('platformlar' => array(), 'sayilar' => array());
    $wmap = array();
    foreach ((array) ($worker['platformlar'] ?? array()) as $p) {
        if (!is_array($p)) continue;
        $kim = strtolower((string) ($p['key'] ?? '') . ' ' . (string) ($p['url'] ?? ''));
        foreach (array('youtube' => 'youtube', 'twitch' => 'twitch', 'kick' => 'kick', 'facebook' => 'facebook') as $k => $ad) {
            if ((($p['key'] ?? '') === $k) || strpos($kim, $ad) !== false) { $wmap[$k] = $p; break; }
        }
    }
    $sonuc = array();
    foreach ($platformlar as $anahtar => $ad) {
        $url = get_theme_mod('rb_platform_' . $anahtar, '');
        if (!$url && isset($varsayilanlar[$anahtar])) $url = $varsayilanlar[$anahtar]['url'];
        $w = isset($wmap[$anahtar]) ? $wmap[$anahtar] : array();
        if (!$url && !empty($w['url'])) $url = $w['url'];
        if ($url) {
            // Worker sayısı ÖNCELİKLİDİR (elle yazılan eski değerler görünmez).
            $sayi = '';
            if (isset($worker['sayilar'][$anahtar]) && is_numeric($worker['sayilar'][$anahtar])) $sayi = number_format_i18n((int) $worker['sayilar'][$anahtar]);
            if ($sayi === '' && !empty($w['takipci'])) $sayi = is_numeric($w['takipci']) ? number_format_i18n((int) $w['takipci']) : $w['takipci'];
            // Worker bu alanı arada boş döndürürse son gelen gerçek sayı korunur
            $sonlar = (array) get_option('rb_son_sayilar', array());
            if ($sayi === '') $sayi = isset($sonlar[$anahtar]) ? $sonlar[$anahtar] : '';
            elseif (($sonlar[$anahtar] ?? '') !== $sayi) { $sonlar[$anahtar] = $sayi; update_option('rb_son_sayilar', $sonlar, false); }
            $sonuc[$anahtar] = array(
                'ad'   => $ad,
                'url'  => $url,
                'sayi' => $sayi,
                'img'  => !empty($w['img']) ? $w['img'] : '',
                'canliUrl' => !empty($w['canliUrl']) ? $w['canliUrl'] : '',
                'live' => !empty($w['live']),
                'isim' => !empty($w['ad']) ? $w['ad'] : '',
                'gecmisUrl' => !empty($w['gecmisUrl']) ? $w['gecmisUrl'] : '',
            );
        }
    }
    return $sonuc;
}
