<?php
if (!defined('ABSPATH')) exit;
define('RB_CANLI_KAYNAK', 'https://web.rbarut33.workers.dev/x7k2mq');

/* ---- Canlı yayın durumu ---- */
function rb_json_canli($d) {
    if (!is_array($d)) return false;
    if (isset($d['live']) && $d['live'] === true && stripos(wp_json_encode($d, JSON_UNESCAPED_SLASHES), 'youtube.com') !== false
        && count(array_filter(array_keys($d), 'is_string')) && !rb_json_cok_platform($d)) return true;
    foreach ($d as $alt) if (rb_json_canli($alt)) return true;
    return false;
}
/* Birden çok platformu kapsayan üst düğümü tek platform sanma. */
function rb_json_cok_platform($d) {
    $j = strtolower((string) wp_json_encode($d, JSON_UNESCAPED_SLASHES));
    return strpos($j, 'twitch.tv') !== false || strpos($j, 'kick.com') !== false;
}
function rb_canli_durum($tazele = false) {
    $elle = (int) get_option('rb_canli_elle', 0);
    $onbellek = get_transient('rb_canli');
    if ($tazele && $onbellek === false) {
        $onbellek = ['canli' => false, 'vid' => ''];
        set_transient('rb_canli', $onbellek, 60);
        $r = wp_remote_get('https://www.youtube.com/channel/'.RB_YT_KIMLIK.'/live', ['timeout' => 5, 'headers' => ['Accept-Language' => 'tr']]);
        if (!is_wp_error($r)) {
            $b = wp_remote_retrieve_body($r);
            if (strpos($b, '"isLiveNow":true') !== false && preg_match('#<link rel="canonical" href="https://www\.youtube\.com/watch\?v=([\w-]{11})"#', $b, $m)) {
                $onbellek = ['canli' => true, 'vid' => $m[1]];
            }
        }
        if (!$onbellek['canli']) {
            $r = wp_remote_get(RB_CANLI_KAYNAK, ['timeout' => 4]);
            if (!is_wp_error($r) && rb_json_canli(json_decode(wp_remote_retrieve_body($r), true))) $onbellek['canli'] = true;
        }
        set_transient('rb_canli', $onbellek, 60);
    }
    $d = is_array($onbellek) ? $onbellek : ['canli' => false, 'vid' => ''];
    if ($elle > time()) {
        $d['canli'] = true;
        if (!$d['vid']) $d['vid'] = rb_yt_id(get_theme_mod('rb_yt_canli'));
    }
    $d['oturum'] = $elle > time() ? 'e'.$elle : ($d['vid'] ?: gmdate('Ymd'));
    return $d;
}

add_action('rest_api_init', function () {
    register_rest_route('rb/v1', '/durum', ['methods' => 'GET', 'permission_callback' => '__return_true', 'callback' => function () {
        global $wpdb;
        $c = ['canli' => rb_canli_durum(true), 'ozeller' => [], 'dnd' => false];
        $ben = get_current_user_id();
        if ($ben && rb_onayli($ben)) {
            update_user_meta($ben, 'rb_son', time());
            $t = rb_t('mesaj');
            $yoksay = rb_liste($ben, 'rb_yoksay');
            $silinen = (array) get_user_meta($ben, 'rb_silinmis_konusmalar', true);
            $c['dnd'] = in_array(rb_durum($ben), ['dnd', 'offline'], true);
            foreach ($wpdb->get_results($wpdb->prepare("SELECT user_id, MAX(id) AS son FROM $t WHERE hedef=%d GROUP BY user_id", $ben)) as $r) {
                if ((int) $r->son <= absint($silinen[(int) $r->user_id] ?? 0)) continue;
                $u = get_userdata($r->user_id);
                if ($u && !in_array((int) $r->user_id, $yoksay, true) && !in_array((int) $r->user_id, rb_blok_ilgili($ben), true)) $c['ozeller'][] = ['id' => (int) $r->user_id, 'ad' => $u->display_name, 'son' => (int) $r->son];
            }
        }
        return $c;
    }]);
});

add_action('wp_enqueue_scripts', function () {
    $ben = get_current_user_id();
    wp_enqueue_script('rb-bildirim', get_template_directory_uri().'/assets/bildirim.js', [], RB_VERSION, true);
    wp_localize_script('rb-bildirim', 'RB_BILDIRIM', [
        'api' => esc_url_raw(add_query_arg('rest_route', '/rb/v1/durum', home_url('/'))),
        'nonce' => $ben ? wp_create_nonce('wp_rest') : '',
        'ben' => $ben,
        'canliUrl' => esc_url_raw(rb_url('canli')),
        'mesajUrl' => esc_url_raw(rb_url('mesajlar')),
    ]);
});

