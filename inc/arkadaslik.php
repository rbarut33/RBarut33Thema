<?php
if (!defined('ABSPATH')) exit;

/* ---- Engelleme ve bildirimler ---- */
function rb_blok_var($a, $b) { return in_array((int) $b, rb_liste($a, 'rb_blok'), true); }
/* İki yönde de görünmemesi gereken kişiler. */
function rb_blok_ilgili($uid) {
    if (!$uid) return [];
    return array_values(array_unique(array_merge(rb_liste($uid, 'rb_blok'), rb_liste($uid, 'rb_blok_eden'))));
}
function rb_arkadas_url($ek = []) { return add_query_arg($ek, rb_url('arkadaslar')); }

function rb_bildir($kime, $metin, $url = '') {
    $l = (array) get_user_meta($kime, 'rb_bildirimler', true);
    array_unshift($l, ['metin' => $metin, 'url' => $url, 'zaman' => time(), 'okundu' => 0]);
    update_user_meta($kime, 'rb_bildirimler', array_slice(array_values(array_filter($l, 'is_array')), 0, 30));
}
/* Kayıtlı bildirimler + o an geçerli uyarı ve susturma. */
function rb_bildirimler($uid) {
    $l = array_values(array_filter((array) get_user_meta($uid, 'rb_bildirimler', true), 'is_array'));
    $okunan = (int) get_user_meta($uid, 'rb_ceza_okunan', true);
    foreach (['uyari' => 'Yetkiliden uyarı', 'sustur' => 'Susturuldun'] as $tur => $ad) {
        $c = rb_ceza_aktif($uid, [$tur]);
        if ($c) array_unshift($l, ['metin' => $ad.($c->sebep ? ': '.$c->sebep : ''), 'url' => '', 'zaman' => (int) $c->basla, 'okundu' => (int) ($c->basla <= $okunan)]);
    }
    $goruldu = (int) get_user_meta($uid, 'rb_yayin_okunan', true);
    foreach ((array) get_option('rb_yayin_bildirim', []) as $y) {
        if (is_array($y)) $l[] = ['metin' => $y['metin'], 'url' => $y['url'], 'zaman' => (int) $y['zaman'], 'okundu' => (int) ($y['zaman'] <= $goruldu)];
    }
    usort($l, function ($a, $b) { return $b['zaman'] <=> $a['zaman']; });
    return $l;
}
add_action('rest_api_init', function () {
    register_rest_route('rb/v1', '/bildirimler', ['methods' => ['GET', 'POST'], 'permission_callback' => 'is_user_logged_in', 'callback' => function ($q) {
        $ben = get_current_user_id();
        if ($q->get_method() === 'POST') {
            $l = array_values(array_filter((array) get_user_meta($ben, 'rb_bildirimler', true), 'is_array'));
            foreach ($l as &$b) $b['okundu'] = 1;
            update_user_meta($ben, 'rb_bildirimler', $l);
            update_user_meta($ben, 'rb_ceza_okunan', time());
            update_user_meta($ben, 'rb_yayin_okunan', time());
        } else {
            rb_yayin_kontrol();
        }
        return rb_bildirimler($ben);
    }]);
});
add_action('wp_enqueue_scripts', function () {
    if (!is_user_logged_in()) return;
    wp_enqueue_script('rb-zil', get_template_directory_uri().'/assets/zil.js', [], RB_VERSION, true);
    wp_localize_script('rb-zil', 'RB_ZIL', ['api' => esc_url_raw(add_query_arg('rest_route', '/rb/v1/bildirimler', home_url('/'))), 'nonce' => wp_create_nonce('wp_rest')]);
});

/* Yorumuna yanıt gelince. */
function rb_yanit_bildir($id) {
    $c = get_comment($id);
    if (!$c || !$c->comment_parent || (string) $c->comment_approved !== '1') return;
    $ust = get_comment($c->comment_parent);
    if (!$ust || !$ust->user_id || (int) $ust->user_id === (int) $c->user_id || in_array((int) $c->user_id, rb_blok_ilgili($ust->user_id), true)) return;
    rb_bildir((int) $ust->user_id, $c->comment_author.' yorumuna yanıt verdi', get_comment_link($c));
}
add_action('comment_post', 'rb_yanit_bildir');
add_action('wp_set_comment_status', function ($id, $durum) { if ($durum === 'approve') rb_yanit_bildir($id); }, 10, 2);

