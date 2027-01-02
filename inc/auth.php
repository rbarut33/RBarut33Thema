<?php
/**
 * Üyelik: kayıt (e-posta doğrulama + yönetici onayı), giriş, şifre değiştirme,
 * şifre sıfırlama, e-posta değiştirme, hesap dondurma/silme.
 */
if (!defined('ABSPATH')) exit;

/* ------------------------------------------------------------- Token yardımcıları */
function rb_token_uret($amac, $user_id, $ekstra = '') {
    $veri = $amac . '|' . $user_id . '|' . time() . '|' . wp_generate_password(32, false) . '|' . $ekstra;
    return hash_hmac('sha256', $veri, wp_salt());
}
function rb_token_kaydet($token, $amac, $user_id, $ekstra = '', $sure = DAY_IN_SECONDS) {
    set_transient('rb_tok_' . $token, array('amac' => $amac, 'user' => (int) $user_id, 'ek' => $ekstra), $sure);
}
function rb_token_oku($token) {
    if (!$token) return null;
    $v = get_transient('rb_tok_' . $token);
    return is_array($v) ? $v : null;
}
function rb_token_sil($token) { delete_transient('rb_tok_' . $token); }

/** Onay bekleyen kullanıcıları listeler (yönetici paneli + profil sayfası). */
function rb_onay_bekleyenler() {
    $q = new WP_User_Query(array(
        'meta_key'   => 'rb_onay_durumu',
        'meta_value' => 'bekliyor',
        'number'     => 50,
    ));
    return $q->get_results();
}

/* ------------------------------------------------------------------- Kayıt */
add_action('wp_ajax_rb_kayit', 'rb_ajax_kayit');
add_action('wp_ajax_nopriv_rb_kayit', 'rb_ajax_kayit');
function rb_ajax_kayit() {
    rb_nonce_dogrula();
    // Guvenlik mu-plugin'i kuruluysa matematik + honeypot dogrulamasi uygula.
    if (function_exists('rb_guvenlik_kayit_dogrula')) {
        $rb_guv = rb_guvenlik_kayit_dogrula();
        if (is_wp_error($rb_guv)) wp_send_json_error(array('mesaj' => $rb_guv->get_error_message()));
    }
    $ad     = isset($_POST['ad']) ? rb_ad_kucult(wp_unslash($_POST['ad'])) : '';
    $eposta = isset($_POST['eposta']) ? sanitize_email(wp_unslash($_POST['eposta'])) : '';
    if (!$ad || !$eposta || !is_email($eposta)) {
        wp_send_json_error(array('mesaj' => 'Kullanıcı adı ve geçerli bir e-posta gerekli.'));
    }
    if (strlen($ad) < 3) {
        wp_send_json_error(array('mesaj' => 'Kullanıcı adı en az 3 karakter olmalı.'));
    }
    if (!validate_username($ad)) {
        wp_send_json_error(array('mesaj' => 'Kullanıcı adı 3-20 karakter olmalı; yalnızca küçük harf (a-z), rakam, nokta ve alt çizgi.'));
    }
    if (username_exists($ad) || rb_eposta_kullanimda($eposta)) {
        // Genel mesaj: kullanıcı adının kayıtlı olup olmadığı dışarıya sızdırılmaz
        wp_send_json_error(array('mesaj' => 'Kayıt tamamlanamadı. Bilgilerini kontrol edip tekrar dene.'));
    }
    $sifre = wp_generate_password(32, true, true);
    $uid = wp_insert_user(array(
        'user_login'   => $ad,
        'user_email'   => $eposta,
        'user_pass'    => $sifre,
        'role'         => 'subscriber',
        'display_name' => $ad,
    ));
    if (is_wp_error($uid)) {
        wp_send_json_error(array('mesaj' => $uid->get_error_message()));
    }
    update_user_meta($uid, 'rb_onay_durumu', 'eposta_bekliyor');
    update_user_meta($uid, 'rb_son_gorulme', time());

    // E-posta doğrulama bağlantısı
    $token = rb_token_uret('eposta-onay', $uid);
    rb_token_kaydet($token, 'eposta-onay', $uid);
    $link = add_query_arg(array('rb' => 'eposta-onayla', 'token' => $token), home_url('/'));
    $gitti = rb_eposta_gonder('signup_verify', $eposta, array(
        'kullanici_adi' => $ad,
        'dogrulama_baglantisi' => $link,
        'baglanti_son_gecerlilik' => wp_date('d.m.Y H:i', time() + DAY_IN_SECONDS),
    ));
    if (!$gitti) {
        // E-posta eklentisi geçici olarak gönderemediyse kayıt yine alınır; kullanıcı bilgilendirilir.
        wp_send_json_success(array('mesaj' => 'Kaydın alındı ama doğrulama e-postası şu an gönderilemedi. Birkaç dakika sonra tekrar kayıt olmayı ya da giriş yapmayı dene. Sorun sürerse iletişim bölümünden bize yaz.'));
    }

    wp_send_json_success(array('mesaj' => 'Kaydın alındı. E-postana doğrulama bağlantısı gönderdik. Bağlantıya dokunduğunda hesabın doğrulanır ve giriş yapabilirsin. E-posta gelmediyse spam klasörüne bak.'));
}

