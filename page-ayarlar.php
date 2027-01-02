<?php
/**
 * Ayarlar sayfası (slug: ayarlar): sekmeli — Şifre değiştir / Şifremi
 * unuttum / E-posta / Hesabı dondur. İşlemler AJAX ile yapılır.
 * Template Name: Ayarlar
 */
if (!defined('ABSPATH')) exit;
get_header();

$rb_sekme = isset($_GET['sekme']) ? sanitize_text_field(wp_unslash($_GET['sekme'])) : 'sifre';
$rb_acik = array('sifre' => 'st-sifre', 'unuttum' => 'st-unuttum', 'eposta' => 'st-eposta', 'sil' => 'st-sil', 'bildirim' => 'st-bildirim', 'gizlilik' => 'st-gizlilik', 'veri' => 'st-veri');
$rb_acik_id = isset($rb_acik[$rb_sekme]) ? $rb_acik[$rb_sekme] : 'st-sifre';
$rb_tercihler = function_exists('rb_tercihler') ? rb_tercihler() : array();
?>
    <!-- KOLLAR -->
    <div class="kollar">
      <main class="sol">
        <div class="yol" id="yol">İçindekiler › Ayarlar</div>

        <section class="sayfa" id="sayfa-ayarlar">
          <div class="sekmeler">
            <button type="button" class="<?php echo $rb_acik_id === 'st-sifre' ? 'secili' : ''; ?>" data-st="st-sifre">Şifre değiştir</button>
            <button type="button" class="<?php echo $rb_acik_id === 'st-unuttum' ? 'secili' : ''; ?>" data-st="st-unuttum">Şifremi unuttum</button>
            <button type="button" class="<?php echo $rb_acik_id === 'st-eposta' ? 'secili' : ''; ?>" data-st="st-eposta">E-posta</button>
            <button type="button" class="<?php echo $rb_acik_id === 'st-sil' ? 'secili' : ''; ?>" data-st="st-sil">Hesabı dondur</button>
            <button type="button" class="<?php echo $rb_acik_id === 'st-bildirim' ? 'secili' : ''; ?>" data-st="st-bildirim">Bildirimler</button>
            <button type="button" class="<?php echo $rb_acik_id === 'st-gizlilik' ? 'secili' : ''; ?>" data-st="st-gizlilik">Gizlilik</button>
            <button type="button" class="<?php echo $rb_acik_id === 'st-veri' ? 'secili' : ''; ?>" data-st="st-veri">Veri tasarrufu</button>
          </div>

          <div class="spane<?php echo $rb_acik_id === 'st-sifre' ? ' acik' : ''; ?>" id="st-sifre">
            <?php if (is_user_logged_in()) : ?>
            <form data-islem="sifre" class="iletisim-form" id="sifreForm">
              <input type="password" name="mevcut" placeholder="Mevcut şifre" aria-label="Mevcut şifre" autocomplete="current-password" required>
              <input type="password" name="yeni" placeholder="Yeni şifre" aria-label="Yeni şifre" autocomplete="new-password" required>
              <div class="dugmeler" style="justify-content:flex-start"><button class="dugme" type="submit">Değiştir</button></div>
            </form>
            <?php else : ?>
            <p style="font-size:14px">Şifre değiştirmek için <a href="<?php echo esc_url(add_query_arg('don', urlencode(get_permalink()), rb_sayfa_url('giris'))); ?>">giriş yap</a>.</p>
            <?php endif; ?>
          </div>

          <div class="spane<?php echo $rb_acik_id === 'st-unuttum' ? ' acik' : ''; ?>" id="st-unuttum">
            <form data-islem="unuttum" class="iletisim-form" id="unuttumForm">
              <input type="email" name="eposta" placeholder="E-posta adresin" aria-label="E-posta adresin" inputmode="email" required>
              <div class="dugmeler" style="justify-content:flex-start"><button class="dugme" type="submit">Sıfırlama bağlantısı gönder</button></div>
            </form>
          </div>

          <div class="spane<?php echo $rb_acik_id === 'st-eposta' ? ' acik' : ''; ?>" id="st-eposta">
            <?php if (is_user_logged_in()) : ?>
            <form data-islem="eposta" class="iletisim-form" id="epostaForm">
              <input type="email" name="eposta" placeholder="Yeni e-posta" aria-label="Yeni e-posta" inputmode="email" required>
              <input type="password" name="sifre" placeholder="Şifren" aria-label="Şifren" autocomplete="current-password" required>
              <div class="dugmeler" style="justify-content:flex-start"><button class="dugme" type="submit">Değiştir</button></div>
            </form>
            <?php $rb_ana = wp_get_current_user()->user_email; if ($rb_ana) : ?>
            <div class="ozellik-satir"><div style="overflow-wrap:anywhere"><?php echo esc_html($rb_ana); ?><small>Ana e-posta</small></div><?php if (rb_ek_epostalar(get_current_user_id())) : ?><div class="dugmeler"><button class="dugme" type="button" data-ek="rb_ek_sil" data-adres="<?php echo esc_attr(strtolower($rb_ana)); ?>">Kaldır</button></div><?php endif; ?></div>
            <?php endif; ?>
            <h3>Ek (kurtarma) e-postaları</h3>
            <p style="font-size:13px">Ana e-postana ulaşamazsan bu adreslerle giriş yapabilir ve şifreni kurtarabilirsin. İstediğin kadar ekleyebilirsin.</p>
            <?php foreach (rb_ek_epostalar(get_current_user_id()) as $rb_ek) : ?>
            <div class="ozellik-satir"><div style="overflow-wrap:anywhere"><?php echo esc_html($rb_ek); ?></div><div class="dugmeler"><button class="dugme" type="button" data-ek="rb_ek_asil" data-adres="<?php echo esc_attr($rb_ek); ?>">Ana yap</button><button class="dugme" type="button" data-ek="rb_ek_sil" data-adres="<?php echo esc_attr($rb_ek); ?>">Kaldır</button></div></div>
            <?php endforeach; ?>
            <form class="iletisim-form" id="ekEpostaForm">
              <input type="email" name="eposta" placeholder="Ek e-posta" aria-label="Ek e-posta" inputmode="email" required>
              <input type="password" name="sifre" placeholder="Şifren" aria-label="Şifren" autocomplete="current-password" required>
              <div class="dugmeler" style="justify-content:flex-start"><button class="dugme" type="submit">Ek e-posta ekle</button></div>
              <small>“Ana yap” ve “Kaldır” için de şifreni bu kutuya yaz.</small>
            </form>
            <?php else : ?>
            <p style="font-size:14px">E-posta değiştirmek için <a href="<?php echo esc_url(add_query_arg('don', urlencode(get_permalink()), rb_sayfa_url('giris'))); ?>">giriş yap</a>.</p>
            <?php endif; ?>
          </div>

          <div class="spane<?php echo $rb_acik_id === 'st-sil' ? ' acik' : ''; ?>" id="st-sil">
            <?php if (is_user_logged_in()) : ?>
            <div class="ozellik-satir"><div>Hesabını dondur<small>Geçici olarak gizlenir, geri dönebilirsin</small></div><div class="dugmeler"><button class="dugme" type="button" data-onay="dondur">Hesabı dondur</button></div></div>
            <div class="ozellik-satir"><div>Kalıcı olarak sil<small>Bu işlem geri alınamaz</small></div><div class="dugmeler"><button class="dugme" type="button" data-onay="sil">Hesabı sil</button></div></div>
            <?php else : ?>
            <p style="font-size:14px">Hesap işlemleri için <a href="<?php echo esc_url(add_query_arg('don', urlencode(get_permalink()), rb_sayfa_url('giris'))); ?>">giriş yap</a>.</p>
            <?php endif; ?>
          </div>

          <div class="spane<?php echo $rb_acik_id === 'st-bildirim' ? ' acik' : ''; ?>" id="st-bildirim">
            <?php if (is_user_logged_in()) : ?>
            <form class="iletisim-form ayar-form-sol" id="bildirimForm">
              <?php
              $rb_bildirim_secenekleri = array(
                'b_arkadas' => 'Arkadaşlık istekleri',
                'b_mesaj'   => 'Özel mesajlar',
                'b_canli'   => 'Canlı yayın duyuruları',
                'b_video'   => 'Yeni video duyuruları',
                'b_yorum'   => 'Yazılarıma yapılan yorumlar',
                'b_ses'     => 'Bildirim sesi',
              );
              foreach ($rb_bildirim_secenekleri as $rb_bk => $rb_bl) : ?>
              <label class="secenek-kutusu"><input type="checkbox" name="<?php echo esc_attr($rb_bk); ?>" value="1"<?php checked(!empty($rb_tercihler[$rb_bk])); ?>> <span><?php echo esc_html($rb_bl); ?></span></label>
              <?php endforeach; ?>
              <small class="otomatik-not">Tik kaldırıp koyunca otomatik kaydedilir.</small>
            </form>
            <?php else : ?>
            <p style="font-size:14px">Bildirim ayarları için <a href="<?php echo esc_url(add_query_arg('don', urlencode(get_permalink()), rb_sayfa_url('giris'))); ?>">giriş yap</a>.</p>
            <?php endif; ?>
          </div>

          <div class="spane<?php echo $rb_acik_id === 'st-gizlilik' ? ' acik' : ''; ?>" id="st-gizlilik">
            <?php if (is_user_logged_in()) : ?>
            <form class="iletisim-form ayar-form-sol" id="gizlilikForm">
              <label>Kimler bana arkadaşlık isteği gönderebilir?
                <select name="arkadas_kim">
                  <option value="herkes"<?php selected($rb_tercihler['arkadas_kim'] ?? 'herkes', 'herkes'); ?>>Herkes</option>
                  <option value="kimse"<?php selected($rb_tercihler['arkadas_kim'] ?? '', 'kimse'); ?>>Kimse</option>
                </select>
              </label>
              <label>Kimler bana özel mesaj gönderebilir?
                <select name="mesaj_kim">
                  <option value="herkes"<?php selected($rb_tercihler['mesaj_kim'] ?? 'herkes', 'herkes'); ?>>Herkes</option>
                  <option value="arkadaslar"<?php selected($rb_tercihler['mesaj_kim'] ?? '', 'arkadaslar'); ?>>Yalnızca arkadaşlarım</option>
                  <option value="kimse"<?php selected($rb_tercihler['mesaj_kim'] ?? '', 'kimse'); ?>>Kimse</option>
                </select>
              </label>
              <label>Kimler beni takip edebilir?
                <select name="takip_kim">
                  <option value="herkes"<?php selected($rb_tercihler['takip_kim'] ?? 'herkes', 'herkes'); ?>>Herkes</option>
                  <option value="arkadaslar"<?php selected($rb_tercihler['takip_kim'] ?? '', 'arkadaslar'); ?>>Yalnızca arkadaşlarım</option>
                  <option value="kimse"<?php selected($rb_tercihler['takip_kim'] ?? '', 'kimse'); ?>>Kimse</option>
                </select>
              </label>
              <small class="otomatik-not">Seçim değiştirince otomatik kaydedilir.</small>
            </form>
            <?php else : ?>
            <p style="font-size:14px">Gizlilik ayarları için <a href="<?php echo esc_url(add_query_arg('don', urlencode(get_permalink()), rb_sayfa_url('giris'))); ?>">giriş yap</a>.</p>
            <?php endif; ?>
          </div>
          <div class="spane<?php echo $rb_acik_id === 'st-veri' ? ' acik' : ''; ?>" id="st-veri">
            <?php if (is_user_logged_in()) : ?>
            <form class="iletisim-form ayar-form-sol" id="veriForm">
              <label class="secenek-kutusu"><input type="checkbox" name="veri_tasarruf" value="1"<?php checked(!empty($rb_tercihler['veri_tasarruf'])); ?>> <span><b>Veri tasarrufu modu</b><small style="display:block;color:var(--soluk)">Büyük görseller kendiliğinden açılmasın. İstersen her görselin yerindeki <b>Göster</b> düğmesine basarsın.</small></span></label>
              <small class="otomatik-not">Tik kaldırıp koyunca otomatik kaydedilir.</small>
            </form>
            <?php else : ?>
            <p style="font-size:14px">Veri tasarrufu için <a href="<?php echo esc_url(add_query_arg('don', urlencode(get_permalink()), rb_sayfa_url('giris'))); ?>">giriş yap</a>.</p>
            <?php endif; ?>
          </div>
        </section>
      </main>

      <?php get_template_part('template-parts/sag-menu'); ?>
    </div>
<?php get_footer(); ?>
