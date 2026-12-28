<?php
if (!defined('ABSPATH')) exit;
get_header();
$rb_kategoriler = get_categories(['hide_empty'=>true,'orderby'=>'name','order'=>'ASC']);
$rb_etiketler = get_tags(['hide_empty'=>true,'orderby'=>'name','order'=>'ASC']);
?>
<div class="rb-arsiv">
  <h1 class="rb-arsiv-baslik">Kategoriler ve Arşiv</h1>
  <section class="rb-arsiv-bolum">
    <h2>Kategoriler</h2>
    <div class="rb-arsiv-liste">
      <?php foreach ($rb_kategoriler as $c): ?>
        <a href="<?php echo esc_url(get_category_link($c)); ?>"><?php echo esc_html($c->name); ?> <small>(<?php echo (int)$c->count; ?>)</small></a>
      <?php endforeach; ?>
      <?php if (!$rb_kategoriler): ?><p>Henüz kategori bulunmuyor.</p><?php endif; ?>
    </div>
  </section>
  <section class="rb-arsiv-bolum">
    <h2>Etiketler</h2>
    <div class="rb-arsiv-liste">
      <?php foreach ($rb_etiketler as $t): ?>
        <a href="<?php echo esc_url(get_tag_link($t)); ?>"><?php echo esc_html($t->name); ?> <small>(<?php echo (int)$t->count; ?>)</small></a>
      <?php endforeach; ?>
      <?php if (!$rb_etiketler): ?><p>Henüz etiket bulunmuyor.</p><?php endif; ?>
    </div>
  </section>
  <section class="rb-arsiv-bolum">
    <h2>Yıllara Göre Arşiv</h2>
    <div class="rb-arsiv-liste rb-arsiv-yillar">
      <?php wp_get_archives(['type'=>'yearly','format'=>'html','show_post_count'=>true]); ?>
    </div>
  </section>
</div>
<?php get_footer(); ?>
