<?php
/**
 * RBarut33 teması — ana işlev dosyası.
 * Tasarım özgün HTML önizlemeden birebir alınmıştır; tüm veri WordPress'ten çekilir.
 */
if (!defined('ABSPATH')) exit;

define('RB_THEME_VERSION', '1.32.0');
define('RB_THEME_DIR', get_template_directory());

require_once RB_THEME_DIR . '/inc/helpers.php';
require_once RB_THEME_DIR . '/inc/eposta-sistemi.php';
require_once RB_THEME_DIR . '/inc/abonelik-sistemi.php';
require_once RB_THEME_DIR . '/inc/customizer.php';
require_once RB_THEME_DIR . '/inc/auth.php';
require_once RB_THEME_DIR . '/inc/ek-eposta.php';
require_once RB_THEME_DIR . '/inc/odalar.php';
require_once RB_THEME_DIR . '/inc/paylasim.php';
require_once RB_THEME_DIR . '/inc/istatistik.php';
require_once RB_THEME_DIR . '/inc/kadi-degistir.php';
require_once RB_THEME_DIR . '/inc/otp.php';
require_once RB_THEME_DIR . '/inc/etiket.php';
require_once RB_THEME_DIR . '/inc/kullanici-adi.php';
require_once RB_THEME_DIR . '/inc/zil.php';
require_once RB_THEME_DIR . '/inc/profil-kart.php';
require_once RB_THEME_DIR . '/inc/ajax.php';
require_once RB_THEME_DIR . '/inc/chat.php';
require_once RB_THEME_DIR . '/inc/ek.php';
require_once RB_THEME_DIR . '/inc/worker.php';
require_once RB_THEME_DIR . '/inc/canli.php';
require_once RB_THEME_DIR . '/inc/davet.php';
require_once RB_THEME_DIR . '/inc/arama.php';
require_once RB_THEME_DIR . '/inc/pwa.php';
require_once RB_THEME_DIR . '/inc/sosyal-ayarlar.php';
require_once RB_THEME_DIR . '/inc/avatar-kirpma.php';
require_once RB_THEME_DIR . '/inc/misafir.php';
require_once RB_THEME_DIR . '/inc/guncelleme.php';
require_once RB_THEME_DIR . '/inc/guvenlik-koprusu.php';

/* WordPress üst yönetim çubuğu sitede kimseye gösterilmez (kullanıcılar görmez). */
add_filter('show_admin_bar', '__return_false');

/* Admin çubuğu show_admin_bar filtresiyle tamamen gizlendiği için kaydırma gerekmez. */

/* ------------------------------------------------- Gerekli sayfaları otomatik oluştur */
/**
 * Tema etkinleşince (ve sürüm değişince) gerekli sayfaları şablonlarıyla oluşturur.
 * Böylece Sohbet / Mesajlar / Profil gibi bölümlerin bağlantıları her zaman çalışır;
 * kullanıcı ayrıca sayfa oluşturmak zorunda kalmaz.
 */
