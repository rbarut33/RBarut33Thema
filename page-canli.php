<?php
/**
 * Canlı yayın sayfası (slug: canli): oynatıcı, canlı sohbet, diğer videolar.
 * Eski depo views/canli.php mantığı Galaxy Bordo tasarımıyla.
 * Template Name: Canlı Yayın
 */
if (!defined('ABSPATH')) exit;
get_header();

$rb_secim = isset($_GET['v']) ? sanitize_text_field(wp_unslash($_GET['v'])) : '';
if ($rb_secim && !preg_match('/^[\w-]{11}$/', $rb_secim)) $rb_secim = '';
$rb_durum = rb_canli_durum();
$rb_videolar = rb_yt_videolar(9);
$rb_vid = $rb_secim;
if (!$rb_vid && !empty($rb_durum['vid'])) $rb_vid = $rb_durum['vid'];
if (!$rb_vid && $rb_videolar) $rb_vid = $rb_videolar[0]['id'];
$rb_baslik = '';
foreach ($rb_videolar as $rb_v) { if (!empty($rb_v['id']) && $rb_v['id'] === $rb_vid) { $rb_baslik = $rb_v['baslik']; break; } }
if (!$rb_baslik && !empty($rb_durum['canli'])) $rb_baslik = 'Canlı yayın';
$rb_kanal = rb_yt_kanal_url();
$rb_abone = '';
$rb_plat = rb_platformlar();
if (!empty($rb_plat['youtube']['sayi'])) $rb_abone = $rb_plat['youtube']['sayi'];
?>
    <div class="kollar">
      <main class="sol">
        <div class="yol" id="yol">Canlı yayın</div>
        <section class="sayfa" id="sayfa-canli">
          <div class="plat-kartlar">
          <?php foreach ($rb_plat as $rb_k => $rb_x) : if (!$rb_x['isim']) continue; ?>
            <div class="plat-kart"><img src="<?php echo esc_url($rb_x['img']); ?>" alt="" referrerpolicy="no-referrer">
              <div><b><?php echo esc_html($rb_x['isim']); ?></b><small><?php echo esc_html($rb_x['ad']); ?><?php echo $rb_x['live'] ? ' · CANLI' : ''; ?></small>
              <a href="<?php echo esc_url($rb_x['live'] && $rb_x['canliUrl'] ? $rb_x['canliUrl'] : $rb_x['gecmisUrl']); ?>" target="_blank" rel="noopener"><?php echo $rb_x['live'] ? 'Yayını izle' : 'Geçmiş yayınlar'; ?></a></div></div>
          <?php endforeach; ?>
          </div>
          <?php if (!empty($rb_durum['canli'])) : ?>
            <p style="padding:4px 4px 8px;font-size:14px"><span class="sayac">CANLI</span> Yayın şu an canlı!</p>
          <?php endif; ?>

          <?php if (empty($rb_durum['canli']) && !$rb_secim) : ?>
          <!-- Canlı yayın yokken oyuncu alanı: çevrimdışı görseli + bildirim hatırlatması -->
          <div class="canli-offline">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M23 7l-7 5 7 5V7z"/><rect x="1" y="5" width="15" height="14" rx="2"/></svg>
            <h2>Şu an canlı yayın yok</h2>
            <p>Canlı yayın başlayınca burada izleyebilirsin. <b>Bildirimleri açmayı unutmayın</b> — yeni yayın ve video duyuruları bildirim paneline düşer.</p>
            <?php if (is_user_logged_in()) : ?><button class="dugme" type="button" data-yayin-bildirimi>Yayın bildirimini aç</button><?php endif; ?>
          </div>
          <?php endif; ?>

          <?php if ($rb_vid) : ?>
          <div style="position:relative;padding-top:56.25%;border-radius:12px;overflow:hidden;background:#000">
            <iframe src="https://www.youtube.com/embed/<?php echo esc_attr($rb_vid); ?>?rel=0" title="Video" style="position:absolute;inset:0;width:100%;height:100%;border:0" allowfullscreen allow="accelerometer; autoplay; encrypted-media; picture-in-picture"></iframe>
          </div>
          <?php if ($rb_baslik) : ?><h2 style="margin:12px 0 8px;font-size:18px;font-weight:500"><?php echo esc_html($rb_baslik); ?></h2><?php endif; ?>

          <div class="yazar-bar">
            <div class="yazar-foto"><img src="<?php echo esc_url(rb_kanal_foto()); ?>" alt="" width="48" height="48" style="border-radius:12px" onerror="this.onerror=null;this.src='<?php echo esc_url(get_template_directory_uri() . '/assets/img/avatar.png'); ?>'"></div>
            <div class="yazar-orta">
              <div class="ad">RBarut33</div>
              <div class="alt"><?php if ($rb_abone) : ?><span><?php echo esc_html($rb_abone); ?> abone</span><?php endif; ?></div>
            </div>
            <div class="dugmeler">
              <a class="dugme" href="<?php echo esc_url($rb_kanal); ?>?sub_confirmation=1" target="_blank" rel="noopener">Abone ol</a>
              <button class="dugme" type="button" data-paylas="<?php echo esc_url(add_query_arg('v', $rb_vid, rb_sayfa_url('canli'))); ?>">Paylaş</button>
              <?php if (is_user_logged_in()) : ?><button class="dugme" type="button" data-yayin-bildirimi>Yayın bildirimi</button><?php endif; ?>
            </div>
          </div>

          <?php if (!empty($rb_durum['canli']) && $rb_secim === '') : ?>
          <div class="ozellik-kutu">
            <h3>Canlı sohbet</h3>
            <div style="position:relative;padding-top:56.25%;border-radius:12px;overflow:hidden;background:#fff">
              <iframe src="https://www.youtube.com/live_chat?v=<?php echo esc_attr($rb_vid); ?>&amp;embed_domain=<?php echo esc_attr(wp_parse_url(home_url('/'), PHP_URL_HOST)); ?>" title="Canlı sohbet" style="position:absolute;inset:0;width:100%;height:100%;border:0" allowfullscreen></iframe>
            </div>
            <p style="font-size:13px;color:var(--soluk)">Sohbet açılmıyorsa <a href="https://www.youtube.com/watch?v=<?php echo esc_attr($rb_vid); ?>" target="_blank" rel="noopener">YouTube'da canlı sohbeti aç</a>.</p>
          </div>
          <?php endif; ?>

          <?php else : ?>
            <div class="ozellik-kutu"><div class="ozellik-satir" style="border-top:0"><div>Henüz video yok<small>Kanal videosu gelince burada görünecek.</small></div></div></div>
          <?php endif; ?>

          <?php if ($rb_videolar) : ?>
          <div class="ozellik-kutu">
            <h3>Geçmiş yayınlar ve videolar</h3>
            <div class="video-izgara">
            <?php foreach ($rb_videolar as $rb_v) : if (empty($rb_v['id']) || $rb_v['id'] === $rb_vid) continue; ?>
              <a class="video-karti" href="<?php echo esc_url(add_query_arg('v', $rb_v['id'], rb_sayfa_url('canli'))); ?>">
                <span class="video-kapak"><img src="https://i.ytimg.com/vi/<?php echo esc_attr($rb_v['id']); ?>/hqdefault.jpg" alt="" width="480" height="270" loading="lazy"></span>
                <span class="video-baslik"><?php echo esc_html($rb_v['baslik']); ?></span>
                <?php if ($rb_v['tarih']) : ?><span class="video-tarih"><?php echo esc_html(human_time_diff($rb_v['tarih'])); ?></span><?php endif; ?>
              </a>
            <?php endforeach; ?>
            </div>
          </div>
          <?php endif; ?>
        </section>
      </main>
      <?php get_template_part('template-parts/sag-menu'); ?>
    </div>
<?php get_footer(); ?>
