<?php
/**
 * Profil sayfası (slug: profil): sekmeler — Profil / Profili düzenle /
 * Arkadaşlar / Engellediklerim. Tüm veriler WordPress'ten gelir.
 * Template Name: Profil
 */
if (!defined('ABSPATH')) exit;
get_header();

$rb_me = get_current_user_id();
$rb_uye = $rb_me ? get_userdata($rb_me) : null;
$rb_arkadaslar = $rb_me ? rb_arkadaslar($rb_me) : array();
$rb_engelliler = $rb_me ? (array) get_user_meta($rb_me, 'rb_engelliler', true) : array();
$rb_bekleyen = current_user_can('manage_options') ? rb_onay_bekleyenler() : array();
$rb_okunmamis = 0;
if ($rb_me) {
    global $wpdb;
    $rb_okunmamis = (int) $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->prefix}rb_ozel_mesaj WHERE alici_id = %d AND ust_id = 0 AND tarih > DATE_SUB(NOW(), INTERVAL 7 DAY)",
        $rb_me));
}
$rb_sekme = isset($_GET['sekme']) ? sanitize_text_field(wp_unslash($_GET['sekme'])) : '';
?>
    <!-- KOLLAR -->
    <div class="kollar">
      <main class="sol">
        <div class="yol" id="yol">İçindekiler › Profil</div>

        <section class="sayfa" id="sayfa-profil">
          <div class="sekmeler">
            <button type="button" class="<?php echo $rb_sekme === 'duzenle' ? 'secili' : ''; ?>" data-ptab="pt-duzenle">Profili düzenle</button>
            <button type="button" class="<?php echo $rb_sekme === 'arkadas' ? 'secili' : ''; ?>" data-ptab="pt-arkadas">Arkadaşlar</button>
            <button type="button" class="<?php echo $rb_sekme === 'engel' ? 'secili' : ''; ?>" data-ptab="pt-engel">Engellediklerim</button>
            <button type="button" class="<?php echo $rb_sekme === 'odalar' ? 'secili' : ''; ?>" data-ptab="pt-odalar">Odalara sahip</button>
          </div>

          <?php if (!$rb_me) : ?>
            <p style="padding:12px 4px;font-size:14px">Profili görmek için <a href="<?php echo esc_url(add_query_arg('don', urlencode(get_permalink()), rb_sayfa_url('giris'))); ?>">giriş yap</a>.</p>
          <?php else : ?>

          <div class="ptab<?php echo $rb_sekme === 'duzenle' ? ' acik' : ''; ?>" id="pt-duzenle">
            <?php $rb_detay = rb_profil_detay($rb_me); ?>
            <div class="onizleme-kart" id="profilOnizleme">
              <small>Önizleme: profilin başkalarına böyle görünür</small>
              <div class="onizleme-ust"><?php echo rb_avatar_img($rb_me, 72); ?><div><b data-o="gorunen_ad"><?php echo esc_html($rb_uye->display_name); ?></b><span>@<i data-o="kadi"><?php echo esc_html($rb_uye->user_login); ?></i></span></div></div>
              <p data-o="hakkinda"><?php echo esc_html($rb_detay['hakkinda']); ?></p>
              <div class="onizleme-alt"><span data-o="sehir"><?php echo esc_html($rb_detay['sehir']); ?></span><span data-o="meslek"><?php echo esc_html($rb_detay['meslek']); ?></span><span data-o="web"><?php echo esc_html($rb_detay['web']); ?></span></div>
            </div>
            <form data-islem="profil" class="iletisim-form" id="profilForm">
              <label>Görünen ad<input type="text" name="gorunen_ad" maxlength="30" value="<?php echo esc_attr($rb_uye->display_name); ?>"></label>
              <label>Hakkında <small data-sayac></small><textarea name="hakkinda" maxlength="300" rows="3"><?php echo esc_textarea($rb_detay['hakkinda']); ?></textarea></label>
              <label>Doğum tarihi<input type="date" name="dogum" value="<?php echo esc_attr($rb_detay['dogum']); ?>"></label>
              <?php if ($rb_detay['dogum']) : ?><small style="color:var(--soluk);font-size:12px">Yaşın: <?php echo (int) $rb_detay['yas']; ?> · Burcun: <?php echo esc_html($rb_detay['burc']); ?></small><?php endif; ?>
              <label>Şehir<input type="text" name="sehir" maxlength="60" value="<?php echo esc_attr($rb_detay['sehir']); ?>"></label>
              <label>Meslek / uğraş<input type="text" name="meslek" maxlength="60" value="<?php echo esc_attr($rb_detay['meslek']); ?>"></label>
              <label>Web siten<input type="url" name="web" placeholder="https://" value="<?php echo esc_attr($rb_detay['web']); ?>"></label>
              <div class="dugmeler" style="justify-content:flex-start"><button class="dugme" type="submit">Kaydet</button></div>
            </form>
            <?php $rb_otp_hesap = get_user_meta($rb_me, 'rb_yontem', true) === 'otp'; ?>
            <form class="iletisim-form" id="kadiForm" style="margin-top:12px">
              <label>Kullanıcı adı (küçük harf, 30 günde bir değişir)<input type="text" name="kadi" value="<?php echo esc_attr($rb_uye->user_login); ?>" minlength="3" maxlength="20" autocapitalize="none" autocomplete="off" spellcheck="false" required></label>
              <label><?php echo $rb_otp_hesap ? 'Doğrulama uygulamasındaki 6 haneli kod' : 'Şifren'; ?><input type="<?php echo $rb_otp_hesap ? 'text' : 'password'; ?>" name="sifre" autocomplete="<?php echo $rb_otp_hesap ? 'one-time-code' : 'current-password'; ?>" required></label>
              <div class="dugmeler" style="justify-content:flex-start"><button class="dugme" type="submit">Kullanıcı adını değiştir</button></div>
            </form>
            <form class="iletisim-form" id="avatarForm" enctype="multipart/form-data" style="margin-top:12px">
              <input type="file" id="avatarDosya" name="rb_avatar_dosya" accept="image/*" aria-label="Profil fotoğrafı">
              <small style="color:var(--soluk);font-size:12px">Fotoğraf küçük kare alanda kırpılır; yakınlaştırıp konumunu ayarlayabilirsin. Büyük dosyalar küçültülerek kaydedilir.</small>
              <div id="avatarKirpma" hidden>
                <div class="avatar-kutu" id="avatarKutu">
                  <img id="avatarOnizleme" alt="">
                </div>
                <label style="font-size:13px">Yakınlaştırma <input type="range" id="avatarZoom" min="1" max="2.5" step="0.01" value="1"></label>
                <div class="dugmeler" style="justify-content:flex-start">
                  <button class="dugme" type="button" id="avatarKaydet">Kırp ve kaydet</button>
                  <button class="dugme" type="button" id="avatarVazgec">Vazgeç</button>
                </div>
              </div>
            </form>
          </div>

          <div class="ptab<?php echo $rb_sekme !== 'duzenle' && $rb_sekme !== 'arkadas' && $rb_sekme !== 'engel' && $rb_sekme !== 'odalar' ? ' acik' : ''; ?>" id="pt-profil">
            <div class="yazar-bar">
              <div class="yazar-foto"><?php echo rb_avatar_img($rb_me, 72); ?><span class="nokta<?php echo rb_cevrimici($rb_me) ? '' : ' cevrimdisi'; ?>"></span></div>
              <div class="yazar-orta">
                <div class="ad"><?php echo rb_seviye_etiket($rb_me); ?> <?php echo esc_html($rb_uye->display_name); ?> <?php echo rb_rutbe($rb_me); ?></div>
                <div class="alt"><span><?php echo esc_html($rb_uye->user_login); ?></span><span>Katılma: <?php echo esc_html(rb_tarih($rb_uye->user_registered)); ?></span></div>
                <?php $rb_detay2 = rb_profil_detay($rb_me); ?>
                <div class="hakkinda"><?php echo esc_html($rb_detay2['hakkinda']); ?></div>
                <?php if ($rb_detay2['dogum'] || $rb_detay2['sehir'] || $rb_detay2['meslek'] || $rb_detay2['web']) : ?>
                <div class="alt">
                  <?php if ($rb_detay2['dogum']) : ?><span>Yaş <?php echo (int) $rb_detay2['yas']; ?> · <?php echo esc_html($rb_detay2['burc']); ?></span><?php endif; ?>
                  <?php if ($rb_detay2['sehir']) : ?><span><?php echo esc_html($rb_detay2['sehir']); ?></span><?php endif; ?>
                  <?php if ($rb_detay2['meslek']) : ?><span><?php echo esc_html($rb_detay2['meslek']); ?></span><?php endif; ?>
                  <?php if ($rb_detay2['web']) : ?><span><a href="<?php echo esc_url($rb_detay2['web']); ?>" target="_blank" rel="noopener">Web sitesi</a></span><?php endif; ?>
                </div>
                <?php endif; ?>
              </div>
              <div></div>
            </div>
            <button class="ikon" type="button" id="duzenleBtn">Profili düzenle</button>

            <div class="ozellik-listesi">
              <div class="ozellik-kutu">
                <h3>Profil tanıtımı</h3>
                <div class="ozellik-satir"><div>Kısa tanıtım<small>Profilinde görünen kısa açıklama</small></div><div class="dugmeler"><button class="dugme" type="button" data-ptac="pt-duzenle">Düzenle</button></div></div>
                <div class="ozellik-satir"><div>Profil fotoğrafı<small>Kare profil fotoğrafın</small></div><div class="dugmeler"><button class="dugme" type="button" data-ptac="pt-duzenle">Değiştir</button></div></div>
              </div>

              <div class="ozellik-kutu">
                <h3>Mesajlar <?php if ($rb_okunmamis) : ?><span class="sayac"><?php echo (int) $rb_okunmamis; ?> okunmamış</span><?php endif; ?></h3>
                <div class="ozellik-satir"><div>Gelen kutusu<small><a href="<?php echo esc_url(rb_sayfa_url('mesajlar')); ?>">Özel mesajlarını aç</a></small></div><div class="dugmeler"><a class="dugme" href="<?php echo esc_url(rb_sayfa_url('mesajlar')); ?>">Aç</a></div></div>
                <div class="ozellik-satir"><div>Sohbet<small>Genel sohbete git</small></div><div class="dugmeler"><a class="dugme" href="<?php echo esc_url(rb_sayfa_url('sohbet')); ?>">Aç</a></div></div>
              </div>

              <div class="ozellik-kutu">
                <h3>Üyeler</h3>
                <div class="ozellik-satir"><div>Aktif üyeler<small>Şu an çevrimiçi olan üyeler</small></div><div class="dugmeler"><a class="dugme" href="<?php echo esc_url(rb_sayfa_url('sohbet')); ?>">Listele</a></div></div>
                <div class="ozellik-satir"><div>Yeni üyeler<small>Son 7 günde katılanlar</small></div><div class="dugmeler"><button class="dugme" type="button" data-yeni-uyeler>Listele</button></div></div>
              </div>

              <div class="ozellik-kutu">
                <h3>Sohbet</h3>
                <div class="ozellik-satir"><div>Sohbete erişim isteği<small>Sohbet yalnızca onaylı üyelere açıktır</small></div><div class="dugmeler"><a class="dugme" href="<?php echo esc_url(rb_sayfa_url('sohbet')); ?>">İstek gönder</a></div></div>
                <div class="ozellik-satir"><div>Sohbet kullanım şartları<small>Sohbetin kuralları ve gizlilik metni</small></div><div class="dugmeler"><a class="dugme" href="<?php echo esc_url(rb_sayfa_url('hakkinda')); ?>">Oku</a></div></div>
              </div>

              <div class="ozellik-kutu">
                <h3>Yazılar</h3>
                <div class="ozellik-satir"><div>Rastgele konu<small>Rastgele bir yazıya git</small></div><div class="dugmeler"><a class="dugme" href="<?php echo esc_url(add_query_arg('rb_rastgele', 1, home_url('/'))); ?>">Aç</a></div></div>
                <div class="ozellik-satir"><div>Yazı arama<small>Başlık ve içerikte ara</small></div><div class="dugmeler"><button class="dugme" type="button" onclick="document.querySelector('.arama input').focus()">Ara</button></div></div>
                <div class="ozellik-satir"><div>Yorum beğenisi<small>Yorumları beğen, en beğenilenleri sırala</small></div><div class="dugmeler"><a class="dugme" href="<?php echo esc_url(home_url('/')); ?>">Sırala</a></div></div>
              </div>

              <div class="ozellik-kutu">
                <h3>Şikayet ve bildirim</h3>
                <div class="ozellik-satir"><div>Mesaj şikayeti<small>Uygunsuz mesajı yetkililere bildir</small></div><div class="dugmeler"><a class="dugme" href="<?php echo esc_url(rb_sayfa_url('bildirim')); ?>">Şikayet et</a></div></div>
                <div class="ozellik-satir"><div>Bildirimler<small>Yanıt, arkadaşlık ve mesaj bildirimleri</small></div><div class="dugmeler"><a class="dugme" href="<?php echo esc_url(rb_sayfa_url('bildirim')); ?>">Aç</a></div></div>
                <div class="ozellik-satir"><div>Hareket kaydı<small>Hesabınla ilgili işlemler</small></div><div class="dugmeler"><button class="dugme" type="button" data-hareket>Listele</button></div></div>
              </div>

              <div class="ozellik-kutu">
                <h3>Platformlar ve bağlantılar</h3>
                <div class="ozellik-satir"><div>Dış bağlantı işareti<small>Dış sitelere giden bağlantılarda ↗ gösterilir</small></div><div class="dugmeler"><a class="dugme" href="https://example.com" target="_blank" rel="noopener">Örnek ↗</a></div></div>
                <div class="ozellik-satir"><div>Giriş, kayıt ve parola ekranı<small>Ziyaretçilerin gördüğü ekran</small></div><div class="dugmeler"><a class="dugme" href="<?php echo esc_url(rb_sayfa_url('giris')); ?>">Gör</a></div></div>
              </div>

              <div class="ozellik-kutu">
                <h3>Videolar ve canlı yayın</h3>
                <div class="ozellik-satir"><div>Videolar<small>YouTube kanalındaki videolar</small></div><div class="dugmeler"><a class="dugme" href="<?php echo esc_url(rb_sayfa_url('youtube')); ?>">Aç</a></div></div>
                <div class="ozellik-satir"><div>Diğer videolar<small>Aynı kanaldan önerilen videolar</small></div><div class="dugmeler"><a class="dugme" href="<?php echo esc_url(rb_sayfa_url('canli')); ?>">Aç</a></div></div>
                <div class="ozellik-satir"><div>Canlı yayın<small><?php $rb_cd = function_exists('rb_canli_durum') ? rb_canli_durum() : array('canli' => false); echo !empty($rb_cd['canli']) ? 'Şu an canlı yayındayım' : 'Yayın bitti / şu an canlı yok'; ?></small></div><div class="dugmeler"><a class="dugme" href="<?php echo esc_url(rb_sayfa_url('canli')); ?>">Aç</a></div></div>
                <div class="ozellik-satir"><div>YouTube sohbeti<small>Canlı yayın sohbeti</small></div><div class="dugmeler"><a class="dugme" href="<?php echo esc_url(rb_sayfa_url('canli')); ?>">Aç</a></div></div>
                <div class="ozellik-satir"><div>Canlı yayın bildirimi<small>Yayın başlayınca bildirim al</small></div><div class="dugmeler"><button class="dugme" type="button" data-yayin-bildirimi><?php echo get_user_meta($rb_me, 'rb_canli_bildirim', true) === '0' ? 'Kapalı' : 'Açık ✓'; ?></button></div></div>
                <div class="ozellik-satir"><div>Abone ol<small>YouTube kanalına abone ol</small></div><div class="dugmeler"><a class="dugme" href="<?php echo esc_url(function_exists('rb_yt_kanal_url') ? rb_yt_kanal_url() : get_theme_mod('rb_platform_youtube', '#')); ?>?sub_confirmation=1" target="_blank" rel="noopener">Abone ol</a></div></div>
              </div>

              <div class="ozellik-kutu">
                <h3>Yazı listeleri</h3>
                <div class="ozellik-satir"><div>En yeni<small>Son eklenen yazılar</small></div><div class="dugmeler"><a class="dugme" href="<?php echo esc_url(home_url('/')); ?>">Aç</a></div></div>
                <div class="ozellik-satir"><div>Popüler<small>En çok okunan yazılar</small></div><div class="dugmeler"><a class="dugme" href="<?php echo esc_url(home_url('/')); ?>">Aç</a></div></div>
                <div class="ozellik-satir"><div>En beğenilen<small>En çok beğeni alan yazılar</small></div><div class="dugmeler"><a class="dugme" href="<?php echo esc_url(home_url('/')); ?>">Aç</a></div></div>
                <div class="ozellik-satir"><div>Son 7 gün<small>Son bir haftanın yazıları</small></div><div class="dugmeler"><a class="dugme" href="<?php echo esc_url(home_url('/')); ?>">Aç</a></div></div>
                <div class="ozellik-satir"><div>Sıradaki yazılar<small>Yazı sayfasının altında önerilenler</small></div><div class="dugmeler"><a class="dugme" href="<?php echo esc_url(home_url('/')); ?>">Aç</a></div></div>
                <div class="ozellik-satir"><div>Sayfalar<small>Önceki ve sonraki sayfa geçişi</small></div><div class="dugmeler"><a class="dugme" href="<?php echo esc_url(home_url('/')); ?>">Önceki</a><a class="dugme" href="<?php echo esc_url(home_url('/')); ?>">Sonraki</a></div></div>
              </div>

              <div class="ozellik-kutu">
                <h3>Sohbet ek bilgiler</h3>
                <div class="ozellik-satir"><div>Sohbete katıl<small>Sohbete katılmak için giriş yap</small></div><div class="dugmeler"><a class="dugme" href="<?php echo esc_url(rb_sayfa_url('sohbet')); ?>">Katıl</a></div></div>
                <div class="ozellik-satir"><div>Sohbet gizliliği<small>Sohbet gizlilik metni</small></div><div class="dugmeler"><a class="dugme" href="<?php echo esc_url(rb_sayfa_url('hakkinda')); ?>">Oku</a></div></div>
                <div class="ozellik-satir"><div>Topluluk kuralları<small>Sohbet ve site kuralları</small></div><div class="dugmeler"><a class="dugme" href="<?php echo esc_url(rb_sayfa_url('hakkinda')); ?>">Oku</a></div></div>
                <div class="ozellik-satir"><div>Kullanım şartları<small>Sitenin kullanım şartları</small></div><div class="dugmeler"><a class="dugme" href="<?php echo esc_url(rb_sayfa_url('kullanim-sartlari')); ?>">Oku</a></div></div>
                <div class="ozellik-satir"><div>Sohbet erişimi kapalı<small>Erişim yoksa bu uyarı görünür</small></div><div class="dugmeler"><a class="dugme" href="<?php echo esc_url(rb_sayfa_url('sohbet')); ?>">İste</a></div></div>
              </div>


              <div class="ozellik-kutu">
                <h3>Hesap ek işlemler</h3>
                <div class="ozellik-satir"><div>Hesap bilgilerim<small>Kişisel bilgilerini gör</small></div><div class="dugmeler"><a class="dugme" href="<?php echo esc_url(admin_url('profile.php')); ?>">Aç</a></div></div>
                <div class="ozellik-satir"><div>Hesap değiştir<small>Başka hesapla giriş yap</small></div><div class="dugmeler"><a class="dugme" href="<?php echo esc_url(wp_logout_url(rb_sayfa_url('giris'))); ?>">Başka hesapla gir</a></div></div>
                <div class="ozellik-satir"><div>Çıkış<small>Oturumu kapat / hesap değiştir</small></div><div class="dugmeler"><a class="dugme" href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>">Çıkış yap</a></div></div>
                <div class="ozellik-satir"><div>Destek ol<small>Siteyi destekleme bağlantısı</small></div><div class="dugmeler"><a class="dugme" href="<?php echo esc_url(rb_sayfa_url('destekle')); ?>">Destek ol</a></div></div>
                <div class="ozellik-satir"><div>Web sitesi<small>Ana siteye git</small></div><div class="dugmeler"><a class="dugme" href="<?php echo esc_url(home_url('/')); ?>">Git</a></div></div>
              </div>
            </div>
          </div>

          <div class="ptab<?php echo $rb_sekme === 'arkadas' ? ' acik' : ''; ?>" id="pt-arkadas">
              <?php
                $rb_davet_url = function_exists('rb_davet_url') ? rb_davet_url($rb_me) : home_url('/');
                $rb_davet_edenler = function_exists('rb_davet_ettiklerim') ? rb_davet_ettiklerim($rb_me) : array();
              ?>
              <div class="ozellik-kutu">
                <h3>Referans / Davet <span class="sayac"><?php echo count($rb_davet_edenler); ?> davet</span></h3>
                <div class="ozellik-satir"><div>Davet bağlantın<small>Bu bağlantıyla üye olanlar sana yazılır, arkadaşlık isteği de gider</small></div></div>
                <div class="ozellik-satir davet-kutu" style="border-top:0">
                  <input type="text" id="davetLink" readonly value="<?php echo esc_url($rb_davet_url); ?>" aria-label="Davet bağlantın">
                  <div class="dugmeler"><button class="dugme" type="button" data-davet-kopyala>Kopyala</button><button class="dugme" type="button" data-paylas="<?php echo esc_url($rb_davet_url); ?>">Paylaş</button></div>
                </div>
                <?php if ($rb_davet_edenler) : foreach ($rb_davet_edenler as $rb_du) : ?>
                <div class="ozellik-satir"><div><?php echo esc_html($rb_du->display_name); ?><small><?php echo esc_html(rb_tarih($rb_du->user_registered)); ?> katıldı</small></div><div class="dugmeler"><a class="dugme" href="<?php echo esc_url(rb_mesaj_url($rb_du->ID)); ?>">Mesaj gönder</a></div></div>
                <?php endforeach; else : ?>
                <div class="ozellik-satir"><div>Henüz davetinle gelen yok<small>Bağlantını paylaşarak arkadaşlarını davet et</small></div></div>
                <?php endif; ?>
              </div>
            <div class="ozellik-kutu">
              <h3>Arkadaşlar <span class="sayac"><?php echo count($rb_arkadaslar); ?></span></h3>
              <form class="iletisim-form" id="arkadasEkleForm" style="margin-bottom:12px">
                <input type="text" name="kullanici" id="arkadasAraInput" placeholder="Kullanıcı adı ile arkadaş ekle (örn. rbarut33)" aria-label="Kullanıcı adı" required autocomplete="off">
                <div id="arkadasAraSonuc"></div>
                <div class="dugmeler" style="justify-content:flex-start"><button class="dugme" type="submit">Arkadaşlık isteği gönder</button></div>
              </form>
              <?php if (!$rb_arkadaslar) : ?>
                <div class="ozellik-satir"><div>Henüz arkadaşın yok<small>Kullanıcı adını yazarak ya da sohbetten arkadaşlık isteği gönder</small></div></div>
              <?php else : foreach ($rb_arkadaslar as $rb_aid) : $rb_a = get_userdata($rb_aid); if (!$rb_a) continue; ?>
                <div class="ozellik-satir"><div><?php echo esc_html($rb_a->display_name); ?><small><?php echo rb_nokta($rb_aid); ?> <?php echo rb_cevrimici($rb_aid) ? 'Çevrimiçi' : 'Çevrimdışı'; ?></small></div><div class="dugmeler"><a class="dugme" href="<?php echo esc_url(rb_mesaj_url($rb_aid)); ?>">Mesaj gönder</a><a class="dugme" href="<?php echo esc_url(rb_sayfa_url('sohbet')); ?>">Profil</a><button class="dugme" type="button" data-arkadas-islem="cikar" data-user-id="<?php echo (int) $rb_aid; ?>">Arkadaşlıktan çıkar</button></div></div>
              <?php endforeach; endif; ?>
            </div>
            <?php $rb_takip_liste = function_exists('rb_takip_ediyor_mu') ? array_map('intval', (array) get_user_meta($rb_me, 'rb_takip', true)) : array(); ?>
            <div class="ozellik-kutu">
              <h3>Takip ettiklerin <span class="sayac"><?php echo count($rb_takip_liste); ?></span></h3>
              <?php if (!$rb_takip_liste) : ?>
                <div class="ozellik-satir"><div>Henüz kimseyi takip etmiyorsun<small>Yazarları yazı sayfasından takip edebilirsin</small></div></div>
              <?php else : foreach ($rb_takip_liste as $rb_tid) : $rb_tu = get_userdata($rb_tid); if (!$rb_tu) continue; ?>
                <div class="ozellik-satir"><div><?php echo esc_html($rb_tu->display_name); ?><small><?php echo esc_html($rb_tu->user_login); ?></small></div><div class="dugmeler"><a class="dugme" href="<?php echo esc_url(rb_mesaj_url($rb_tid)); ?>">Mesaj gönder</a><button class="dugme" type="button" data-takip="<?php echo (int) $rb_tid; ?>">Takipten çık</button></div></div>
              <?php endforeach; endif; ?>
            </div>
            <?php $rb_tercihler = function_exists('rb_tercihler') ? rb_tercihler($rb_me) : array(); ?>
            <div class="ozellik-kutu">
              <h3>Gizlilik ve mesaj ayarları</h3>
              <form class="iletisim-form" id="tercihForm">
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
                <div class="dugmeler" style="justify-content:flex-start"><button class="dugme" type="submit">Ayarları kaydet</button></div>
              </form>
            </div>
          </div>

          <div class="ptab<?php echo $rb_sekme === 'odalar' ? ' acik' : ''; ?>" id="pt-odalar">
            <?php get_template_part('template-parts/odalar', null, array('uid' => $rb_me, 'yonet' => true)); ?>
          </div>

          <div class="ptab<?php echo $rb_sekme === 'engel' ? ' acik' : ''; ?>" id="pt-engel">
            <div class="ozellik-kutu">
              <h3>Engellediklerim</h3>
              <?php if (!$rb_engelliler) : ?>
                <div class="ozellik-satir"><div>Engellediğin üye yok<small>Engellediğin üyeler burada görünür</small></div></div>
              <?php else : foreach ($rb_engelliler as $rb_eid) : $rb_eu = get_userdata($rb_eid); if (!$rb_eu) continue; ?>
                <div class="ozellik-satir"><div><?php echo esc_html($rb_eu->display_name); ?><small>Engellediğin üye</small></div><div class="dugmeler"><button class="dugme" type="button" data-engel-islem="kaldir" data-user-id="<?php echo (int) $rb_eid; ?>">Engeli kaldır</button></div></div>
              <?php endforeach; endif; ?>
            </div>
          </div>

          <?php endif; ?>
        </section>
      </main>

      <?php get_template_part('template-parts/sag-menu'); ?>
    </div>
<?php get_footer(); ?>