function rb_gerekli_sayfalar_olustur() {
    $sayfalar = array(
        'sohbet'           => array('Sohbet', 'page-sohbet.php'),
        'mesajlar'         => array('Mesajlar', 'page-mesajlar.php'),
        'profil'           => array('Profil', 'page-profil.php'),
        'bildirim'         => array('Bildirimler', 'page-bildirim.php'),
        'ayarlar'          => array('Ayarlar', 'page-ayarlar.php'),
        'abonelik'         => array('Abonelik', 'page-abonelik.php'),
        'giris'            => array('Giriş Yap', 'page-giris.php'),
        'kayit'            => array('Kayıt Ol', 'page-kayit.php'),
        'youtube'          => array('YouTube', 'page-youtube.php'),
        'canli'            => array('Canlı Yayın', 'page-canli.php'),
        'facebook'         => array('Facebook', 'page-facebook.php'),
        'twitch'           => array('Twitch', 'page-platform-profil.php'),
        'kick'             => array('Kick', 'page-platform-profil.php'),
        'instagram'        => array('Instagram', 'page-platform-profil.php'),
        'tiktok'           => array('TikTok', 'page-platform-profil.php'),
        'platformlar'      => array('Platformlar', 'page-platformlar.php'),
        'destekle'         => array('Destekle', 'page.php'),
        'hakkinda'         => array('Hakkında', 'page.php'),
        'iletisim'         => array('İletişim', 'page.php'),
        'gizlilik'         => array('Gizlilik Şartları', 'page.php'),
        'kullanim-sartlari' => array('Kullanım Şartları', 'page.php'),
    );
    foreach ($sayfalar as $slug => $bilgi) {
        $mevcut = get_page_by_path($slug);
        if ($mevcut) {
            // Sayfa var ama şablonu yoksa/yanlışsa düzelt (boş sayfa açılmaz).
            if (get_post_meta($mevcut->ID, '_wp_page_template', true) !== $bilgi[1]) {
                update_post_meta($mevcut->ID, '_wp_page_template', $bilgi[1]);
            }
            if ($mevcut->post_status !== 'publish') {
                wp_update_post(array('ID' => $mevcut->ID, 'post_status' => 'publish'));
            }
            continue;
        }
        $id = wp_insert_post(array(
            'post_title'   => $bilgi[0],
            'post_name'    => $slug,
            'post_status'  => 'publish',
            'post_type'    => 'page',
            'post_content' => '',
        ), true);
        if (!is_wp_error($id) && $id) {
            update_post_meta($id, '_wp_page_template', $bilgi[1]);
        }
    }
}
add_action('after_switch_theme', 'rb_gerekli_sayfalar_olustur');

/* Sürüm değiştiğinde (tema güncellenince) sayfaları ve sohbet tablolarını yeniden kur.
   Böylece kullanıcı temayı güncelleyince hiçbir bölüm kaybolmaz. */
add_action('init', function () {
    $kurulu = get_option('rb_galaxy_surumu', '');
    if ($kurulu === RB_THEME_VERSION) return;
    rb_gerekli_sayfalar_olustur();
    if (function_exists('rb_chat_tablolari_olustur')) rb_chat_tablolari_olustur();
    // Guvenlik mu-plugin'ini sunucuya kur/guncelle (tema degisse bile koruma surer).
    if (function_exists('rb_guvenlik_mu_kur')) rb_guvenlik_mu_kur();
    // v1.8: yönetici onayı kaldırıldı. Eski "onay bekliyor" kullanıcıları
    // toplu olarak onaylı yapılır; kayıt yalnızca e-posta doğrulamasıyla açılır.
    $eski = get_users(array(
        'meta_key'   => 'rb_onay_durumu',
        'meta_value' => 'bekliyor',
        'fields'     => 'ID',
        'number'     => -1,
    ));
    foreach ($eski as $rb_uid) {
        update_user_meta($rb_uid, 'rb_onay_durumu', 'onayli');
    }
    // Worker sayısı eskiyse önbelleği yenile (sayılar Worker'dan güncel gelsin).
    delete_transient('rb_worker_data');
    update_option('rb_galaxy_surumu', RB_THEME_VERSION, false);
});

/* ------------------------------------------------------------------ Kurulum */
add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('automatic-feed-links');
    add_theme_support('html5', array('search-form', 'comment-form', 'comment-list'));
    add_image_size('rb-kart', 640, 360, true);

    register_nav_menus(array(
        'sag-menu' => 'Sağ menü (içindekiler altı bağlantılar) — boş bırakılırsa varsayılan bağlantılar görünür',
    ));

    // Asistan rolü: onay, mesaj/yorum silme, susturma yetkileri (bkz. inc/ajax.php)
    if (!get_role('asistan')) {
        add_role('asistan', 'Asistan', array(
            'read'             => true,
            'upload_files'     => false,
            'moderate_comments' => true,
            'edit_posts'       => false,
        ));
    }
});