/** E-posta onay bağlantısı tıklanınca: hesap doğrudan onaylanır, giriş yapılabilir. */
add_action('template_redirect', function () {
    if (!isset($_GET['rb']) || $_GET['rb'] !== 'eposta-onayla' || empty($_GET['token'])) return;
    $veri = rb_token_oku(sanitize_text_field(wp_unslash($_GET['token'])));
    if (!$veri || $veri['amac'] !== 'eposta-onay') return;
    rb_token_sil(sanitize_text_field(wp_unslash($_GET['token'])));
    $uid = (int) $veri['user'];
    update_user_meta($uid, 'rb_eposta_dogrulandi', 1);
    update_user_meta($uid, 'rb_onay_durumu', 'onayli');

    $yoneticiler = get_users(array('role' => 'administrator', 'fields' => 'ID'));
    $u = get_userdata($uid);
    foreach ($yoneticiler as $yid) {
        rb_bildirim_ekle($yid, ($u ? $u->user_login : 'Bir üye') . ' e-postasını doğruladı ve üye oldu.', rb_yonetim_url());
    }
    // Kullanıcıya sonuç sayfası
    $GLOBALS['rb_ozel_sonuc'] = array(
        'baslik' => 'E-postan doğrulandı',
        'metin'  => 'Hesabın doğrulandı. Artık giriş yapabilirsin. Bu sayfayı kapatabilirsin.',
    );
});

/* ------------------------------------------------------------------- Giriş */
add_filter('authenticate', function ($user, $username, $password) {
    if ($user instanceof WP_User) {
        $durum = get_user_meta($user->ID, 'rb_onay_durumu', true);
        if ($durum === 'eposta_bekliyor' || $durum === 'bekliyor') {
            return new WP_Error('rb_eposta_bekliyor', 'Hesabın henüz doğrulanmadı. E-postana gelen doğrulama bağlantısına dokunup sonra tekrar giriş yap.');
        }
        // Dondurulmuş hesap: otomatik açılmaz; girişten sonra onay penceresi sorulur.
    }
    return $user;
}, 30, 3);

add_action('wp_login', function ($login, $user) {
    update_user_meta($user->ID, 'rb_son_gorulme', time());
}, 10, 2);
add_action('wp_logout', function ($user) {
    update_user_meta($user->ID, 'rb_son_gorulme', time() - 1000);
});
add_action('init', function () {
    if (is_user_logged_in()) {
        $uid = get_current_user_id();
        $son = (int) get_user_meta($uid, 'rb_son_gorulme', true);
        if (time() - $son > 60) update_user_meta($uid, 'rb_son_gorulme', time());
    }
});