/* ---- Arkadaşlık ve engel işlemleri ---- */
function rb_arkadas_islem($ben, $kisi, $islem) {
    if (!$kisi || $kisi === $ben || !get_userdata($kisi)) return;
    $ad = get_userdata($ben)->display_name;
    $blok = rb_blok_var($ben, $kisi) || rb_blok_var($kisi, $ben);
    $istek = in_array($kisi, rb_liste($ben, 'rb_istek'), true);
    $arkadas = in_array($kisi, rb_liste($ben, 'rb_arkadas'), true);
    if ($islem === 'iste' && $istek) $islem = 'kabul';
    if ($islem === 'iste' && !$blok && !$arkadas && rb_onayli($kisi) && !in_array($ben, rb_liste($kisi, 'rb_istek'), true)) {
        rb_liste_degistir($kisi, 'rb_istek', $ben, true);
        rb_bildir($kisi, $ad.' arkadaşlık isteği gönderdi', rb_arkadas_url());
    } elseif ($islem === 'kabul' && $istek && !$blok) {
        rb_liste_degistir($ben, 'rb_arkadas', $kisi, true);
        rb_liste_degistir($kisi, 'rb_arkadas', $ben, true);
        rb_liste_degistir($ben, 'rb_istek', $kisi, false);
        rb_bildir($kisi, $ad.' arkadaşlık isteğini kabul etti', rb_uye_url($ben));
    } elseif ($islem === 'sil' || ($islem === 'engelle' && rb_rutbe($kisi) < 2)) {
        foreach ([[$ben, $kisi], [$kisi, $ben]] as [$a, $b]) {
            rb_liste_degistir($a, 'rb_arkadas', $b, false);
            rb_liste_degistir($a, 'rb_istek', $b, false);
        }
        if ($islem === 'engelle') {
            rb_liste_degistir($ben, 'rb_blok', $kisi, true);
            rb_liste_degistir($kisi, 'rb_blok_eden', $ben, true);
            rb_bildir($kisi, $ad.' seni engelledi');
        }
    } elseif ($islem === 'kaldir') {
        rb_liste_degistir($ben, 'rb_blok', $kisi, false);
        rb_liste_degistir($kisi, 'rb_blok_eden', $ben, false);
    }
}
add_action('template_redirect', function () {
    if (empty($_POST['rb_sosyal']) || !is_user_logged_in()) return;
    check_admin_referer('rb_sosyal');
    $kisi = absint($_POST['kisi'] ?? 0);
    rb_arkadas_islem(get_current_user_id(), $kisi, sanitize_key($_POST['rb_sosyal']));
    wp_safe_redirect(wp_get_referer() ?: rb_arkadas_url());
    exit;
}, 0);

function rb_sosyal_dugme($kisi, $islem, $yazi) {
    echo '<form method="post" action="'.esc_url(rb_arkadas_url()).'">';
    wp_nonce_field('rb_sosyal');
    echo '<input type="hidden" name="kisi" value="'.(int) $kisi.'"><button class="rb-s-btn rb-s-'.esc_attr($islem).'" name="rb_sosyal" value="'.esc_attr($islem).'">'.esc_html($yazi).'</button></form>';
}

