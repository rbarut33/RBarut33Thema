<?php get_header(); ?>
<?php while (have_posts()): the_post();
    $icerik = apply_filters('the_content', get_the_content());
    /* İçeride fotoğraf varsa öne çıkan görsel üstte tekrar gösterilmez. */
    $resim_var = (bool) preg_match('/<img\\b/i', $icerik);
?>
<div class="rb-yazi-duzen rb-tek">
  <div class="rb-yazi-sutun">
    <article <?php post_class('rb-yazi'); ?>>
      <h1 data-cevir="b" data-id="<?php the_ID(); ?>"><?php the_title(); ?></h1>
      <?php if (has_post_thumbnail() && !$resim_var) the_post_thumbnail('large', ['class' => 'rb-one']); ?>
      <div class="rb-icerik" data-cevir="i" data-id="<?php the_ID(); ?>"><?php echo $icerik; wp_link_pages(); ?></div>
    </article>
    <?php if (comments_open() || get_comments_number()) comments_template(); ?>
  </div>
</div>
<?php endwhile; ?>
<?php get_footer(); ?>