/* ----------------------------------------------------------- Şifre sıfırlama */
add_action('wp_ajax_rb_sifre_sifirla', 'rb_ajax_sifre_sifirla');
add_action('wp_ajax_nopriv_rb_sifre_sifirla', 'rb_ajax_sifre_sifirla');
function rb_ajax_sifre_sifirla() {
    rb_nonce_dogrula();
    $eposta = sanitize_email($_POST['eposta'] ?? '');
    $u = get_user_by('email', $eposta);
    if (!$u && ($sahip = rb_ek_sahibi($eposta))) $u = get_userdata($sahip);
    if ($u) {
        $token = rb_token_uret('sifre-sifirla', $u->ID);
        rb_token_kaydet($token, 'sifre-sifirla', $u->ID);
        $link = add_query_arg(array('rb' => 'sifre-belirle', 'token' => $token), home_url('/'));
        // Bağlantı yazılan adrese ve hesabın doğrulanmış tüm ek adreslerine gider
        $alicilar = array_unique(array_merge(array(strtolower($eposta)), rb_ek_epostalar($u->ID)));
        foreach ($alicilar as $alici) {
            rb_eposta_gonder('password_reset', $alici, array(
                'kullanici_adi' => $u->user_login,
                'dogrulama_baglantisi' => $link,
                'baglanti_son_gecerlilik' => wp_date('d.m.Y H:i', time() + DAY_IN_SECONDS),
                'buton_baglantisi' => $link,
            ));
        }
    }
    // Hesap var/yok bilgisi sızdırmamak için her durumda aynı yanıt:
    wp_send_json_success(array('mesaj' => 'Bu e-posta kayıtlıysa şifre belirleme bağlantısı gönderildi. E-posta kutunu ve spam klasörünü kontrol et.'));
}

/* -------------------------------------------------------- Şifre belirleme (form) */
add_action('wp_ajax_rb_sifre_belirle', 'rb_ajax_sifre_belirle');
add_action('wp_ajax_nopriv_rb_sifre_belirle', 'rb_ajax_sifre_belirle');
function rb_ajax_sifre_belirle() {
    rb_nonce_dogrula();
    $token = sanitize_text_field($_POST['token'] ?? '');
    $veri = rb_token_oku($token);
    $sifre1 = $_POST['sifre1'] ?? '';
    $sifre2 = $_POST['sifre2'] ?? '';
    if (!$veri || $veri['amac'] !== 'sifre-sifirla') {
        wp_send_json_error(array('mesaj' => 'Bağlantı geçersiz veya süresi dolmuş. Şifremi unuttum bölümünden yeni bağlantı iste.'));
    }
    if (strlen($sifre1) < 8 || $sifre1 !== $sifre2) {
        wp_send_json_error(array('mesaj' => 'Şifre en az 8 karakter olmalı ve iki kez aynı yazılmalı.'));
    }
    wp_set_password($sifre1, (int) $veri['user']);
    rb_token_sil($token);
    wp_send_json_success(array('mesaj' => 'Şifren belirlendi. Artık giriş yapabilirsin.'));
}

/* ------------------------------------------------------------ Şifre değiştirme */
add_action('wp_ajax_rb_sifre_degistir', 'rb_ajax_sifre_degistir');
function rb_ajax_sifre_degistir() {
    rb_nonce_dogrula();
    $uid = get_current_user_id();
    $mevcut = $_POST['mevcut'] ?? '';
    $yeni = $_POST['yeni'] ?? '';
    $u = get_userdata($uid);
    if (!wp_check_password($mevcut, $u->user_pass, $uid)) {
        wp_send_json_error(array('mesaj' => 'Mevcut şifre yanlış.'));
    }
    if (strlen($yeni) < 8) {
        wp_send_json_error(array('mesaj' => 'Yeni şifre en az 8 karakter olmalı.'));
    }
    wp_set_password($yeni, $uid);
    rb_eposta_gonder('password_changed', $u->user_email, array(
        'kullanici_adi' => $u->user_login,
        'buton_baglantisi' => rb_sayfa_url('ayarlar'),
    ));
    wp_send_json_success(array('mesaj' => 'Şifren değiştirildi. E-postana bilgilendirme gönderildi.'));
}

