<?php
if (!defined('ABSPATH')) exit;
get_header();

$rb_yillar = wp_get_archives(['type'=>'yearly','format'=>'custom','before'=>'<a>','after'=>'</a>','show_post_count'=>true,'echo'=>false]);
$rb_kategoriler = get_categories(['hide_empty'=>true,'orderby'=>'name','order'=>'ASC']);
$rb_etiketler = get_tags(['hide_empty'=>true,'orderby'=>'name','order'=>'ASC']);

/* Son 30 gündeki yorum etkileşimine göre güncel popüler konular. */
$rb_populer_sorgu = new WP_Query([
  'post_type'=>'post','post_status'=>'publish','posts_per_page'=>8,
  'date_query'=>[['after'=>'30 days ago']],
  'orderby'=>['comment_count'=>'DESC','date'=>'DESC'],
  'ignore_sticky_posts'=>true
]);
$rb_populer_yazilar = $rb_populer_sorgu->posts;
$rb_onerilen = [];
foreach ($rb_populer_yazilar as $rb_yazi) {
  foreach (array_merge((array)get_the_category($rb_yazi->ID),(array)wp_get_post_tags($rb_yazi->ID)) as $rb_terim) {
    $rb_key = $rb_terim->taxonomy.':'.$rb_terim->term_id;
    if (!isset($rb_onerilen[$rb_key])) $rb_onerilen[$rb_key] = ['term'=>$rb_terim,'posts'=>[],'count'=>0];
    $rb_onerilen[$rb_key]['posts'][$rb_yazi->ID] = $rb_yazi;
    $rb_onerilen[$rb_key]['count']++;
  }
}
uasort($rb_onerilen, function($a,$b){ return $b['count'] <=> $a['count']; });
$rb_onerilen = array_slice($rb_onerilen,0,6,true);
?>
<div class="rb-arsiv">
  <h1 class="rb-arsiv-baslik">Kategoriler</h1>

  <section class="rb-arsiv-bolum">
    <h2>Yıllara Göre</h2>
    <div class="rb-arsiv-liste rb-arsiv-yillar">
      <?php echo $rb_yillar ?: '<p>Henüz arşiv kaydı bulunmuyor.</p>'; ?>
    </div>
  </section>

  <section class="rb-arsiv-bolum">
    <h2><span class="rb-arsiv-baslik-ikonu rb-arsiv-kategori-ikonu" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 6a2 2 0 0 1 2-2h5l2 2h7a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg></span>Kategoriler</h2>
    <div class="rb-arsiv-liste rb-arsiv-kategoriler">
      <?php foreach ($rb_kategoriler as $c): ?>
        <a href="<?php echo esc_url(get_category_link($c)); ?>"><?php echo esc_html($c->name); ?> <small>(<?php echo (int)$c->count; ?>)</small></a>
      <?php endforeach; ?>
      <?php if (!$rb_kategoriler): ?><p>Henüz kategori bulunmuyor.</p><?php endif; ?>
    </div>
  </section>

  <section class="rb-arsiv-bolum">
    <h2><span class="rb-arsiv-baslik-ikonu rb-arsiv-etiket-ikonu" aria-hidden="true"><?php echo rb_ikon('etiket'); ?></span>Etiketler</h2>
    <div class="rb-arsiv-liste rb-arsiv-etiketler">
      <?php foreach ($rb_etiketler as $t): ?>
        <a href="<?php echo esc_url(get_tag_link($t)); ?>"><?php echo esc_html($t->name); ?> <small>(<?php echo (int)$t->count; ?>)</small></a>
      <?php endforeach; ?>
      <?php if (!$rb_etiketler): ?><p>Henüz etiket bulunmuyor.</p><?php endif; ?>
    </div>
  </section>

  <section class="rb-arsiv-bolum">
    <h2><span class="rb-arsiv-baslik-ikonu rb-arsiv-populer-ikonu" aria-hidden="true">★</span>Popüler Konular ve Önerilen Etiketler</h2>
    <?php if ($rb_populer_yazilar): ?>
      <div class="rb-arsiv-populer">
        <h3>Güncel Popüler Konular</h3>
        <ul>
          <?php foreach ($rb_populer_yazilar as $rb_yazi): ?>
            <li><a href="<?php echo esc_url(get_permalink($rb_yazi)); ?>"><?php echo esc_html(get_the_title($rb_yazi)); ?></a></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <?php if ($rb_onerilen): ?>
        <div class="rb-arsiv-oneriler">
          <h3>Popüler Konulardan Önerilen Etiket ve Kategoriler</h3>
          <?php foreach ($rb_onerilen as $rb_item): $rb_t = $rb_item['term']; ?>
            <div class="rb-arsiv-oneri">
              <h4 class="<?php echo $rb_t->taxonomy === 'category' ? 'rb-arsiv-oneri-kategori' : 'rb-arsiv-oneri-etiket'; ?>"><a href="<?php echo esc_url(get_term_link($rb_t)); ?>"><?php echo esc_html($rb_t->name); ?></a> <small>(<?php echo (int)$rb_t->count; ?> konu)</small></h4>
              <ul>
                <?php foreach ($rb_item['posts'] as $rb_p): ?>
                  <li><a href="<?php echo esc_url(get_permalink($rb_p)); ?>"><?php echo esc_html(get_the_title($rb_p)); ?></a></li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    <?php else: ?>
      <p>Son 30 gün içinde popüler konu verisi bulunmuyor.</p>
    <?php endif; ?>
  </section>
</div>
<?php
wp_reset_postdata();
get_footer();
?>