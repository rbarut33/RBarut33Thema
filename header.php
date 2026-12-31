<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover,interactive-widget=resizes-content">
<meta name="theme-color" content="#14040a">
<meta name="referrer" content="strict-origin-when-cross-origin">
<?php if (!has_site_icon()): ?><link rel="icon" href="<?php echo esc_url(get_template_directory_uri().'/assets/profil.png'); ?>"><?php endif; ?>
<?php wp_head(); ?>
</head>
<?php $bolum = rb_bolum(); $aktif = rb_aktif_sayfa(); $ben = get_current_user_id(); ?>
<body <?php body_class(['rb-'.($aktif ?: 'ic'), 'rb-bolum-'.$bolum]); ?>>
<?php wp_body_open(); ?>
<header class="rb-ust">
  <div class="rb-ust-sol">
    <button type="button" class="rb-yuvarlak" id="rb-menu-btn" aria-label="Menü" aria-expanded="false"><?php echo rb_ikon('menu'); ?></button>
    <a class="rb-logo" href="<?php echo esc_url(rb_url($bolum === 'yt' ? 'youtube' : 'web')); ?>"><?php echo rb_logo(); ?></a>
  </div>
  <form class="rb-arama" role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>">
    <label class="screen-reader-text" for="rb-arama-input">Sitede ara</label>
    <input id="rb-arama-input" type="search" name="s" placeholder="Yazılarda ara" value="<?php echo esc_attr(get_search_query()); ?>" enterkeyhint="search">
    <button type="submit" aria-label="Aramayı başlat"><?php echo rb_ikon('ara'); ?></button>
  </form>
  <div class="rb-ust-sag">
    <button type="button" class="rb-yuvarlak" id="rb-ara-btn" aria-label="Aramayı aç" aria-expanded="false" aria-controls="rb-arama-input"><?php echo rb_ikon('ara'); ?></button>
    <?php if ($bolum === 'web'): ?>
      <a class="rb-yuvarlak" href="<?php echo esc_url(rb_url('rastgele')); ?>" title="Rastgele konu" aria-label="Rastgele konu"><?php echo rb_ikon('zar'); ?></a>
      <a class="rb-yuvarlak" href="<?php echo esc_url(rb_url('youtube')); ?>" title="YouTube bölümü" aria-label="YouTube bölümü"><?php echo rb_ikon('oynat'); ?></a>
    <?php else: ?>
      <a id="rb-canli-rozet" href="<?php echo esc_url(rb_url('canli')); ?>" hidden><span class="rb-zil">🔔</span><i>▶</i> CANLI</a>
      <a class="rb-yuvarlak" href="<?php echo esc_url(rb_url('web')); ?>" title="Web sitesi" aria-label="Web sitesi"><?php echo rb_ikon('ev'); ?></a>
    <?php endif; ?>
    <a class="rb-yuvarlak" href="<?php echo esc_url(rb_url('chat')); ?>" title="Sohbet Et" aria-label="Sohbet Et"><?php echo rb_ikon('sohbet'); ?></a>
    <a class="rb-yuvarlak" href="<?php echo esc_url(rb_url('mesajlar')); ?>" title="Mesajlar" aria-label="Mesajlar"><?php echo rb_ikon('posta'); ?><em class="rb-sayac" data-rozet="mesajlar" hidden></em></a>
    <?php if ($ben): $r = rb_rutbe($ben); $profil_foto = ($bolum === 'yt' && current_user_can('manage_options')) ? rb_kanal_foto() : rb_foto($ben); ?>
    <details class="rb-profil">
      <summary aria-label="Hesabım"><?php echo rb_avatar_img($profil_foto); ?></summary>
      <div class="rb-profil-kutu">
        <div class="rb-profil-bas"><?php echo rb_avatar_img(rb_foto($ben)); ?><div><b><?php echo esc_html(wp_get_current_user()->display_name); ?></b><small><?php echo esc_html(RB_RUTBE[$r]); ?></small></div></div>
        <?php $bio = get_user_meta($ben, 'rb_bio', true); if ($bio): ?><p class="rb-profil-bio"><?php echo esc_html($bio); ?></p><?php endif; ?>
        <a href="<?php echo esc_url(rb_url('panel')); ?>">✏️ Profili düzenle</a>
        <?php if ($r >= 2): ?><a href="<?php echo esc_url(add_query_arg('sekme', 'uyeler', rb_url('panel'))); ?>">🛡 Yönetim paneli</a><?php endif; ?>
        <?php if (current_user_can('manage_options')): ?>
          <a href="<?php echo esc_url(admin_url()); ?>">⚙ WordPress paneli</a>
          <a href="<?php echo esc_url(admin_url('customize.php')); ?>">🎨 Özelleştir</a>
          <a href="<?php echo esc_url(add_query_arg('onizle', '1', rb_url('chat'))); ?>">🔑 Sohbet giriş ekranını gör</a>
        <?php endif; ?>
        <a href="<?php echo esc_url(wp_logout_url(rb_url('web'))); ?>">↩ Çıkış / hesap değiştir</a>
      </div>
    </details>
    <?php else: ?>
      <a class="rb-yuvarlak" href="<?php echo esc_url(wp_login_url(rb_url($bolum === 'yt' ? 'chat' : 'web'))); ?>" title="Oturum aç"><?php echo rb_ikon('kisi'); ?></a>
    <?php endif; ?>
  </div>
</header>
<nav class="rb-yan" id="rb-yan">
  <div class="rb-grup">
  <?php foreach (rb_menu_ogeleri() as $o): ?>
    <a class="<?php echo $aktif === $o[0] ? 'secili' : ''; ?>"<?php echo $aktif === $o[0] ? ' aria-current="page"' : ''; ?> href="<?php echo esc_url(rb_url($o[0])); ?>"><?php echo rb_ikon($o[1]); ?><span><?php echo esc_html($o[2]); ?></span><?php if ($o[0] === 'mesajlar') echo '<em class="rb-sayac" data-rozet="mesajlar" hidden></em>'; ?></a>
  <?php endforeach; ?>
  <?php if ($bolum === 'web'): ?>
  <a class="rb-destek-menu" href="<?php echo esc_url(rb_destek_url()); ?>" title="RBarut33'e destek ol"><?php echo rb_ikon('para'); ?><span>Maddi destek</span></a>
  <?php endif; ?>
  </div>
  <?php if ($bolum === 'web'): ?>
    <div class="rb-grup"><h4>Konular</h4>
    <?php foreach (get_categories() as $c): ?>
      <a class="<?php echo is_category($c->term_id) ? 'secili' : ''; ?>" href="<?php echo esc_url(get_category_link($c)); ?>"><span><?php echo esc_html($c->name); ?></span><small><?php echo (int) $c->count; ?></small></a>
    <?php endforeach; ?>
    </div>
    <div class="rb-grup"><h4>Platformlar</h4><?php echo rb_platformlar(); ?></div>
  <?php endif; ?>
  <p class="rb-surum">RBarut33 v<?php echo esc_html(RB_VERSION); ?></p>
</nav>
<div id="rb-perde" hidden></div>
<main class="rb-ana">
