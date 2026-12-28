<?php
if (!defined('ABSPATH')) exit;

/* Sitenin kendi giriş / üyelik / parola paneli (/?rb_sayfa=giris). wp-login.php yedek olarak açık kalır. */
function rb_giris_url($don = '', $islem = 'giris') {
    $a = [];
    if ($don) $a['redirect_to'] = rawurlencode($don);
    if ($islem !== 'giris') $a['islem'] = $islem;
    return add_query_arg($a, rb_url('giris'));
}
function rb_giris_donus() {
    $d = isset($_REQUEST['redirect_to']) ? esc_url_raw(wp_unslash($_REQUEST['redirect_to'])) : '';
    $bu = get_query_var('rb_sayfa');
    $yedek = rb_url($bu && $bu !== 'giris' ? $bu : 'web');
    return $d ? wp_validate_redirect($d, $yedek) : $yedek;
}
/* Yönetim paneli tarafı (oturum yenileme penceresi vb.) WordPress'in kendi ekranında kalır. */
add_filter('login_url', function ($url, $don, $tekrar) {
    return (is_admin() || $tekrar) ? $url : rb_giris_url($don);
}, 10, 3);
add_filter('register_url', function ($url) { return is_admin() ? $url : rb_giris_url('', 'kayit'); });
add_filter('lostpassword_url', function ($url, $don) { return is_admin() ? $url : rb_giris_url($don, 'parola'); }, 10, 2);

function rb_giris_not($metin = null, $iyi = false) {
    static $n = null;
    if ($metin !== null) $n = [$metin, $iyi];
    return $n;
}

add_action('template_redirect', function () {
    $islem = isset($_POST['rb_giris_islem']) ? sanitize_key($_POST['rb_giris_islem']) : '';
    if (!$islem) return;
    nocache_headers();
    if (!wp_verify_nonce($_POST['_wpnonce'] ?? '', 'rb_giris')) { rb_giris_not('Sayfanın süresi dolmuş, tekrar dene.'); return; }
    $ad = trim((string) wp_unslash($_POST['rb_ad'] ?? ''));

    if ($islem === 'giris') {
        $k = wp_signon(['user_login' => $ad, 'user_password' => (string) ($_POST['rb_parola'] ?? ''), 'remember' => !empty($_POST['rb_hatirla'])]);
        if (is_wp_error($k)) { rb_giris_not('Kullanıcı adı veya parola hatalı.'); return; }
        wp_safe_redirect(rb_giris_donus());
        exit;
    }
    if ($islem === 'onay' && get_option('users_can_register')) {
        $a = (string) wp_unslash($_POST['rb_anahtar'] ?? '');
        $bilet = get_transient(rb_kyt('a', $a));
        $sonuc = $bilet ? rb_kyt_olustur($bilet) : rb_hata('Bağlantının süresi dolmuş.');
        delete_transient(rb_kyt('a', $a));
        if (is_wp_error($sonuc)) rb_giris_not($sonuc->get_error_message());
        else rb_giris_not('✔ Hesabınız doğrulanmıştır. Kayıt olduğunuz sayfaya dönebilirsiniz.', true);
    }
    if ($islem === 'parola') {
        if ($ad !== '') retrieve_password($ad);
        rb_giris_not('Böyle bir hesap varsa parola bağlantısı e-postana gönderildi.', true);
    }
}, 0);

