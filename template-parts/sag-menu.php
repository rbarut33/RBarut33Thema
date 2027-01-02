<?php
/**
 * Sağ menü (masaüstünde her zaman görünür, mobilde çekmece):
 * üyelik formu (misafir), İçindekiler, Destekle/Hakkında/İletişim,
 * Profil, Mesajlar, Ayarlar, Yönetici, Platformlar, Çıkış ve alt bölümler.
 */
if (!defined('ABSPATH')) exit;
$rb_girisli = is_user_logged_in();
$rb_mevcut = get_current_user_id();
?>
<aside class="sag" id="sagMenu">
  <?php if (!$rb_girisli) : ?>
  <div class="grup" id="uyeOlGrup">
    <div id="uyeForm"></div>
  </div>
  <?php endif; ?>

  <a class="baslik" href="<?php echo esc_url(home_url('/')); ?>">
    <svg viewBox="0 0 24 24"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>
    İçindekiler
  </a>

  <div class="bitisik">
    <a class="baslik" href="<?php echo esc_url(rb_sayfa_url('destekle')); ?>"><svg viewBox="0 0 24 24"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.6l-1-1a5.5 5.5 0 0 0-7.8 7.8l1 1L12 21.2l7.8-7.8 1-1a5.5 5.5 0 0 0 0-7.8z"/></svg>Destekle</a>
    <a class="baslik" href="<?php echo esc_url(rb_sayfa_url('hakkinda')); ?>"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 16v-5M12 8h.01"/></svg>Hakkında</a>
    <a class="baslik" href="<?php echo esc_url(rb_sayfa_url('iletisim')); ?>"><svg viewBox="0 0 24 24"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/></svg>İletişim</a>
  </div>

  <?php if ($rb_girisli) : ?>
  <div class="grup">
    <a class="ana" href="<?php echo esc_url(rb_sayfa_url('profil')); ?>">
      <span class="ust"><?php echo rb_avatar_img($rb_mevcut, 28); ?> Profilim</span>
      <small>Profilin, düzenleme ve arkadaşların</small>
    </a>
  </div>

  <div class="grup">
    <a class="ana" href="<?php echo esc_url(add_query_arg('sekme', 'arkadas', rb_sayfa_url('profil'))); ?>">
      <span class="ust"><svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/></svg> Arkadaşlar</span>
      <small>Arkadaşların, istekler ve üye arama</small>
    </a>
  </div>

  <div class="grup">
    <a class="ana" href="<?php echo esc_url(rb_sayfa_url('mesajlar')); ?>">
      <span class="ust"><svg viewBox="0 0 24 24"><path d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z"/></svg>Mesajlar</span>
      <small>Özel mesajların ve yanıtların</small>
    </a>
  </div>

  <div class="grup">
    <button class="ana" type="button" data-ac="ayarlar">
      <span class="ust"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M4.9 4.9l2.1 2.1M17 17l2.1 2.1M2 12h3M19 12h3M4.9 19.1 7 17M17 7l2.1-2.1"/></svg>Ayarlar</span>
      <small>Hesap, şifre ve durum ayarları</small>
    </button>
    <div class="alt" id="ayarlar">
      <?php if (get_user_meta(get_current_user_id(), 'rb_yontem', true) === 'otp') : ?><a href="<?php echo esc_url(rb_otp_url('hesap')); ?>">OTP ayarları</a><?php endif; ?>
      <a href="<?php echo esc_url(rb_sayfa_url('ayarlar')); ?>?sekme=sifre">Şifre değiştir</a>
      <a href="<?php echo esc_url(rb_sayfa_url('ayarlar')); ?>?sekme=unuttum">Şifremi unuttum</a>
      <a href="<?php echo esc_url(rb_sayfa_url('ayarlar')); ?>?sekme=eposta">E-postayı değiştir</a>
      <a href="<?php echo esc_url(rb_sayfa_url('ayarlar')); ?>?sekme=sil">Hesabı dondur</a>
    </div>
  </div>
  <?php endif; ?>

  <?php if (current_user_can('manage_options')) : ?>
  <div class="grup">
    <button class="ana" type="button" data-ac="yonetici">
      <span class="ust"><svg viewBox="0 0 24 24"><path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/></svg>Yönetici</span>
      <small>Yalnızca yöneticiler görür</small>
    </button>
    <div class="alt" id="yonetici">
      <a href="<?php echo esc_url(rb_yonetim_url()); ?>">Yönetim paneli</a>
      <a href="<?php echo esc_url(admin_url()); ?>">WordPress paneli</a>
      <a href="<?php echo esc_url(add_query_arg('return', urlencode(home_url('/')), admin_url('customize.php'))); ?>">Özelleştir</a>
      <a href="<?php echo esc_url(rb_sayfa_url('sohbet')); ?>">Sohbet giriş ekranını gör</a>
    </div>
  </div>
  <?php endif; ?>

  <?php $rb_platformlar = rb_platformlar(); ?>

  <?php if ($rb_girisli) : ?>
  <div class="grup">
    <a class="ana" href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>">
      <span class="ust"><svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg>Çıkış yap</span>
    </a>
  </div>
  <?php endif; ?>

  <?php if ($rb_platformlar) : ?>
  <div class="bolum">
    <h3>Platformlar</h3>
    <?php foreach ($rb_platformlar as $rb_pk2 => $rb_p) :
      $rb_ic2 = rb_platform_sayfa_url($rb_pk2);
    ?>
      <a class="satir sosyal-satir plat-<?php echo esc_attr($rb_pk2); ?>" href="<?php echo esc_url($rb_ic2); ?>"><span class="sosyal-ikon" aria-hidden="true"><svg viewBox="0 0 24 24"><?php echo rb_platform_ikon($rb_pk2); ?></svg></span><?php if ($rb_p['img']) : ?><img class="plat-foto" src="<?php echo esc_url($rb_p['img']); ?>" alt="" referrerpolicy="no-referrer"><?php endif; ?><span><?php echo esc_html($rb_p['ad']); ?></span><?php if ($rb_p['live']) : ?><span class="sayac">CANLI</span><?php endif; ?><span class="sosyal-sayi"><?php echo esc_html($rb_p['sayi']); ?></span></a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <?php $rb_populer = rb_populer_yazilar(2); if ($rb_populer) : ?>
  <div class="bolum">
    <h3>Popüler konular</h3>
    <?php foreach ($rb_populer as $rb_yazi) : ?>
      <div class="satir"><div><a href="<?php echo esc_url(get_permalink($rb_yazi)); ?>"><?php echo esc_html(get_the_title($rb_yazi)); ?></a><small><?php echo (int) get_post_meta($rb_yazi->ID, '_rb_goruntuleme', true); ?> okunma</small></div></div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <?php $rb_cok = rb_cok_yorumlanan(2); if ($rb_cok) : ?>
  <div class="bolum">
    <h3>En çok yorumlanan</h3>
    <?php foreach ($rb_cok as $rb_yazi) : ?>
      <div class="satir"><div><a href="<?php echo esc_url(get_permalink($rb_yazi)); ?>"><?php echo esc_html(get_the_title($rb_yazi)); ?></a><small><?php echo (int) $rb_yazi->comment_count; ?> yorum</small></div></div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <?php $rb_yorumcular = rb_cok_yorum_yapan(3); if ($rb_yorumcular) : ?>
  <div class="bolum">
    <h3>En çok yorum yapan 3 üye</h3>
    <?php foreach ($rb_yorumcular as $rb_uid => $rb_sayi) : $rb_u = get_userdata($rb_uid); if (!$rb_u) continue; ?>
      <div class="satir"><?php echo rb_foto($rb_uid, 28); ?><div><?php echo esc_html($rb_u->display_name); ?><small><?php echo (int) $rb_sayi; ?> yorum</small></div></div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <?php get_template_part('template-parts/populer'); ?>
</aside>