/* ---- Popüler / rastgele konular ---- */
add_action('wp_head', function () {
    if (!is_singular('post') || is_preview()) return;
    $id = get_queried_object_id();
    /* Görevliler ve yazının kendi yazarı sayılmaz. */
    $ben = get_current_user_id() ?: rb_cihaz_sahibi();
    if ($ben && ($ben === (int) get_post_field('post_author', $id) || user_can($ben, 'manage_options') || user_can($ben, 'edit_others_posts') || rb_rutbe($ben) >= 2)) return;
    update_post_meta($id, 'rb_okunma', (int) get_post_meta($id, 'rb_okunma', true) + 1);
});
/* Görevli ve yazarların cihazı, oturum kapalıyken de tanınsın diye imzalı çerez. */
function rb_cihaz_sahibi() {
    $p = explode('|', (string) wp_unslash($_COOKIE['rb_cihaz'] ?? ''));
    return (count($p) === 2 && hash_equals(wp_hash('rb_cihaz|'.(int) $p[0]), $p[1])) ? (int) $p[0] : 0;
}
/* Siteyi kullanan giriş yapmış üyelerin gerçek son ziyaret zamanını kaydet. */
add_action('init', function () {
    if (is_admin() || wp_doing_cron()) return;
    $ben = get_current_user_id();
    if ($ben) update_user_meta($ben, 'rb_son', time());
}, 20);

add_action('init', function () {
    $ben = get_current_user_id();
    if (!$ben || headers_sent() || rb_cihaz_sahibi() === $ben || (!user_can($ben, 'edit_posts') && rb_rutbe($ben) < 2)) return;
    setcookie('rb_cihaz', $ben.'|'.wp_hash('rb_cihaz|'.$ben), time() + YEAR_IN_SECONDS, COOKIEPATH ?: '/', COOKIE_DOMAIN, is_ssl(), true);
});
function rb_rastgele_git() {
    $p = get_posts(['numberposts' => 1, 'orderby' => 'rand', 'post_status' => 'publish', 'has_password' => false]);
    nocache_headers();
    wp_safe_redirect($p ? get_permalink($p[0]) : rb_url('web'));
    exit;
}
function rb_konu_listesi($baslik, $yazilar, $birim) {
    echo '<section class="rb-kutu"><h3>'.esc_html($baslik).'</h3><ol class="rb-sirali">';
    foreach ($yazilar as $p) {
        $n = $birim === 'yorum' ? (int) $p->comment_count : (int) get_post_meta($p->ID, 'rb_okunma', true);
        echo '<li><a href="'.esc_url(get_permalink($p)).'">'.esc_html(wp_strip_all_tags(get_the_title($p))).'</a><small>'.esc_html(number_format_i18n($n).' '.$birim).'</small></li>';
    }
    if (!$yazilar) echo '<li><small>Henüz yok</small></li>';
    echo '</ol></section>';
}

/* Onaylanmış web yorumları tüm zamanlar için sayılır; sohbet mesajları girmez. Yönetici ve yetkili hesaplar sıralamaya girmez. */
function rb_en_iyi_uyeler() {
    $s = get_transient('rb_en_yorum3');
    if ($s !== false) return $s;
    global $wpdb;
        $s = [];
    foreach ($wpdb->get_results("SELECT user_id AS u, COUNT(*) AS n FROM {$wpdb->comments} WHERE comment_approved='1' AND comment_type='comment' AND user_id>0 GROUP BY user_id ORDER BY n DESC, user_id ASC") as $r) {
        if (!get_userdata($r->u) || user_can($r->u, 'manage_options') || user_can($r->u, 'edit_others_posts') || rb_rutbe($r->u) >= 2 || rb_engelli($r->u)) continue;
        $s[(int) $r->u] = (int) $r->n;
        if (count($s) === 3) break;
    }
    set_transient('rb_en_yorum3', $s, 10 * MINUTE_IN_SECONDS);
    return $s;
}
add_action('transition_comment_status', function () { delete_transient('rb_en_yorum3'); });
add_action('comment_post', function () { delete_transient('rb_en_yorum3'); });

function rb_kesfet() {
    echo '<div class="rb-kesfet">';
    rb_konu_listesi('🔥 Popüler konular', get_posts(['numberposts' => 5, 'meta_key' => 'rb_okunma', 'orderby' => 'meta_value_num']), 'okunma');
    rb_konu_listesi('💬 En çok yorumlanan', array_filter(get_posts(['numberposts' => 5, 'orderby' => 'comment_count']), function ($p) { return $p->comment_count > 0; }), 'yorum');
    echo '<section class="rb-kutu"><h3>🏆 En Aktif Yorumcular</h3><ol class="rb-sirali">';
    $i = 0;
    foreach (rb_en_iyi_uyeler() as $id => $n) {
        $u = get_userdata($id);
        if (!$u) continue;
        echo '<li class="rb-uye">'.['<span aria-label="Altın kupa">🏆</span>', '<span aria-label="Gümüş kupa" style="filter:grayscale(1);">🏆</span>', '<span aria-label="Bronz madalya">🥉</span>'][$i++].' '.rb_avatar_img(rb_foto($id)).'<b>'.esc_html($u->display_name).'</b><small>'.esc_html(number_format_i18n((int) $n)).' yorum</small></li>';
    }
    if (!$i) echo '<li><small>Yazılara yorum yapan üyeler burada görünür.</small></li>';
    echo '</ol></section></div>';
}
