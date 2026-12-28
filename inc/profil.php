<?php
if (!defined('ABSPATH')) exit;

/* Sitenin kendi profil sayfası. WordPress'in profil ekranı buraya yönlenir. */
add_filter('edit_profile_url', function ($url) { return rb_url('panel'); });
add_action('admin_init', function () {
    global $pagenow;
    if (wp_doing_ajax() || isset($_GET['rb_wp']) || $pagenow === 'admin-post.php') return;
    $get = ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET';
    if ($get && ($pagenow === 'profile.php' || !current_user_can('edit_posts'))) { wp_safe_redirect(rb_url('panel')); exit; }
});
add_filter('show_admin_bar', function ($g) { return current_user_can('edit_posts') ? $g : false; });

/* Sosyal medya profil bağlantısından fotoğraf. Yalnızca tanınan siteler. */
const RB_FOTO_SITELERI = ['youtube.com', 'github.com', 'twitch.tv', 'kick.com', 'tiktok.com', 'instagram.com', 'facebook.com', 'x.com', 'twitter.com', 't.me'];

function rb_foto_cek($id, $adres) {
    $adres = trim($adres);
    if ($adres !== '' && !preg_match('#^https?://#i', $adres)) $adres = 'https://'.$adres;
    $h = preg_replace('/^(www|m)\./', '', strtolower((string) wp_parse_url($adres, PHP_URL_HOST)));
    if (!in_array($h, RB_FOTO_SITELERI, true)) return rb_hata('Bu site desteklenmiyor. Fotoğrafın kendi bağlantısını "Fotoğraf bağlantısı" kutusuna yapıştır.', 400);
    $adres = set_url_scheme($adres, 'https');
    $vermedi = rb_hata('Bu platform fotoğrafı vermedi. Fotoğrafa uzun basıp bağlantısını kopyala ve "Fotoğraf bağlantısı" kutusuna yapıştır.', 400);
    if ($h === 'github.com' && preg_match('#^/([\w-]+)/?$#', (string) wp_parse_url($adres, PHP_URL_PATH), $m)) $resim = 'https://github.com/'.$m[1].'.png?size=300';
    else {
        $r = wp_safe_remote_get($adres, ['timeout' => 8, 'limit_response_size' => 1500000, 'user-agent' => 'Mozilla/5.0 (compatible; RBarut33/1.0)']);
        if (is_wp_error($r) || wp_remote_retrieve_response_code($r) !== 200) return $vermedi;
        $g = wp_remote_retrieve_body($r);
        if (!preg_match('#<meta[^>]+property=["\']og:image["\'][^>]+content=["\']([^"\']+)#i', $g, $m) && !preg_match('#<meta[^>]+content=["\']([^"\']+)["\'][^>]+property=["\']og:image#i', $g, $m)) return $vermedi;
        $resim = html_entity_decode($m[1], ENT_QUOTES);
    }
    /* Sosyal medya resim adresleri zamanla geçersizleşir; kopyası sitede saklanır. */
    $r = wp_safe_remote_get($resim, ['timeout' => 10, 'limit_response_size' => 3 * MB_IN_BYTES + 1]);
    $veri = is_wp_error($r) || wp_remote_retrieve_response_code($r) !== 200 ? '' : wp_remote_retrieve_body($r);
    $bilgi = $veri && strlen($veri) <= 3 * MB_IN_BYTES ? @getimagesizefromstring($veri) : false;
    $uz = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'][$bilgi['mime'] ?? ''] ?? '';
    if (!$uz) return $vermedi;
    $u = wp_upload_dir();
    $klasor = $u['basedir'].'/rb-profil';
    if (!wp_mkdir_p($klasor)) return rb_hata('Fotoğraf kaydedilemedi.', 500);
    if (!file_exists($klasor.'/index.html')) file_put_contents($klasor.'/index.html', '');
    foreach ((array) glob($klasor.'/'.(int) $id.'-*') as $eski) wp_delete_file($eski);
    $ad = (int) $id.'-'.wp_generate_password(16, false).'.'.$uz;
    if (file_put_contents($klasor.'/'.$ad, $veri) === false) return rb_hata('Fotoğraf kaydedilemedi.', 500);
    update_user_meta($id, 'rb_foto', set_url_scheme($u['baseurl'].'/rb-profil/'.$ad, is_ssl() ? 'https' : 'http'));
    return true;
}