/* ------------------------------------------------------------- E-posta değiştirme */
add_action('wp_ajax_rb_eposta_degistir', 'rb_ajax_eposta_degistir');
function rb_ajax_eposta_degistir() {
    rb_nonce_dogrula();
    $uid = get_current_user_id();
    $yeni = sanitize_email($_POST['eposta'] ?? '');
    $sifre = $_POST['sifre'] ?? '';
    $u = get_userdata($uid);
    if (!is_email($yeni)) wp_send_json_error(array('mesaj' => 'Geçerli bir e-posta yaz.'));
    if (rb_eposta_kullanimda($yeni)) wp_send_json_error(array('mesaj' => 'Bu e-posta zaten kullanılıyor.'));
    if (!wp_check_password($sifre, $u->user_pass, $uid)) {
        wp_send_json_error(array('mesaj' => 'Şifre yanlış.'));
    }
    $token = rb_token_uret('eposta-degistir', $uid, $yeni);
    rb_token_kaydet($token, 'eposta-degistir', $uid, $yeni);
    $link = add_query_arg(array('rb' => 'eposta-onayla', 'token' => $token), home_url('/'));
    rb_eposta_gonder('email_verify', $yeni, array(
        'kullanici_adi' => $u->user_login,
        'dogrulama_baglantisi' => $link,
        'baglanti_son_gecerlilik' => wp_date('d.m.Y H:i', time() + DAY_IN_SECONDS),
        'buton_baglantisi' => $link,
    ));
    rb_eposta_gonder('security', $u->user_email, array(
        'kullanici_adi' => $u->user_login,
        'mesaj' => 'Hesabında e-posta değiştirme isteği oluştu. Yeni adrese onay bağlantısı gönderildi.',
        'buton_baglantisi' => rb_sayfa_url('ayarlar'),
    ));
    wp_send_json_success(array('mesaj' => 'Onay bağlantısı yeni adresine gönderildi. Eski adresine de haber verildi.'));
}
add_action('template_redirect', function () {
    if (!isset($_GET['rb']) || $_GET['rb'] !== 'eposta-onayla' || empty($_GET['token'])) return;
    $token = sanitize_text_field(wp_unslash($_GET['token']));
    $veri = rb_token_oku($token);
    if (!$veri || $veri['amac'] !== 'eposta-degistir') return;
    rb_token_sil($token);
    $u = get_userdata((int) $veri['user']);
    if ($u && !empty($veri['ek']) && !rb_eposta_kullanimda($veri['ek'])) {
        wp_update_user(array('ID' => $u->ID, 'user_email' => $veri['ek']));
        $GLOBALS['rb_ozel_sonuc'] = array(
            'baslik' => 'E-postan değişti',
            'metin'  => 'Yeni e-posta adresin hesabına işlendi. Bu sayfayı kapatabilirsin.',
        );
    }
});

/* ---------------------------------------------------------- Hesap dondur / sil */
/** Dondurulunca yayımlı yazılar "özel" yapılır: misafirler, arama botları ve dizinler göremez.
 *  Geri açılınca (girişte) yalnızca bu işlemle gizlenen yazılar yeniden yayımlanır. */
