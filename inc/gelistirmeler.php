<?php
if (!defined('ABSPATH')) exit;

/* Sunucu ve tema tanılama bilgileri. */
function rb_sunucu_durumu() {
    global $wpdb;
    $up = wp_upload_dir();
    $updates = get_site_transient('update_themes');
    $slug = get_template();
    $yeni = !empty($updates->response[$slug]['new_version']) ? $updates->response[$slug]['new_version'] : '';
    return [
        'Tema sürümü' => RB_VERSION,
        'GitHub sürümü' => $yeni ?: 'Güncelleme bilgisi henüz yok',
        'Güncelleme durumu' => $yeni ? 'Yeni sürüm mevcut: '.$yeni : 'Güncelleme kaydı bulunmuyor',
        'WordPress sürümü' => get_bloginfo('version'),
        'PHP sürümü' => PHP_VERSION,
        'Veritabanı' => $wpdb->db_version(),
        'Bellek sınırı' => ini_get('memory_limit'),
        'Maksimum yükleme' => size_format(wp_max_upload_size()),
        'Maksimum POST' => ini_get('post_max_size'),
        'Yükleme klasörü' => !empty($up['error']) ? 'Yazılamıyor: '.$up['error'] : (wp_is_writable($up['basedir']) ? 'Yazılabilir' : 'Yazılamıyor'),
        'ZIP desteği' => class_exists('ZipArchive') ? 'Etkin' : 'Kapalı',
        'Görsel işleme' => function_exists('wp_get_image_editor') ? 'WordPress görsel düzenleyicisi kullanılabilir' : 'Kullanılamıyor',
        'cURL' => function_exists('curl_init') ? 'Etkin' : 'Kapalı',
        'mbstring' => extension_loaded('mbstring') ? 'Etkin' : 'Kapalı',
        'GD' => extension_loaded('gd') ? 'Etkin' : 'Kapalı',
        'Imagick' => extension_loaded('imagick') ? 'Etkin' : 'Kapalı',
    ];
}

/* Kullanıcı fotoğrafını WordPress medya alanına yükler; destek varsa WebP kopyası üretir. */
function rb_profil_foto_yukle($uid) {
    if (empty($_FILES['rb_foto_dosya']['name'])) return true;
    if (!current_user_can('upload_files') && (int) $uid !== get_current_user_id()) return new WP_Error('rb_upload', 'Fotoğraf yükleme izni yok.');
    if ((int) ($_FILES['rb_foto_dosya']['size'] ?? 0) > 5 * MB_IN_BYTES) return new WP_Error('rb_upload_size', 'Fotoğraf 5 MB sınırını aşamaz.');
    require_once ABSPATH.'wp-admin/includes/file.php';
    require_once ABSPATH.'wp-admin/includes/media.php';
    require_once ABSPATH.'wp-admin/includes/image.php';
    $id = media_handle_upload('rb_foto_dosya', 0);
    if (is_wp_error($id)) return $id;
    $url = wp_get_attachment_url($id);
    $path = get_attached_file($id);
    if ($path && function_exists('wp_get_image_editor')) {
        $editor = wp_get_image_editor($path);
        if (!is_wp_error($editor)) {
            $editor->resize(512, 512, false);
            $webp = $editor->save($path.'.webp', 'image/webp');
            if (!is_wp_error($webp) && !empty($webp['path'])) {
                $up = wp_upload_dir();
                $url = str_replace($up['basedir'], $up['baseurl'], $webp['path']);
            }
        }
    }
    update_user_meta($uid, 'rb_foto', esc_url_raw($url));
    return true;
}

/* Tema dosyalarının ZIP yedeği yalnızca site yöneticisi tarafından oluşturulabilir. */
add_action('admin_post_rb_tema_yedek', function () {
    if (!current_user_can('manage_options')) wp_die('Bu işlem için yetkin yok.');
    check_admin_referer('rb_tema_yedek');
    if (!class_exists('ZipArchive')) wp_die('Sunucuda ZIP desteği etkin değil.');
    $up = wp_upload_dir();
    $dir = trailingslashit($up['basedir']).'rbarut33-tema-yedekleri';
    if (!wp_mkdir_p($dir)) wp_die('Yedek klasörü oluşturulamadı.');
    if (!file_exists($dir.'/.htaccess')) file_put_contents($dir.'/.htaccess', "Deny from all\n");
    if (!file_exists($dir.'/index.php')) file_put_contents($dir.'/index.php', "<?php // no direct access\n");
    $file = trailingslashit($dir).'tema-'.RB_VERSION.'-'.gmdate('Ymd-His').'.zip';
    $zip = new ZipArchive();
    if ($zip->open($file, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) wp_die('ZIP yedeği oluşturulamadı.');
    $root = get_template_directory();
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if (!$f->isFile()) continue;
        $local = ltrim(str_replace($root, '', $f->getPathname()), DIRECTORY_SEPARATOR);
        $zip->addFile($f->getPathname(), $local);
    }
    $zip->close();
    set_transient('rb_tema_yedek_'.get_current_user_id(), $file, HOUR_IN_SECONDS);
    wp_safe_redirect(add_query_arg(['sekme' => 'sunucu', 'yedek' => 'olustu'], rb_url('panel')));
    exit;
});

/* Son oturum açma zamanını kaydet. */
add_action('wp_login', function ($login, $user) {
    if ($user instanceof WP_User) update_user_meta($user->ID, 'rb_son_giris', time());
}, 10, 2);

add_action('admin_post_rb_tema_yedek_indir', function () {
    if (!current_user_can('manage_options')) wp_die('Bu işlem için yetkin yok.');
    check_admin_referer('rb_tema_yedek_indir');
    $file = get_transient('rb_tema_yedek_'.get_current_user_id());
    $base = realpath(trailingslashit(wp_upload_dir()['basedir']).'rbarut33-tema-yedekleri');
    $real = $file ? realpath($file) : false;
    if (!$base || !$real || strpos($real, $base.DIRECTORY_SEPARATOR) !== 0 || !is_file($real)) wp_die('İndirilecek yedek bulunamadı veya süresi doldu.');
    nocache_headers();
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="'.basename($real).'"');
    header('Content-Length: '.filesize($real));
    readfile($real);
    exit;
});

/* Kullanıcının okuma boyutu tercihi oturumlar arasında saklanır. */
add_action('rest_api_init', function () {
    register_rest_route('rb/v1', '/tercih', [
        'methods' => 'POST',
        'permission_callback' => 'is_user_logged_in',
        'callback' => function ($q) {
            $boyut = max(14, min(24, absint($q['boyut'])));
            update_user_meta(get_current_user_id(), 'rb_okuma_boyutu', $boyut);
            return ['ok' => true, 'boyut' => $boyut];
        },
    ]);
});
