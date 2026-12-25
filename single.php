<?php get_header(); ?>
<?php while (have_posts()): the_post();
    $icerik = apply_filters('the_content', get_the_content());
    /* İçeride fotoğraf varsa öne çıkan görsel üstte tekrar gösterilmez. */
    $resim_var = (bool) preg_match('/<img\b/i', $icerik);
    $yazi_mi = is_singular('post');
    $sure = max(1, (int) ceil(count(preg_split('/\s+/u', trim(wp_strip_all_tags($icerik)), -1, PREG_SPLIT_NO_EMPTY)) / 200));
    $onceki = $yazi_mi ? get_previous_post() : null;
    $sonraki = $yazi_mi ? get_next_post() : null;
    $gecis = function ($basliklar) use ($onceki, $sonraki) {
        echo '<nav class="rb-gecis">';
        foreach ([[$onceki, '‹ Önceki konu', 'onceki'], [$sonraki, 'Sonraki konu ›', 'sonraki']] as $x) {
            if (!$x[0]) { echo '<span class="'.esc_attr($x[2]).'">'.esc_html($x[1]).'</span>'; continue; }
            echo '<a class="'.esc_attr($x[2]).'" href="'.esc_url(get_permalink($x[0])).'"><b>'.esc_html($x[1]).'</b>';
            if ($basliklar) echo '<small>'.esc_html(wp_strip_all_tags(get_the_title($x[0]))).'</small>';
            echo '</a>';
        }
        echo '</nav>';
    };
?>
<?php if ($yazi_mi): ?><div id="rb-okuma" aria-hidden="true"></div><?php endif; ?>
<div class="rb-yazi-duzen<?php echo $yazi_mi ? '' : ' rb-tek'; ?>">
<div class="rb-yazi-sutun">
  <article <?php post_class('rb-yazi'); ?>>
    <?php if (has_post_thumbnail() && !$resim_var) the_post_thumbnail('large', ['class' => 'rb-one']); ?>
    <h1><?php the_title(); ?></h1>
    <?php if ($yazi_mi): ?>
    <div class="rb-yazar"><?php echo rb_avatar_img(rb_foto((int) get_the_author_meta('ID'))); ?>
      <div><b><?php the_author(); ?></b><small><?php echo esc_html(get_the_date().' · '.$sure.' dk okuma'); ?></small></div>
      <button type="button" class="rb-cip" data-boyut="-1" aria-label="Yazıyı küçült">A−</button>
      <button type="button" class="rb-cip" data-boyut="1" aria-label="Yazıyı büyüt">A+</button>
      <button type="button" class="rb-cip" id="rb-paylas">Paylaş</button></div>
    <?php endif; ?>
    <div class="rb-icerik"><?php echo $icerik; wp_link_pages(); ?></div>
  </article>
  <?php if ($yazi_mi): ?>
  <div class="rb-cipler">
    <?php foreach (get_the_category() as $c) echo '<a href="'.esc_url(get_category_link($c)).'">'.esc_html($c->name).'</a>';
    foreach ((array) get_the_tags() as $e) if ($e) echo '<a href="'.esc_url(get_tag_link($e)).'">#'.esc_html($e->name).'</a>'; ?>
  </div>
  <?php $gecis(true); endif; ?>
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