/* ------------------------------------------------------- CSS ve JS dosyaları */
add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style('rbarut33', get_stylesheet_uri(), array(), RB_THEME_VERSION);
    wp_enqueue_script('rb-qr', get_template_directory_uri() . '/assets/js/qrcode.js', array(), RB_THEME_VERSION, true);
    wp_enqueue_script('rbarut33', get_template_directory_uri() . '/assets/js/tema.js', array('rb-qr'), RB_THEME_VERSION, true);

    $rb_data = array(
        'ajaxUrl'  => admin_url('admin-ajax.php'),
        'nonce'    => wp_create_nonce('rb_nonce'),
        'otpNonce' => wp_create_nonce('rb_otp'),
        'guvenlikKayitHtml' => function_exists('rb_guvenlik_kayit_alanlari_html') ? rb_guvenlik_kayit_alanlari_html() : '',
        'girisli'  => is_user_logged_in(),
        'sohbetUrl' => rb_sayfa_url('sohbet'),
        'mesajlarUrl' => rb_sayfa_url('mesajlar'),
        'profilUrl' => rb_sayfa_url('profil'),
        'girisUrl' => rb_sayfa_url('giris'),
        'kayitUrl' => rb_sayfa_url('kayit'),
        'ayarlarUrl' => rb_sayfa_url('ayarlar'),
        'veriTasarruf' => function_exists('rb_veri_tasarruf_acik') ? rb_veri_tasarruf_acik() : false,
        'swUrl' => function_exists('rb_pwa_url') ? rb_pwa_url('sw') : '',
        'temaUrl' => get_template_directory_uri(),
        'homeUrl'  => home_url('/'),
    );
    wp_localize_script('rbarut33', 'rbAyar', $rb_data);
    // Eski önizleme betiklerinin beklediği köprüler:
    wp_add_inline_script('rbarut33', 'window.wpNonce=' . wp_json_encode(wp_create_nonce('rb_nonce')) . ';window.wpGirisli=' . (is_user_logged_in() ? 'true' : 'false') . ';', 'before');

    // Bildirim yoklaması (eski depo bildirim.js mantığı)
    if (is_user_logged_in()) {
        wp_enqueue_script('rb-bildirim', get_template_directory_uri() . '/assets/js/bildirim.js', array(), RB_THEME_VERSION, true);
        wp_localize_script('rb-bildirim', 'RB_BILDIRIM', array(
            'api'       => esc_url_raw(rest_url('rb/v1/durum')),
            'nonce'     => wp_create_nonce('wp_rest'),
            'ben'       => get_current_user_id(),
            'canliUrl'  => rb_sayfa_url('canli'),
            'mesajUrl'  => rb_sayfa_url('mesajlar'),
        ));
    }
});

/* ------------------------------------------------------------- Gövde sınıfı */
add_filter('body_class', function ($classes) {
    if (!is_user_logged_in()) $classes[] = 'misafir';
    if (is_page('sohbet')) $classes[] = 'sohbet-acik';
    return $classes;
});

/* ------------------------------------------------------------------ Sayfalar */
add_filter('template_include', function ($template) {
    // Şifre belirleme / e-posta onay bağlantıları: ?rb=... ile gelinirse özel şablon
    if (isset($_GET['rb']) && in_array($_GET['rb'], array('sifre-belirle', 'eposta-onayla'), true)) {
        $ozel = locate_template('page-rbarut-ozel.php');
        if ($ozel) return $ozel;
    }
    return $template;
});

/* ------------------------------------------------------- Bakım modu kontrolü */
add_action('template_redirect', function () {
    if (!get_option('rb_bakim_aktif')) return;
    if (is_admin() || current_user_can('manage_options')) return;
    if ($GLOBALS['pagenow'] === 'wp-login.php') return;
    if (isset($_GET['rb']) && $_GET['rb'] === 'sifre-belirle') return;

    $bakim = locate_template('page-bakim.php');
    if ($bakim) {
        status_header(503);
        include $bakim;
        exit;
    }
});

