<?php
/**
 * Plugin Name: RBarut33 Hafif Güvenlik
 * Description: Otomatik giriş ve kayıt botlarına karşı hafif koruma. Jetpack, REST API ve MCP bağlantılarını engellemez.
 * Version: 2.1.0
 * Author: RBarut33
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( defined( 'RB33_GUVENLIK_YUKLENDI' ) ) {
    return;
}
define( 'RB33_GUVENLIK_YUKLENDI', true );

/* Tema köprüsü: tema bu dosyanın varlığını/yüklü olduğunu algılar, ayarları buradan okur. */
if ( ! function_exists( 'rbarut33_security_aktif' ) ) {
    function rbarut33_security_aktif() {
        return true;
    }
}
if ( ! function_exists( 'rbarut33_security_durum' ) ) {
    function rbarut33_security_durum() {
        return array(
            'surum'    => '2.1.0',
            'giriskoruma' => true,
            'kayitkoruma' => true,
            'yazar_kesif_korumasi' => true,
            'rest_kullanici_gizle' => true,
            'yetkili_baglanti_muaf' => true,
            'not' => 'Yetkili yapay zeka / API / Jetpack baglantilarina hicbir koruma uygulanmaz.',
        );
    }
}


/* ------------------------------------------------------------------ */
/* 0. Guvenilir baglanti tespiti (yetkili yapay zeka / API / Jetpack)  */
/*                                                                     */
/* Bu istekler yetkili baglantilardir; guvenlik bunlara KESINLIKLE      */
/* karismaz: giris kilidi uygulanmaz, kayit dogrulamasi sorulmaz,      */
/* kullanici listesi gizlenmez. Yetkili baglanti = dogrulanmis oturum  */
/* (Application Password / cookie oturumu) veya Jetpack baglantisi.    */
/* ------------------------------------------------------------------ */
function rbarut33_security_yetkili_baglanti() {
    // Dogrulanmis oturum: Application Password, cookie veya token ile giris yapmis istek.
    if ( function_exists( 'is_user_logged_in' ) && is_user_logged_in() ) {
        return true;
    }
    // Jetpack baglantisi (WP.com uzerinden gelen yetkili istekler).
    if ( defined( 'JETPACK__API_VERSION' ) || ( isset( $GLOBALS['jetpack'] ) && is_object( $GLOBALS['jetpack'] ) ) ) {
        return true;
    }
    // REST / XML-RPC / admin-ajax gibi makine uclari: oturum yoksa bile kilit uygulanmaz;
    // buralara girmek zaten ayri kimlik dogrulamasi ister (uygulama parolasi vb.).
    if ( isset( $_SERVER['REQUEST_URI'] ) ) {
        $uri = (string) $_SERVER['REQUEST_URI'];
        if ( false !== strpos( $uri, '/wp-json/' ) || false !== strpos( $uri, 'xmlrpc.php' ) || false !== strpos( $uri, 'admin-ajax.php' ) ) {
            return true;
        }
    }
    return false;
}

/* Guvenilir baglantida calisacak hicbir koruma uygulanmaz. */
function rbarut33_security_atla() {
    return rbarut33_security_yetkili_baglanti();
}

/*
 * ÖNEMLİ:
 * XML-RPC, REST API, Application Passwords ve WordPress API uçları burada
 * topluca kapatılmaz. Jetpack ve yetkili yapay zekâ/MCP entegrasyonları çalışabilsin.
 */

function rbarut33_security_client_ip() {
    $ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
    return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : 'unknown';
}

/* 1. Giriş denemesi koruması: IP başına 5 başarısız deneme, 30 dakika bekleme. */
function rbarut33_security_login_key( $type, $ip ) {
    return 'rb33_v2_' . $type . '_' . hash( 'sha256', $ip );
}

function rbarut33_security_check_login_lock( $user, $username, $password ) {
    // Yetkili yapay zeka / API / Jetpack baglantisina kilit uygulanmaz.
    if ( rbarut33_security_atla() ) {
        return $user;
    }
    // Başarılı kullanıcı nesnesine dokunma; kilitli IP'deki hatalı girişleri de kontrol et.
    if ( $user instanceof WP_User ) {
        return $user;
    }

    $ip         = rbarut33_security_client_ip();
    $lock_key   = rbarut33_security_login_key( 'lock', $ip );
    $lock_until = (int) get_transient( $lock_key );

    if ( $lock_until > time() ) {
        $minutes = (int) ceil( ( $lock_until - time() ) / 60 );
        return new WP_Error(
            'rb33_login_locked',
            sprintf( 'Çok fazla başarısız giriş denemesi yapıldı. Lütfen %d dakika sonra tekrar deneyin.', $minutes )
        );
    }

    if ( $lock_until && $lock_until <= time() ) {
        delete_transient( $lock_key );
        delete_transient( rbarut33_security_login_key( 'fails', $ip ) );
    }

    return $user;
}
add_filter( 'authenticate', 'rbarut33_security_check_login_lock', 99, 3 );