function rb_profil_bilgi_kaydet($id, array $p) {
    $ad = mb_substr(sanitize_text_field($p['ad'] ?? ''), 0, 40);
    $yas = trim((string) ($p['yas'] ?? ''));
    if ($yas !== '' && (!ctype_digit($yas) || $yas < 13 || $yas > 120)) return rb_hata('Yaş 13 ile 120 arasında olmalı.', 400);
    $alan = ['ID' => $id, 'user_url' => esc_url_raw(trim((string) ($p['web'] ?? '')), ['http', 'https']), 'description' => mb_substr(sanitize_textarea_field($p['hakkinda'] ?? ''), 0, 300)];
    if ($ad !== '') $alan['display_name'] = $ad;
    $x = wp_update_user($alan);
    if (is_wp_error($x)) return $x;
    if ($yas === '') delete_user_meta($id, 'rb_yas'); else update_user_meta($id, 'rb_yas', (int) $yas);
    $g = sanitize_key($p['gorunurluk'] ?? 'herkes');
    update_user_meta($id, 'rb_gorunurluk', in_array($g, ['herkes', 'arkadaslar', 'gizli'], true) ? $g : 'herkes');
    $mi = sanitize_key($p['mesaj_izni'] ?? 'herkes');
    update_user_meta($id, 'rb_mesaj_izni', array_key_exists($mi, rb_mesaj_izinleri()) ? $mi : 'herkes');
    $durum = sanitize_key($p['durum'] ?? 'oto');
    update_user_meta($id, 'rb_durum', in_array($durum, ['oto', 'dnd', 'offline'], true) ? $durum : 'oto');
    $dil = sanitize_key($p['dil'] ?? 'oto');
    update_user_meta($id, 'rb_dil', isset(RB_DILLER[$dil]) || $dil === 'kapali' ? $dil : 'oto');
    if (current_user_can('edit_posts')) rb_bagis_kaydet($id, $p['bagis'] ?? '');
    if (current_user_can('edit_posts')) update_user_meta($id, 'rb_takip_acik', empty($p['takip_acik']) ? '' : '1');
    /* Fotoğraf kutusu değiştiyse uygulanır. */
    $foto = trim((string) ($p['foto'] ?? ''));
    if ($foto !== (string) get_user_meta($id, 'rb_foto', true)) {
        if ($foto !== '' && !preg_match('#^https://#i', $foto)) return rb_hata('Fotoğraf bağlantısı https:// ile başlamalı.', 400);
        rb_foto_kaydet($id, $foto);
    }
    return true;
}

function rb_hesap_kaydet($id, array $p) {
    $u = get_userdata($id);
    if (!wp_check_password((string) ($p['eski'] ?? ''), $u->user_pass, $id)) return rb_hata('Şimdiki parolan yanlış.', 400);
    $alan = ['ID' => $id];
    $e = sanitize_email($p['eposta'] ?? '');
    if (!is_email($e)) return rb_hata('E-posta adresi geçersiz.', 400);
    if ($e !== $u->user_email) {
        if (email_exists($e)) return rb_hata('Bu e-posta başka hesapta.', 400);
        $alan['user_email'] = $e;
    }
    $yeni = (string) ($p['yeni'] ?? '');
    if ($yeni !== '') {
        if (strlen($yeni) < 8) return rb_hata('Yeni parola en az 8 karakter olmalı.', 400);
        $alan['user_pass'] = $yeni;
    }
    $x = wp_update_user($alan);
    return is_wp_error($x) ? $x : true;
}

