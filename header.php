<?php
/**
 * Üst bilgi: yıldızlı arka plan, başlık çubuğu (logo, arama, sohbet/bildirim
 * düğmeleri, profil karesi) ve sayfa iskeleti.
 */
if (!defined('ABSPATH')) exit;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width,initial-scale=1,interactive-widget=resizes-content">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<canvas id="yildizlar" aria-hidden="true"></canvas>
<div class="govde">
  <div class="bas-ve-kollar">

    <!-- BAŞ -->
    <header class="bas">
      <a class="logo" href="<?php echo esc_url(home_url('/')); ?>"><?php
        $rb_logo_gorsel = get_theme_mod('rb_logo_gorsel', '');
        // Özelleştir'de temanın eski (kırpık) logo dosyaları yazılıysa onlar da yok sayılır.
        if (!$rb_logo_gorsel || preg_match('#galaxy-bordo[^/]*/assets/img/logo(-wide|-kucuk)?\.png#', $rb_logo_gorsel)) {
            $rb_logo_gorsel = get_template_directory_uri() . '/assets/img/logo-tam.png?v=' . RB_THEME_VERSION;
        }
        echo '<img src="' . esc_url($rb_logo_gorsel) . '" alt="' . esc_attr(get_bloginfo('name')) . '" onerror="this.style.display=\'none\';this.nextElementSibling.style.display=\'\';" loading="lazy">';
        echo '<span style="display:none">' . esc_html(get_theme_mod('rb_logo_yazi', 'LOGO')) . '</span>';
      ?></a>
      <form class="arama" role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>">
        <input type="search" name="s" placeholder="Ara" aria-label="Ara" value="<?php echo esc_attr(get_search_query()); ?>">
      </form>
      <div class="bas-sag">
        <?php if (is_user_logged_in()) : ?>
        <a class="ikon" href="<?php echo esc_url(rb_sayfa_url('sohbet')); ?>" aria-label="Sohbet"><svg viewBox="0 0 24 24"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/></svg></a>
        <a class="ikon zil" href="<?php echo esc_url(rb_sayfa_url('bildirim')); ?>" aria-label="Bildirim"><span class="zil-simge"><svg viewBox="0 0 24 24"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M13.7 21a2 2 0 0 1-3.4 0"/></svg><?php if (is_user_logged_in()) : ?><span class="zil-badge" data-rozet="bildirimler"<?php echo rb_okunmamis_bildirim(get_current_user_id()) ? '' : ' style="display:none"'; ?>><?php echo (int) rb_okunmamis_bildirim(get_current_user_id()); ?></span><?php endif; ?></span></a>
        <?php endif; ?>
        <?php if (is_user_logged_in()) : ?>
          <a class="profil-kare" href="<?php echo esc_url(rb_sayfa_url('profil')); ?>" id="profilBtn" aria-label="Profilin" aria-expanded="false"><?php
            // Profil fotoğrafı: özel fotoğraf varsa o, yoksa rol bazlı varsayılan;
            // kırık dosyada onerror ile profil.png'ye düşer (boş kare görünmez).
            echo rb_avatar_img(get_current_user_id(), 40);
          ?><span class="nokta<?php echo rb_cevrimici(get_current_user_id()) ? '' : ' cevrimdisi'; ?>" id="durumNokta"></span></a>
        <?php else : ?>
          <button class="profil-kare hamburger-btn" type="button" id="profilBtn" aria-label="Menü" aria-expanded="false"><svg viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
        <?php endif; ?>
      </div>
    </header>
