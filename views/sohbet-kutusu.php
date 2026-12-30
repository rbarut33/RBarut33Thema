<?php $mesaj_modu = ($mod ?? 'oda') === 'ozel'; ?>
<div class="rb-sohbet<?php echo $tam ? '' : ' rb-dar'; ?>" id="rb-sohbet">
  <?php if ($tam && $mesaj_modu): ?>
  <aside class="rb-sol" aria-label="Mesajlar">
    <h4>Mesajlar</h4><div id="rb-ozeller"></div>
    <details class="rb-mesaj-ayar" id="rb-mesaj-ayar"><summary>Mesaj ayarları</summary>
      <label><input type="checkbox" data-mesaj-ayar="onizleme" checked> Son mesaj önizlemesini göster</label>
      <label><input type="checkbox" data-mesaj-ayar="sira" checked> Sıra bilgisini göster</label>
      <label><input type="checkbox" data-mesaj-ayar="ses" checked> Özel mesaj sesi</label>
      <small>Bir konuşmayı sola kaydırarak gizleyebilir, sağa kaydırarak yalnızca kendi listenizden silebilirsiniz.</small>
    </details>
    <h4 id="rb-gizli-baslik" hidden>Gizli mesajlar</h4><div id="rb-gizliler" hidden></div>
    <div id="rb-bulunan" hidden><h4>Yeni mesaj</h4><div id="rb-kisiler"></div></div>
  </aside>
  <?php endif; ?>
  <section class="rb-pencere">
    <div class="rb-pencere-ust">
      <?php if ($tam && $mesaj_modu): ?><button type="button" class="rb-cip rb-mobil" id="rb-geri">‹ Geri</button><?php endif; ?>
      <b id="rb-oda-adi"><?php echo $mesaj_modu ? 'Mesajlar' : 'Sohbet'; ?></b>
      <?php if ($tam && !$mesaj_modu): ?><div id="rb-odalar"></div><?php endif; ?>
      <span>
        <button type="button" class="rb-kucuk" id="rb-ses-<?php echo $mesaj_modu ? 'ozel' : 'sohbet'; ?>"></button>
        <?php if ($tam && is_user_logged_in()): $rb_aktiflik = get_user_meta(get_current_user_id(), 'rb_durum', true) ?: 'oto'; ?>
        <details class="rb-mesaj-ayar rb-aktiflik-ayar"><summary>Ayarlar</summary>
          <label>Aktiflik durumu
            <select id="rb-aktiflik" aria-label="Aktiflik durumu">
              <option value="oto"<?php selected($rb_aktiflik, 'oto'); ?>>Otomatik çevrim içi</option>
              <option value="dnd"<?php selected($rb_aktiflik, 'dnd'); ?>>Rahatsız etmeyin</option>
              <option value="offline"<?php selected($rb_aktiflik, 'offline'); ?>>Çevrimdışı görün</option>
            </select>
          </label>
        </details>
        <?php endif; ?>
        <?php if ($tam) echo rb_dil_secici(); ?>
        <?php if ($tam && !$mesaj_modu): ?><button type="button" class="rb-cip" data-ac="kisiler">Üyeler</button><?php endif; ?>
      </span>
    </div>
    <?php if ($tam && rb_ceviri_acik()): ?><div id="rb-dil-sor" hidden><p>Dilin hangisi? Mesajlar bu dile çevrilecek. / Your language?</p><?php echo rb_dil_secici(); ?><button type="button" class="rb-abone-btn">Tamam / OK</button></div><?php endif; ?>
    <div id="rb-duyuru" hidden></div>
    <div id="rb-destek" hidden>
      <button type="button" class="rb-cip" id="rb-destek-kapat">Kapat</button>
      <?php if (get_theme_mod('rb_destek_url')): ?><p><a class="rb-abone-btn" href="<?php echo esc_url(get_theme_mod('rb_destek_url')); ?>">Destek ol</a></p><?php endif; ?>
      <h3>Topluluk kuralları</h3><p>Kavga, laf atma, hakaret, spam yasak.</p>
      <h3>Sohbet gizliliği</h3><p>Sohbet yalnızca onaylı üyelere açıktır. Mesajlar sunucuda saklanır. Güvenlik ve IP yasağı için son bağlantı IP adresin kaydedilir. Şikayet edilen mesajları yetkililer görür.</p>
      <?php if (rb_ceviri_acik()): ?><p>Otomatik çeviri için başka dildeki okurlara gösterilecek mesaj metinleri (özel mesajlar dahil) Google çeviri servisine gönderilir.</p><?php endif; ?>
      <h3>Web gizliliği</h3><p>İçerikler herkese açık. Yorumun ve kullanıcı adın herkese görünür.</p>
      <h3>Kullanım şartları</h3><p>İçerik RBarut33’e aittir. Hakaret ve spam kaldırılır.</p>
    </div>
    <p id="rb-bos" hidden></p>
    <div id="rb-mesajlar" aria-live="polite"></div>
    <p id="rb-durum" role="status" hidden></p>
    <div id="rb-yanit" hidden></div>
    <div id="rb-emoji" hidden></div>
    <?php if ($mesaj_modu): ?>
    <div class="rb-ekler" role="toolbar" aria-label="Eklentiler">
      <button type="button" id="rb-dosya-btn" title="Foto, GIF veya video yükle" aria-label="Foto, GIF veya video yükle">📎</button>
      <input type="file" id="rb-dosya" accept="image/jpeg,image/png,image/gif,image/webp,video/mp4,video/webm" hidden>
      <button type="button" id="rb-gif" title="GIF ara" aria-label="GIF ara">GIF</button>
      <button type="button" data-bicim="*" title="Kalın" aria-label="Kalın"><b>B</b></button>
      <button type="button" data-bicim="_" title="Eğik" aria-label="Eğik"><i>I</i></button>
      <button type="button" data-bicim="~" title="Üstü çizili" aria-label="Üstü çizili"><s>S</s></button>
      <button type="button" data-bicim="`" title="Kod" aria-label="Kod">&lt;/&gt;</button>
      <button type="button" data-yazi-sec title="Yazı gönder" aria-label="Yazı gönder"><?php echo rb_ikon('yazi'); ?></button>
    </div>
    <?php endif; ?>
    <form id="rb-yaz" autocomplete="off">
      <button type="button" class="rb-yuvarlak" id="rb-emoji-btn" aria-label="Emoji">😊</button>
      <input id="rb-metin" maxlength="500" enterkeyhint="send" placeholder="Mesaj yaz… (/yardim)" aria-label="Mesaj">
      <button type="submit" class="rb-abone-btn" id="rb-gonder" title="Gönder" aria-label="Gönder"><?php echo rb_ikon('gonder'); ?></button>
    </form>
  </section>
  <?php if ($tam && !$mesaj_modu): ?>
  <aside class="rb-sag" data-panel="kisiler">
    <div id="rb-istek-kutu" hidden><h4>Arkadaşlık istekleri</h4><div id="rb-istekler"></div></div>
    <h4>Arkadaşlarım</h4><div id="rb-arkadaslar"></div>
    <h4 id="rb-uye-baslik" hidden>Arkadaşlar</h4><div id="rb-uyeler" hidden></div>
  </aside>
  <?php endif; ?>
</div>
