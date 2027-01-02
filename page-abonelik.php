<?php
/**
 * Abonelik sayfasi (slug: abonelik): tema ici abonelik formu ve yonetim baglantisi.
 * Shortcode rb33_abone_formu (inc/abonelik-sistemi.php) kullanilir.
 * Template Name: Abonelik
 */
if (!defined('ABSPATH')) exit;
get_header();
?>
    <!-- KOLLAR -->
    <div class="kollar">
      <main class="sol">
        <div class="yol" id="yol">İçindekiler › Abonelik</div>
        <section class="sayfa" id="sayfa-abonelik">
          <h2>E-posta aboneliği</h2>
          <p style="font-size:14px;line-height:1.6">Yeni yazılar yayımlandığında e-posta ile haberdar olmak için abone olabilirsin. Aboneliğini istediğin zaman e-postadaki bağlantıdan yönetebilir veya tamamen silebilirsin.</p>
          <?php echo do_shortcode('[rb33_abone_formu]'); ?>
        </section>
      </main>
      <?php get_template_part('template-parts/sag-menu'); ?>
    </div>
<?php get_footer(); ?>
