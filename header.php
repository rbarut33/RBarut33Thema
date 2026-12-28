<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover,interactive-widget=resizes-content">
<meta name="color-scheme" content="light">
<meta name="theme-color" content="#fbf4d8">
<?php if (!has_site_icon()): ?><link rel="icon" href="<?php echo esc_url(get_template_directory_uri().'/assets/profil.png'); ?>"><?php endif; ?>
<?php wp_head(); ?>
</head>
<?php $bolum = rb_bolum(); $aktif = rb_aktif_sayfa(); $ben = get_current_user_id(); ?>
<body <?php body_class(['rb-'.($aktif ?: 'ic'), 'rb-bolum-'.$bolum]); ?>>
<?php wp_body_open(); ?>
<header class="rb-ust">
  <div class="rb-ust-sol">
    <a class="rb-logo" href="<?php echo esc_url(rb_url($bolum === 'yt' ? 'youtube' : 'web')); ?>"><?php echo rb_logo(); ?></a>
  </div>
  <?php
  /* Arama her bölümde aynı yerde; neyi arayacağı sayfaya göre değişir. */
  $uye_ara = $aktif === 'panel' && $ben && rb_rutbe($ben) >= 2;
  $yerinde = ['youtube' => 'Videolarda ara', 'canli' => 'Videolarda ara', 'chat' => 'Sohbette ara', 'mesajlar' => 'Kişi ara'][$aktif] ?? '';
  ?>
  <form class="rb-arama" role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>"<?php if ($yerinde) echo ' data-yerinde'; ?>>
    <?php if ($uye_ara): ?><input type="hidden" name="rb_sayfa" value="panel"><input type="hidden" name="sekme" value="uyeler"><?php endif; ?>
    <?php $alan = $uye_ara ? 'ara' : 's'; $yazi = $yerinde ?: ($uye_ara ? 'Üye ara' : 'Yazılarda ara'); ?>
    <input type="search" name="<?php echo $alan; ?>" placeholder="Ara" title="<?php echo esc_attr($yazi); ?>" aria-label="<?php echo esc_attr($yazi); ?>" value="<?php echo esc_attr($uye_ara ? sanitize_text_field(wp_unslash($_GET['ara'] ?? '')) : get_search_query(false)); ?>">
    <button type="submit" aria-label="Ara"><?php echo rb_ikon('ara'); ?></button>
  </form>
  <div class="rb-ust-sag">
    <?php if ($bolum === 'web'): ?>
      <button type="button" class="rb-yuvarlak rb-kategori-ac" id="rb-kategori-ac" aria-expanded="false" aria-controls="rb-kategori-panel" title="Kategori etiketleri" aria-label="Kategori etiketlerini aç"><?php echo rb_ikon('etiket'); ?></button>
      <a class="rb-yuvarlak" href="<?php echo esc_url(rb_url('rastgele')); ?>" title="Rastgele konu" aria-label="Rastgele konu"><?php echo rb_ikon('zar'); ?></a>
    <?php else: ?>
      <button type="button" class="rb-yuvarlak rb-kategori-ac" id="rb-kategori-ac" aria-expanded="false" aria-controls="rb-kategori-panel" title="Kategori etiketleri" aria-label="Kategori etiketlerini aç"><?php echo rb_ikon('etiket'); ?></button>
    <?php endif; ?>
    <a class="rb-yuvarlak" href="<?php echo esc_url(rb_url('chat')); ?>" title="Sohbet" aria-label="Sohbet"><?php echo rb_ikon('sohbet'); ?></a>
    <a class="rb-yuvarlak" href="<?php echo esc_url(rb_url('mesajlar')); ?>" title="Mesajlar" aria-label="Mesajlar"><?php echo rb_ikon('posta'); ?><em class="rb-sayac" data-rozet="mesajlar" hidden></em></a>
    <?php if ($ben): ?>
    <details class="rb-zil-panel" id="rb-zil"><summary class="rb-yuvarlak" aria-label="Bildirimler"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 22a2.5 2.5 0 002.5-2.5h-5A2.5 2.5 0 0012 22zm7-6v-5a7 7 0 00-5.5-6.8V3a1.5 1.5 0 00-3 0v1.2A7 7 0 005 11v5l-2 2v1h18v-1z"/></svg><em class="rb-sayac" hidden></em></summary><div><b>Bildirimler</b><ul></ul><a href="<?php echo esc_url(rb_url('arkadaslar')); ?>">Arkadaşlar</a></div></details>
    <?php endif; ?>
    <?php if ($ben): $r = rb_rutbe($ben); ?>
    <details class="rb-profil">
      <summary aria-label="Hesabım"><?php echo rb_avatar_img(rb_foto($ben)); ?></summary>
      <div class="rb-profil-kutu">
        <div class="rb-profil-bas"><?php echo rb_avatar_img(rb_foto($ben)); ?><div><b><?php echo esc_html(wp_get_current_user()->display_name); ?></b><small><?php echo esc_html(RB_RUTBE[$r]); ?></small></div></div>
        <a href="<?php echo esc_url(rb_url('panel')); ?>">✏️ Profili düzenle</a>
        <a href="<?php echo esc_url(rb_url('arkadaslar')); ?>">👥 Arkadaşlar</a>
        <a href="<?php echo esc_url(rb_url('engellenenler')); ?>">🚫 Engellenenler</a>
        <?php if (current_user_can('edit_posts')): ?><a href="<?php echo esc_url(rb_url('istatistik')); ?>">📊 İstatistikler</a><?php endif; ?>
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
      <a class="rb-yuvarlak" id="rb-uye-ac" href="<?php echo esc_url(wp_login_url(rb_url($bolum === 'yt' ? 'chat' : 'web'))); ?>" title="Oturum aç"><?php echo rb_ikon('kisi'); ?></a>
    <?php endif; ?>
  </div>
