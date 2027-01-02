<?php
/**
 * OTP (doğrulama uygulaması) ile şifresiz kayıt, giriş ve kurtarma.
 * E-posta ile üyeliğe dokunmaz. OTP girişi yalnızca OTP ile açılan hesaplarda çalışır.
 */
if (!defined('ABSPATH')) exit;

function rb_otp_url($s) { return add_query_arg(isset($_GET['parca']) ? array('rb_otp' => $s, 'parca' => 1) : array('rb_otp' => $s), home_url('/')); }
function rb_otp_git($s) { wp_safe_redirect(rb_otp_url($s)); exit; }
function rb_otp_m($uid, $k) { return get_user_meta($uid, 'rb_otp_' . $k, true); }
function rb_otp_y($uid, $k, $v) { update_user_meta($uid, 'rb_otp_' . $k, $v); }

/* Anahtar şifreleme: wp-config.php tuzlarından türetilir (tuzlar değişirse OTP girişleri bozulur) */
function rb_otp_kilit_anahtari() { return hash('sha256', wp_salt('auth'), true); }
function rb_otp_sifrele($d) {
    $n = random_bytes(24);
    return base64_encode($n . sodium_crypto_secretbox($d, $n, rb_otp_kilit_anahtari()));
}
function rb_otp_coz($e) {
    $r = base64_decode((string) $e);
    if (strlen($r) < 25) return '';
    return (string) sodium_crypto_secretbox_open(substr($r, 24), substr($r, 0, 24), rb_otp_kilit_anahtari());
}
function rb_otp_b32($bin) {
    $a = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'; $bit = ''; $o = '';
    foreach (str_split($bin) as $c) $bit .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
    foreach (str_split($bit, 5) as $x) $o .= $a[bindec(str_pad($x, 5, '0'))];
    return $o;
}
function rb_otp_kod($bin, $adim) {
    $h = hash_hmac('sha1', pack('J', $adim), $bin, true);
    $n = unpack('N', substr($h, ord($h[19]) & 15, 4))[1] & 0x7fffffff;
    return str_pad((string) ($n % 1000000), 6, '0', STR_PAD_LEFT);
}
function rb_otp_normal($s) {
    $s = strtr($s, array('İ'=>'i','I'=>'i','ı'=>'i','Ş'=>'s','ş'=>'s','Ğ'=>'g','ğ'=>'g','Ü'=>'u','ü'=>'u','Ö'=>'o','ö'=>'o','Ç'=>'c','ç'=>'c','Â'=>'a','â'=>'a','Î'=>'i','î'=>'i','Û'=>'u','û'=>'u'));
    $s = str_replace("\xCC\x87", '', mb_strtolower($s, 'UTF-8'));
    return trim(preg_replace('/\s+/u', ' ', $s));
}
/* Deneme kilidi. $tur: 'kod' (5 hata, 10 dk) veya 'kurtar' (3 hata, 1 saat); süre her kilitte ikiye katlanır. */
function rb_otp_dene($uid, $tur, $kontrol) {
    global $wpdb;
    $ad = 'rb_otp_' . $wpdb->prefix . $uid;
    if (!$wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 3)', $ad))) return false;
    wp_cache_delete($uid, 'user_meta');
    $ok = false;
    if ((int) rb_otp_m($uid, $tur . '_kilit') <= time()) {
        $ok = (bool) $kontrol();
        if ($ok) {
            rb_otp_y($uid, $tur . '_hata', 0); rb_otp_y($uid, $tur . '_seviye', 0);
        } else {
            $n = (int) rb_otp_m($uid, $tur . '_hata') + 1;
            if ($n >= ($tur === 'kod' ? 5 : 3)) {
                $sv = (int) rb_otp_m($uid, $tur . '_seviye');
                rb_otp_y($uid, $tur . '_kilit', time() + min(($tur === 'kod' ? 600 : 3600) * pow(2, min($sv, 10)), DAY_IN_SECONDS));
                rb_otp_y($uid, $tur . '_seviye', $sv + 1);
                $n = 0;
            }
            rb_otp_y($uid, $tur . '_hata', $n);
        }
    }
    $wpdb->query($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $ad));
    return $ok;
}
/* $alan: 'secret' (etkin) veya 'pending' (yeni). Aynı kod ikinci kez kabul edilmez. */
function rb_otp_kod_dogru($uid, $alan, $kod) {
    return rb_otp_dene($uid, 'kod', function () use ($uid, $alan, $kod) {
        $bin = rb_otp_coz(rb_otp_m($uid, $alan));
        if ($bin === '' || !preg_match('/^\d{6}$/D', $kod)) return false;
        $son = (int) rb_otp_m($uid, 'adim'); $simdi = intdiv(time(), 30);
        for ($a = $simdi - 1; $a <= $simdi + 1; $a++) {
            if ($a > $son && hash_equals(rb_otp_kod($bin, $a), $kod)) { rb_otp_y($uid, 'adim', $a); return true; }
        }
        return false;
    });
}
function rb_otp_yeni_anahtar($uid) { rb_otp_y($uid, 'pending', rb_otp_sifrele(random_bytes(20))); }

