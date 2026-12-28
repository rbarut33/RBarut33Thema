<?php
if (!defined('ABSPATH')) exit;

/* ---- @etiket ---- */
function rb_etiket_engelli_mi($metin, $ben) {
    foreach (rb_blok_ilgili($ben) as $id) {
        $u = get_userdata($id);
        if (!$u) continue;
        foreach ([$u->user_nicename, $u->display_name] as $ad) {
            if (preg_match('/@'.preg_quote($ad, '/').'(?![\p{L}\p{N}_-])/iu', (string) $metin)) return true;
        }
    }
    return false;
}
function rb_etiketlenenler($metin) {
    preg_match_all('/(?<![\p{L}\p{N}_.\/])@([\p{L}\p{N}_-]+)/u', (string) $metin, $m);
    $l = [];
    foreach (array_slice(array_unique($m[1]), 0, 5) as $ad) {
        $u = get_user_by('slug', sanitize_title($ad));
        if ($u) $l[] = (int) $u->ID;
    }
    return $l;
}
function rb_etiket_bildir($metin, $ben, $url) {
    $u = get_userdata($ben);
    if (!$u) return;
    foreach (rb_etiketlenenler($metin) as $id) {
        if ($id !== (int) $ben && !in_array($id, rb_blok_ilgili($ben), true)) rb_bildir($id, $u->display_name.' seni etiketledi', $url);
    }
}
add_filter('preprocess_comment', function ($c) {
    $ben = (int) ($c['user_id'] ?? 0);
    if ($ben && rb_etiket_engelli_mi($c['comment_content'], $ben)) wp_die('Engellediğiniz ya da sizi engelleyen birini etiketleyemezsiniz.', 'Etiket gönderilemedi', ['response' => 403, 'back_link' => true]);
    return $c;
});
function rb_yorum_etiket_bildir($id) {
    $c = get_comment($id);
    if ($c && $c->user_id && (string) $c->comment_approved === '1') rb_etiket_bildir($c->comment_content, (int) $c->user_id, get_comment_link($c));
}
add_action('comment_post', 'rb_yorum_etiket_bildir');
add_action('wp_set_comment_status', function ($id, $durum) { if ($durum === 'approve') rb_yorum_etiket_bildir($id); }, 10, 2);

add_action('rest_api_init', function () {
    register_rest_route('rb/v1', '/etiket', ['methods' => 'GET', 'permission_callback' => function () { return is_user_logged_in() && rb_onayli(get_current_user_id()); }, 'callback' => function ($q) {
        $ara = sanitize_text_field((string) $q['q']);
        $ben = get_current_user_id();
        $arg = ['number' => 8, 'exclude' => array_merge([$ben], rb_blok_ilgili($ben)), 'orderby' => 'display_name'];
        if ($ara !== '') $arg += ['search' => '*'.$ara.'*', 'search_columns' => ['user_nicename', 'display_name']];
        $l = [];
        foreach (get_users($arg) as $u) if (rb_onayli($u->ID)) $l[] = ['etiket' => $u->user_nicename, 'ad' => $u->display_name];
        return $l;
    }]);
});
add_action('wp_enqueue_scripts', function () {
    if (!is_user_logged_in()) return;
    wp_enqueue_script('rb-etiket', get_template_directory_uri().'/assets/etiket.js', [], RB_VERSION, true);
    wp_localize_script('rb-etiket', 'RB_ETIKET', ['api' => esc_url_raw(add_query_arg('rest_route', '/rb/v1/etiket', home_url('/'))), 'nonce' => wp_create_nonce('wp_rest')]);
});

/* ---- Yorumlarda video ---- */
function rb_video_html($adres) {
    if (preg_match('#^https?://(?:www\.|m\.)?(?:youtu\.be/|youtube\.com/(?:watch\?(?:[^"]*&(?:amp;|\#038;)?)?v=|shorts/|live/|embed/))([\w-]{11})#i', $adres, $m)) $src = 'https://www.youtube.com/embed/'.$m[1];
    elseif (preg_match('#^https?://(?:www\.)?vimeo\.com/(\d+)#i', $adres, $m)) $src = 'https://player.vimeo.com/video/'.$m[1];
    elseif (preg_match('#^https?://(?:www\.)?tiktok\.com/[^"]*/video/(\d+)#i', $adres, $m)) $src = 'https://www.tiktok.com/embed/v2/'.$m[1];
    elseif (preg_match('#^https://[^"?\#]+\.(mp4|webm)$#i', $adres)) return '<video class="rb-yorum-video" controls preload="metadata" playsinline src="'.esc_url($adres).'"></video>';
    else return '';
    return '<iframe class="rb-yorum-video" src="'.esc_url($src).'" loading="lazy" title="Video" allow="encrypted-media; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>';
}
add_filter('comment_text', function ($metin) {
    if (is_admin()) return $metin;
    return preg_replace_callback('#<a [^>]*href="([^"]+)"[^>]*>.*?</a>#is', function ($m) {
        $v = rb_video_html($m[1]);
        return $v ? $v.$m[0] : $m[0];
    }, $metin);
}, 15);
