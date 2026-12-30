<?php get_header(); ?>
<?php while (have_posts()): the_post();
    $icerik = apply_filters('the_content', get_the_content());
    $yazi_mi = is_singular('post');
    $sure = max(1, (int) ceil(count(preg_split('/\\s+/u', trim(wp_strip_all_tags($icerik)), -1, PREG_SPLIT_NO_EMPTY)) / 200));
    $onceki = $yazi_mi ? get_previous_post() : null;
    $sonraki = $yazi_mi ? get_next_post() : null;
?>
<?php if ($yazi_mi): ?><div id="rb-okuma" aria-hidden="true"></div><?php endif; ?>
<div class="rb-yazi-duzen<?php echo $yazi_mi ? '' : ' rb-tek'; ?>">
<div class="rb-yazi-sutun">
    <?php if ($yazi_mi): ?>
    <section class="rb-kapsayici rb-kapsayici-yazar" aria-label="Yazar bilgileri">
    <?php $yazar_id = (int) get_the_author_meta('ID'); ?>
    <?php
      $rb_yazi_sayisi = (int) count_user_posts($yazar_id, 'post', true);
      $rb_son_aktif = (int) get_user_meta($yazar_id, 'rb_son', true);
      $rb_durum_yazar = function_exists('rb_durum') ? rb_durum($yazar_id) : '';
      $rb_yayin_zamani = (int) get_post_time('U', true, get_post());
      $rb_kullanici_adi = (string) get_the_author_meta('user_login', $yazar_id);
      $rb_gorunen_ad = (string) get_the_author_meta('display_name', $yazar_id);
    ?>
    <div class="rb-yazar rb-yazar-alani rb-yazar-kart">
      <span class="rb-avatar-durum rb-yazar-avatar"><?php echo rb_avatar_img(rb_foto($yazar_id)).rb_durum_html($yazar_id); ?></span>
      <div class="rb-yazar-orta">
        <div class="rb-yazar-ad">
          <b><?php echo esc_html($rb_gorunen_ad); ?></b>
          <span class="rb-yazar-kullanici">@<?php echo esc_html($rb_kullanici_adi); ?></span>
          <?php echo rb_takip_dugmesi($yazar_id); ?>
        </div>
        <div class="rb-yazar-gercek-zaman">
          <?php if ($rb_durum_yazar === 'online'): ?>
            <span class="rb-yazar-aktiflik"><i class="rb-durum-nokta rb-durum-online" aria-hidden="true"></i> Şu anda aktif</span>
          <?php elseif ($rb_son_aktif > 0): ?>
            <span class="rb-yazar-aktiflik"><i class="rb-durum-nokta rb-durum-offline" aria-hidden="true"></i> Son aktiflik: <?php echo esc_html(human_time_diff($rb_son_aktif, current_time('timestamp'))); ?> önce</span>
          <?php else: ?>
            <span class="rb-yazar-aktiflik"><i class="rb-durum-nokta rb-durum-offline" aria-hidden="true"></i> Aktiflik bilgisi yok</span>
          <?php endif; ?>
        </div>
        <div class="rb-yazar-alt-bilgi">
          <span class="rb-yazar-yayin-tarih">Yayın tarihi: <?php echo esc_html(get_the_date()); ?></span>
          <span class="rb-yazar-yazi-sayisi"><?php echo esc_html(number_format_i18n($rb_yazi_sayisi)); ?> yayınlanmış yazı</span>
        </div>
        <span class="rb-araclar">
          <button type="button" class="rb-cip" data-boyut="-1" aria-label="Yazıyı küçült">A−</button>
          <button type="button" class="rb-cip" data-boyut="1" aria-label="Yazıyı büyüt">A+</button>
          <button type="button" class="rb-cip rb-boyut-sifirla" data-boyut="0" aria-label="Yazı boyutunu normale döndür" title="Normal yazı boyutu">A↺</button>
        </span>
      </div>
      <div class="rb-yazar-sag-grup">
        <span class="rb-yazar-sag-araclar">
          <button type="button" class="rb-yazar-paylas" data-paylas="<?php echo esc_url(add_query_arg('p', get_the_ID(), home_url('/'))); ?>" data-baslik="<?php echo esc_attr(wp_strip_all_tags(get_the_title())); ?>" title="Uygulamada paylaş" aria-label="Uygulamada paylaş"><?php echo rb_ikon('paylas'); ?></button>
          <?php echo rb_gonder_dugmesi(add_query_arg('p', get_the_ID(), home_url('/')), wp_strip_all_tags(get_the_title()), 'rb-yazar-icon rb-yazar-gonder'); ?>
        </span>
        <?php $bagis = rb_bagis_url($yazar_id); ?>
        <?php if ($bagis && $bagis !== '#'): ?>
          <a class="rb-bagis" id="rb-destek-ust" href="<?php echo esc_url($bagis); ?>" target="_blank" rel="noopener" title="Destekle" aria-label="Yazarı destekle"><?php echo rb_ikon('bagis'); ?></a>
        <?php else: ?>
          <span class="rb-bagis" id="rb-destek-ust" aria-hidden="true" title="Destek bağlantısı ayarlanmamış"><?php echo rb_ikon('bagis'); ?></span>
        <?php endif; ?>
      </div>
    </div>
    </section>
    <?php endif; ?>
  <section class="rb-kapsayici rb-kapsayici-icerik" aria-label="İçerik">
  <article <?php post_class('rb-yazi'); ?>>
    <h1 class="rb-icerik-baslik"><?php the_title(); ?></h1>
    <?php if (!$yazi_mi): ?><div class="rb-baslik-satir"><h1 data-cevir="b" data-id="<?php the_ID(); ?>"><?php the_title(); ?></h1></div><?php endif; ?>
    <?php if ($yazi_mi): ?>
    <div class="rb-baslik-alt">
      <div class="rb-kategori-liste"><span class="rb-kategori-simgesi" aria-hidden="true"><?php echo rb_ikon('etiket'); ?></span><div class="rb-cipler">
        <?php foreach (array_slice((array) get_the_category(), 0, 2) as $c) echo '<a href="'.esc_url(get_category_link($c)).'">'.esc_html($c->name).'</a>'; ?>
      </div></div>
    </div>
    <?php endif; ?>
    <?php if ($yazi_mi): ?><h2 class="screen-reader-text">Yazı içeriği</h2><?php endif; ?>
    <div class="rb-icerik" data-cevir="i" data-id="<?php the_ID(); ?>"><?php echo $icerik; wp_link_pages(); ?></div>
    <?php if ($yazi_mi && function_exists('jetpack_likes')) jetpack_likes(); ?>
    <?php if ($yazi_mi): ?>
    <div class="rb-alt-sag">
      <?php echo rb_oy_kutusu(get_the_ID()); ?>
      <span class="rb-alt-sag-sag">
        <?php echo rb_gonder_dugmesi(add_query_arg('p', get_the_ID(), home_url('/')), wp_strip_all_tags(get_the_title()), 'rb-paylas-alt'); ?>
        <button type="button" class="rb-yazar-paylas" data-paylas="<?php echo esc_url(add_query_arg('p', get_the_ID(), home_url('/'))); ?>" data-baslik="<?php echo esc_attr(wp_strip_all_tags(get_the_title())); ?>" title="Yazıyı paylaş" aria-label="Yazıyı paylaş"><?php echo rb_ikon('paylas'); ?></button>
      </span>
    </div>
    <?php endif; ?>
  </article>
  </section>
  <?php if ($yazi_mi) rb_yeni_eski($sonraki, $onceki); ?>
  <?php if ($yazi_mi) comments_template(); ?>
</div>
<?php if ($yazi_mi): ?>
<aside class="rb-yazi-yan rb-onerilen"><?php rb_kesfet(); ?><div class="rb-grup rb-platform-grup"><h4>Sosyal platformlar</h4><div class="rb-platform-liste"><?php echo rb_platformlar(); ?></div></div></aside>
<?php endif; ?>
</div>
<?php endwhile; ?>
<?php get_footer(); ?>