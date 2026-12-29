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
    <?php $yazar_id = (int) get_the_author_meta('ID'); ?>
    <div class="rb-yazar rb-yazar-alani"><span class="rb-avatar-durum rb-yazar-avatar"><?php echo rb_avatar_img(rb_foto($yazar_id)).rb_durum_html($yazar_id); ?></span>
      <div class="rb-yazar-ad"><b><?php the_author(); ?></b><?php echo rb_takip_dugmesi($yazar_id); ?></div>
      <span class="rb-araclar">
        <button type="button" class="rb-cip" data-boyut="-1" aria-label="Yazıyı küçült">A−</button>
        <button type="button" class="rb-cip" data-boyut="1" aria-label="Yazıyı büyüt">A+</button>
        <button type="button" class="rb-cip rb-boyut-sifirla" data-boyut="0" aria-label="Yazı boyutunu normale döndür" title="Normal yazı boyutu">A↺</button>
        <?php echo rb_gonder_dugmesi(add_query_arg('p', get_the_ID(), home_url('/')), wp_strip_all_tags(get_the_title()), 'rb-yazar-icon rb-yazar-gonder'); ?>
        <button type="button" class="rb-yazar-paylas" data-paylas="<?php echo esc_url(add_query_arg('p', get_the_ID(), home_url('/'))); ?>" data-baslik="<?php echo esc_attr(wp_strip_all_tags(get_the_title())); ?>" title="Paylaş" aria-label="Yazıyı paylaş"><?php echo rb_ikon('paylas'); ?></button>
      </span>
      <?php $bagis = rb_bagis_url((int) get_the_author_meta('ID')); ?>
      <a class="rb-bagis" id="rb-destek-ust" href="<?php echo esc_url($bagis); ?>" target="_blank" rel="noopener" title="Bağış yap" aria-label="Bağış yap"><?php echo rb_ikon('bagis'); ?></a>
      <?php
        $rb_yazar = get_userdata($yazar_id);
        $rb_ben = get_current_user_id();
        $rb_profil_acik = rb_profil_gorur($yazar_id, $rb_ben);
        $rb_yazi_sayisi = (int) count_user_posts($yazar_id, 'post', true);
        $rb_yazar_yazilari = $rb_profil_acik ? get_posts(['author' => $yazar_id, 'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 5, 'post__not_in' => [get_the_ID()], 'orderby' => 'date', 'order' => 'DESC']) : [];
      ?>
      <div class="rb-yazar-detay">
        <div class="rb-yazar-ozet">
          <a class="rb-yazar-profil" href="<?php echo esc_url(rb_uye_url($yazar_id)); ?>">Yazar profili</a>
          <span><?php echo esc_html(rb_rol_adi($yazar_id)); ?></span>
          <span><?php echo esc_html(number_format_i18n($rb_yazi_sayisi)); ?> yayınlanmış konu</span>
          <?php if ($rb_yazar && $rb_yazar->user_registered): ?><span>Üyelik: <?php echo esc_html(mysql2date(get_option('date_format'), $rb_yazar->user_registered)); ?></span><?php endif; ?>
          <?php if ($rb_profil_acik && $rb_yazar && get_user_meta($yazar_id, 'rb_yas', true)): ?><span><?php echo esc_html((int) get_user_meta($yazar_id, 'rb_yas', true)); ?> yaş</span><?php endif; ?>
          <?php if ($rb_profil_acik && $rb_yazar && $rb_yazar->user_url): ?><a href="<?php echo esc_url($rb_yazar->user_url); ?>" target="_blank" rel="noopener">Web sitesi</a><?php endif; ?>
        </div>
        <?php if ($rb_profil_acik && $rb_yazar && $rb_yazar->description): ?><p class="rb-yazar-hakkinda"><?php echo esc_html($rb_yazar->description); ?></p><?php endif; ?>
        <div class="rb-yazar-sosyal">
          <?php if (!$rb_ben): ?><a href="<?php echo esc_url(wp_login_url(rb_uye_url($yazar_id))); ?>">Arkadaş eklemek için giriş yap</a>
          <?php elseif ($rb_ben !== $yazar_id && !in_array($yazar_id, rb_blok_ilgili($rb_ben), true)):
            if (in_array($yazar_id, rb_liste($rb_ben, 'rb_arkadas'), true)) echo '<span>Arkadaşınız</span>';
            elseif (in_array($rb_ben, rb_liste($yazar_id, 'rb_istek'), true)) echo '<span>Arkadaşlık isteği gönderildi</span>';
            elseif (in_array($yazar_id, rb_liste($rb_ben, 'rb_istek'), true)) rb_sosyal_dugme($yazar_id, 'kabul', 'Arkadaşlık isteğini kabul et');
            else rb_sosyal_dugme($yazar_id, 'iste', 'Arkadaş ekle');
            if ($rb_profil_acik) echo '<a href="'.esc_url(add_query_arg('kisi', $yazar_id, rb_url('mesajlar'))).'">Mesaj yaz</a>';
          endif; ?>
        </div>
        <?php if ($rb_yazar_yazilari): ?>
          <div class="rb-yazar-konu-listesi"><b>Yazarın diğer konuları</b><ul>
            <?php foreach ($rb_yazar_yazilari as $rb_yazar_yazi): ?><li><a href="<?php echo esc_url(get_permalink($rb_yazar_yazi)); ?>"><?php echo esc_html(wp_strip_all_tags(get_the_title($rb_yazar_yazi))); ?></a></li><?php endforeach; ?>
          </ul></div>
        <?php endif; ?>
      </div>
      </div>
    <?php endif; ?>
  <article <?php post_class('rb-yazi'); ?>>
    <div class="rb-baslik-satir"><?php if ($yazi_mi) echo rb_liste_dugmesi(get_the_ID(), 'rb-listeye rb-mini'); ?><h1 data-cevir="b" data-id="<?php the_ID(); ?>"><?php the_title(); ?></h1></div>
    <?php if ($yazi_mi): ?>
    <div class="rb-baslik-alt">
      <small><?php echo esc_html(get_the_date().' · '.$sure.' dk okuma'); ?></small>
      <div class="rb-kategori-liste"><span class="rb-kategori-simgesi" aria-hidden="true"><?php echo rb_ikon('etiket'); ?></span><div class="rb-cipler">
        <?php foreach (array_slice((array) get_the_category(), 0, 2) as $c) echo '<a href="'.esc_url(get_category_link($c)).'">'.esc_html($c->name).'</a>'; ?>
      </div></div>
    </div>
    <?php endif; ?>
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
  <?php if ($yazi_mi) rb_yeni_eski($sonraki, $onceki); ?>
  <?php if ($yazi_mi) comments_template(); ?>
</div>
<?php if ($yazi_mi): ?>
<aside class="rb-yazi-yan rb-onerilen"><?php rb_kesfet(); ?><div class="rb-grup rb-platform-grup"><h4>Sosyal platformlar</h4><div class="rb-platform-liste"><?php echo rb_platformlar(); ?></div></div></aside>
<?php endif; ?>
</div>
<?php endwhile; ?>
<?php get_footer(); ?>