/* Üyelik kutusu: giriş sayfasında ve sitede açılan küçük pencerede aynısı kullanılır. */
function rb_uye_formu($don, $yt, $islem = 'giris') {
    $kayit = (bool) get_option('users_can_register');
    echo '<div class="rb-uyelik" data-don="'.esc_url($don).'">';
    if ($islem !== 'parola' && $kayit) {
        echo '<div class="rb-uyelik-sekme" role="tablist">';
        foreach (['giris' => 'Giriş yap', 'kayit' => 'Üye ol'] as $k => $v) echo '<button type="button" role="tab" data-uyelik="'.$k.'" aria-selected="'.($k === $islem ? 'true' : 'false').'">'.$v.'</button>';
        echo '</div>';
    }
    if ($islem !== 'parola') {
        echo '<form class="rb-giris-form" data-pano="giris" method="post" action="'.esc_url(rb_giris_url($don)).'"'.($islem === 'giris' ? '' : ' hidden').'>';
        wp_nonce_field('rb_giris');
        echo '<input type="hidden" name="rb_giris_islem" value="giris">';
        echo '<label>Kullanıcı adı veya e-posta<input type="text" name="rb_ad" autocomplete="username" autocapitalize="none" required></label>';
        echo '<label>Parola<input type="password" name="rb_parola" autocomplete="current-password" required></label>';
        echo '<label class="rb-hatirla"><input type="checkbox" name="rb_hatirla" value="1" checked> Beni hatırla</label>';
        echo '<button type="submit" class="rb-abone-btn">'.($yt ? 'Sohbete gir' : 'Giriş yap').'</button>';
        echo '<a href="'.esc_url(rb_giris_url($don, 'parola')).'">Parolamı unuttum</a></form>';
    }
    if ($islem !== 'parola' && $kayit) {
        echo '<div data-pano="kayit"'.($islem === 'kayit' ? '' : ' hidden').'>';
        echo '<form class="rb-giris-form rb-kayit">';
        echo '<label>Kullanıcı adı<input type="text" name="ad" autocomplete="username" autocapitalize="none" minlength="3" maxlength="40" required></label>';
        echo '<label>E-posta<input type="email" name="eposta" autocomplete="email" required></label>';
        echo '<label>Parola (en az 8 karakter)<input type="password" name="parola" autocomplete="new-password" minlength="8" required></label>';
        echo '<button type="submit" class="rb-abone-btn">Kod gönder</button></form>';
        echo '<form class="rb-giris-form rb-kod" hidden><p class="rb-onay-durum"><i aria-hidden="true"></i><span>E-postana kod gönderdik. Kodu buraya yaz ya da e-postadaki bağlantıya dokun.</span></p>';
        echo '<label>Doğrulama kodu<input type="text" name="kod" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="\d{6}" required></label>';
        echo '<button type="submit" class="rb-abone-btn">Onayla</button></form>';
        echo '<p class="rb-giris-not" role="alert" hidden></p></div>';
    }
    if ($islem === 'parola') {
        echo '<form class="rb-giris-form" method="post" action="'.esc_url(rb_giris_url($don, 'parola')).'">';
        wp_nonce_field('rb_giris');
        echo '<input type="hidden" name="rb_giris_islem" value="parola"><label>Kullanıcı adı veya e-posta<input type="text" name="rb_ad" required></label>';
        echo '<button type="submit" class="rb-abone-btn">Bağlantı gönder</button><a href="'.esc_url(rb_giris_url($don)).'">Giriş yap</a></form>';
    }
    echo '</div>';
}

/* YouTube giriş ekranının arkasında kayan video kapakları ve simgeler. */
function rb_yt_akis() {
    /* Giriş ekranı YouTube'u beklemesin: önce saklanan liste kullanılır. */
    $v = array_slice((array) (get_option('rb_yt_yedek') ?: rb_yt_videolar(15)), 0, 15);
    echo '<div class="rb-akis" aria-hidden="true">';
    for ($sira = 0; $sira < 3; $sira++) {
        $kutular = '';
        for ($i = 0; $i < 6; $i++) {
            $x = $v ? $v[($sira * 5 + $i) % count($v)] : null;
            $kutular .= '<span class="rb-kare">'.($x ? '<img src="'.esc_url('https://i.ytimg.com/vi/'.$x['id'].'/mqdefault.jpg').'" alt="" decoding="async">' : rb_ikon('oynat')).'</span>';
        }
        echo '<div class="rb-serit">'.$kutular.$kutular.'</div>';
    }
    foreach (['oynat', 'canli', 'sohbet', 'gonder', 'oynat', 'sohbet'] as $n => $ad) echo '<span class="rb-ucan" style="left:'.(5 + $n * 16).'%;animation-delay:-'.($n * 5 % 16).'s">'.rb_ikon($ad).'</span>';
    echo '</div>';
}

add_action('wp_enqueue_scripts', function () {
    if (is_user_logged_in()) return;
    wp_enqueue_script('rb-uye', get_template_directory_uri().'/assets/uye.js', [], RB_VERSION, true);
    wp_localize_script('rb-uye', 'RB_UYE', ['api' => esc_url_raw(add_query_arg('rest_route', '/rb/v1/', home_url('/')))]);
});
