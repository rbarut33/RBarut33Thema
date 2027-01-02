<?php
/**
 * Arşiv şablonu: kategori, etiket ve kullanıcı profili (yazar adresi).
 * Profil her zaman açıktır; yazısı olan üyelerin yazı başlıkları listelenir.
 */
if (!defined('ABSPATH')) exit;
get_header();

$rb_uid = is_author() ? (int) get_queried_object_id() : 0;
$rb_u = $rb_uid ? get_userdata($rb_uid) : null;
$rb_ben = (int) get_current_user_id();
?>
    <!-- KOLLAR -->
    <div class="kollar">
      <main class="sol">
        <div class="yol" id="yol"><?php echo $rb_u ? esc_html($rb_u->display_name) : the_archive_title('', ''); ?></div>

        <section class="sayfa" id="sayfa-ana">
        <?php if ($rb_u) :
            $rb_det = rb_profil_detay($rb_uid);
            $rb_arkadas = $rb_ben && in_array($rb_uid, rb_arkadaslar($rb_ben), true);
            $rb_istek = $rb_ben && in_array($rb_ben, array_map('intval', (array) get_user_meta($rb_uid, 'rb_arkadas_istekleri', true)), true);
            $rb_takip = $rb_ben && function_exists('rb_takip_ediyor_mu') && rb_takip_ediyor_mu($rb_ben, $rb_uid);
            $rb_sayi = (int) count_user_posts($rb_uid, 'post', true);
        ?>
          <div class="ozellik-kutu" id="profilKarti">
            <div class="yazar-bar">
              <div class="yazar-foto"><?php echo rb_avatar_img($rb_uid, 72); ?><span class="nokta<?php echo rb_cevrimici($rb_uid) ? '' : ' cevrimdisi'; ?>"></span></div>
              <div class="yazar-orta">
                <div class="ad"><?php echo rb_seviye_etiket($rb_uid); ?> <?php echo esc_html($rb_u->display_name); ?> <?php echo rb_rutbe($rb_uid); ?></div>
                <div class="alt"><span>@<?php echo esc_html($rb_u->user_login); ?></span><span><?php echo rb_cevrimici($rb_uid) ? 'Çevrimiçi' : 'Çevrimdışı'; ?></span><span>Katılma: <?php echo esc_html(rb_tarih($rb_u->user_registered)); ?></span></div>
              </div>
            </div>

            <?php if ($det_hk = $rb_det['hakkinda']) : ?><p style="font-size:14px;line-height:1.6;margin:10px 0 0"><?php echo esc_html($det_hk); ?></p><?php endif; ?>

            <div style="margin-top:10px">
              <?php if (!empty($rb_det['sehir'])) : ?><div class="ozellik-satir"><div>Şehir<small><?php echo esc_html($rb_det['sehir']); ?></small></div></div><?php endif; ?>
              <?php if (!empty($rb_det['meslek'])) : ?><div class="ozellik-satir"><div>Meslek / uğraş<small><?php echo esc_html($rb_det['meslek']); ?></small></div></div><?php endif; ?>
              <?php if (!empty($rb_det['web'])) : ?><div class="ozellik-satir"><div>Web<small><a href="<?php echo esc_url($rb_det['web']); ?>" rel="nofollow noopener" target="_blank"><?php echo esc_html($rb_det['web']); ?></a></small></div></div><?php endif; ?>
              <div class="ozellik-satir"><div>Yazı sayısı<small><?php echo (int) $rb_sayi; ?></small></div></div>
            </div>

            <div class="dugmeler" style="justify-content:flex-start;margin-top:10px">
              <?php if ($rb_ben === $rb_uid) : ?>
                <a class="dugme" href="<?php echo esc_url(rb_sayfa_url('profil')); ?>">Profilini düzenle</a>
              <?php elseif ($rb_ben) : ?>
                <?php if ($rb_arkadas) : ?><button class="dugme" type="button" data-arkadas-iptal="<?php echo (int) $rb_uid; ?>" data-onay="Bu kişiyi arkadaşlıktan çıkarmak istediğine emin misin?" title="Arkadaşlıktan çıkar">Arkadaşsınız ✓</button>
                <?php elseif ($rb_istek) : ?><button class="dugme" type="button" data-arkadas-iptal="<?php echo (int) $rb_uid; ?>" data-onay="Arkadaşlık isteğini geri çekmek istiyor musun?">İstek gönderildi · İptal et</button>
                <?php else : ?><button class="dugme" type="button" data-arkadas-islem="ekle" data-user-id="<?php echo (int) $rb_uid; ?>">Arkadaş ekle</button><?php endif; ?>
                <a class="dugme" href="<?php echo esc_url(rb_mesaj_url($rb_uid)); ?>">Mesaj gönder</a>
                <button class="dugme<?php echo $rb_takip ? ' aktif' : ''; ?>" type="button" data-takip="<?php echo (int) $rb_uid; ?>"><?php echo $rb_takip ? 'Abonesin' : 'Abone ol'; ?></button>
                <button class="dugme" type="button" data-sikayet="kullanici" data-id="<?php echo (int) $rb_uid; ?>">Şikayet et</button>
              <?php else : ?>
                <a class="dugme" href="<?php echo esc_url(add_query_arg('don', urlencode(get_permalink()), rb_sayfa_url('giris'))); ?>">Arkadaş eklemek ve mesaj için giriş yap</a>
              <?php endif; ?>
            </div>
          </div>

          <?php get_template_part('template-parts/odalar', null, array('uid' => $rb_uid)); ?>

          <?php $rb_arkadaslar_liste = rb_arkadaslar($rb_uid); if ($rb_arkadaslar_liste) : ?>
            <h3 class="profil-baslik">Arkadaşlar <span class="sayac"><?php echo count($rb_arkadaslar_liste); ?></span></h3>
            <div class="ozellik-kutu arkadas-liste">
              <?php foreach (array_slice($rb_arkadaslar_liste, 0, 60) as $rb_aid) : $rb_au = get_userdata($rb_aid); if (!$rb_au) continue; ?>
                <a class="arkadas-satir" href="<?php echo esc_url(get_author_posts_url($rb_aid)); ?>"><?php echo rb_foto($rb_aid, 36); ?><span><?php echo esc_html($rb_au->display_name); ?><small>@<?php echo esc_html($rb_au->user_login); ?></small></span></a>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <?php if (have_posts()) : ?>
            <h3 class="profil-baslik">Yazıları</h3>
            <div class="ozellik-kutu">
              <?php while (have_posts()) : the_post(); $rb_kat = get_the_category(); $rb_etk = get_the_tags(); ?>
                <div class="profil-yazi">
                  <?php if (has_post_thumbnail()) : ?><a class="profil-yazi-gorsel" href="<?php echo esc_url(get_permalink()); ?>" tabindex="-1" aria-hidden="true"><?php the_post_thumbnail('thumbnail', array('alt' => '')); ?></a><?php endif; ?>
                  <div class="profil-yazi-metin">
                    <a class="profil-yazi-baslik" href="<?php echo esc_url(get_permalink()); ?>"><?php the_title(); ?></a>
                    <div class="profil-etiketler">
                      <?php if ($rb_kat) : ?><span class="chip dolu"><?php echo esc_html($rb_kat[0]->name); ?></span><?php endif; ?>
                      <?php if ($rb_etk) : foreach (array_slice($rb_etk, 0, 2) as $rb_e) : ?><span class="chip"><?php echo esc_html($rb_e->name); ?></span><?php endforeach; endif; ?>
                    </div>
                    <small><?php echo esc_html(rb_tarih(get_the_date('c'))); ?></small>
                  </div>
                </div>
              <?php endwhile; ?>
            </div>
            <?php rb_yeni_eski(); ?>
          <?php endif; ?>

        <?php elseif (have_posts()) : while (have_posts()) : the_post(); ?>
          <article class="kart">
            <?php if (has_post_thumbnail()) : ?>
              <div class="gorsel"><?php if (function_exists('rb_veri_tasarruf_acik') && rb_veri_tasarruf_acik()) : echo rb_gorsel_yer_tutucu((string) get_the_post_thumbnail_url(null, 'rb-kart'), get_the_title(), 'kart-gorsel'); else : the_post_thumbnail('rb-kart', array('alt' => '')); endif; ?></div>
            <?php endif; ?>
            <div class="metin">
              <h2><a href="<?php echo esc_url(get_permalink()); ?>" style="all:unset;cursor:pointer"><?php the_title(); ?></a></h2>
              <div class="satir"><span class="yazar"><?php echo esc_html(get_the_author()); ?></span><span><?php echo esc_html(rb_tarih(get_the_date('c'))); ?></span><span><?php echo (int) get_comments_number(); ?> yorum</span></div>
              <div class="alt-satir"><span class="kategori"><svg viewBox="0 0 24 24"><circle cx="12" cy="4" r="2"/><circle cx="6" cy="20" r="2"/><circle cx="18" cy="20" r="2"/><path d="M12 6v4M12 10H6v8M12 10h6v8"/></svg><?php
                $rb_kats = get_the_category();
                echo $rb_kats ? '<a href="' . esc_url(get_category_link($rb_kats[0]->term_id)) . '">' . esc_html($rb_kats[0]->name) . '</a>' : 'Genel';
              ?></span>
              <div class="etiket-bant" aria-label="Etiketler">
                <div class="etiket-iz">
                  <?php $rb_etiketler = get_the_tags(); if ($rb_etiketler) : foreach ($rb_etiketler as $rb_e) : ?><span><a href="<?php echo esc_url(get_tag_link($rb_e->term_id)); ?>"><?php echo esc_html($rb_e->name); ?></a></span><?php endforeach; endif; ?>
                </div>
              </div>
              </div>
            </div>
            <div class="eylem">
              <button class="ust-ikon" type="button" aria-label="Listeye ekle" data-liste-ekle="<?php echo (int) get_the_ID(); ?>">+</button>
              <button class="simge" type="button" aria-label="Uygulamadan paylaş" title="Uygulamadan paylaş" data-paylas="<?php echo esc_url(get_permalink()); ?>"><svg viewBox="0 0 24 24"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="M8.6 13.5l6.8 4M15.4 6.5l-6.8 4"/></svg></button>
            </div>
          </article>
        <?php endwhile; else : ?>
          <p style="padding:16px 4px">Bu bölümde yazı yok.</p>
        <?php endif; ?>
        </section>
      </main>

      <?php get_template_part('template-parts/sag-menu'); ?>
    </div>
<?php get_footer(); ?>
