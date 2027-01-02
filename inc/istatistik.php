<?php
/** Görüntülenme sayısı (Jetpack İstatistik varsa onunla) ve sağ menü "popüler" verisi. */
if (!defined('ABSPATH')) exit;

add_action('template_redirect', function () {
    if (!is_singular('post') || is_preview()) return;
    $id = get_queried_object_id();
    if (preg_match('/bot|crawl|spider|slurp|preview/i', $_SERVER['HTTP_USER_AGENT'] ?? '')) return;
    if (get_current_user_id() === (int) get_post_field('post_author', $id)) return;
    $c = 'rb_g_' . $id;
    if (isset($_COOKIE[$c])) return; // aynı ziyaretçi 1 saatte bir sayılır
    setcookie($c, '1', time() + HOUR_IN_SECONDS, '/', '', is_ssl(), true);
    update_post_meta($id, 'rb_goruntulenme', (int) get_post_meta($id, 'rb_goruntulenme', true) + 1);
});

function rb_goruntulenme($id) {
    $kendi = (int) get_post_meta($id, 'rb_goruntulenme', true);
    if (!class_exists('Automattic\\Jetpack\\Stats\\WPCOM_Stats')) return $kendi;
    $jp = get_transient('rb_jp_' . $id);
    if ($jp === false) {
        $jp = 0;
        // Liste sayfasında her istekte en fazla 3 yazı için WordPress.com'a sorulur
        static $sorgu = 0;
        if ($sorgu++ >= 3) return $kendi;
        try {
            $v = (new \Automattic\Jetpack\Stats\WPCOM_Stats())->get_post_views($id);
            if (is_array($v) && isset($v['views'])) $jp = (int) $v['views'];
        } catch (\Throwable $e) {}
        set_transient('rb_jp_' . $id, $jp, HOUR_IN_SECONDS);
    }
    return max($kendi, (int) $jp);
}

/** En çok yorumlanan yazılar ve en popüler (en çok onaylı yorum yapan) üye. */
function rb_populer() {
    $v = get_transient('rb_populer');
    if (is_array($v)) return $v;
    global $wpdb;
    $yazilar = $wpdb->get_results("SELECT ID, comment_count FROM {$wpdb->posts} WHERE post_type='post' AND post_status='publish' AND post_password='' AND comment_count > 0 ORDER BY comment_count DESC, post_date DESC LIMIT 5", ARRAY_A);
    $uye = $wpdb->get_row("SELECT c.user_id, COUNT(*) AS sayi FROM {$wpdb->comments} c INNER JOIN {$wpdb->users} u ON u.ID = c.user_id WHERE c.comment_approved='1' AND c.comment_type IN ('comment','') AND NOT EXISTS (SELECT 1 FROM {$wpdb->usermeta} m WHERE m.user_id = u.ID AND m.meta_key='rb_onay_durumu' AND m.meta_value='donduruldu') GROUP BY c.user_id ORDER BY sayi DESC LIMIT 1", ARRAY_A);
    $v = array('yazilar' => (array) $yazilar, 'uye' => $uye ? $uye : array());
    set_transient('rb_populer', $v, 10 * MINUTE_IN_SECONDS);
    return $v;
}
add_action('wp_update_comment_count', function () { delete_transient('rb_populer'); });