/* Yarım kalan işlem yalnızca onu başlatan tarayıcıdan sürdürülebilir */
function rb_otp_cerez($deger, $sure) {
    setcookie('rb_otp', $deger, array('expires' => time() + $sure, 'path' => '/', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax'));
}
function rb_otp_durum_yaz($d) {
    $t = wp_generate_password(40, false);
    set_transient('rb_otps_' . $t, $d, 30 * MINUTE_IN_SECONDS);
    rb_otp_cerez($t, 30 * MINUTE_IN_SECONDS);
}
function rb_otp_durum() {
    $t = isset($_COOKIE['rb_otp']) ? preg_replace('/[^A-Za-z0-9]/', '', $_COOKIE['rb_otp']) : '';
    return $t ? get_transient('rb_otps_' . $t) : false;
}
function rb_otp_giris_yap($uid) {
    // Dondurulmuş hesap otomatik açılmaz: site genelinde onay penceresi sorulur.
    wp_set_current_user($uid);
    wp_set_auth_cookie($uid, true);
    $u = get_userdata($uid);
    do_action('wp_login', $u->user_login, $u);
}
/* OTP hesaplarında oturum 30 gün açık kalır */
add_filter('auth_cookie_expiration', function ($sure, $uid, $hatirla) {
    return ($hatirla && get_user_meta($uid, 'rb_yontem', true) === 'otp') ? 30 * DAY_IN_SECONDS : $sure;
}, 10, 3);

function rb_otp_uye($ad) {
    $u = get_user_by('login', $ad);
    if (!$u || get_user_meta($u->ID, 'rb_yontem', true) !== 'otp' || !rb_otp_m($u->ID, 'secret')) return null;
    return get_user_meta($u->ID, 'rb_onay_durumu', true) === 'reddedildi' ? null : $u;
}

add_action('template_redirect', function () {
    if (!isset($_GET['rb_otp'])) return;
    $s = sanitize_key($_GET['rb_otp']);
    if (!in_array($s, array('giris', 'kayit', 'kur', 'soru', 'kurtar', 'cevap', 'hesap'), true)) $s = 'giris';
    nocache_headers();
    header('Referrer-Policy: no-referrer');
    header('X-Frame-Options: DENY');
    $post = $_SERVER['REQUEST_METHOD'] === 'POST';
    $al = function ($k) { return isset($_POST[$k]) && is_string($_POST[$k]) ? trim(wp_unslash($_POST[$k])) : ''; };
    $hata = ''; $genel = 'Bilgiler hatalı ya da geçici olarak kilitli.';
    if ($post) {
        if (!wp_verify_nonce($al('_rbotp'), 'rb_otp')) wp_die('Sayfanın süresi doldu. Geri dönüp sayfayı yenileyin.');
        $ip = 'rb_otpip_' . md5($_SERVER['REMOTE_ADDR'] ?? '');
        $say = (int) get_transient($ip) + 1;
        set_transient($ip, $say, 10 * MINUTE_IN_SECONDS);
        if ($say > 60) wp_die('Çok fazla deneme. Biraz sonra tekrar deneyin.');
    }
    $d = rb_otp_durum();
    $uid = get_current_user_id();
    $benim = $uid && get_user_meta($uid, 'rb_yontem', true) === 'otp';

    if ($s === 'giris' && $post) {
        $u = rb_otp_uye(sanitize_user($al('ad')));
        if ($u && rb_otp_kod_dogru($u->ID, 'secret', $al('kod'))) { rb_otp_giris_yap($u->ID); wp_safe_redirect(home_url('/')); exit; }
        $hata = $genel;
    } elseif ($s === 'kayit' && $post) {
        $ad = rb_ad_kucult($al('ad'));
        if (!validate_username($ad)) $hata = 'Kullanıcı adı 3-20 karakter olmalı; yalnızca küçük harf (a-z), rakam, nokta ve alt çizgi.';
        elseif (username_exists($ad)) $hata = 'Kayıt tamamlanamadı. Bilgilerini kontrol edip tekrar dene.';  // varlık bilgisi sızdırılmaz
        else {   // Hesap henüz OLUŞTURULMAZ; bilgiler 30 dakika geçici tutulur
            rb_otp_durum_yaz(array('mod' => 'kayit', 'ad' => $ad, 'anahtar' => rb_otp_sifrele(random_bytes(20))));
            rb_otp_git('kur');
        }
    } elseif ($s === 'kur') {
        $yeni_kayit = $d && $d['mod'] === 'kayit';
        if (!$yeni_kayit && (!$d || empty($d['uid']) || !rb_otp_m($d['uid'], 'pending'))) rb_otp_git('giris');
        if ($post && $yeni_kayit) {
            $bin = rb_otp_coz($d['anahtar']); $simdi = intdiv(time(), 30);
            for ($a = $simdi - 1; $a <= $simdi + 1; $a++) {
                if (hash_equals(rb_otp_kod($bin, $a), $al('kod'))) { $d['onay'] = true; $d['adim'] = $a; rb_otp_durum_yaz($d); rb_otp_git('soru'); }
            }
            $hata = $genel;
        } elseif ($post) {
            if (rb_otp_kod_dogru($d['uid'], 'pending', $al('kod'))) {
                rb_otp_y($d['uid'], 'secret', rb_otp_m($d['uid'], 'pending'));   // eski anahtar şimdi silinir
                delete_user_meta($d['uid'], 'rb_otp_pending');
                WP_Session_Tokens::get_instance($d['uid'])->destroy_all();
                rb_otp_giris_yap($d['uid']);
                if ($d['mod'] === 'kurtar') { rb_otp_durum_yaz(array('uid' => $d['uid'], 'mod' => 'yenile')); rb_otp_git('soru'); }
                rb_otp_cerez('', -3600); rb_otp_git('hesap');
            }
            $hata = $genel;
        }
    } elseif ($s === 'soru') {
        $kayit = $d && $d['mod'] === 'kayit' && !empty($d['onay']);
        $hedef = $benim ? $uid : 0;
        if (!$kayit && !$hedef) rb_otp_git('giris');
        $kod_iste = !$kayit && !($d && $d['mod'] === 'yenile' && $d['uid'] === $uid);
        if ($post) {
            $soru = sanitize_text_field($al('soru')); $cevap = rb_otp_normal($al('cevap'));
            if (mb_strlen($soru) < 10 || mb_strlen($cevap) < 3) $hata = 'Soru en az 10, cevap en az 3 karakter olmalı.';
            elseif ($kod_iste && !rb_otp_kod_dogru($hedef, 'secret', $al('kod'))) $hata = $genel;
            elseif ($kayit && username_exists($d['ad'])) $hata = 'Kayıt tamamlanamadı. Bilgilerini kontrol edip tekrar dene.';
            else {
                if ($kayit) {
                    $hedef = wp_insert_user(array('user_login' => $d['ad'], 'display_name' => $d['ad'], 'user_pass' => wp_generate_password(40), 'role' => 'subscriber'));
                    if (is_wp_error($hedef)) wp_die(esc_html($hedef->get_error_message()));
                    update_user_meta($hedef, 'rb_yontem', 'otp');
                }
                rb_otp_y($hedef, 'soru', wp_slash($soru));
                rb_otp_y($hedef, 'cevap', wp_slash(password_hash($cevap, PASSWORD_DEFAULT)));
                rb_otp_cerez('', -3600);
                if ($kayit) {
                    rb_otp_y($hedef, 'secret', $d['anahtar']);
                    rb_otp_y($hedef, 'adim', $d['adim']);
                    update_user_meta($hedef, 'rb_onay_durumu', 'onayli');
                    rb_otp_giris_yap($hedef);
                    wp_safe_redirect(home_url('/')); exit;
                }
                rb_otp_git('hesap');
            }
        }
    } elseif ($s === 'kurtar' && $post) {
        rb_otp_durum_yaz(array('mod' => 'soruldu', 'ad' => sanitize_user($al('ad'))));
        rb_otp_git('cevap');
    } elseif ($s === 'cevap') {
        if (!$d || $d['mod'] !== 'soruldu') rb_otp_git('kurtar');
        $u = rb_otp_uye($d['ad']);
        $sahte = array('İlk öğretmenimin lakabı neydi?', 'Çocukken saklandığım yer neresiydi?', 'Bana takılan ilk lakap neydi?');
        $gsoru = $u ? rb_otp_m($u->ID, 'soru') : $sahte[hexdec(substr(wp_hash($d['ad']), 0, 2)) % 3];
        if ($post) {
            $c = rb_otp_normal($al('cevap'));
            if ($u && rb_otp_dene($u->ID, 'kurtar', function () use ($u, $c) { return password_verify($c, rb_otp_m($u->ID, 'cevap')); })) {
                rb_otp_yeni_anahtar($u->ID);
                rb_otp_y($u->ID, 'kod_kilit', 0); rb_otp_y($u->ID, 'kod_hata', 0);
                rb_otp_durum_yaz(array('uid' => $u->ID, 'mod' => 'kurtar'));
                rb_otp_git('kur');
            }
            $hata = $genel;
        }
    } elseif ($s === 'hesap') {
        if (!$benim) rb_otp_git('giris');
        if ($post) {
            if (rb_otp_kod_dogru($uid, 'secret', $al('kod'))) {
                rb_otp_yeni_anahtar($uid);
                rb_otp_durum_yaz(array('uid' => $uid, 'mod' => 'sifirla'));
                rb_otp_git('kur');
            }
            $hata = $genel;
        }
    }
    include get_template_directory() . '/template-parts/otp.php';
    exit;
});

/* Eski sürümden kalan, kurulumu tamamlanmamış OTP hesaplarını sil (yalnızca 'bekliyor' işaretliler) */
add_action('admin_init', function () {
    if (!current_user_can('delete_users')) return;
    $kalan = get_users(array('meta_key' => 'rb_otp_bekliyor', 'fields' => 'ID'));
    if (!$kalan) return;
    require_once ABSPATH . 'wp-admin/includes/user.php';
    foreach ($kalan as $id) if (!rb_otp_m($id, 'secret')) wp_delete_user($id);
});