/* ------------------------------------------------------ Yazı görüntülenme sayısı */
add_action('wp', function () {
    if (is_singular('post') && !is_admin()) {
        $id = get_queried_object_id();
        if ($id && !current_user_can('edit_post', $id)) {
            $gor = (int) get_post_meta($id, '_rb_goruntuleme', true);
            update_post_meta($id, '_rb_goruntuleme', $gor + 1);
        }
    }
});

/* ------------------------------------------------------------ Avatar filtresi */
add_filter('get_avatar', function ($avatar, $id_or_email, $size, $args = array()) {
    $uid = 0;
    if (is_numeric($id_or_email)) $uid = (int) $id_or_email;
    elseif ($id_or_email instanceof WP_User) $uid = $id_or_email->ID;
    elseif (is_string($id_or_email) && is_email($id_or_email)) {
        $u = get_user_by('email', $id_or_email);
        if ($u) $uid = $u->ID;
    }
    if ($uid) {
        // onerror: özel fotoğraf dosyası silinmişse/kırıkse varsayılan avatar görünür
        $fallback = get_template_directory_uri() . '/assets/img/avatar.png';
        $hata = ' onerror="this.onerror=null;this.src=\'' . esc_url($fallback) . '\'"';
        $ozel = get_user_meta($uid, 'rb_avatar', true);
        if ($ozel) {
            return '<img alt="" src="' . esc_url($ozel) . '" class="avatar avatar-' . (int) $size . ' photo" height="' . (int) $size . '" width="' . (int) $size . '" loading="lazy"' . $hata . '>';
        }
        // Özel fotoğrafı olmayanlarda eski depodaki varsayılan avatarlar:
        // yönetici kanal fotoğrafı, yazar/yetkili yazar avatarı, üye standart avatar.
        $u = get_userdata($uid);
        $varsayilan = '';
        if ($u && in_array('administrator', (array) $u->roles, true) && function_exists('rb_kanal_foto')) {
            $varsayilan = rb_kanal_foto();
        } elseif ($u && (user_can($uid, 'edit_posts') || in_array('asistan', (array) $u->roles, true))) {
            $varsayilan = get_template_directory_uri() . '/assets/img/avatar-yazar.png';
        } else {
            $varsayilan = get_template_directory_uri() . '/assets/img/avatar.png';
        }
        if ($varsayilan) {
            return '<img alt="" src="' . esc_url($varsayilan) . '" class="avatar avatar-' . (int) $size . ' photo" height="' . (int) $size . '" width="' . (int) $size . '" loading="lazy"' . $hata . '>';
        }
    }
    return $avatar;
}, 10, 4);

/* Varsayılan avatar listesine tema avatarları (Kullanıcılar > Ayarlar'da seçilebilir) */
add_filter('avatar_defaults', function ($varsayilanlar) {
    $base = get_template_directory_uri() . '/assets/img/';
    $varsayilanlar[$base . 'avatar.png'] = 'Galaxy Bordo — Üye avatarı';
    $varsayilanlar[$base . 'avatar-yazar.png'] = 'Galaxy Bordo — Yazar avatarı';
    $varsayilanlar[$base . 'profil.png'] = 'Galaxy Bordo — Profil görseli';
    return $varsayilanlar;
});

/* Yönetim paneli: profilden ayrı, yalnızca yöneticilere açık */
function rb_yonetim_url() { return add_query_arg('rb_yonetim', 1, home_url('/')); }
add_action('template_redirect', function () {
    if (!isset($_GET['rb_yonetim'])) return;
    if (!current_user_can('manage_options')) { wp_safe_redirect(home_url('/')); exit; }
    nocache_headers();
    include get_template_directory() . '/template-parts/yonetim.php';
    exit;
});