function rb_profil_formu($id) {
    $u = get_userdata($id);
    $m = function ($k) use ($id) { return esc_attr((string) get_user_meta($id, $k, true)); };
    echo '<div class="rb-kutu rb-profil-formu"><h3>Profilim</h3><span class="rb-profil-avatar-durum rb-avatar-durum">'.rb_avatar_img(rb_foto($id), 'rb-buyuk').rb_durum_html($id).'</span>';
    rb_form('profil', 'profil');
    echo '<label>Görünen ad<input name="ad" maxlength="40" value="'.esc_attr($u->display_name).'"></label>';
    echo '<label>Fotoğraf bağlantısı<input type="url" name="foto" placeholder="https://…" value="'.$m('rb_foto').'"></label>';
    echo '<label>Hakkımda<textarea name="hakkinda" rows="3" maxlength="300">'.esc_textarea($u->description).'</textarea></label>';
    echo '<label>Yaş<input type="number" name="yas" min="13" max="120" inputmode="numeric" value="'.$m('rb_yas').'"></label>';
    echo '<label>Web sitesi<input type="url" name="web" placeholder="https://…" value="'.esc_attr($u->user_url).'"></label>';
    if (current_user_can('edit_posts')) echo '<label>Bağış bağlantısı<input type="url" name="bagis" placeholder="https://…" value="'.$m('rb_bagis').'"></label>';
    if (current_user_can('edit_posts')) echo '<label class="rb-onay-kutu"><input type="checkbox" name="takip_acik" value="1"'.checked(get_user_meta($id, 'rb_takip_acik', true), '1', false).'> Takip özelliğini aç (takipçiler yeni yazılarda bildirim alır)</label>';
    $g = get_user_meta($id, 'rb_gorunurluk', true) ?: 'herkes';
    echo '<label>Profilimi kim görsün<select name="gorunurluk">';
    foreach (['herkes' => 'Herkese açık', 'arkadaslar' => 'Yalnızca arkadaşlarım', 'gizli' => 'Kapalı'] as $k => $v) echo '<option value="'.$k.'"'.selected($k, $g, false).'>'.$v.'</option>';
    echo '</select></label>';
    echo '<div class="rb-mesaj-ayar"><h4>Mesaj ve çevrim içi durumu</h4>';
    $mi = get_user_meta($id, 'rb_mesaj_izni', true) ?: 'herkes';
    echo '<label>Bana özel mesaj kimler yazsın<select name="mesaj_izni">';
    foreach (rb_mesaj_izinleri() as $k => $v) echo '<option value="'.$k.'"'.selected($k, $mi, false).'>'.$v.'</option>';
    echo '</select></label>';
    $durum = get_user_meta($id, 'rb_durum', true) ?: 'oto';
    echo '<label>Durumum<select name="durum">';
    foreach (['oto' => 'Otomatik (aktifken çevrim içi)', 'dnd' => 'Rahatsız etmeyin', 'offline' => 'Çevrimdışı'] as $k => $v) echo '<option value="'.$k.'"'.selected($k, $durum, false).'>'.$v.'</option>';
    echo '</select></label><small>Rahatsız etmeyin ve çevrimdışı durumunda sesli ve anlık mesaj uyarıları gösterilmez.</small></div>';
    $dil = get_user_meta($id, 'rb_dil', true) ?: 'oto';
    echo '<label>Dilim (çeviri)<select name="dil" class="rb-dil-profil">';
    foreach (['oto' => 'Cihaz dili'] + RB_DILLER + ['kapali' => 'Çeviri kapalı'] as $k => $v) echo '<option value="'.esc_attr($k).'"'.selected($k, $dil, false).'>'.esc_html($v).'</option>';
    echo '</select></label><button class="rb-abone-btn">Kaydet</button></form></div>';

    echo '<div class="rb-kutu rb-profil-formu"><h3>Sosyal medyadan fotoğraf al</h3>';
    rb_form('foto_cek', 'profil');
    echo '<label>Profil sayfanın bağlantısı<input name="sosyal" required placeholder="youtube.com/@adın"></label><button class="rb-abone-btn">Fotoğrafı al</button></form>';
    echo '<small>YouTube, GitHub, Twitch, Kick, TikTok, Instagram, Facebook, X, Telegram. Bazı platformlar fotoğrafı vermeyebilir.</small></div>';

    echo '<div class="rb-kutu rb-profil-formu"><h3>Bildirim sesleri</h3><label class="rb-onay-kutu"><input type="checkbox" data-ses="sohbet"> Sohbet sesi</label><label class="rb-onay-kutu"><input type="checkbox" data-ses="ozel"> Özel mesaj sesi</label></div>';

    echo '<div class="rb-kutu rb-profil-formu"><h3>E-posta ve parola</h3>';
    rb_form('hesap', 'profil');
    echo '<label>E-posta<input type="email" name="eposta" required value="'.esc_attr($u->user_email).'"></label>';
    echo '<label>Yeni parola (değişmeyecekse boş)<input type="password" name="yeni" minlength="8" autocomplete="new-password"></label>';
    echo '<label>Şimdiki parolan<input type="password" name="eski" required autocomplete="current-password"></label>';
    echo '<button class="rb-abone-btn">Güncelle</button></form></div>';
}

add_action('rest_api_init', function () {
    register_rest_route('rb/v1', '/dil', ['methods' => 'POST', 'permission_callback' => 'is_user_logged_in', 'callback' => function ($q) {
        $d = sanitize_key((string) $q['dil']);
        if (!isset(RB_DILLER[$d]) && !in_array($d, ['oto', 'kapali'], true)) return rb_hata('Dil desteklenmiyor.', 400);
        update_user_meta(get_current_user_id(), 'rb_dil', $d);
        return ['tamam' => true];
    }]);
});
