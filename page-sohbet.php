<?php
/**
 * Sohbet sayfası (slug: sohbet): odalar, üye listesi, mesaj alanı.
 * Mesajlar AJAX ile çekilir/gönderilir; ilk açılışta son mesajlar gömülür.
 * Template Name: Sohbet
 */
if (!defined('ABSPATH')) exit;
get_header();

global $wpdb;
$rb_odalar = rb_odalar();
$rb_ilk_oda = $rb_odalar ? (int) $rb_odalar[0]->id : 0;
// ?oda= ile dogrudan odaya gelinirse (profilldeki "Odaya gir" baglantisi) o oda secili acilir.
$rb_istenen_oda = isset($_GET['oda']) ? (int) $_GET['oda'] : 0;
$rb_oda_var = false;
foreach ($rb_odalar as $rb_o) { if ((int) $rb_o->id === $rb_istenen_oda) { $rb_oda_var = true; break; } }
if ($rb_oda_var) $rb_ilk_oda = $rb_istenen_oda;
$rb_mesajlar = $rb_ilk_oda ? rb_oda_mesajlari($rb_ilk_oda, 50) : array();
$rb_girisli = is_user_logged_in();
$rb_izinli = rb_sohbet_izinli();
$rb_susturma = $rb_girisli ? rb_susturma_kalan() : 0;
$rb_kullanicilar = get_users(array('number' => 200, 'orderby' => 'user_login', 'order' => 'ASC'));
$rb_cevrimici = array(); $rb_cevrimdisi = array();
foreach ($rb_kullanicilar as $rb_u) {
    if (rb_cevrimici($rb_u->ID)) $rb_cevrimici[] = $rb_u; else $rb_cevrimdisi[] = $rb_u;
}
?>
    <!-- KOLLAR -->
    <div class="kollar">
      <main class="sol">
        <div class="yol" id="yol">Sohbet</div>

        <section class="sayfa" id="sayfa-sohbet">
          <div class="sohbet">
            <div class="odalar">
              <button class="ikon uye-ac" type="button" id="uyeAc" aria-label="Üyeleri aç"><svg viewBox="0 0 24 24"><path d="M3 6h18M3 12h18M3 18h18"/></svg></button>
              <?php foreach ($rb_odalar as $rb_i => $rb_oda) : ?>
                <button class="oda<?php echo (int) $rb_oda->id === $rb_ilk_oda ? ' secili' : ''; ?>" type="button" data-oda-id="<?php echo (int) $rb_oda->id; ?>" data-sifreli="<?php echo (!empty($rb_oda->sifre)) ? '1' : '0'; ?>"><?php echo (!empty($rb_oda->sifre)) ? '🔒 ' : ''; ?><?php echo esc_html($rb_oda->ad); ?></button>
              <?php endforeach; ?>
              <?php if ($rb_izinli) : ?>
              <div class="odalarim">
                <h3>Odalarım</h3>
                <form class="oda-kur-form" id="odaKurForm">
                  <input type="text" name="ad" placeholder="Yeni oda adı" maxlength="30" required aria-label="Yeni oda adı">
                  <input type="text" name="duyuru" placeholder="Oda tanıtımı" maxlength="300" aria-label="Oda tanıtımı">
                  <input type="password" name="sifre" placeholder="Oda şifresi (boş = şifresiz)" maxlength="40" autocomplete="new-password" aria-label="Oda şifresi (isteğe bağlı)">
                  <button class="dugme" type="submit">+ Yeni oda aç</button>
                </form>
                <?php $rb_benim_odalar = rb_uye_odalari(get_current_user_id()); ?>
                <?php if (!$rb_benim_odalar) : ?>
                  <p class="oda-yok">Henüz oda kurmadın.</p>
                <?php else : foreach ($rb_benim_odalar as $rb_bo) : ?>
                  <div class="oda-sahip-satir" data-oda-id="<?php echo (int) $rb_bo->id; ?>">
                    <span class="oda-sahip-ad"><?php echo esc_html($rb_bo->ad); ?></span>
                    <button type="button" class="dugme" data-oda-duzenle="<?php echo (int) $rb_bo->id; ?>">Düzenle</button>
                    <button type="button" class="dugme" data-oda-sil2="<?php echo (int) $rb_bo->id; ?>">Sil</button>
                  </div>
                <?php endforeach; endif; ?>
              </div>
              <?php endif; ?>
              <?php if (rb_yetki_kontrol('asistan')) : ?>
              <div class="yetkili">
                <button type="button" data-oda-islem="ekle">Oda ekle</button>
                <button type="button" data-oda-islem="duzenle">Düzenle</button>
                <button type="button" data-oda-islem="sil">Sil</button>
              </div>
              <span class="yetkili-etiket">Oda yönetimi yalnızca yetkililere görünür</span>
              <?php endif; ?>
            </div>

            <div class="uyeler">
              <h3>Çevrimiçi</h3>
              <?php foreach ($rb_cevrimici as $rb_u) : $rb_r = rb_rol_bilgisi($rb_u->ID); ?>
              <div class="uye" data-user-id="<?php echo (int) $rb_u->ID; ?>" data-profil-kart="<?php echo (int) $rb_u->ID; ?>"><?php echo rb_foto($rb_u->ID, 28); ?><span class="seviye"><?php echo (int) rb_seviye($rb_u->ID); ?></span><span class="ad-metin"><?php echo esc_html($rb_u->display_name); ?></span><span class="rozet" title="<?php echo esc_attr($rb_r['ad']); ?>"><?php echo rb_rozet_svg($rb_r['simge']); ?></span></div>
              <?php endforeach; ?>
              <h3>Çevrimdışı</h3>
              <?php foreach ($rb_cevrimdisi as $rb_u) : $rb_r = rb_rol_bilgisi($rb_u->ID); ?>
              <div class="uye" data-user-id="<?php echo (int) $rb_u->ID; ?>" data-profil-kart="<?php echo (int) $rb_u->ID; ?>"><?php echo rb_foto($rb_u->ID, 28); ?><span class="seviye"><?php echo (int) rb_seviye($rb_u->ID); ?></span><span class="ad-metin"><?php echo esc_html($rb_u->display_name); ?></span><span class="rozet" title="<?php echo esc_attr($rb_r['ad']); ?>"><?php echo rb_rozet_svg($rb_r['simge']); ?></span></div>
              <?php endforeach; ?>
            </div>

            <div class="sohbet-kutu">
              <div class="sohbet-ust">
                <span class="sohbet-kisi" id="kisiAd"><?php $rb_secili = null; foreach ($rb_odalar as $rb_o) { if ((int) $rb_o->id === $rb_ilk_oda) { $rb_secili = $rb_o; break; } } echo $rb_secili ? esc_html($rb_secili->ad) : 'Genel sohbet'; ?></span>
                <span style="font-size:11px;color:var(--soluk)">Herkesin yazıştığı alan · Özel konuşma için Mesajlar</span>
                <button class="durum" type="button" id="durumBtn"><span class="nokta-kucuk" id="durumIc"></span><span id="durumYazi">Çevrimiçi</span></button>
              </div>

              <?php if (!$rb_girisli) : ?>
                <div class="mesajlar" style="padding:12px">
                  <p style="font-size:14px"><?php echo esc_html(get_theme_mod('rb_sohbet_erisim_metni', 'Sohbete katılmak için giriş yapman ve hesabının onaylanması gerekir.')); ?> <a href="<?php echo esc_url(add_query_arg('don', urlencode(get_permalink()), rb_sayfa_url('giris'))); ?>">Giriş yap</a></p>
                </div>
              <?php elseif (!$rb_izinli) : ?>
                <div class="mesajlar" style="padding:12px">
                  <p style="font-size:14px">Hesabın henüz onaylanmadı. Yönetici onayının ardından sohbete katılabilirsin.</p>
                </div>
              <?php else : ?>
                <div class="mesajlar" id="mesajListe">
                  <?php foreach ($rb_mesajlar as $rb_m) :
                      $rb_mu = get_userdata((int) $rb_m->user_id);
                      if (!$rb_mu) continue;
                      $rb_mr = rb_rol_bilgisi($rb_mu->ID);
                      $rb_benim = (int) $rb_mu->ID === get_current_user_id();
                  ?>
                  <div class="mesaj" data-msg-id="<?php echo (int) $rb_m->id; ?>" data-user-id="<?php echo (int) $rb_mu->ID; ?>">
                    <button class="gonderen" type="button"><?php echo rb_foto($rb_mu->ID, 24); ?><?php echo esc_html($rb_mu->display_name); ?></button>
                    <div class="balon">
                      <div class="ust"><?php echo rb_foto($rb_mu->ID, 40); ?><div><b data-profil-kart="<?php echo (int) $rb_mu->ID; ?>"><?php echo esc_html($rb_mu->display_name); ?> <span class="seviye"><?php echo (int) rb_seviye($rb_mu->ID); ?></span> <span class="rozet" title="<?php echo esc_attr($rb_mr['ad']); ?>"><?php echo rb_rozet_svg($rb_mr['simge']); ?></span></b><small><span class="nokta-kucuk<?php echo rb_cevrimici($rb_mu->ID) ? '' : ' cevrimdisi'; ?>"></span><?php echo rb_cevrimici($rb_mu->ID) ? 'Çevrimiçi' : 'Çevrimdışı'; ?></small><small>Katılma: <?php echo esc_html(rb_tarih($rb_mu->user_registered)); ?></small></div></div>
                      <div class="dugmeler"><button class="dugme" type="button" data-profil-kart="<?php echo (int) $rb_mu->ID; ?>">Profili gör</button><a class="dugme" href="<?php echo esc_url(rb_mesaj_url((int) $rb_mu->ID)); ?>">Mesaj gönder</a><button class="dugme" type="button" data-arkadas-islem="ekle" data-user-id="<?php echo (int) $rb_mu->ID; ?>">Arkadaş ekle</button><button class="dugme" type="button" data-sikayet="kullanici" data-id="<?php echo (int) $rb_mu->ID; ?>">Şikayet et</button></div>
                    </div>
                    <span class="zaman"><?php echo esc_html(rb_saat($rb_m->tarih)); ?></span>
                    <p><?php echo rb_metin_html($rb_m->metin); ?></p>
                    <div class="mesaj-islem">
                      <button type="button" aria-label="Yanıtla" title="Yanıtla" data-msg-islem="yanit" data-msg-id="<?php echo (int) $rb_m->id; ?>"><svg viewBox="0 0 24 24"><path d="M9 14l-5-5 5-5M4 9h10a6 6 0 0 1 6 6v3"/></svg></button>
                      <?php if ($rb_benim) : ?>
                      <button type="button" aria-label="Düzenle" title="Düzenle" data-msg-islem="duzenle" data-msg-id="<?php echo (int) $rb_m->id; ?>"><svg viewBox="0 0 24 24"><path d="M4 20h4L19 9l-4-4L4 16z"/></svg></button>
                      <button type="button" aria-label="Sil" title="Sil" data-msg-islem="sil" data-msg-id="<?php echo (int) $rb_m->id; ?>"><svg viewBox="0 0 24 24"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/></svg></button>
                      <?php endif; ?>
                      <button type="button" aria-label="Şikayet et" title="Şikayet et" data-sikayet="mesaj" data-id="<?php echo (int) $rb_m->id; ?>"><svg viewBox="0 0 24 24"><path d="M5 21V4h10l-2 4 2 4H5"/></svg></button>
                    </div>
                  </div>
                  <?php endforeach; ?>
                </div>

                <?php if ($rb_susturma) : ?>
                  <p style="padding:8px 12px;font-size:13px;color:var(--secili)">Susturuldun. Kalan süre: <?php echo (int) $rb_susturma; ?> dakika.</p>
                <?php endif; ?>

                <form class="giris" id="sohbetForm">
                  <div class="bicim" aria-label="Yazı biçimi">
                    <button type="button" aria-label="Kalın" title="Kalın" data-bicim="**"><b>B</b></button>
                    <button type="button" aria-label="İtalik" title="İtalik" data-bicim="*"><i>I</i></button>
                    <button type="button" aria-label="Üstü çizili" title="Üstü çizili" data-bicim="~~"><s>S</s></button>
                    <button type="button" aria-label="Kod" title="Kod" data-bicim="`"><svg viewBox="0 0 24 24"><path d="M8 7l-5 5 5 5M16 7l5 5-5 5"/></svg></button>
                    <button type="button" aria-label="Alıntı" title="Alıntı" data-bicim=">"><svg viewBox="0 0 24 24"><path d="M4 6h16M4 12h10M4 18h16"/></svg></button>
                    <button type="button" aria-label="Bağlantı" title="Bağlantı" data-bicim="link"><svg viewBox="0 0 24 24"><path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/></svg></button>
                    <button type="button" aria-label="Liste" title="Liste" data-bicim="-"><svg viewBox="0 0 24 24"><path d="M9 6h12M9 12h12M9 18h12M4 6h.01M4 12h.01M4 18h.01"/></svg></button>
                    <button type="button" aria-label="Resim" title="Resim" data-bicim="img"><svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-8 8"/></svg></button>
                    <button type="button" aria-label="Emoji" title="Emoji" data-bicim="emoji"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M8 14s1.5 2 4 2 4-2 4-4-2-4-4-2M9 9h.01M15 9h.01"/></svg></button>
                  </div>
                  <input type="text" id="sohbetInput" placeholder="Mesaj yaz" aria-label="Mesaj" enterkeyhint="send" autocomplete="off">
                  <button type="submit" aria-label="Gönder" title="Gönder"><svg viewBox="0 0 24 24"><path d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z"/></svg></button>
                </form>
              <?php endif; ?>
            </div>
          </div>
        </section>
      </main>

      <?php get_template_part('template-parts/sag-menu'); ?>
    </div>
<?php get_footer(); ?>
