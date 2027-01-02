<?php
/**
 * Yazı sayfası: yazar çubuğu, başlık, içerik, beğeni/etiket/paylaş satırı,
 * önceki/sonraki yazı geçişi ve yorumlar (WordPress yorum sistemi).
 */
if (!defined('ABSPATH')) exit;
get_header();

$rb_yazar_id = (int) get_the_author_meta('ID');
$rb_yazar = $rb_yazar_id ? get_userdata($rb_yazar_id) : null;
$rb_yazar_ad = $rb_yazar ? $rb_yazar->display_name : get_the_author();
$rb_yazar_hakkinda = $rb_yazar_id ? (string) get_user_meta($rb_yazar_id, 'rb_hakkinda', true) : '';
// Sol: daha yeni yazı (get_next_post), sağ: daha eski yazı (get_previous_post)
$rb_onceki = get_next_post();
$rb_sonraki = get_previous_post();
$rb_begeni = (int) get_post_meta(get_the_ID(), '_rb_begeni_sayisi', true);
$rb_begenenler = (array) get_post_meta(get_the_ID(), '_rb_begenenler', true);
$rb_begendim = is_user_logged_in() && in_array(get_current_user_id(), $rb_begenenler, true);
$rb_kats = get_the_category();
?>
    <!-- KOLLAR -->
    <div class="kollar">
      <main class="sol">
        <div class="yol" id="yol">Ana sayfa › Yazı</div>

        <section class="sayfa" id="sayfa-yazi">
          <?php while (have_posts()) : the_post(); ?>
          <div class="yazar-bar">
            <div class="yazar-foto" data-profil-kart="<?php echo (int) $rb_yazar_id; ?>"><?php
              // Yazar fotoğrafı her durumda görünür: özel fotoğraf (Avatar/{kadi}.jpg)
              // yoksa rol bazlı varsayılan avatar; kırık dosyada onerror ile profil.png.
              echo rb_avatar_img($rb_yazar_id, 72);
            ?><span class="nokta<?php echo rb_cevrimici($rb_yazar_id) ? '' : ' cevrimdisi'; ?>" id="yaziNokta"></span></div>
            <div class="yazar-orta">
              <div class="ad"><?php echo rb_seviye_etiket($rb_yazar_id); ?> <button type="button" class="ad-dugme" data-profil-kart="<?php echo (int) $rb_yazar_id; ?>"><?php echo esc_html($rb_yazar_ad); ?></button> <?php echo rb_rutbe($rb_yazar_id); ?></div>
              <div class="alt"><span><?php echo esc_html(get_the_author_meta('user_login')); ?></span><span><?php echo esc_html(rb_tarih(get_the_date('c'))); ?></span><?php $rb_g = rb_goruntulenme(get_the_ID()); if ($rb_g) echo '<span>' . (int) $rb_g . ' görüntülenme</span>'; ?><span id="yaziDurum"><?php echo rb_cevrimici($rb_yazar_id) ? 'Aktif' : 'Aktif değil'; ?></span></div>
              <div class="hakkinda"><?php echo esc_html($rb_yazar_hakkinda); ?></div>
            </div>
            <div class="yazar-sag">
              <div class="boyut-dikey">
                <button type="button" id="buyut" aria-label="Yazıyı büyüt">A+</button>
                <button type="button" id="kucult" aria-label="Yazıyı küçült">A-</button>
              </div>
              <?php if (is_user_logged_in() && (int) get_current_user_id() !== $rb_yazar_id) : ?>
                <?php $rb_takip_var = function_exists('rb_takip_ediyor_mu') && rb_takip_ediyor_mu(get_current_user_id(), $rb_yazar_id); ?>
                <button class="ikon-yalin dugme-ikon<?php echo $rb_takip_var ? ' aktif' : ''; ?>" type="button" data-takip="<?php echo (int) $rb_yazar_id; ?>" aria-label="<?php echo $rb_takip_var ? 'Abonesin' : 'Abone ol'; ?>" title="<?php echo $rb_takip_var ? 'Abonesin ✓ — çıkmak için tıkla' : 'Abone ol'; ?>"><svg viewBox="0 0 24 24"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M13.7 21a2 2 0 0 1-3.4 0"/></svg></button>
              <?php endif; ?>
            </div>
            <a class="bagis-kare" aria-label="Bağış" title="Bağış" href="<?php echo esc_url(get_theme_mod('rb_bagis_baglanti', rb_sayfa_url('destekle'))); ?>"><?php get_template_part('template-parts/bagis-simge'); ?></a>
          </div>

          <div class="yazi-baslik">
            <h1><?php the_title(); ?></h1>
          </div>

          <?php if (has_post_thumbnail()) : ?>
          <div class="one-cikan"><?php if (function_exists('rb_veri_tasarruf_acik') && rb_veri_tasarruf_acik()) : echo rb_gorsel_yer_tutucu((string) get_the_post_thumbnail_url(null, 'large'), get_the_title(), 'kapak-gorsel'); else : the_post_thumbnail('large', array('alt' => esc_attr(get_the_title()), 'loading' => 'eager')); endif; ?></div>
          <?php endif; ?>

          <div class="icerik" id="icerik">
            <?php the_content(); ?>
          </div>
          <div class="yazi-son">
            <div class="altsatir">
              <button class="ikon-yalin" type="button" id="begenBtn" aria-pressed="<?php echo $rb_begendim ? 'true' : 'false'; ?>" aria-label="Beğen" title="Beğen" data-post-id="<?php echo (int) get_the_ID(); ?>"><svg viewBox="0 0 24 24"><path d="M7 10v11H3V10zM7 10l4-7a2 2 0 0 1 2 2v4h6.5a2 2 0 0 1 2 2.3l-1.3 7A2 2 0 0 1 18.2 21H7"/></svg><b id="begenSayi"><?php echo (int) $rb_begeni; ?></b></button>
              <div class="etiketler"><?php $rb_etiketler = get_the_tags(); if ($rb_etiketler) : foreach ($rb_etiketler as $rb_e) : ?><span><a href="<?php echo esc_url(get_tag_link($rb_e->term_id)); ?>"><?php echo esc_html($rb_e->name); ?></a></span><?php endforeach; endif; ?></div>
              <button class="ikon-yalin" type="button" aria-label="Arkadaşına gönder" title="Arkadaşına gönder" data-konu-paylas data-baslik="<?php echo esc_attr(get_the_title()); ?>" data-url="<?php echo esc_url(get_permalink()); ?>" data-resim="<?php echo esc_url((string) get_the_post_thumbnail_url(null, 'thumbnail')); ?>" data-ozet="<?php echo esc_attr(wp_trim_words(get_the_excerpt(), 16)); ?>"><svg viewBox="0 0 24 24"><path d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z"/></svg></button>
              <button class="ikon-yalin" type="button" aria-label="Paylaş" title="Paylaş" data-paylas="<?php echo esc_url(get_permalink()); ?>"><svg viewBox="0 0 24 24"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="M8.6 13.5l6.8 4M15.4 6.5l-6.8 4"/></svg></button>
            </div>
            <nav class="gecis">
              <?php if ($rb_onceki) : ?>
                <a class="yan sol" href="<?php echo esc_url(get_permalink($rb_onceki)); ?>"><svg class="ok" viewBox="0 0 24 24"><path d="M15 6l-6 6 6 6"/></svg><span><b><?php echo esc_html(get_the_title($rb_onceki)); ?></b></span></a>
              <?php else : ?>
                <span class="yan sol bos"></span>
              <?php endif; ?>
              <a class="orta" href="<?php echo esc_url(home_url('/')); ?>" aria-label="İçindekiler" title="İçindekiler"><svg viewBox="0 0 24 24"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg></a>
              <?php if ($rb_sonraki) : ?>
                <a class="yan ileri" href="<?php echo esc_url(get_permalink($rb_sonraki)); ?>"><span><b><?php echo esc_html(get_the_title($rb_sonraki)); ?></b></span><svg class="ok" viewBox="0 0 24 24"><path d="M9 6l6 6-6 6"/></svg></a>
              <?php else : ?>
                <span class="yan ileri bos"></span>
              <?php endif; ?>
            </nav>

            <div class="yorumlar" id="yorumlar">
              <h3>Yorumlar</h3>

              <div id="yorumListe">
              <?php
              $rb_yorumlar = get_comments(array(
                  'post_id' => get_the_ID(),
                  'status'  => 'approve',
                  'order'   => 'ASC',
                  'type'    => 'comment',
              ));
              $rb_ust = array_filter($rb_yorumlar, function ($y) { return (int) $y->comment_parent === 0; });
              if (!$rb_yorumlar) {
                  echo '<p class="yorum-bos">' . (is_user_logged_in() ? 'Bu yazıya henüz yorum yok. İlk yorumu sen yaz!' : 'Bu yazıya henüz yorum yok. Giriş yapıp ilk yorumu sen yaz.') . '</p>';
              }
              foreach ($rb_ust as $rb_yorum) :
                  $rb_yanitlar = array_filter($rb_yorumlar, function ($y) use ($rb_yorum) { return (int) $y->comment_parent === (int) $rb_yorum->comment_ID; });
              ?>
                <div class="yorum<?php echo (is_user_logged_in() && (int) $rb_yorum->user_id === get_current_user_id()) ? ' benim' : ''; ?>" data-comment-id="<?php echo (int) $rb_yorum->comment_ID; ?>">
                  <?php echo rb_foto((int) $rb_yorum->user_id, 44); ?>
                  <div class="yorum-govde">
                    <div class="yorum-bas">
                      <div class="kim"><b<?php echo $rb_yorum->user_id ? ' data-profil-kart="' . (int) $rb_yorum->user_id . '"' : ''; ?>><?php echo esc_html($rb_yorum->comment_author); ?></b><span class="kadi"><?php echo esc_html(rb_kadi($rb_yorum->user_id)); ?> · <?php echo esc_html(rb_saat($rb_yorum->comment_date)); ?><?php if (is_user_logged_in() && (int) $rb_yorum->user_id === get_current_user_id()) : ?> <span class="tik" title="Yayınlandı">✓✓</span><?php endif; ?></span></div>
                      <div class="yorum-eylem">
                        <button type="button" data-y="yanit" aria-label="Yanıtla" title="Yanıtla"><svg viewBox="0 0 24 24"><path d="M9 14L4 9l5-5M4 9h10a6 6 0 0 1 6 6v5"/></svg></button>
                        <button type="button" data-y="begen" aria-label="Beğen" title="Beğen" data-comment-id="<?php echo (int) $rb_yorum->comment_ID; ?>"><svg viewBox="0 0 24 24"><path d="M7 11v9H4v-9zM7 11l4-8c2 0 3 1 3 3l-1 4h6c1 0 2 1 2 2l-2 7c0 1-1 1-2 1H7"/></svg><span><?php echo (int) get_comment_meta($rb_yorum->comment_ID, '_rb_begeni_sayisi', true); ?></span></button>
                        <?php if (is_user_logged_in() && (int) $rb_yorum->user_id === get_current_user_id()) : ?>
                          <button type="button" data-y="duzenle" aria-label="Düzenle" title="Düzenle"><svg viewBox="0 0 24 24"><path d="M4 20h4L19 9l-4-4L4 16z"/></svg></button>
                          <button type="button" data-y="sil" aria-label="Sil" title="Sil"><svg viewBox="0 0 24 24"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/></svg></button>
                        <?php else : ?>
                          <button type="button" data-y="sikayet" aria-label="Bildir / şikayet et" title="Bildir / şikayet et"><svg viewBox="0 0 24 24"><path d="M5 21V4h13l-3 4 3 4H5"/></svg></button>
                        <?php endif; ?>
                      </div>
                    </div>
                    <div class="yorum-balon"><p><?php echo rb_metin_html($rb_yorum->comment_content); ?></p></div>
                  </div>
                </div>
                <?php if ($rb_yanitlar) : ?>
                <div class="yanitlar">
                  <?php foreach ($rb_yanitlar as $rb_yanit) : ?>
                  <div class="yorum" data-comment-id="<?php echo (int) $rb_yanit->comment_ID; ?>">
                    <?php echo rb_foto((int) $rb_yanit->user_id, 44); ?>
                    <div class="yorum-govde">
                      <div class="yorum-bas">
                        <div class="kim"><b<?php echo $rb_yanit->user_id ? ' data-profil-kart="' . (int) $rb_yanit->user_id . '"' : ''; ?>><?php echo esc_html($rb_yanit->comment_author); ?></b><span class="kadi"><?php echo esc_html(rb_kadi($rb_yanit->user_id)); ?> · <?php echo esc_html(rb_saat($rb_yanit->comment_date)); ?><?php if (is_user_logged_in() && (int) $rb_yanit->user_id === get_current_user_id()) : ?> <span class="tik" title="Yayınlandı">✓✓</span><?php endif; ?></span></div>
                        <div class="yorum-eylem">
                          <button type="button" data-y="begen" aria-label="Beğen" title="Beğen" data-comment-id="<?php echo (int) $rb_yanit->comment_ID; ?>"><svg viewBox="0 0 24 24"><path d="M7 11v9H4v-9zM7 11l4-8c2 0 3 1 3 3l-1 4h6c1 0 2 1 2 2l-2 7c0 1-1 1-2 1H7"/></svg><span><?php echo (int) get_comment_meta($rb_yanit->comment_ID, '_rb_begeni_sayisi', true); ?></span></button>
                          <button type="button" data-y="sikayet" aria-label="Bildir / şikayet et" title="Bildir / şikayet et"><svg viewBox="0 0 24 24"><path d="M5 21V4h13l-3 4 3 4H5"/></svg></button>
                        </div>
                      </div>
                      <div class="yorum-balon"><p><?php echo rb_metin_html($rb_yanit->comment_content); ?></p></div>
                    </div>
                  </div>
                  <?php endforeach; ?>
                </div>
                <?php endif; ?>
              <?php endforeach; ?>
              </div>

              <?php if (is_user_logged_in()) : ?>
                <form class="yorum-yaz" id="yorumForm" method="post" action="<?php echo esc_url(site_url('/wp-comments-post.php')); ?>">
                  <?php echo rb_foto(get_current_user_id(), 36); ?>
                  <div class="yorum-balon">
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
                    <textarea name="comment" rows="2" placeholder="Yorum yap" aria-label="Yorum yap" required></textarea>
                    <button type="submit" aria-label="Gönder" title="Gönder"><svg viewBox="0 0 24 24"><path d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z"/></svg></button>
                  </div>
                  <?php wp_nonce_field('comment'); ?>
                  <input type="hidden" name="comment_post_ID" value="<?php echo (int) get_the_ID(); ?>">
                  <input type="hidden" name="comment_parent" id="comment_parent" value="0">
                </form>
              <?php else : ?>
                <div class="yorum-yaz yorum-kilit">
                  <div class="yorum-balon"><textarea rows="2" placeholder="Yorum yazmak için giriş yap" aria-label="Yorum yazmak için giriş yap" readonly data-uye-ac="giris"></textarea></div>
                </div>
                <?php if (comments_open()) : ?>
                <form class="misafir-kutu" id="misafirForm" method="post" action="<?php echo esc_url(site_url('/wp-comments-post.php')); ?>" novalidate>
                  <b>Sohbete sen de katıl</b>
                  <span>Üye olmadan yorum yazabilirsin.<?php echo rb_misafir_onay_modu() ? ' Yorumun yayımlanmadan önce incelenir.' : ''; ?></span>
                  <div class="abone-alan">
                    <input name="author" placeholder="Adın" aria-label="Adın" autocomplete="name" required>
                    <input name="email" type="email" placeholder="E-posta (yayımlanmaz)" aria-label="E-posta" autocomplete="email" required>
                  </div>
                  <div class="misafir-yorum">
                    <textarea name="comment" rows="3" placeholder="Yorumunu yaz" aria-label="Yorumunu yaz" required></textarea>
                    <button type="submit" class="ana" disabled>Gönder</button>
                  </div>
                  <label class="misafir-onay"><input type="checkbox" name="abone" value="1" checked> Bu yoruma gelen yanıtları e-postayla bana bildir</label>
                  <p class="abone-not">E-postan yayımlanmaz. Yorumlarını ve yanıt bildirimlerini e-postana gelen yönetim bağlantısından kaldırabilirsin.</p>
                  <input type="hidden" name="comment_post_ID" value="<?php echo (int) get_the_ID(); ?>">
                  <input type="hidden" name="comment_parent" value="0">
                  <div class="abone-alt"><span id="misafirMesaj" role="status"></span></div>
                  <div class="abone-uye">Üye misin? <button type="button" data-uye-ac="giris">Giriş yap</button> · <button type="button" data-uye-ac="kayit">Kayıt ol</button></div>
                </form>
                <?php endif; ?>
              <?php endif; ?>
            </div>
          </div>
          <?php endwhile; ?>
        </section>
      </main>

      <?php get_template_part('template-parts/sag-menu'); ?>
    </div>
<?php get_footer(); ?>
