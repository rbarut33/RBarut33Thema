<?php
/**
 * Uygulama olarak yükleme (PWA) — eski depo rbarut33/RBarut33-tema inc/pwa.php'den:
 * Gerçek manifest + servis çalışanı site adresinden sunulur.
 */
if (!defined('ABSPATH')) exit;

function rb_pwa_url($what) {
    if ($what === 'sw' && defined('ABSPATH') && file_exists(ABSPATH . 'sw.js')) {
        return home_url('/sw.js');
    }
    return home_url('/?rb_pwa=' . $what);
}

add_action('template_redirect', function () {
    if (empty($_GET['rb_pwa'])) return;
    $what = sanitize_key(wp_unslash($_GET['rb_pwa']));
    nocache_headers();
    if ($what === 'manifest') {
        $img = get_template_directory_uri() . '/assets/img/';
        $name = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
        $m = array(
            'id' => home_url('/'),
            'name' => $name,
            'short_name' => mb_substr($name, 0, 12, 'UTF-8'),
            'description' => wp_specialchars_decode(get_bloginfo('description'), ENT_QUOTES),
            'start_url' => home_url('/'),
            'scope' => home_url('/'),
            'display' => 'standalone',
            'orientation' => 'any',
            'lang' => 'tr',
            'background_color' => '#fdf3f4',
            'theme_color' => '#8a1f36',
            'prefer_related_applications' => false,
            'related_applications' => array(array('platform' => 'webapp', 'url' => rb_pwa_url('manifest'))),
            'icons' => array(
                array('src' => $img . 'icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'),
                array('src' => $img . 'icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'),
                array('src' => $img . 'icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'),
            ),
        );
        header('Content-Type: application/manifest+json; charset=utf-8');
        echo wp_json_encode($m, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($what === 'sw') {
        header('Content-Type: application/javascript; charset=utf-8');
        header('Service-Worker-Allowed: /');
        echo "self.addEventListener('install',function(){self.skipWaiting();});\n"
           . "self.addEventListener('activate',function(e){e.waitUntil(self.clients.claim());});\n"
           . "self.addEventListener('fetch',function(){});\n"
           . "self.addEventListener('notificationclick',function(e){e.notification.close();var u=(e.notification.data&&e.notification.data.url)||'/';e.waitUntil(self.clients.matchAll({type:'window'}).then(function(cs){for(var i=0;i<cs.length;i++){if('focus' in cs[i]){cs[i].navigate(u);return cs[i].focus();}}return self.clients.openWindow(u);}));});\n";
        exit;
    }
}, 0);

add_action('wp_footer', function () {
    echo '<script>(function(){if("serviceWorker" in navigator){navigator.serviceWorker.register(' . wp_json_encode(rb_pwa_url('sw')) . ',{scope:"/"}).catch(function(){});}var d=null;window.addEventListener("beforeinstallprompt",function(e){e.preventDefault();d=e;});window.rbUygulamaKur=function(){if(d){d.prompt();}};})();</script>' . "\n";
}, 99);

add_action('wp_head', function () {
    echo '<link rel="manifest" href="' . esc_url(rb_pwa_url('manifest')) . '">' . "\n";
    echo '<link rel="icon" href="' . esc_url(get_template_directory_uri() . '/assets/img/icon-32.png') . '" sizes="32x32">' . "\n";
    echo '<link rel="apple-touch-icon" href="' . esc_url(get_template_directory_uri() . '/assets/img/icon-180.png') . '">' . "\n";
    echo '<meta name="theme-color" content="#8a1f36">' . "\n";
}, 2);
