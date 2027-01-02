<?php
/**
 * Platform profil sayfası şablonu (Twitch / Kick / Instagram / TikTok):
 * platform adı, takipçi sayısı (Worker'dan), profil bağlantısı ve dışarıda açma.
 * Template Name: Platform Profili
 */
if (!defined('ABSPATH')) exit;
get_header();

$rb_plat = rb_platformlar();
$rb_slug = get_post_field('post_name', get_the_ID());
$rb_p = isset($rb_plat[$rb_slug]) ? $rb_plat[$rb_slug] : null;
if (!$rb_p) $rb_p = array('ad' => get_the_title(), 'url' => '', 'sayi' => '');
$rb_ikon = rb_platform_ikon($rb_slug);
?>
    <div class="kollar">
      <main class="sol">
        <div class="yol" id="yol"><?php echo esc_html($rb_p['ad']); ?></div>
        <section class="sayfa" id="sayfa-platform-profil">
          <div class="yazar-bar">
            <div class="yazar-foto"><span class="sosyal-ikon" style="width:72px;height:72px;display:inline-flex;align-items:center;justify-content:center"><svg viewBox="0 0 24 24" style="width:44px;height:44px;fill:var(--vurgu);stroke:none"><?php echo $rb_ikon; ?></svg></span></div>
            <div class="yazar-orta">
              <div class="ad"><?php echo esc_html($rb_p['ad']); ?></div>
              <div class="alt"><span><?php echo esc_html($rb_p['sayi'] ? $rb_p['sayi'] . ' takipçi' : 'Profil'); ?></span></div>
            </div>
            <div class="dugmeler">
              <?php if ($rb_p['url']) : ?>
                <a class="dugme" href="<?php echo esc_url($rb_p['url']); ?>" target="_blank" rel="noopener">Profili aç ↗</a>
              <?php endif; ?>
              <a class="dugme" href="<?php echo esc_url(rb_sayfa_url('platformlar')); ?>">Tüm platformlar</a>
            </div>
          </div>
          <div class="ozellik-kutu">
            <h3><?php echo esc_html($rb_p['ad']); ?> profili</h3>
            <?php if ($rb_p['url']) : ?>
              <p style="font-size:14px">Bu sayfa, <?php echo esc_html($rb_p['ad']); ?> profiline bağlantıdır. Profil adresi: <a href="<?php echo esc_url($rb_p['url']); ?>" target="_blank" rel="noopener"><?php echo esc_html($rb_p['url']); ?></a></p>
            <?php else : ?>
              <p style="font-size:14px">Bu platform için profil adresi henüz ayarlanmamış. Yönetici, Özelleştir bölümünden adresi ekleyebilir.</p>
            <?php endif; ?>
          </div>
        </section>
      </main>
      <?php get_template_part('template-parts/sag-menu'); ?>
    </div>
<?php get_footer(); ?>
