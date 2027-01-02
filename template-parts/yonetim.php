<?php if (!defined('ABSPATH') || !current_user_can('manage_options')) exit;
get_header(); ?>
    <div class="kollar">
      <main class="sol">
        <div class="yol" id="yol">İçindekiler › Yönetim paneli</div>
        <section class="sayfa" id="sayfa-yonetim">
          <div class="ozellik-listesi">
            <div class="ozellik-kutu">
                <h3>Üye paneli <span class="sayac">yalnızca yöneticiler</span></h3>
                <div class="ozellik-satir"><div>Rütbe atama<small>Üye, Asistan, Moderatör, Yönetici</small></div><div class="dugmeler"><button class="dugme" type="button" data-admin-islem="rol" data-deger="asistan">Rütbe ata</button></div></div>
                <div class="ozellik-satir"><div>Asistan yetkileri<small>Mesaj silme, susturma, atma, yasak, af</small></div><div class="dugmeler"><button class="dugme" type="button">Yetkiler</button></div></div>
                <div class="ozellik-satir"><div>Cezalar<small>Uyarı, susturma, sohbetten atma, yasak, IP yasağı</small></div><div class="dugmeler"><button class="dugme" type="button" data-ceza="uyari">Ceza ver</button><button class="dugme" type="button" data-ceza="af">Af / indirim</button></div></div>
                <div class="ozellik-satir"><div>Şikayetler<small>Şikayet edilen mesajlar</small></div><div class="dugmeler"><a class="dugme" href="<?php echo esc_url(admin_url('admin.php?page=rb-sikayetler')); ?>">Aç</a></div></div>
                <div class="ozellik-satir"><div>Oda yönetimi<small>Oda ekle, düzenle, sil, yavaş mod, kilit, duyuru</small></div><div class="dugmeler"><a class="dugme" href="<?php echo esc_url(rb_sayfa_url('sohbet')); ?>">Aç</a></div></div>
                <div class="ozellik-satir"><div>Bakım modu<small>Siteyi bakım ekranına al</small></div><div class="dugmeler"><button class="dugme" type="button" data-bakim><?php echo get_option('rb_bakim_aktif') ? 'Açık' : 'Kapalı'; ?></button></div></div>
              </div>
            <div class="ozellik-kutu">
                <h3>Üye yönetimi ek işlemler <span class="sayac">yetkiye göre</span></h3>
                <div class="ozellik-satir"><div>Üye onayı<small>Bekleyen üyeyi onayla veya reddet</small></div><div class="dugmeler"><button class="dugme" type="button" data-admin-islem="onayla">Onayla</button><button class="dugme" type="button" data-admin-islem="reddet">Reddet</button></div></div>
                <div class="ozellik-satir"><div>Rol verme<small>Üyeye rol ver</small></div><div class="dugmeler"><button class="dugme" type="button" data-admin-islem="rol" data-deger="asistan">Rolü ver</button></div></div>
                <div class="ozellik-satir"><div>Asistanlık<small>Asistan yap ya da yetkileri güncelle</small></div><div class="dugmeler"><button class="dugme" type="button" data-admin-islem="rol" data-deger="subscriber">Asistanlığı al</button><button class="dugme" type="button" data-admin-islem="rol" data-deger="asistan">Yetkileri güncelle</button></div></div>
                <div class="ozellik-satir"><div>Moderatörlük<small>Moderatör yap ya da al</small></div><div class="dugmeler"><button class="dugme" type="button" data-admin-islem="rol" data-deger="editor">Moderatörlüğü al</button></div></div>
                <div class="ozellik-satir"><div>Uyarı ve susturma<small>Üyeyi uyar ya da sustur</small></div><div class="dugmeler"><button class="dugme" type="button" data-ceza="uyari">Uyarı</button><button class="dugme" type="button" data-ceza="sustur">Sustur</button></div></div>
                <div class="ozellik-satir"><div>Sohbetten atma<small>Üyeyi sohbetten at</small></div><div class="dugmeler"><button class="dugme" type="button" data-admin-islem="atma">At</button></div></div>
                <div class="ozellik-satir"><div>Yasak ve IP yasağı<small>Üyeyi yasakla ya da IP adresini engelle</small></div><div class="dugmeler"><button class="dugme" type="button" data-admin-islem="yasak">Yasakla</button><button class="dugme" type="button" data-admin-islem="ip_yasak">IP yasağı</button></div></div>
                <div class="ozellik-satir"><div>Af ve indirim<small>Cezayı affet ya da indirim yap</small></div><div class="dugmeler"><button class="dugme" type="button" data-admin-islem="af">Affet</button><button class="dugme" type="button" data-admin-islem="indirim">İndirim yap</button></div></div>
              </div>
            <?php $rb_guv = function_exists('rb_guvenlik_durumu') ? rb_guvenlik_durumu() : array('kurulu' => false, 'yuklu' => false); ?>
            <div class="ozellik-kutu">
              <h3>Güvenlik (mu-plugin) <span class="sayac"><?php echo $rb_guv['yuklu'] ? 'aktif ✓' : 'pasif'; ?></span></h3>
              <div class="ozellik-satir"><div>Durum<small><?php echo $rb_guv['yuklu'] ? 'Güvenlik sistemi sunucuda çalışıyor (wp-content/mu-plugins). Tema değişse bile koruma sürer.' : 'Güvenlik mu-plugin yüklü değil. Tema etkinleşince otomatik kurulur; kurulmadıysa klasör yazma iznini kontrol et.'; ?></small></div><div class="dugmeler"><span class="chip<?php echo $rb_guv['yuklu'] ? ' dolu' : ''; ?>"><?php echo $rb_guv['yuklu'] ? 'Aktif' : 'Pasif'; ?></span></div></div>
              <div class="ozellik-satir"><div>Korunanlar<small>Giriş denemesi kilidi (5 hatada 30 dk), kayıt matematik doğrulaması + honeypot, yazar keşfi engeli, misafire REST kullanıcı listesi gizli, sürüm bilgisi gizli</small></div><div class="dugmeler"><span class="chip<?php echo $rb_guv['yuklu'] ? ' dolu' : ''; ?>"><?php echo $rb_guv['yuklu'] ? 'Devrede' : '—'; ?></span></div></div>
              <div class="ozellik-satir"><div>Yetkili bağlantılar<small>Yapay zeka / API / Jetpack bağlantılarına hiçbir koruma uygulanmaz; kilitlenmezler, matematik sorulmaz, kullanıcı listesi gizlenmez</small></div><div class="dugmeler"><span class="chip dolu">Muaf ✓</span></div></div>
              <?php if (!empty($rb_guv['surum'])) : ?><div class="ozellik-satir"><div>Sürüm<small>Mu-plugin sürümü: <?php echo esc_html($rb_guv['surum']); ?></small></div></div><?php endif; ?>
            </div>
            <div class="ozellik-kutu">
              <h3>Site bağlantıları</h3>
                <div class="ozellik-satir"><div>Platform bağlantıları<small>YouTube, Twitch, Kick, Facebook, Instagram, TikTok</small></div><div class="dugmeler"><a class="dugme" href="<?php echo esc_url(admin_url('customize.php')); ?>">Düzenle</a></div></div>
            </div>
          </div>
        </section>
      </main>
      <?php get_template_part('template-parts/sag-menu'); ?>
    </div>
<?php get_footer(); ?>