function rbarut33_security_record_failed_login( $username, $error = null ) {
    // Yetkili baglantilarin hatali denemeleri sayaca yazilmaz (yapay zekayi kilitleme).
    if ( rbarut33_security_atla() ) {
        return;
    }
    $ip       = rbarut33_security_client_ip();
    $fail_key = rbarut33_security_login_key( 'fails', $ip );
    $lock_key = rbarut33_security_login_key( 'lock', $ip );
    $fails    = (int) get_transient( $fail_key ) + 1;

    if ( $fails >= 5 ) {
        set_transient( $lock_key, time() + ( 30 * MINUTE_IN_SECONDS ), 30 * MINUTE_IN_SECONDS );
        delete_transient( $fail_key );
    } else {
        set_transient( $fail_key, $fails, 30 * MINUTE_IN_SECONDS );
    }
}
add_action( 'wp_login_failed', 'rbarut33_security_record_failed_login', 10, 2 );

function rbarut33_security_clear_login_failures( $user_login, $user ) {
    $ip = rbarut33_security_client_ip();
    delete_transient( rbarut33_security_login_key( 'fails', $ip ) );
    delete_transient( rbarut33_security_login_key( 'lock', $ip ) );
}
add_action( 'wp_login', 'rbarut33_security_clear_login_failures', 10, 2 );

/* 2. Standart WordPress kayıt formuna imzalı matematik doğrulaması ve honeypot. */
function rbarut33_security_registration_cookie_name() {
    return 'rb33_reg_check';
}

function rbarut33_security_registration_token( $a, $b, $expires ) {
    $payload = $a . ':' . $b . ':' . $expires;
    $signature = hash_hmac( 'sha256', $payload, wp_salt( 'auth' ) );
    return rtrim( strtr( base64_encode( $payload . ':' . $signature ), '+/', '-_' ), '=' );
}

function rbarut33_security_registration_form_fields() {
    $a       = wp_rand( 1, 9 );
    $b       = wp_rand( 1, 9 );
    $expires = time() + ( 30 * MINUTE_IN_SECONDS );
    $token   = rbarut33_security_registration_token( $a, $b, $expires );

    if ( ! headers_sent() ) {
        setcookie(
            rbarut33_security_registration_cookie_name(),
            $token,
            array(
                'expires'  => $expires,
                'path'     => COOKIEPATH ? COOKIEPATH : '/',
                'domain'   => COOKIE_DOMAIN,
                'secure'   => is_ssl(),
                'httponly' => true,
                'samesite' => 'Lax',
            )
        );
    }
    ?>
    <p class="rb33-registration-captcha">
        <label for="rb33_registration_answer">Güvenlik doğrulaması: <?php echo esc_html( $a . ' + ' . $b . ' = ?' ); ?></label>
        <input type="number" name="rb33_registration_answer" id="rb33_registration_answer" required inputmode="numeric" autocomplete="off">
    </p>
    <p class="rb33-registration-website" aria-hidden="true" style="position:absolute!important;left:-10000px!important;width:1px!important;height:1px!important;overflow:hidden!important;">
        <label for="rb33_registration_website">Bu alanı boş bırakın</label>
        <input type="text" name="rb33_registration_website" id="rb33_registration_website" value="" tabindex="-1" autocomplete="off">
    </p>
    <?php
}
add_action( 'register_form', 'rbarut33_security_registration_form_fields' );

