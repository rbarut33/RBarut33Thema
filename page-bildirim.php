<?php
/**
 * Bildirim sayfası (slug: bildirim): arkadaş istekleri + diğer bildirimler.
 * Template Name: Bildirim
 */
if (!defined('ABSPATH')) exit;
get_header();

$rb_me = get_current_user_id();
$rb_istekler = $rb_me ? (array) get_user_meta($rb_me, 'rb_arkadas_istekleri', true) : array();
$rb_gruplar = array('Mesajlar' => array(), 'Canlı yayın ve videolar' => array(), 'Yorumlar' => array(), 'Diğer bildirimler' => array());
if ($rb_me) {
    global $wpdb;
    $rb_satirlar = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}rb_bildirim WHERE user_id = %d ORDER BY id DESC LIMIT 50",
        $rb_me));
    foreach (rb_bildirim_grupla($rb_satirlar) as $rb_b) {
        $m = mb_strtolower($rb_b->metin);
        if (strpos($m, 'mesaj gönderdi') !== false || strpos($m, 'mesajın') !== false) $rb_gruplar['Mesajlar'][] = $rb_b;
        elseif (strpos($m, 'canlı yayın') !== false || strpos($m, 'yeni video') !== false || strpos($m, 'video') !== false) $rb_gruplar['Canlı yayın ve videolar'][] = $rb_b;
        elseif (strpos($m, 'yorum') !== false) $rb_gruplar['Yorumlar'][] = $rb_b;
        else $rb_gruplar['Diğer bildirimler'][] = $rb_b;
    }
}
?>
    <!-- KOLLAR -->
    <div class="kollar">
      <main class="sol">
        <div class="yol" id="yol">Bildirimler</div>

        <section class="sayfa" id="sayfa-bildirim">
          <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:8px">
            <h2 style="margin:0;font-size:18px;font-weight:500">Bildirimler</h2>
            <button class="dugme" type="button" id="bildirimTemizleBtn">Tümünü temizle</button>
          </div>
          <?php if (!$rb_me) : ?>
            <p style="padding:12px 4px;font-size:14px">Bildirimleri görmek için <a href="<?php echo esc_url(add_query_arg('don', urlencode(get_permalink()), rb_sayfa_url('giris'))); ?>">giriş yap</a>.</p>
          <?php else : ?>
          <div class="zil-sekme">
            <?php foreach (array('' => 'Tümü', 'Mesajlar' => 'Mesaj', 'Yorumlar' => 'Yorum', 'Canlı yayın ve videolar' => 'Yayın', 'Diğer bildirimler' => 'Diğer') as $rb_d => $rb_e) : ?>
            <button type="button" class="<?php echo $rb_d === '' ? 'secili' : ''; ?>" data-zil-sekme="<?php echo esc_attr($rb_d); ?>"><?php echo esc_html($rb_e); ?></button>
            <?php endforeach; ?>
          </div>
          <div class="ozellik-listesi" style="margin-top:0">
            <div class="ozellik-kutu">
              <h3>Arkadaş istekleri <span class="sayac"><?php echo count($rb_istekler); ?></span></h3>
              <?php if (!$rb_istekler) : ?>
                <div class="ozellik-satir"><div>Bekleyen istek yok<small>Arkadaşlık istekleri burada görünür</small></div></div>
              <?php else : foreach ($rb_istekler as $rb_iid) : $rb_iu = get_userdata($rb_iid); if (!$rb_iu) continue; ?>
                <div class="ozellik-satir"><div><?php echo esc_html($rb_iu->display_name); ?><small>Seni arkadaş olarak eklemek istiyor</small></div><div class="dugmeler"><button class="dugme" type="button" data-arkadas-islem="kabul" data-user-id="<?php echo (int) $rb_iid; ?>">Kabul et</button><button class="dugme" type="button" data-arkadas-islem="reddet" data-user-id="<?php echo (int) $rb_iid; ?>">Yoksay</button></div></div>
              <?php endforeach; endif; ?>
            </div>
            <?php foreach ($rb_gruplar as $rb_gad => $rb_gliste) : ?>
            <div class="ozellik-kutu" data-zil-grup="<?php echo esc_attr($rb_gad); ?>">
              <h3><?php echo esc_html($rb_gad); ?> <?php if ($rb_gliste) : ?><span class="sayac"><?php echo count($rb_gliste); ?></span><?php endif; ?></h3>
              <?php if (!$rb_gliste) : ?>
                <div class="ozellik-satir"><div>Bu grupta bildirim yok<small><?php echo $rb_gad === 'Mesajlar' ? 'Özel mesaj bildirimleri burada görünür' : ($rb_gad === 'Canlı yayın ve videolar' ? 'Canlı yayın ve yeni video duyuruları burada görünür' : 'Bildirimler burada görünür'); ?></small></div></div>
              <?php else : foreach ($rb_gliste as $rb_b) : ?>
                <div class="ozellik-satir<?php echo (int) $rb_b->okundu ? '' : ' okunmadi'; ?>"><div><?php echo esc_html($rb_b->metin); ?><small><?php echo esc_html(rb_saat($rb_b->tarih)); ?> · <?php echo esc_html(rb_tarih($rb_b->tarih)); ?></small></div><?php if ($rb_b->baglanti) : ?><div class="dugmeler"><a class="dugme" href="<?php echo esc_url($rb_b->baglanti); ?>">Aç</a></div><?php endif; ?></div>
              <?php endforeach; endif; ?>
            </div>
            <?php endforeach; ?>
            <div class="ozellik-kutu">
              <h3>Bildirim ayarları</h3>
              <div class="ozellik-satir"><div>Hangi bildirimleri alacağını seç<small>Arkadaş, mesaj, canlı yayın, video ve yorum bildirimlerini ayrı ayrı açıp kapatabilirsin</small></div><div class="dugmeler"><a class="dugme" href="<?php echo esc_url(rb_sayfa_url('ayarlar')); ?>?sekme=bildirim">Ayarları aç</a></div></div>
              <div class="ozellik-satir"><div>Gizlilik ayarları<small>Kimler sana arkadaş isteği, mesaj ve takip gönderebilir</small></div><div class="dugmeler"><a class="dugme" href="<?php echo esc_url(rb_sayfa_url('ayarlar')); ?>?sekme=gizlilik">Ayarları aç</a></div></div>
            </div>
          </div>
          <?php endif; ?>
        </section>
      </main>

      <?php get_template_part('template-parts/sag-menu'); ?>
    </div>
<?php get_footer(); ?>
