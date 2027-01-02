<?php
/**
 * Arama sonuçları: ana sayfa kartlarıyla aynı görünüm, WordPress araması.
 */
if (!defined('ABSPATH')) exit;
get_header();
?>
    <!-- KOLLAR -->
    <div class="kollar">
      <main class="sol">
        <div class="yol" id="yol">Arama: <?php echo esc_html(get_search_query()); ?></div>

        <section class="sayfa" id="sayfa-ana">
        <?php if (have_posts()) : while (have_posts()) : the_post(); ?>
          <article class="kart">
            <?php if (has_post_thumbnail()) : ?>
              <div class="gorsel"><?php if (function_exists('rb_veri_tasarruf_acik') && rb_veri_tasarruf_acik()) : echo rb_gorsel_yer_tutucu((string) get_the_post_thumbnail_url(null, 'rb-kart'), get_the_title(), 'kart-gorsel'); else : the_post_thumbnail('rb-kart', array('alt' => '')); endif; ?></div>
            <?php endif; ?>
            <div class="metin">
              <h2><a href="<?php echo esc_url(get_permalink()); ?>" style="all:unset;cursor:pointer"><?php the_title(); ?></a></h2>
              <div class="satir"><span class="yazar"><?php echo esc_html(get_the_author()); ?></span><span><?php echo esc_html(rb_tarih(get_the_date('c'))); ?></span><span><?php echo (int) get_comments_number(); ?> yorum</span></div>
              <div class="alt-satir"><span class="kategori"><svg viewBox="0 0 24 24"><circle cx="12" cy="4" r="2"/><circle cx="6" cy="20" r="2"/><circle cx="18" cy="20" r="2"/><path d="M12 6v4M12 10H6v8M12 10h6v8"/></svg><?php
                $rb_kats = get_the_category();
                echo $rb_kats ? '<a href="' . esc_url(get_category_link($rb_kats[0]->term_id)) . '">' . esc_html($rb_kats[0]->name) . '</a>' : 'Genel';
              ?></span>
              <div class="etiket-bant" aria-label="Etiketler">
                <div class="etiket-iz">
                  <?php $rb_etiketler = get_the_tags(); if ($rb_etiketler) : foreach ($rb_etiketler as $rb_e) : ?><span><a href="<?php echo esc_url(get_tag_link($rb_e->term_id)); ?>"><?php echo esc_html($rb_e->name); ?></a></span><?php endforeach; endif; ?>
                </div>
              </div>
              </div>
            </div>
            <div class="eylem">
              <button class="ust-ikon" type="button" aria-label="Listeye ekle" data-liste-ekle="<?php echo (int) get_the_ID(); ?>">+</button>
              <button class="simge" type="button" aria-label="Uygulamadan paylaş" title="Uygulamadan paylaş" data-paylas="<?php echo esc_url(get_permalink()); ?>"><svg viewBox="0 0 24 24"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="M8.6 13.5l6.8 4M15.4 6.5l-6.8 4"/></svg></button>
            </div>
          </article>
        <?php endwhile; else : ?>
          <p style="padding:16px 4px">“<?php echo esc_html(get_search_query()); ?>” için sonuç bulunamadı.</p>
        <?php endif; ?>
        </section>
      </main>

      <?php get_template_part('template-parts/sag-menu'); ?>
    </div>
<?php get_footer(); ?>
