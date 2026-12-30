<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover,interactive-widget=resizes-content">
<meta name="color-scheme" content="light">
<meta name="theme-color" content="#fbf4d8">
<link rel="ard" href="<?php echo esc_url(home_url('/.well-known/ard.json')); ?>">
<link rel="ai-catalog" href="<?php echo esc_url(home_url('/.well-known/ai-catalog.json')); ?>">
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
    <a class="rb-yuvarlak" href="<?php echo esc_url(rb_url('chat')); ?>" title="Sohbet" aria-label="Sohbet"><?php echo rb_ikon('sohbet'); ?></a>
    <?php if ($ben): ?>
    <details class="rb-zil-panel" id="rb-zil"><summary class="rb-yuvarlak" aria-label="Bildirimler"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 22a2.5 2.5 0 002.5-2.5h-5A2.5 2.5 0 0012 22zm7-6v-5a7 7 0 00-5.5-6.8V3a1.5 1.5 0 00-3 0v1.2A7 7 0 005 11v5l-2 2v1h18v-1z"/></svg><em class="rb-sayac" hidden></em></summary><div><b>Bildirimler</b><ul></ul></div></details>
    <button type="button" class="rb-profil-tetik" id="rb-menu-btn" aria-label="Menüyü aç" aria-expanded="false">
      <span class="rb-avatar-durum"><?php echo rb_avatar_img(rb_foto($ben)); ?><?php echo rb_durum_html($ben); ?></span>
    </button>
    <?php else: ?>
      <a class="rb-yuvarlak" id="rb-uye-ac" href="<?php echo esc_url(wp_login_url(rb_url($bolum === 'yt' ? 'chat' : 'web'))); ?>" title="Oturum aç"><?php echo rb_ikon('kisi'); ?></a>
    <?php endif; ?>
  </div>