function rbarut33_security_validate_registration( $errors, $sanitized_user_login, $user_email ) {
    // Yetkili baglanti (yapay zeka / API) ile yapilan kayitta matematik sorulmaz.
    if ( rbarut33_security_atla() ) {
        return $errors;
    }
    $honeypot = isset( $_POST['rb33_registration_website'] )
        ? trim( (string) wp_unslash( $_POST['rb33_registration_website'] ) )
        : '';

    if ( '' !== $honeypot ) {
        $errors->add( 'rb33_registration_spam', 'Kayıt doğrulaması başarısız oldu. Lütfen formu yeniden kontrol edin.' );
        return $errors;
    }

    $answer = isset( $_POST['rb33_registration_answer'] )
        ? trim( (string) wp_unslash( $_POST['rb33_registration_answer'] ) )
        : '';
    $token = isset( $_COOKIE[ rbarut33_security_registration_cookie_name() ] )
        ? sanitize_text_field( wp_unslash( $_COOKIE[ rbarut33_security_registration_cookie_name() ] ) )
        : '';

    $decoded = base64_decode( strtr( $token, '-_', '+/' ), true );
    $parts   = is_string( $decoded ) ? explode( ':', $decoded ) : array();

    if ( 4 !== count( $parts ) ) {
        $errors->add( 'rb33_registration_captcha', 'Güvenlik doğrulaması bulunamadı veya süresi doldu. Kayıt formunu yenileyip tekrar deneyin.' );
        return $errors;
    }

    list( $a, $b, $expires, $signature ) = $parts;
    $payload            = $a . ':' . $b . ':' . $expires;
    $expected_signature = hash_hmac( 'sha256', $payload, wp_salt( 'auth' ) );

    if ( ! ctype_digit( $a ) || ! ctype_digit( $b ) || ! ctype_digit( $expires ) || (int) $expires < time() || ! hash_equals( $expected_signature, $signature ) ) {
        $errors->add( 'rb33_registration_captcha', 'Güvenlik doğrulaması geçersiz veya süresi dolmuş. Kayıt formunu yenileyin.' );
        return $errors;
    }

    if ( '' === $answer || ! ctype_digit( $answer ) || (int) $answer !== ( (int) $a + (int) $b ) ) {
        $errors->add( 'rb33_registration_captcha', 'Matematik doğrulaması yanlış. Lütfen tekrar deneyin.' );
    }

    return $errors;
}
add_filter( 'registration_errors', 'rbarut33_security_validate_registration', 10, 3 );

/* 3. Kullanıcı numarasıyla yazar keşfini önle; normal sayfaları etkilemez. */
function rbarut33_security_block_author_enumeration() {
    if ( rbarut33_security_atla() ) {
        return;
    }
    if ( ! is_admin() && isset( $_GET['author'] ) && is_scalar( $_GET['author'] ) && preg_match( '/^[0-9]+$/', (string) wp_unslash( $_GET['author'] ) ) ) {
        wp_safe_redirect( home_url( '/' ), 302 );
        exit;
    }
}
add_action( 'template_redirect', 'rbarut33_security_block_author_enumeration', 1 );

/* Oturum açmamış ziyaretçilere kullanıcı dizinini gösterme; diğer REST uçları açık kalır. */
function rbarut33_security_hide_rest_users( $endpoints ) {
    if ( rbarut33_security_atla() ) {
        return $endpoints;
    }
    if ( ! is_user_logged_in() ) {
        foreach ( array( '/wp/v2/users', '/wp/v2/users/(?P<id>[\\d]+)' ) as $route ) {
            unset( $endpoints[ $route ] );
        }
    }
    return $endpoints;
}
add_filter( 'rest_endpoints', 'rbarut33_security_hide_rest_users' );

/* 4. Hafif performans ayarları. Ön yüzde Heartbeat kapatılmaz; sohbet/tema uyumluluğu korunur. */
function rbarut33_security_heartbeat_interval( $settings ) {
    $settings['interval'] = 60;
    return $settings;
}
add_filter( 'heartbeat_settings', 'rbarut33_security_heartbeat_interval' );

function rbarut33_security_disable_emojis() {
    remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
    remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
    remove_action( 'wp_print_styles', 'print_emoji_styles' );
    remove_action( 'admin_print_styles', 'print_emoji_styles' );
    remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
    remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
    remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
    add_filter( 'emoji_svg_url', '__return_false' );
}
add_action( 'init', 'rbarut33_security_disable_emojis' );

function rbarut33_security_disable_oembed_discovery() {
    remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
    remove_action( 'wp_head', 'wp_oembed_add_host_js' );
}
add_action( 'init', 'rbarut33_security_disable_oembed_discovery' );

/* 5. WordPress sürüm bilgisini kaynak kodundan kaldır. */
remove_action( 'wp_head', 'wp_generator' );
add_filter( 'the_generator', '__return_empty_string' );
