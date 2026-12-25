<?php
get_header();
$anasayfa = !is_search() && !is_archive() && !is_paged();
?>
<div class="rb-iki">
<div class="rb-iki-ana">
<div class="rb-baslik"><h1><?php
    if (is_search()) echo esc_html('“'.get_search_query(false).'” için sonuçlar');
    elseif (is_archive()) echo esc_html(wp_strip_all_tags(get_the_archive_title()));
    else echo 'Yazılar';
?></h1></div>
<?php if (have_posts()): ?>
<div class="rb-izgara"><?php while (have_posts()) { the_post(); rb_yazi_karti(); } ?></div>
<?php the_posts_pagination(['prev_text' => '‹ Önceki', 'next_text' => 'Sonraki ›']); ?>
<?php else: ?>
<p class="rb-bos">Henüz içerik yok.</p>
<?php endif; ?>
</div>
<aside class="rb-iki-yan"><?php rb_kesfet(); ?></aside>
</div>
<?php get_footer(); ?>
