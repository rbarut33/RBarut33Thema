<?php
/**
 * Alt bilgi: perde (mobil çekmece), ayak satırı, onay penceresi (dialog),
 * tema betiği buraya yüklenir (önizlemedeki sıralama korunur).
 */
if (!defined('ABSPATH')) exit;
?>
    <div class="perde" id="perde"></div>

    <?php if (is_user_logged_in()) : ?>
    <!-- MOBİL ALT BAR: hamburger yok; profil fotoğrafı + bildirim + sohbet/mesajlar -->
    <nav class="alt-bar" aria-label="Hızlı menü">
      <a href="<?php echo esc_url(rb_sayfa_url('profil')); ?>" class="alt-bar-profil" aria-label="Profilin"><?php echo rb_avatar_img(get_current_user_id(), 40); ?><span class="nokta<?php echo rb_cevrimici(get_current_user_id()) ? '' : ' cevrimdisi'; ?>"></span><span class="alt-bar-etiket">Profil</span></a>
      <a href="<?php echo esc_url(rb_sayfa_url('bildirim')); ?>" class="alt-bar-link" aria-label="Bildirimler"><svg viewBox="0 0 24 24"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M13.7 21a2 2 0 0 1-3.4 0"/></svg><span class="zil-badge" data-rozet="bildirimler"<?php echo rb_okunmamis_bildirim(get_current_user_id()) ? '' : ' style="display:none"'; ?>><?php echo (int) rb_okunmamis_bildirim(get_current_user_id()); ?></span><span class="alt-bar-etiket">Bildirim</span></a>
      <a href="<?php echo esc_url(rb_sayfa_url('sohbet')); ?>" class="alt-bar-link" aria-label="Sohbet"><svg viewBox="0 0 24 24"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/></svg><span class="alt-bar-etiket">Sohbet</span></a>
      <a href="<?php echo esc_url(rb_sayfa_url('mesajlar')); ?>" class="alt-bar-link" aria-label="Mesajlar"><svg viewBox="0 0 24 24"><path d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z"/></svg><span class="zil-badge" data-rozet="mesajlar" hidden>0</span><span class="alt-bar-etiket">Mesajlar</span></a>
    </nav>
    <?php endif; ?>

    <!-- AYAKLAR -->
    <footer class="ayak">
      <span>Copyright</span>
      <a href="<?php echo esc_url(rb_sayfa_url('gizlilik')); ?>">Gizlilik şartları</a>
      <a href="<?php echo esc_url(rb_sayfa_url('kullanim-sartlari')); ?>">Kullanım şartları</a>
      <a href="<?php echo esc_url(rb_sayfa_url('abonelik')); ?>">Abonelik</a>
      <span class="sag-ayak"><?php echo esc_html(get_theme_mod('rb_ayak_sag', 'RBarut33')); ?></span>
    </footer>

  </div>
</div>

<dialog class="pencere" id="pencere" aria-labelledby="pBaslik"></dialog>

<?php wp_footer(); ?>
</body>
</html>
