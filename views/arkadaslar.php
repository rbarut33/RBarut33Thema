<?php
if (!defined('ABSPATH')) exit;
if (!is_user_logged_in()) { wp_safe_redirect(wp_login_url(rb_url('arkadaslar'))); exit; }
$ben = get_current_user_id();
$uyari = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['rb_kullanici_ekle'])) {
    check_admin_referer('rb_kullanici_ekle');
    $login = sanitize_user(wp_unslash($_POST['kullanici_adi'] ?? ''), true);
    $u = $login ? get_user_by('login', $login) : false;
    if (!$u) $uyari = 'Bu kullanıcı adına sahip bir üye bulunamadı.';
    elseif ((int) $u->ID === $ben) $uyari = 'Kendini arkadaş olarak ekleyemezsin.';
    elseif (in_array((int) $u->ID, rb_blok_ilgili($ben), true)) $uyari = 'Bu üyeye arkadaşlık isteği gönderilemiyor.';
    elseif (in_array((int) $u->ID, rb_liste($ben, 'rb_arkadas'), true)) $uyari = 'Bu üye zaten arkadaş listende.';
    else {
        rb_arkadas_islem($ben, (int) $u->ID, 'iste');
        $uyari = in_array($ben, rb_liste((int) $u->ID, 'rb_arkadas'), true) ? 'Arkadaşlık isteği gönderildi.' : 'Arkadaşlık isteği gönderildi.';
    }
}
$satir = function ($id, array $dugmeler, $link = true) {
    $u = get_userdata($id);
    if (!$u) return;
    echo '<li>'.rb_avatar_img(rb_foto($id));
    echo $link ? '<a href="'.esc_url(rb_uye_url($id)).'">'.esc_html($u->display_name).'</a>' : '<b>'.esc_html($u->display_name).'</b>';
    foreach ($dugmeler as $islem => $yazi) rb_sosyal_dugme($id, $islem, $yazi);
    echo '</li>';
};
get_header();
echo '<h1 class="screen-reader-text">Arkadaşlarım</h1>';
echo '<h2 class="screen-reader-text">Arkadaşlık ve davet bölümleri</h2>';
echo '<div class="rb-sosyal rb-arkadaslar">';
echo '<div class="rb-arkadas-araclar">';
echo '<form method="post" class="rb-arkadas-ara">';
wp_nonce_field('rb_kullanici_ekle');
echo '<label for="rb-kullanici-adi">Kullanıcı adıyla arkadaş ekle</label><div><input id="rb-kullanici-adi" name="kullanici_adi" type="text" maxlength="60" autocomplete="off" placeholder="Kullanıcı adını yaz" required><button type="submit" name="rb_kullanici_ekle" value="1">Arkadaş ekle</button></div></form>';
$davet = rb_davet_url($ben);
echo '<button type="button" class="rb-davet-ac" data-rb-davet-ac aria-label="Arkadaşını davet et" title="Davet bağlantısını görüntüle">✉</button>';
echo '<button type="button" class="rb-davet-ac" data-rb-davet-paylas aria-label="Referansını paylaş" title="Referansını sosyal medyada paylaş">↗</button>';
echo '<a class="rb-davet-istatistik-link" href="'.esc_url(add_query_arg('istatistik_bolum', 'davet', rb_url('istatistik'))).'">Referans istatistikleri</a>';
echo '</div>';
if ($uyari) echo '<p class="rb-bildiri" role="status">'.esc_html($uyari).'</p>';
echo '<dialog class="rb-davet-dialog" data-rb-davet-dialog><div class="rb-davet-baloncuk"><button type="button" class="rb-davet-kapat" aria-label="Kapat">×</button><h3>Arkadaşını davet et</h3><p>Sana özel referans bağlantını paylaş. Bağlantı, bulunduğun sayfayı açar ve referans kodunu korur. Bu bağlantıyla gelen ziyaretçi daha sonra kayıt olduğunda davetin sana yazılır.</p><input type="text" readonly value="'.esc_attr($davet).'" data-rb-davet-link><button type="button" data-rb-davet-kopyala>Bağlantıyı kopyala</button></div></dialog>';
foreach ([
    ['Arkadaşlık istekleri', 'rb_istek', ['kabul' => 'Kabul et', 'sil' => 'Reddet'], 'Bekleyen istek yok.'],
    ['Arkadaşlarım', 'rb_arkadas', ['sil' => 'Çıkar', 'engelle' => 'Engelle'], 'Henüz arkadaşın yok.'],
] as [$baslik, $anahtar, $dugmeler, $bos]) {
    $l = rb_liste($ben, $anahtar);
    echo '<section class="rb-kutu"><h3>'.$baslik.' ('.count($l).')</h3><ul>';
    foreach ($l as $id) $satir($id, $dugmeler, true);
    if (!$l) echo '<li>'.$bos.'</li>';
    echo '</ul></section>';
}
echo '</div>';
?>
<script>
(function(){
 var ac=document.querySelector('[data-rb-davet-ac]'), paylas=document.querySelector('[data-rb-davet-paylas]'), d=document.querySelector('[data-rb-davet-dialog]');
 if(!d)return;
 if(ac)ac.addEventListener('click',function(){d.showModal();});
 if(paylas){paylas.addEventListener('click',function(){
  var alan=d.querySelector('[data-rb-davet-link]');
  var url=alan?alan.value:'';
  if(!url)return;
  var veri={title:'Arkadaşını davet et',text:'RBarut33’te bu sayfayı benim referans bağlantımla ziyaret et. Daha sonra kayıt olursan davetin bana yazılır:',url:url};
  if(navigator.share){navigator.share(veri).catch(function(hata){if(hata&&hata.name!=='AbortError')window.open('https://wa.me/?text='+encodeURIComponent(veri.text+' '+url),'_blank','noopener');});}
  else{window.open('https://wa.me/?text='+encodeURIComponent(veri.text+' '+url),'_blank','noopener');}
 });}
 d.querySelector('.rb-davet-kapat').addEventListener('click',function(){d.close();});
 d.addEventListener('click',function(e){if(e.target===d)d.close();});
 d.querySelector('[data-rb-davet-kopyala]').addEventListener('click',function(){
  var i=d.querySelector('[data-rb-davet-link]');
  if(navigator.clipboard&&window.isSecureContext){navigator.clipboard.writeText(i.value).then(function(){this.textContent='Kopyalandı';}.bind(this));}
  else {i.select();document.execCommand('copy');this.textContent='Kopyalandı';}
 });
})();
</script>
<?php get_footer(); ?>