/* ---- Engellenenin yazıları ve yorumları görünmez ---- */
add_action('pre_get_posts', function ($q) {
    if (is_admin() || !is_user_logged_in() || $q->is_singular()) return;
    $b = rb_blok_ilgili(get_current_user_id());
    if ($b) $q->set('author__not_in', array_merge((array) $q->get('author__not_in'), $b));
});
add_action('pre_get_comments', function ($q) {
    if (is_admin() || !is_user_logged_in()) return;
    $b = rb_blok_ilgili(get_current_user_id());
    if ($b) $q->query_vars['author__not_in'] = $b;
});
add_action('template_redirect', function () {
    if (!is_singular() || !is_user_logged_in()) return;
    $yazar = (int) get_post_field('post_author', get_queried_object_id());
    if (!in_array($yazar, rb_blok_ilgili(get_current_user_id()), true)) return;
    wp_safe_redirect(rb_uye_url($yazar));
    exit;
}, 0);
/* ---- Üye profili ---- */
function rb_uye_url($id) { return add_query_arg('kisi', (int) $id, rb_url('uye')); }
function rb_rol_adi($id) {
    if (rb_rutbe($id) >= 2) return RB_RUTBE[rb_rutbe($id)];
    $u = get_userdata($id);
    $r = $u ? (array) $u->roles : [];
    if (in_array('editor', $r, true)) return 'Editör';
    return array_intersect(['author', 'contributor'], $r) ? 'İçerik sağlayıcı' : 'Üye';
}
function rb_profil_gorur($hedef, $ben) {
    if ($ben && ($ben === (int) $hedef || rb_rutbe($ben) >= 2)) return true;
    $g = get_user_meta($hedef, 'rb_gorunurluk', true) ?: 'herkes';
    return $g === 'herkes' || ($g === 'arkadaslar' && $ben && in_array((int) $ben, rb_liste($hedef, 'rb_arkadas'), true));
}
/* Yazar arşivi yerine role uygun profil. */
add_action('template_redirect', function () {
    if (is_author()) { wp_safe_redirect(rb_uye_url(get_queried_object_id())); exit; }
}, 0);
add_filter('get_comment_author_url', function ($url, $id, $c) {
    return (!is_admin() && $c && $c->user_id) ? rb_uye_url($c->user_id) : $url;
}, 10, 3);
add_filter('get_avatar', function ($html, $id_or_email, $size, $default, $alt, $args) {
    if (is_admin() || !is_singular() || !($id_or_email instanceof WP_Comment) || !$id_or_email->user_id) return $html;
    $durum = rb_durum((int) $id_or_email->user_id);
    $etiket = ['online' => 'Çevrim içi', 'offline' => 'Çevrimdışı', 'dnd' => 'Rahatsız etmeyin'][$durum];
    return '<span class="rb-yorum-avatar-durum" title="'.esc_attr($etiket).'">'.$html.'<i class="rb-durum-nokta rb-durum-'.esc_attr($durum).'" aria-label="'.esc_attr($etiket).'"></i></span>';
}, 10, 6);
/* Yorumda adın yanında arkadaş ekle ve mesaj simgeleri. */
add_filter('get_comment_author_link', function ($html, $ad, $id) {
    if (is_admin() || is_feed() || !is_singular()) return $html;
    $c = get_comment($id);
    $kisi = $c ? (int) $c->user_id : 0;
    $ben = get_current_user_id();
    if (!$kisi || $kisi === $ben || ($ben && in_array($kisi, rb_blok_ilgili($ben), true))) return $html;
    ob_start();
    echo '<span class="rb-kimlik">';
    if (!$ben) echo '<a href="'.esc_url(wp_login_url(get_permalink())).'" title="Arkadaş ekle" aria-label="Arkadaş ekle">👤+</a>';
    elseif (!in_array($kisi, rb_liste($ben, 'rb_arkadas'), true)) {
        echo '<form method="post" action="'.esc_url(rb_arkadas_url()).'">';
        wp_nonce_field('rb_sosyal', '_wpnonce', true, true);
        echo '<input type="hidden" name="kisi" value="'.$kisi.'"><button name="rb_sosyal" value="iste" title="Arkadaş ekle" aria-label="Arkadaş ekle">👤+</button></form>';
    }
    if ($ben && rb_profil_gorur($kisi, $ben)) echo '<a href="'.esc_url(add_query_arg('kisi', $kisi, rb_url('mesajlar'))).'" title="Mesaj yaz" aria-label="Mesaj yaz">✉</a>';
    echo '</span>';
    return $html.ob_get_clean();
}, 10, 3);
