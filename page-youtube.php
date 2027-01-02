<?php
/**
 * YouTube sayfası (slug: youtube): kanal başlığı, abone ol, videolar.
 * Eski depo views/youtube.php mantığı Galaxy Bordo tasarımıyla.
 * Template Name: YouTube
 */
if (!defined('ABSPATH')) exit;
get_header();

$rb_videolar = rb_yt_videolar(15);
$rb_kanal = rb_yt_kanal_url();
$rb_kanal_ad = get_theme_mod('rb_platform_youtube_ad', 'RBarut33');
$rb_abone = '';
$rb_plat = rb_platformlar();
if (!empty($rb_plat['youtube']['sayi'])) $rb_abone = $rb_plat['youtube']['sayi'];
?>
    <div class="kollar">
      <main class="sol">
        <div class="yol" id="yol">YouTube</div>
        <section class="sayfa" id="sayfa-youtube">
          <div class="yazar-bar">
            <div class="yazar-foto"><img src="<?php echo esc_url(rb_kanal_foto()); ?>" alt="" width="72" height="72" style="border-radius:12px" onerror="this.onerror=null;this.src='<?php echo esc_url(get_template_directory_uri() . '/assets/img/avatar.png'); ?>'"></div>
            <div class="yazar-orta">
              <div class="ad"><?php echo esc_html($rb_kanal_ad); ?></div>
              <div class="alt"><span>@RBarut33</span><?php if ($rb_abone) : ?><span><?php echo esc_html($rb_abone); ?> abone</span><?php endif; ?></div>
            </div>
            <div class="dugmeler">
              <a class="dugme" href="<?php echo esc_url($rb_kanal); ?>?sub_confirmation=1" target="_blank" rel="noopener">Abone ol</a>
              <a class="dugme" href="<?php echo esc_url($rb_kanal); ?>" target="_blank" rel="noopener">YouTube'da aç ↗</a>
            </div>
          </div>

          <div class="sekmeler">
            <button type="button" class="secili" data-sirala="tarih">En yeni</button>
            <button type="button" data-sirala="izlenme">Popüler</button>
            <a class="dugme" href="<?php echo esc_url(rb_sayfa_url('canli')); ?>">Canlı yayın</a>
          </div>

          <div class="ozellik-kutu" id="videoListe">
            <?php if (!$rb_videolar) : ?>
              <div class="ozellik-satir" style="border-top:0"><div>Video listesi alınamadı<small>YouTube kanal RSS akışına ulaşılamadı. <?php if (current_user_can('edit_theme_options')) : ?>Özelleştir > RBarut33 — Genel bölümünden kanal kimliğini kontrol et.<?php endif; ?></small></div></div>
            <?php else : foreach ($rb_videolar as $rb_v) : if (empty($rb_v['id'])) continue; ?>
              <div class="ozellik-satir" style="border-top:0" data-tarih="<?php echo (int) $rb_v['tarih']; ?>" data-izlenme="<?php echo (int) $rb_v['izlenme']; ?>">
                <div style="display:flex;gap:10px;align-items:center">
                  <a href="<?php echo esc_url(add_query_arg('v', $rb_v['id'], rb_sayfa_url('canli'))); ?>"><img src="https://i.ytimg.com/vi/<?php echo esc_attr($rb_v['id']); ?>/hqdefault.jpg" alt="" width="120" height="68" style="border-radius:8px" loading="lazy"></a>
                  <div><a href="<?php echo esc_url(add_query_arg('v', $rb_v['id'], rb_sayfa_url('canli'))); ?>"><b style="font-weight:500"><?php echo esc_html($rb_v['baslik']); ?></b></a><small style="display:block;color:var(--soluk);font-size:12px"><?php echo $rb_v['tarih'] ? esc_html(human_time_diff($rb_v['tarih'])) : ''; ?></small></div>
                </div>
              </div>
            <?php endforeach; endif; ?>
          </div>
        </section>
      </main>
      <?php get_template_part('template-parts/sag-menu'); ?>
    </div>
<?php get_footer(); ?>