</header>
<?php if (!$ben): ?>
<dialog class="rb-uye-pencere rb-uye-kutu" id="rb-uye-pencere" aria-label="Üyelik">
  <button type="button" class="rb-kapat" data-kapat aria-label="Kapat">✕</button>
  <?php $yt_mi = $bolum === 'yt'; rb_uye_formu(rb_url($yt_mi ? 'chat' : 'web'), $yt_mi); ?>
</dialog>
<?php endif; ?>
<?php
$rb_kategoriler = get_categories(['hide_empty' => true, 'orderby' => 'name', 'order' => 'ASC']);
$rb_aktif_kategori = is_category() ? get_queried_object() : null;
$rb_etiketler = [];
if ($rb_aktif_kategori && !is_wp_error($rb_aktif_kategori)) {
  $rb_yazilar = get_posts(['cat' => (int) $rb_aktif_kategori->term_id, 'posts_per_page' => 100, 'fields' => 'ids', 'no_found_rows' => true]);
  if ($rb_yazilar) {
    foreach (wp_get_object_terms($rb_yazilar, 'post_tag', ['orderby' => 'name', 'order' => 'ASC']) as $rb_t) $rb_etiketler[$rb_t->term_id] = $rb_t;
  }
}
?>
<nav class="rb-yatay-menu" aria-label="Ana menü">
  <div class="rb-yatay-ogeler">
  <?php foreach (rb_menu_ogeleri() as $o): ?>
    <a class="<?php echo $aktif === $o[0] ? 'secili' : ''; ?>" href="<?php echo esc_url(rb_url($o[0])); ?>"><?php echo rb_ikon($o[1]); ?><span><?php echo esc_html($o[2]); ?></span><?php if ($o[0] === 'mesajlar') echo '<em class="rb-sayac" data-rozet="mesajlar" hidden></em>'; ?></a>
  <?php endforeach; ?>
  <?php if (get_theme_mod('rb_destek_url')): ?><a href="<?php echo esc_url(get_theme_mod('rb_destek_url')); ?>"><?php echo rb_ikon('bagis'); ?><span>Destek ol</span></a><?php endif; ?>
  </div>
  <?php if ($bolum === 'web'): ?>
  <div class="rb-yatay-kategoriler" aria-label="Kategoriler">
    <?php foreach ($rb_kategoriler as $c): ?><a class="<?php echo $rb_aktif_kategori && $rb_aktif_kategori->term_id === $c->term_id ? 'secili' : ''; ?>" href="<?php echo esc_url(get_category_link($c)); ?>"><?php echo esc_html($c->name); ?></a><?php endforeach; ?>
  </div>
  <?php endif; ?>
</nav>
<section class="rb-kategori-panel" id="rb-kategori-panel" hidden aria-label="Kategori etiketleri">
  <div class="rb-kategori-panel-ust"><strong><?php echo $rb_aktif_kategori ? esc_html($rb_aktif_kategori->name).' etiketleri' : 'Kategori etiketleri'; ?></strong><button type="button" id="rb-kategori-kapat" aria-label="Kapat">✕</button></div>
  <?php if ($rb_etiketler): ?><div class="rb-etiket-listesi"><?php foreach ($rb_etiketler as $rb_t): ?><a href="<?php echo esc_url(get_tag_link($rb_t)); ?>"><?php echo esc_html($rb_t->name); ?></a><?php endforeach; ?></div><?php else: ?><p>Bu kategori için etiket bulunamadı. Önce bir kategori seçin.</p><?php endif; ?>
</section>

<div id="rb-perde" hidden></div>
<main class="rb-ana">