function rb_dondurma_yazilari($uid, $gizle) {
    $uid = (int) $uid;
    if (!$uid) return;
    if ($gizle) {
        $ids = get_posts(array('author' => $uid, 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids'));
        update_user_meta($uid, 'rb_gizlenen_yazilar', array_map('intval', $ids));
        foreach ($ids as $pid) wp_update_post(array('ID' => $pid, 'post_status' => 'private'));
    } else {
        $ids = (array) get_user_meta($uid, 'rb_gizlenen_yazilar', true);
        foreach ($ids as $pid) {
            if (get_post_status($pid) === 'private') wp_update_post(array('ID' => (int) $pid, 'post_status' => 'publish'));
        }
        delete_user_meta($uid, 'rb_gizlenen_yazilar');
    }
}

/** Hesap silinince (kullanıcının kendisi ya da yönetici) içerikleri de silinir:
 *  yazılar, yorumlar, gönderdiği özel mesajlar ve profil fotoğrafı dosyası. */
add_action('delete_user', function ($uid) {
    global $wpdb;
    $uid = (int) $uid;
    $u = get_userdata($uid);
    foreach (get_posts(array('author' => $uid, 'post_type' => 'any', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids')) as $pid) {
        wp_delete_post((int) $pid, true);
    }
    foreach (get_comments(array('user_id' => $uid, 'status' => 'all', 'fields' => 'ids')) as $cid) {
        wp_delete_comment((int) $cid, true);
    }
    $wpdb->delete($wpdb->prefix . 'rb_ozel_mesaj', array('gonderen_id' => $uid));
    if ($u && function_exists('rb_avatar_klasoru')) {
        $ad = sanitize_file_name($u->user_login);
        foreach (array('jpg', 'jpeg', 'webp', 'png', 'avif') as $uz) {
            $yol = rb_avatar_klasoru() . '/' . $ad . '.' . $uz;
            if (file_exists($yol)) @unlink($yol);
        }
    }
});
add_action('wp_ajax_rb_hesap_dondur', 'rb_ajax_hesap_dondur');
function rb_ajax_hesap_dondur() {
    rb_nonce_dogrula();
    $uid = get_current_user_id();
    update_user_meta($uid, 'rb_onay_durumu', 'donduruldu');
    update_user_meta($uid, 'rb_dondurma_tarihi', current_time('mysql'));
    rb_dondurma_yazilari($uid, true);
    wp_clear_auth_cookie();
    wp_send_json_success(array('mesaj' => 'Hesabın donduruldu. Tekrar giriş yaparak açabilirsin.'));
}
add_action('wp_ajax_rb_hesap_sil', 'rb_ajax_hesap_sil');
function rb_ajax_hesap_sil() {
    rb_nonce_dogrula();
    $uid = get_current_user_id();
    if (current_user_can('administrator')) {
        wp_send_json_error(array('mesaj' => 'Yönetici hesabı bu ekrandan silinemez.'));
    }
    require_once ABSPATH . 'wp-admin/includes/user.php';
    wp_delete_user($uid);
    wp_clear_auth_cookie();
    wp_send_json_success(array('mesaj' => 'Hesabın kalıcı olarak silindi.'));
}

/* --------------------------------------------------------------- Profil düzenleme */
// Not: rb_ajax_profil_kaydet artık inc/ek.php'de tanımlıdır (doğum tarihi, şehir,
// meslek ve web sitesi alanlarıyla). Burada ikinci tanım olursa PHP
// "Cannot redeclare" kritik hatası verir; o yüzden burada kayıt yapılmaz.

/* ------------------------------------------------------------ Çevrimiçi durumu */
add_action('wp_ajax_rb_durum', 'rb_ajax_durum');
function rb_ajax_durum() {
    rb_nonce_dogrula();
    $uid = get_current_user_id();
    $gizlen = !empty($_POST['gizlen']);
    update_user_meta($uid, 'rb_gizlen', $gizlen ? 1 : 0);
    update_user_meta($uid, 'rb_son_gorulme', time());
    wp_send_json_success(array('gizlen' => $gizlen));
}
add_action('wp_ajax_nopriv_rb_durum', function () {
    wp_send_json_error(array('mesaj' => 'Giriş gerekli.'));
});

/* --------------------------------------------------- Dondurulmuş hesap: onay penceresi */
// Dondurulmuş hesapla girilince her sayfada, kararı verilene kadar kapanmayan pencere.
add_action('wp_footer', function () {
    if (!is_user_logged_in() || get_user_meta(get_current_user_id(), 'rb_onay_durumu', true) !== 'donduruldu') return;
    ?>
    <div id="dondurmaPerde" role="dialog" aria-modal="true" aria-labelledby="dondurmaBaslik" style="position:fixed;inset:0;background:rgba(20,4,10,.85);z-index:20000;display:flex;align-items:center;justify-content:center;padding:16px">
      <div class="pencere">
        <h2 id="dondurmaBaslik">Hesabın dondurulmuş</h2>
        <p style="font-size:14px;line-height:1.6">Bu hesap daha önce dondurulmuştu. Hesabını açmak istiyor musun?</p>
        <p style="font-size:14px;line-height:1.6">Açarsan profilin ve yazıların yeniden herkese açık olur.</p>
        <div class="dugmeler" style="justify-content:flex-start">
          <button class="ana-btn" type="button" data-dondurma-islem="ac">Evet, hesabı aç</button>
          <a class="dugme" href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>">Hayır, çıkış yap</a>
        </div>
      </div>
    </div>
    <?php
}, 50);

add_action('wp_ajax_rb_hesap_ac', 'rb_ajax_hesap_ac');
function rb_ajax_hesap_ac() {
    rb_nonce_dogrula();
    $uid = get_current_user_id();
    if (!$uid || get_user_meta($uid, 'rb_onay_durumu', true) !== 'donduruldu') {
        wp_send_json_error(array('mesaj' => 'Açılacak dondurulmuş bir hesap yok.'));
    }
    update_user_meta($uid, 'rb_onay_durumu', 'onayli');
    update_user_meta($uid, 'rb_dondurma_tarihi', '');
    rb_dondurma_yazilari($uid, false);
    rb_bildirim_ekle($uid, 'Dondurulmuş hesabın yeniden açıldı.', home_url('/'));
    wp_send_json_success(array('mesaj' => 'Hesabın yeniden açıldı.'));
}
