<?php
/**
 * Platformlar sayfası (slug: platformlar): tüm platformlar tek sayfada.
 * Template Name: Platformlar
 */
if (!defined('ABSPATH')) exit;
get_header();

$rb_plat = rb_platformlar();
$rb_durum = rb_canli_durum();
?>
    <div class="kollar">
      <main class="sol">
        <div class="yol" id="yol">Platformlar</div>
        <section class="sayfa" id="sayfa-platformlar">
          <h2 style="margin:0 0 8px;font-size:18px;font-weight:500">Platformlar</h2>
          <?php if (!empty($rb_durum['canli'])) : ?>
            <p style="padding:4px 4px 8px;font-size:14px"><span class="sayac">CANLI</span> YouTube'da canlı yayın var. <a href="<?php echo esc_url(rb_sayfa_url('canli')); ?>">İzle</a></p>
          <?php endif; ?>
          <div class="ozellik-kutu">
            <?php if (!$rb_plat) : ?>
              <div class="ozellik-satir" style="border-top:0"><div>Platform bağlantısı ayarlanmamış<small>Yönetici Özelleştir bölümünden ekleyebilir.</small></div></div>
            <?php else : foreach ($rb_plat as $rb_k => $rb_p) :
              $rb_ic = '';
              if ($rb_k === 'youtube') $rb_ic = rb_sayfa_url('youtube');
              elseif ($rb_k === 'facebook') $rb_ic = rb_sayfa_url('facebook');
            ?>
              <div class="ozellik-satir"><div><b style="font-weight:500"><?php echo esc_html($rb_p['ad']); ?></b><small><?php echo esc_html($rb_p['sayi'] ? $rb_p['sayi'] : 'bağlantı'); ?></small></div>
              <div class="dugmeler">
                <?php if ($rb_ic) : ?><a class="dugme" href="<?php echo esc_url($rb_ic); ?>">Sayfayı aç</a><?php endif; ?>
                <a class="dugme" href="<?php echo esc_url($rb_p['url']); ?>" target="_blank" rel="noopener">Dışarıda aç ↗</a>
              </div></div>
            <?php endforeach; endif; ?>
          </div>
          <div class="dugmeler" style="justify-content:flex-start">
            <a class="dugme" href="<?php echo esc_url(rb_sayfa_url('youtube')); ?>">YouTube</a>
            <a class="dugme" href="<?php echo esc_url(rb_sayfa_url('canli')); ?>">Canlı yayın</a>
            <a class="dugme" href="<?php echo esc_url(rb_sayfa_url('facebook')); ?>">Facebook</a>
          </div>
        </section>
      </main>
      <?php get_template_part('template-parts/sag-menu'); ?>
    </div>
<?php get_footer(); ?>
