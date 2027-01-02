<?php
/**
 * Mesajlar sayfası (slug: mesajlar): özel mesaj konuşmaları.
 * Template Name: Mesajlar
 */
if (!defined('ABSPATH')) exit;
$rb_me = get_current_user_id();
$rb_kime = isset($_GET['kime']) ? (int) $_GET['kime'] : 0;
// Eski ?kime=ID adresi: temiz /message/kullaniciadi adresine yönlendir
if ($rb_me && $rb_kime && ($rb_eski = get_userdata($rb_kime))) {
    wp_safe_redirect(rb_mesaj_url($rb_kime));
    exit;
}
// /message/kullaniciadi adresi: karşı tarafın kullanıcı adından konuşmayı aç
if ($rb_me && get_query_var('rb_kime')) {
    $rb_hedef = rb_kullanici_id_bul(sanitize_text_field(get_query_var('rb_kime')));
    if ($rb_hedef && $rb_hedef !== (int) $rb_me && (!function_exists('rb_kim_ekleyebilir') || rb_kim_ekleyebilir($rb_hedef, $rb_me, 'mesaj_kim'))) {
        $rb_kime = $rb_hedef;
    }
}
$rb_yeni = !empty($_GET['yeni']) || (bool) get_query_var('rb_yeni');
$rb_hata = '';
if ($rb_me && !empty($_GET['kime_ad'])) {
    // Yeni mesaj: kullanıcı adından alıcıyı bul, konuşmayı aç
    $rb_hedef = rb_kullanici_id_bul(sanitize_text_field(wp_unslash($_GET['kime_ad'])));
    if (!$rb_hedef) $rb_hata = 'Bu kullanıcı adında bir üye bulunamadı.';
    elseif ($rb_hedef === (int) $rb_me) $rb_hata = 'Kendine mesaj gönderemezsin.';
    elseif (function_exists('rb_kim_ekleyebilir') && !rb_kim_ekleyebilir($rb_hedef, $rb_me, 'mesaj_kim')) $rb_hata = 'Bu üye özel mesaj almayı kapatmış ya da yalnızca arkadaşlarına açık.';
    else {
        wp_safe_redirect(rb_mesaj_url($rb_hedef));
        exit;
    }
    $rb_yeni = true;
}
get_header();
$rb_paylas = isset($_GET['paylas']) ? (int) $_GET['paylas'] : 0;
$rb_taslak = '';
if ($rb_paylas && ($rb_paylas_yazi = get_post($rb_paylas)) && $rb_paylas_yazi->post_status === 'publish') {
    $rb_taslak = $rb_paylas_yazi->post_title . '\n' . get_permalink($rb_paylas);
}
$rb_konusmalar = array();
$rb_konusma = array();
$rb_karsi = null;
if ($rb_me) {
    global $wpdb;
    $rb_konusmalar = $wpdb->get_results($wpdb->prepare(
        "SELECT CASE WHEN gonderen_id = %d THEN alici_id ELSE gonderen_id END AS karsi_id,
                COUNT(*) AS sayi, MAX(tarih) AS son_tarih,
                SUM(CASE WHEN alici_id = %d AND okundu = 0 THEN 1 ELSE 0 END) AS okunmamis
         FROM {$wpdb->prefix}rb_ozel_mesaj
         WHERE gonderen_id = %d OR alici_id = %d
         GROUP BY karsi_id ORDER BY son_tarih DESC LIMIT 50",
        $rb_me, $rb_me, $rb_me, $rb_me));
    // Son mesaj metni (liste önizlemesi için)
    foreach ($rb_konusmalar as $rb_kk) {
        $rb_kk->son_metin = $wpdb->get_var($wpdb->prepare(
            "SELECT metin FROM {$wpdb->prefix}rb_ozel_mesaj
             WHERE (gonderen_id = %d AND alici_id = %d) OR (gonderen_id = %d AND alici_id = %d)
             ORDER BY id DESC LIMIT 1",
            $rb_me, $rb_kk->karsi_id, $rb_kk->karsi_id, $rb_me));
    }
    if ($rb_kime) {
        $rb_karsi = get_userdata($rb_kime);
        // Bu konuşmayı okundu işaretle (3. tik karşı tarafta görünür)
        if (function_exists('rb_okundu_isaretle')) rb_okundu_isaretle($rb_me, $rb_kime);
        $rb_konusma = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}rb_ozel_mesaj
             WHERE (gonderen_id = %d AND alici_id = %d) OR (gonderen_id = %d AND alici_id = %d)
             ORDER BY id ASC LIMIT 100",
            $rb_me, $rb_kime, $rb_kime, $rb_me));
    }
}
?>
    <!-- KOLLAR -->
    <div class="kollar">
      <main class="sol">
        <div class="yol" id="yol">Mesajlar</div>

        <section class="sayfa" id="sayfa-mesajlar">
          <h2 style="margin:0 0 8px;font-size:18px;font-weight:500">Mesajlar</h2>
          <?php if (!$rb_me) : ?>
            <p style="padding:12px 4px;font-size:14px">Mesajlarını görmek için <a href="<?php echo esc_url(add_query_arg('don', urlencode(get_permalink()), rb_sayfa_url('giris'))); ?>">giriş yap</a>.</p>
          <?php else : ?>

          <!-- Mobilde üstte her zaman görünen konuşma listesi düğmesi -->
          <button class="mesaj-liste-btn" type="button" id="mesajListeAcUst" aria-label="Konuşma listesini aç" title="Konuşma listesi">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg> Konuşmalar
          </button>

          <div class="mesaj-duzen">
            <!-- SOL: konuşma listesi (mobilde çekmeceye düşer) -->
            <div class="ozellik-kutu mesaj-liste-kutu" id="mesajListeKutu">
              <nav class="mesaj-menu" aria-label="Mesaj menüsü">
                <a class="<?php echo (!$rb_yeni && !$rb_kime) ? 'secili' : ''; ?>" href="<?php echo esc_url(get_permalink()); ?>">Gelen kutusu</a>
                <a class="<?php echo $rb_yeni ? 'secili' : ''; ?>" href="<?php echo esc_url(home_url('/message/new/')); ?>">Yeni mesaj oluştur</a>
                <a href="<?php echo esc_url(rb_sayfa_url('ayarlar')); ?>?sekme=gizlilik">Mesaj ayarları</a>
              </nav>
              <h3 class="mesaj-liste-baslik">Konuşmalar</h3>
              <?php if (!$rb_konusmalar) : ?>
                <div class="ozellik-satir" style="border-top:0"><div>Henüz konuşman yok<small>Sohbetten bir üyeye mesaj gönder</small></div></div>
              <?php else : foreach ($rb_konusmalar as $rb_k) : $rb_ku = get_userdata($rb_k->karsi_id); if (!$rb_ku) continue; $rb_secili = $rb_kime && (int) $rb_k->karsi_id === $rb_kime; ?>
                <div class="konusma-kap">
                <a class="konusma-satir<?php echo $rb_secili ? ' secili' : ''; ?>" href="<?php echo esc_url(rb_mesaj_url($rb_ku->ID)); ?>" data-kon-usma>
                  <?php echo rb_foto($rb_ku->ID, 36); ?>
                  <span style="min-width:0"><span class="konusma-adi"><?php echo esc_html($rb_ku->display_name); ?></span><span class="konusma-son"><?php echo esc_html($rb_k->son_metin ? preg_replace(array('/!\[[^\]]*\]\([^)]*\)/', '/\[(ses|video)\]\([^)]*\)/'), array('🖼 Görsel', '▶ $1 mesajı'), $rb_k->son_metin) : 'Mesajlaşmaya başla'); ?></span></span>
                  <span class="konusma-tarih"><?php echo esc_html(rb_tarih($rb_k->son_tarih)); ?></span>
                  <?php if (!empty($rb_k->okunmamis)) : ?><span class="konusma-bildirim"><?php echo (int) $rb_k->okunmamis; ?></span><?php endif; ?>
                </a>
                <?php if (rb_sohbet_izinli() && rb_arama_izinli($rb_me, $rb_ku->ID)) : ?>
                <span class="arama-simgeleri">
                  <?php foreach (array('ses' => 'Sesli ara', 'goruntu' => 'Görüntülü ara') as $rb_t => $rb_tl) : ?>
                  <button class="ikon arama-simge" type="button" data-arama-ac="<?php echo $rb_t; ?>" data-karsi-id="<?php echo (int) $rb_ku->ID; ?>" data-karsi-ad="<?php echo esc_attr($rb_ku->display_name); ?>" data-karsi-avatar="<?php echo esc_url(rb_standart_avatar_url($rb_ku->ID)); ?>" aria-label="<?php echo $rb_tl; ?>" title="<?php echo $rb_tl; ?>"><svg viewBox="0 0 24 24"><?php echo $rb_t === 'ses' ? '<path d="M5 3h4l2 5-2.5 1.5a12 12 0 0 0 6 6L16 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 5a2 2 0 0 1 2-2z"/>' : '<path d="M23 7l-7 5 7 5V7z"/><rect x="1" y="5" width="15" height="14" rx="2"/>'; ?></svg></button>
                  <?php endforeach; ?>
                </span>
                <?php endif; ?>
                </div>
              <?php endforeach; endif; ?>
            </div>

            <!-- SAĞ: konuşma içeriği -->
            <div class="mesaj-icerik">
          <?php if ($rb_karsi) : ?>
            <div class="ozellik-kutu">
              <div class="konusma-baslik">
                <button class="mesaj-ac-btn" type="button" id="mesajListeAc" aria-label="Konuşma listesini aç" title="Konuşma listesi"><svg viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
                <div class="konusma-kim">
                  <?php echo rb_foto($rb_karsi->ID, 44); ?>
                  <h3><?php echo esc_html($rb_karsi->display_name); ?> <?php echo rb_rozet($rb_karsi->ID); ?></h3>
                </div>
                <?php if (rb_sohbet_izinli() && rb_arama_izinli($rb_me, $rb_karsi->ID)) : ?>
                <div class="arama-simgeleri">
                  <button class="ikon arama-simge" type="button" data-arama-ac="ses" data-karsi-id="<?php echo (int) $rb_karsi->ID; ?>" data-karsi-ad="<?php echo esc_attr($rb_karsi->display_name); ?>" data-karsi-avatar="<?php echo esc_url(rb_standart_avatar_url($rb_karsi->ID)); ?>" aria-label="Sesli ara" title="Sesli ara"><svg viewBox="0 0 24 24"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 2 .7 2.9a2 2 0 0 1-.5 2.1L8.1 10a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.9.5 2.9.7a2 2 0 0 1 1.6 1.9z"/></svg></button>
                  <button class="ikon arama-simge" type="button" data-arama-ac="goruntu" data-karsi-id="<?php echo (int) $rb_karsi->ID; ?>" data-karsi-ad="<?php echo esc_attr($rb_karsi->display_name); ?>" data-karsi-avatar="<?php echo esc_url(rb_standart_avatar_url($rb_karsi->ID)); ?>" aria-label="Görüntülü ara" title="Görüntülü ara"><svg viewBox="0 0 24 24"><path d="M23 7l-7 5 7 5V7z"/><rect x="1" y="5" width="15" height="14" rx="2"/></svg></button>
                </div>
                <?php endif; ?>
              </div>
              <?php if ($rb_taslak) : ?><p style="font-size:13px;color:var(--soluk);margin:0 0 8px">Konuyu mesajla paylaşıyorsun. Göndermek için <b>Gönder</b>'e bas.</p><?php endif; ?>
              <div id="mesajListe" data-karsi="<?php echo (int) $rb_karsi->ID; ?>">
              <?php if (!$rb_konusma) : ?>
                <div class="ozellik-satir" style="border-top:0"><div>Henüz mesaj yok<small>İlk mesajını aşağıdan gönder</small></div></div>
              <?php else : foreach ($rb_konusma as $rb_m) : $rb_benim = (int) $rb_m->gonderen_id === $rb_me; ?>
                <div class="ozellik-satir" data-msg-id="<?php echo (int) $rb_m->id; ?>"><div><b style="font-weight:500"><?php echo esc_html($rb_benim ? 'Sen' : $rb_karsi->display_name); ?></b> <small><?php echo esc_html(rb_saat($rb_m->tarih)); ?></small><?php if ($rb_benim) : ?><span class="tik" title="<?php echo !empty($rb_m->okundu) ? 'Karşıya ulaştı ✓✓✓' : 'Siteye ulaştı ✓✓'; ?>"><?php echo !empty($rb_m->okundu) ? '✓✓✓' : '✓✓'; ?></span><?php endif; ?><?php if (!empty($rb_m->duzenlendi)) : ?> <small style="color:var(--soluk)">(düzenlendi)</small><?php endif; ?><small style="display:block;color:var(--soluk);font-size:12px"><?php echo rb_metin_html($rb_m->metin); ?></small></div></div>
              <?php endforeach; endif; ?>
              </div>
              <div class="yaziyor" id="mesajYaziyor" hidden role="status"></div>
            </div>
            <form class="iletisim-form" id="ozelMesajForm">
              <input type="hidden" name="alici_id" value="<?php echo (int) $rb_karsi->ID; ?>">
              <div class="bicim" aria-label="Yazı biçimi">
                <button type="button" aria-label="Kalın" title="Kalın" data-bicim="**"><b>B</b></button>
                <button type="button" aria-label="İtalik" title="İtalik" data-bicim="*"><i>I</i></button>
                <button type="button" aria-label="Üstü çizili" title="Üstü çizili" data-bicim="~~"><s>S</s></button>
                <button type="button" aria-label="Kod" title="Kod" data-bicim="`"><svg viewBox="0 0 24 24"><path d="M8 7l-5 5 5 5M16 7l5 5-5 5"/></svg></button>
                <button type="button" aria-label="Alıntı" title="Alıntı" data-bicim=">"><svg viewBox="0 0 24 24"><path d="M4 6h16M4 12h10M4 18h16"/></svg></button>
                <button type="button" aria-label="Bağlantı" title="Bağlantı" data-bicim="link"><svg viewBox="0 0 24 24"><path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/></svg></button>
                <button type="button" aria-label="Liste" title="Liste" data-bicim="-"><svg viewBox="0 0 24 24"><path d="M9 6h12M9 12h12M9 18h12M4 6h.01M4 12h.01M4 18h.01"/></svg></button>
                <button type="button" aria-label="Görsel bağlantısı ekle" title="Görsel bağlantısı ekle" data-bicim="img"><svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-8 8"/></svg></button>
                <button type="button" aria-label="İkonlar" title="İkonlar" data-bicim="emoji"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M8 14s1.5 2 4 2 4-2 4-4-2-4-4-2M9 9h.01M15 9h.01"/></svg></button>
              </div>
              <textarea name="metin" id="mesajTaslak" placeholder="Mesajını yaz" aria-label="Mesajını yaz" required><?php echo esc_textarea($rb_taslak); ?></textarea>
              <div class="dugmeler" style="justify-content:flex-start"><button class="dugme" type="submit">Gönder</button></div>
            </form>
          <?php elseif ($rb_yeni) : ?>
            <div class="ozellik-kutu" id="yeniMesajForm">
              <h3 class="mesaj-liste-baslik">Yeni mesaj oluştur</h3>
              <?php if ($rb_hata) : ?><p style="font-size:14px;color:var(--secili)"><?php echo esc_html($rb_hata); ?></p><?php endif; ?>
              <form class="iletisim-form" method="get" action="<?php echo esc_url(get_permalink()); ?>">
                <input type="hidden" name="yeni" value="1">
                <input type="text" name="kime_ad" placeholder="Kullanıcı adı (örn. rbarut33)" aria-label="Kullanıcı adı" required autocomplete="off">
                <div class="dugmeler" style="justify-content:flex-start"><button class="dugme" type="submit">Devam et</button></div>
              </form>
              <p style="font-size:13px;color:var(--soluk)">Kullanıcı adını yaz, konuşma açılsın. Mevcut konuşmaların için soldaki Gelen kutusu'na dön.</p>
            </div>
          <?php else : ?>
            <div class="ozellik-kutu">
              <div class="ozellik-satir" style="border-top:0"><div>Bir konuşma seç<small>Konuşmalar sol listede görünür. Mobilde üstteki <b>Konuşmalar</b> düğmesinden listeyi açıp bir konuşma seçebilirsin.</small></div></div>
            </div>
          <?php endif; ?>
            </div>
          </div>

          <?php endif; ?>
        </section>
      </main>

      <?php get_template_part('template-parts/sag-menu'); ?>
    </div>
<?php get_footer(); ?>
