<?php $mesaj_modu = ($mod ?? 'oda') === 'ozel'; ?>
<div class="rb-sohbet<?php echo $tam ? '' : ' rb-dar'; ?>" id="rb-sohbet">
  <?php if ($tam): ?>
  <aside class="rb-sol" data-panel="odalar">
    <?php if (!$mesaj_modu): ?><h4>Odalar</h4><div id="rb-odalar"></div><?php else: ?>
    <h4>Özel mesajlar</h4><div id="rb-ozeller"></div><?php endif; ?>
    <div id="rb-istek-kutu" hidden><h4>Arkadaşlık istekleri</h4><div id="rb-istekler"></div></div>
    <h4>Arkadaşlarım</h4><div id="rb-arkadaslar"></div>
    <h4>Diğer</h4>
    <button type="button" class="rb-destek-panel-sec" id="rb-maddi-destek-ac"><?php echo rb_ikon('para'); ?><span>Maddi destek</span></button>
  </aside>
  <?php endif; ?>
  <section class="rb-pencere">
    <div class="rb-pencere-ust">
      <?php if ($tam): ?><button type="button" class="rb-cip rb-mobil" data-ac="odalar"><?php echo $mesaj_modu ? 'Sohbetler' : 'Odalar'; ?></button><?php endif; ?>
      <b id="rb-oda-adi">Sohbet</b>
      <span>
        <?php if ($tam): ?><button type="button" class="rb-cip rb-mobil" data-ac="kisiler">Üyeler</button><?php endif; ?>
 
      </span>
    </div>
    <div id="rb-maddi-destek-view" hidden>
      <div class="rb-maddi-destek-baslik">
        <div><strong><?php echo rb_ikon('para'); ?> Maddi destek</strong><p>RBarut33 destek sayfası</p></div>
        <button type="button" class="rb-kucuk" id="rb-maddi-destek-kapat">Sohbete dön</button>
      </div>
      <iframe title="RBarut33 maddi destek sayfası" src="<?php echo esc_url(add_query_arg('rb_destek_embed', '1', home_url('/'))); ?>" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>
    </div>
    <div class="rb-zil-satiri">
      <form id="rb-sohbet-ara" class="rb-sohbet-ara" role="search">
        <label class="screen-reader-text" for="rb-sohbet-ara-input">Sohbet mesajlarında ara</label>
        <input id="rb-sohbet-ara-input" type="search" maxlength="80" placeholder="Sohbette ara…" autocomplete="off">
        <button type="submit" class="rb-kucuk" aria-label="Sohbet mesajlarını ara">Ara</button>
      </form>
      <button type="button" class="rb-kucuk" id="rb-ses-sohbet">Sohbet</button>
      <button type="button" class="rb-kucuk" id="rb-ses-ozel">Özel</button>
    </div>
    <div id="rb-duyuru" hidden></div>
    <div id="rb-sabit-mesaj" class="rb-sabit-mesaj" hidden></div>
    <div id="rb-sohbet-ara-sonuc" class="rb-sohbet-ara-sonuc" hidden></div>
    <div id="rb-destek" hidden>
      <button type="button" class="rb-cip" id="rb-destek-kapat">Kapat</button>
      <p><button type="button" class="rb-abone-btn" id="rb-maddi-destek-ac-ic"><?php echo rb_ikon('para'); ?> Maddi destek sayfasını aç</button></p>
      <h3>Topluluk kuralları</h3><p>Kavga, laf atma, hakaret, spam yasak.</p>
      <h3>Sohbet gizliliği</h3><p>Sohbet yalnızca onaylı üyelere açıktır. Mesajlar sunucuda saklanır. Güvenlik ve IP yasağı için son bağlantı IP adresin kaydedilir. Şikayet edilen mesajları yetkililer görür.</p>
      <h3>Web gizliliği</h3><p>İçerikler herkese açık. Yorumun ve kullanıcı adın herkese görünür.</p>
      <h3>Kullanım şartları</h3><p>İçerik RBarut33’e aittir. Hakaret ve spam kaldırılır.</p>
    </div>
    <p id="rb-bos" hidden></p>
    <div id="rb-mesajlar" aria-live="polite"></div>
    <p id="rb-durum" role="status" hidden></p>
    <div id="rb-yanit" hidden></div>
    <div id="rb-emoji" hidden></div>
    <form id="rb-yaz" autocomplete="off">
      <button type="button" class="rb-yuvarlak" id="rb-emoji-btn" aria-label="Emoji">😊</button>
      <input id="rb-metin" maxlength="500" enterkeyhint="send" placeholder="Mesaj yaz… (/yardim)" aria-label="Mesaj">
      <button type="submit" class="rb-abone-btn" id="rb-gonder">Gönder</button>
    </form>
  </section>
  <?php if ($tam): ?>
  <aside class="rb-sag" data-panel="kisiler">
    <h4>Şu an aktif</h4><div id="rb-aktifler"></div>
    <h4>Üyeler ve roller</h4><div id="rb-uyeler"></div>
  </aside>
  <?php endif; ?>
</div>
