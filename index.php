<?php
get_header();
?>
<div class="rb-iki">
<div class="rb-iki-ana">
<?php if (is_search() || is_archive()): ?>
<div class="rb-baslik"><h1><?php echo esc_html(is_search() ? '“'.get_search_query(false).'” için sonuçlar' : wp_strip_all_tags(get_the_archive_title())); ?></h1></div>
<?php elseif (is_home() || is_front_page()): ?>
<div class="rb-baslik"><h1>Web İçerikleri</h1></div>
<?php endif; ?>
<?php if (have_posts()): ?>
<div class="rb-izgara"><?php while (have_posts()) { the_post(); rb_yazi_karti(); } ?></div>
<?php rb_sayfa_oklari(); ?>
<?php else: ?>
<p class="rb-bos"><?php echo is_search() ? 'Bu aramaya uyan yazı yok. Başka bir kelime dene.' : 'Henüz içerik yok.'; ?></p>
<?php endif; ?>
</div>
<aside class="rb-iki-yan"><?php rb_kesfet(); ?></aside>
</div>
<?php get_footer(); ?>
