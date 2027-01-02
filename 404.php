<?php
/**
 * Bulunamadı sayfası.
 */
if (!defined('ABSPATH')) exit;
get_header();
?>
    <!-- KOLLAR -->
    <div class="kollar">
      <main class="sol">
        <div class="yol" id="yol">Sayfa bulunamadı</div>

        <section class="sayfa" id="sayfa-genel">
          <h2 style="margin:0 0 8px;font-size:18px;font-weight:500">Sayfa bulunamadı</h2>
          <p style="margin:0;font-size:14px;line-height:1.7">Aradığın sayfa yok ya da taşınmış olabilir. <a href="<?php echo esc_url(home_url('/')); ?>">Ana sayfaya</a> dönüp içindekilerden istediğin bölümü seçebilirsin.</p>
        </section>
      </main>

      <?php get_template_part('template-parts/sag-menu'); ?>
    </div>
<?php get_footer(); ?>
