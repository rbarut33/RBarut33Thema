<?php
/**
 * Genel sayfa şablonu: hakkında, iletişim, destekle (bağış), gizlilik,
 * kullanım şartları gibi WordPress sayfaları buradan görünür.
 * İçerik, sayfa düzenleyicisinden gelir; tasarım önizlemeyle aynıdır.
 */
if (!defined('ABSPATH')) exit;
get_header();
?>
    <!-- KOLLAR -->
    <div class="kollar">
      <main class="sol">
        <div class="yol" id="yol">İçindekiler › <?php the_title(); ?></div>

        <section class="sayfa" id="sayfa-genel">
          <?php while (have_posts()) : the_post(); ?>
          <h2 style="margin:0 0 8px;font-size:18px;font-weight:500"><?php the_title(); ?></h2>
          <div class="icerik" style="font-size:14px;line-height:1.7">
            <?php the_content(); ?>
          </div>
          <?php endwhile; ?>
        </section>
      </main>

      <?php get_template_part('template-parts/sag-menu'); ?>
    </div>
<?php get_footer(); ?>