</header>
<?php
/* Ana içerik ve topluluk bölümleri: her bağlantı mevcut gerçek şablonuna gider. */
$rb_menu = [
  ['web', 'liste', 'İçindekiler'],
  ['arsiv', 'etiket', 'Kategoriler'],
  ['chat', 'sohbet', 'Sohbet'],
  ['youtube', 'oynat', 'YouTube videoları'],
  ['canli', 'canli', 'Canlı yayın'],
];
$rb_yasal_sayfalar = ['kvkk' => [], 'cerez' => [], 'kullanim' => []];
$rb_diger_sayfalar = [];
$rb_sayfalar = get_pages(['post_status' => 'publish', 'sort_column' => 'menu_order,post_title', 'sort_order' => 'ASC']);
foreach ($rb_sayfalar as $rb_sayfa_obj) {
    if (is_front_page($rb_sayfa_obj->ID)) continue;
    $rb_kimlik = sanitize_title($rb_sayfa_obj->post_name.' '.$rb_sayfa_obj->post_title);
    $rb_eslesme = '';
    foreach ([
        'kvkk' => ['kvkk', 'gizlilik', 'privacy', 'kisisel-verilerin-korunmasi'],
        'cerez' => ['cerez', 'cookie'],
        'kullanim' => ['kullanim', 'kosullar', 'terms'],
    ] as $rb_tur => $rb_anahtarlar) {
        foreach ($rb_anahtarlar as $rb_anahtar) {
            if (strpos($rb_kimlik, $rb_anahtar) !== false) { $rb_eslesme = $rb_tur; break 2; }
        }
    }
    if ($rb_eslesme) $rb_yasal_sayfalar[$rb_eslesme][] = $rb_sayfa_obj;
    else $rb_diger_sayfalar[] = $rb_sayfa_obj;
}
?>
<aside class="rb-yan" id="rb-sidebar" aria-label="Ana menü">
  <nav class="rb-yan-icerik">
    <?php foreach ($rb_menu as $o): ?>
      <a class="<?php echo $aktif === $o[0] ? 'secili' : ''; ?>" href="<?php echo esc_url(rb_url($o[0])); ?>"><?php echo rb_ikon($o[1]); ?><span><?php echo esc_html($o[2]); ?></span></a>
    <?php endforeach; ?>

    <div class="rb-grup rb-yan-sosyal">
      <h4>Sosyal medya</h4>
      <div class="rb-platform-liste"><?php echo rb_platformlar(); ?></div>
    </div>

    <?php if ($ben): ?>
      <div class="rb-grup"><h4>Hesap</h4>
        <a class="<?php echo $aktif === 'panel' ? 'secili' : ''; ?>" href="<?php echo esc_url(rb_url('panel')); ?>"><?php echo rb_ikon('kisi'); ?><span>Profilim</span></a>
        <a class="<?php echo $aktif === 'arkadaslar' ? 'secili' : ''; ?>" href="<?php echo esc_url(rb_url('arkadaslar')); ?>"><?php echo rb_ikon('kisi'); ?><span>Arkadaşlar</span></a>
        <a class="<?php echo $aktif === 'mesajlar' ? 'secili' : ''; ?>" href="<?php echo esc_url(rb_url('mesajlar')); ?>"><?php echo rb_ikon('posta'); ?><span>Özel mesajlar</span></a>
        <a class="<?php echo $aktif === 'engellenenler' ? 'secili' : ''; ?>" href="<?php echo esc_url(rb_url('engellenenler')); ?>"><?php echo rb_ikon('kisi'); ?><span>Engellenenler</span></a>
        <?php if (current_user_can('edit_posts')): ?><a class="<?php echo $aktif === 'istatistik' ? 'secili' : ''; ?>" href="<?php echo esc_url(rb_url('istatistik')); ?>"><?php echo rb_ikon('liste'); ?><span>İstatistikler</span></a><?php endif; ?>
        <?php if (rb_rutbe($ben) >= 2): ?><a href="<?php echo esc_url(add_query_arg('sekme', 'uyeler', rb_url('panel'))); ?>"><?php echo rb_ikon('yazi'); ?><span>Yönetim paneli</span></a><?php endif; ?>
        <?php if (current_user_can('manage_options')): ?><a href="<?php echo esc_url(admin_url()); ?>"><?php echo rb_ikon('menu'); ?><span>WordPress paneli</span></a><?php endif; ?>
        <a href="<?php echo esc_url(wp_logout_url(rb_url('web'))); ?>"><?php echo rb_ikon('kisi'); ?><span>Güvenli çıkış</span></a>
      </div>
    <?php else: ?>
      <div class="rb-grup"><h4>Üyelik</h4>
        <a href="<?php echo esc_url(wp_login_url(rb_url('panel'))); ?>"><?php echo rb_ikon('kisi'); ?><span>Giriş / Profil</span></a>
        <a href="<?php echo esc_url(wp_login_url(rb_url('arkadaslar'))); ?>"><?php echo rb_ikon('kisi'); ?><span>Arkadaşlar</span></a>
        <a href="<?php echo esc_url(wp_login_url(rb_url('mesajlar'))); ?>"><?php echo rb_ikon('posta'); ?><span>Özel mesajlar</span></a>
      </div>
    <?php endif; ?>

    <?php if (array_filter($rb_yasal_sayfalar)): ?>
      <div class="rb-grup"><h4>Bilgilendirme ve yasal metinler</h4>
        <?php foreach ($rb_yasal_sayfalar as $rb_tur => $rb_liste): foreach ($rb_liste as $rb_sayfa_obj): ?>
          <a class="<?php echo is_page($rb_sayfa_obj->ID) ? 'secili' : ''; ?>" href="<?php echo esc_url(get_permalink($rb_sayfa_obj)); ?>"><?php echo rb_ikon('yazi'); ?><span><?php echo esc_html(get_the_title($rb_sayfa_obj)); ?></span></a>
        <?php endforeach; endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($rb_diger_sayfalar): ?>
      <div class="rb-grup"><h4>Diğer sayfalar</h4>
        <?php foreach ($rb_diger_sayfalar as $rb_sayfa_obj): ?>
          <a class="<?php echo is_page($rb_sayfa_obj->ID) ? 'secili' : ''; ?>" href="<?php echo esc_url(get_permalink($rb_sayfa_obj)); ?>"><?php echo rb_ikon('yazi'); ?><span><?php echo esc_html(get_the_title($rb_sayfa_obj)); ?></span></a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </nav>
</aside>
<?php if (!$ben): ?>
<dialog class="rb-uye-pencere rb-uye-kutu" id="rb-uye-pencere" aria-label="Üyelik">
  <button type="button" class="rb-kapat" data-kapat aria-label="Kapat">✕</button>
  <?php $yt_mi = $bolum === 'yt'; rb_uye_formu(rb_url($yt_mi ? 'chat' : 'web'), $yt_mi); ?>
</dialog>
<?php endif; ?>


<div id="rb-perde" hidden></div>
<main class="rb-ana">
