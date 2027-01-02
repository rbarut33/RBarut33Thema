<?php
/**
 * Facebook sayfası (slug: facebook): sayfa bilgileri + Page Plugin akışı.
 * Eski depo views/facebook.php mantığı Galaxy Bordo tasarımıyla.
 * Template Name: Facebook
 */
if (!defined('ABSPATH')) exit;
get_header();

$rb_plat = rb_platformlar();
$rb_fb = isset($rb_plat['facebook']) ? $rb_plat['facebook'] : null;
if (!$rb_fb) $rb_fb = array('ad' => 'Facebook', 'url' => 'https://www.facebook.com/922600214280150', 'sayi' => '');
$rb_fb_sayfa = $rb_fb['url'];
?>
    <div class="kollar">
      <main class="sol">
        <div class="yol" id="yol">Facebook</div>
        <section class="sayfa" id="sayfa-facebook">
          <div class="yazar-bar">
            <div class="yazar-foto"><img src="https://graph.facebook.com/922600214280150/picture?type=large" alt="" width="64" height="64" style="border-radius:12px" onerror="this.onerror=null;this.src='<?php echo esc_url(get_template_directory_uri() . '/assets/img/avatar.png'); ?>'"></div>
            <div class="yazar-orta">
              <div class="ad">Facebook</div>
              <div class="alt"><span>RBarut33</span><?php if (!empty($rb_fb['sayi'])) : ?><span><?php echo esc_html($rb_fb['sayi']); ?> takipçi</span><?php endif; ?></div>
            </div>
            <div class="dugmeler">
              <a class="dugme" href="<?php echo esc_url($rb_fb_sayfa); ?>" target="_blank" rel="noopener">Facebook'ta takip et</a>
              <a class="dugme" href="<?php echo esc_url($rb_fb_sayfa); ?>" target="_blank" rel="noopener">Sayfayı aç ↗</a>
            </div>
          </div>

          <div class="ozellik-kutu">
            <h3>Sayfa akışı</h3>
            <div style="display:flex;justify-content:center">
              <iframe src="https://www.facebook.com/plugins/page.php?href=<?php echo esc_attr(urlencode($rb_fb_sayfa)); ?>&amp;tabs=timeline&amp;width=500&amp;height=720&amp;small_header=false&amp;adapt_container_width=true&amp;hide_cover=false&amp;show_facepile=true" width="500" height="720" style="border:none;overflow:hidden;max-width:100%" scrolling="no" frameborder="0" allowfullscreen="true" allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share" title="Facebook sayfası"></iframe>
            </div>
            <p style="font-size:13px;color:var(--soluk)">Akış yüklenmezse <a href="<?php echo esc_url($rb_fb_sayfa); ?>" target="_blank" rel="noopener">Facebook sayfasını</a> doğrudan açabilirsin.</p>
          </div>

          <?php if (defined('RBARUT33_FB_TOKEN') && RBARUT33_FB_TOKEN) : ?>
          <div class="ozellik-kutu">
            <h3>Son paylaşımlar</h3>
            <?php
            $rb_token = RBARUT33_FB_TOKEN;
            $rb_sayfa_id = defined('RBARUT33_FB_PAGE') && RBARUT33_FB_PAGE ? RBARUT33_FB_PAGE : 'RBarut33Web';
            $rb_resp = wp_remote_get('https://graph.facebook.com/v19.0/' . $rb_sayfa_id . '/posts?fields=id,message,created_time,full_picture,permalink_url&limit=3&access_token=' . $rb_token, array('timeout' => 8));
            $rb_goster = false;
            if (!is_wp_error($rb_resp) && wp_remote_retrieve_response_code($rb_resp) === 200) {
                $rb_json = json_decode(wp_remote_retrieve_body($rb_resp), true);
                if (!empty($rb_json['data'])) {
                    $rb_goster = true;
                    foreach ($rb_json['data'] as $rb_p) :
                        $rb_link = !empty($rb_p['permalink_url']) ? $rb_p['permalink_url'] : $rb_fb_sayfa;
            ?>
              <div class="ozellik-satir" style="border-top:0"><div><?php echo esc_html(mb_strimwidth($rb_p['message'] ?? 'Paylaşım', 0, 160, '…')); ?><small><a href="<?php echo esc_url($rb_link); ?>" target="_blank" rel="noopener">Facebook'ta gör ↗</a></small></div></div>
            <?php endforeach;
                }
            }
            if (!$rb_goster) : ?>
              <div class="ozellik-satir" style="border-top:0"><div>Paylaşımlar alınamadı<small>Yukarıdaki sayfa akışından görebilirsin.</small></div></div>
            <?php endif; ?>
          </div>
          <?php endif; ?>
        </section>
      </main>
      <?php get_template_part('template-parts/sag-menu'); ?>
    </div>
<?php get_footer(); ?>
