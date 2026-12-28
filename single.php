<?php get_header(); ?>
<?php while (have_posts()): the_post();
    $icerik = apply_filters('the_content', get_the_content());
    /* İçeride fotoğraf varsa öne çıkan görsel üstte tekrar gösterilmez. */
    $resim_var = (bool) preg_match('/<img\b/i', $icerik);
    $yazi_mi = is_singular('post');
    $sure = max(1, (int) ceil(count(preg_split('/\s+/u', trim(wp_strip_all_tags($icerik)), -1, PREG_SPLIT_NO_EMPTY)) / 200));
    $onceki = $yazi_mi ? get_previous_post() : null;
    $sonraki = $yazi_mi ? get_next_post() : null;
?>
<?php if ($yazi_mi): ?><div id="rb-okuma" aria-hidden="true"></div><?php endif; ?>
<div class="rb-yazi-duzen<?php echo $yazi_mi ? '' : ' rb-tek'; ?>">
<div class="rb-yazi-sutun">
    <?php if ($yazi_mi): ?>
    <div class="rb-yazar rb-yazar-alani"><?php echo rb_avatar_img(rb_foto((int) get_the_author_meta('ID'))); ?>
      <div class="rb-yazar-ad"><b><?php the_author(); ?></b><?php echo rb_takip_dugmesi((int) get_the_author_meta('ID')); ?></div>
      <span class="rb-araclar">
        <button type="button" class="rb-cip" data-boyut="-1" aria-label="Yazıyı küçült">A−</button>
        <button type="button" class="rb-cip" data-boyut="1" aria-label="Yazıyı büyüt">A+</button>
        <button type="button" class="rb-cip" data-paylas="<?php echo esc_url(get_permalink()); ?>" data-baslik="<?php echo esc_attr(wp_strip_all_tags(get_the_title())); ?>" title="Paylaş" aria-label="Paylaş"><?php echo rb_ikon('paylas'); ?></button>
        <?php echo rb_gonder_dugmesi(add_query_arg('p', get_the_ID(), home_url('/')), wp_strip_all_tags(get_the_title()), 'rb-cip'); ?>
      </span>
      <?php $bagis = rb_bagis_url((int) get_the_author_meta('ID')); ?>
      <a class="rb-bagis" id="rb-destek-ust" href="<?php echo esc_url($bagis); ?>" target="_blank" rel="noopener" title="Bağış yap" aria-label="Bağış yap"><?php echo rb_ikon('bagis'); ?></a>
      </div>
    <?php endif; ?>
  <article <?php post_class('rb-yazi'); ?>>
    <div class="rb-baslik-satir"><h1 data-cevir="b" data-id="<?php the_ID(); ?>"><?php the_title(); ?></h1><?php if ($yazi_mi) echo rb_liste_dugmesi(get_the_ID(), 'rb-listeye rb-mini'); ?></div>
    <?php if ($yazi_mi): ?>
    <div class="rb-baslik-alt">
      <small><?php echo esc_html(get_the_date().' · '.$sure.' dk okuma'); ?></small>
      <div class="rb-cipler">
        <?php foreach (get_the_category() as $c) echo '<a href="'.esc_url(get_category_link($c)).'">'.esc_html($c->name).'</a>';
        foreach ((array) get_the_tags() as $e) if ($e) echo '<a href="'.esc_url(get_tag_link($e)).'">#'.esc_html($e->name).'</a>'; ?>
      </div>
    </div>
    <?php endif; ?>
    <?php if (has_post_thumbnail() && !$resim_var) the_post_thumbnail('large', ['class' => 'rb-one']); ?>
    <div class="rb-icerik" data-cevir="i" data-id="<?php the_ID(); ?>"><?php echo $icerik; wp_link_pages(); ?></div>
    <?php if ($yazi_mi): ?>
    <div class="rb-alt-sag">
      <?php echo rb_oy_kutusu(get_the_ID()); ?>
      <span class="rb-alt-sag-sag">
        <?php echo rb_gonder_dugmesi(add_query_arg('p', get_the_ID(), home_url('/')), wp_strip_all_tags(get_the_title()), 'rb-paylas-alt'); ?>
        <button type="button" class="rb-paylas-alt" data-paylas="<?php echo esc_url(get_permalink()); ?>" data-baslik="<?php echo esc_attr(wp_strip_all_tags(get_the_title())); ?>" title="Paylaş" aria-label="Paylaş"><?php echo rb_ikon('paylas'); ?></button>
      </span>
    </div>
    <?php endif; ?>
  </article>
  <?php if ($yazi_mi) rb_yeni_eski($sonraki, $onceki); ?>
  <?php if (comments_open() || get_comments_number()) comments_template(); ?>
</div>
<?php if ($yazi_mi): ?>
<aside class="rb-onerilen">
  <?php $diger = new WP_Query(['posts_per_page' => 6, 'post__not_in' => [get_the_ID()], 'category__in' => wp_get_post_categories(get_the_ID()), 'ignore_sticky_posts' => true, 'post_status' => 'publish']);
  if ($diger->have_posts()) { echo '<h2>Sıradaki yazılar</h2>'; while ($diger->have_posts()) { $diger->the_post(); rb_yazi_karti(); } wp_reset_postdata(); }
  rb_kesfet(); ?>
</aside>
<?php endif; ?>
</div>
<?php endwhile; ?>
<?php get_footer(); ?>
