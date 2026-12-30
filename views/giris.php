<?php
if (!defined('ABSPATH')) exit;
$onizle = isset($_GET['onizle']) && current_user_can('manage_options');
$uye = is_user_logged_in() && !$onizle;
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class('rb-giris-sayfa'); ?>>
<canvas class="rb33-stars" aria-hidden="true"></canvas>
<?php
$bu = get_query_var('rb_sayfa');
$don = rb_giris_donus();
$islem = isset($_GET['islem']) ? sanitize_key($_GET['islem']) : (is_front_page() ? 'kayit' : 'giris');
if (!in_array($islem, ['giris', 'kayit', 'parola'], true) || ($islem === 'kayit' && !get_option('users_can_register'))) $islem = 'giris';
$yt = in_array($bu, ['chat', 'mesajlar'], true) || preg_match('/rb_sayfa=(chat|mesajlar)/', $don);
$basliklar = ['giris' => $yt ? 'YouTube Sohbet Girişi' : 'Üye Girişi', 'kayit' => 'Üye Ol', 'parola' => 'Parolamı Unuttum'];
$not = rb_giris_not();
$onay = (isset($_GET['islem']) && $_GET['islem'] === 'onay' && isset($_GET['a'])) ? sanitize_text_field(wp_unslash($_GET['a'])) : '';
if ($yt) rb_yt_akis();
?>
<div class="rb-giris">
  <?php echo rb_logo(); ?>
  <h1 class="screen-reader-text"><?php echo esc_html($onay ? 'Hesap doğrulama' : $basliklar[$islem]); ?></h1>
  <h2><?php echo esc_html($onay ? 'Hesap Doğrulama' : $basliklar[$islem]); ?></h2>
  <?php if ($yt): ?>
  <p><a class="rb-abone-btn rb-parla" href="<?php echo esc_url(RB_YT_KANAL.'?sub_confirmation=1'); ?>" target="_blank" rel="noopener">▶ Abone ol</a></p>
  <p>Abonelere özel sohbet. Üye ol, hemen katıl.</p>
  <?php endif; ?>
  <?php if ($not): ?><p class="rb-giris-not<?php echo $not[1] ? ' iyi' : ''; ?>" role="alert"><?php echo esc_html($not[0]); ?></p><?php endif; ?>
  <?php if ($onay && !($not && $not[1])): ?>
    <?php /* Bağlantı açılınca kendiliğinden doğrulanır. Betik çalıştırmayan e-posta tarayıcıları tetikleyemez. */ ?>
    <form class="rb-giris-form rb-uye-kutu" id="rb-dogrula" method="post" action="<?php echo esc_url(add_query_arg(['islem' => 'onay', 'a' => $onay], rb_url('giris'))); ?>">
      <?php wp_nonce_field('rb_giris'); ?><input type="hidden" name="rb_giris_islem" value="onay"><input type="hidden" name="rb_anahtar" value="<?php echo esc_attr($onay); ?>">
      <?php if (!$not): ?><p>Hesabınız doğrulanıyor…</p><?php endif; ?>
      <noscript><button type="submit" class="rb-abone-btn">✔ Hesabımı doğrula</button></noscript>
    </form>
    <?php if (!$not): ?><script>document.getElementById('rb-dogrula').submit();</script><?php endif; ?>
  <?php elseif ($onay): ?>
  <?php elseif ($uye): $id = get_current_user_id(); $ceza = rb_ceza_aktif($id, ['yasak', 'at']); ?>
    <?php if ($ceza || rb_ip_yasakli()): ?>
      <h3>Sohbete erişimin kapalı.</h3>
      <?php if ($ceza): ?><p><?php echo esc_html(($ceza->bitis ? 'Bitiş: '.wp_date('d.m.Y H:i', $ceza->bitis) : 'Süresiz').($ceza->sebep ? ' · Sebep: '.$ceza->sebep : '')); ?></p><?php endif; ?>
    <?php else: ?>
      <h3>Sohbete erişimin kapalı.</h3>
    <?php endif; ?>
    <p><a class="rb-cip rb-giris-siteye-don" href="<?php echo esc_url(rb_url('web')); ?>">Siteye dön</a> <a class="rb-cip" href="<?php echo esc_url(wp_logout_url(rb_url('chat'))); ?>">Başka hesapla gir</a></p>
  <?php else: ?>
    <div class="rb-uye-kutu"><?php rb_uye_formu($don, $yt, $islem); ?></div>
    <p><a class="rb-cip rb-giris-siteye-don" href="<?php echo esc_url(rb_url('web')); ?>">Siteye dön</a></p>
  <?php endif; ?>
</div>

<script>
(function(){
 var cv=document.querySelector('.rb33-stars');if(!cv)return;
 var ctx=cv.getContext('2d'),stars=[],shots=[];
 function size(){var dpr=Math.min(window.devicePixelRatio||1,2);cv.width=Math.floor(innerWidth*dpr);cv.height=Math.floor(innerHeight*dpr);cv.style.width='100%';cv.style.height='100%';ctx.setTransform(dpr,0,0,dpr,0,0);stars=[];
  for(var i=0;i<55;i++){var d=Math.random();stars.push({x:Math.random()*innerWidth,y:Math.random()*innerHeight,r:1.5+d*3.5,d:d,ph:Math.random()*6.28,sp:.008+Math.random()*.02});}}
 function star(x,y,r,a,s){ctx.save();ctx.globalAlpha=a;ctx.shadowColor='rgba(217,106,127,.9)';ctx.shadowBlur=8;ctx.fillStyle=s&&s.d>.6?'#7a1020':'#d96a7f';ctx.beginPath();
  for(var i=0;i<10;i++){var ang=-Math.PI/2+i*Math.PI/5,rad=i%2?r*.42:r,px=x+Math.cos(ang)*rad,py=y+Math.sin(ang)*rad;i?ctx.lineTo(px,py):ctx.moveTo(px,py);}ctx.closePath();ctx.fill();ctx.restore();}
 function draw(){ctx.clearRect(0,0,innerWidth,innerHeight);stars.forEach(function(s){s.ph+=s.sp;star(s.x,s.y,s.r,(.25+.75*s.d)*(.35+.65*Math.abs(Math.sin(s.ph))),s);});
  if(shots.length<2&&Math.random()<.006){var L=Math.random()<.5;shots.push({x:L?-20:innerWidth+20,y:Math.random()*innerHeight*.6,vx:(L?1:-1)*(.7+Math.random()*.8),vy:.35+Math.random()*.5,r:4+Math.random()*4});}
  shots=shots.filter(function(s){return s.x>-80&&s.x<innerWidth+80&&s.y<innerHeight+80;});
  shots.forEach(function(s){var g=ctx.createLinearGradient(s.x-s.vx*160,s.y-s.vy*160,s.x,s.y);['#93c','#39f','#3c6','#fc0','#f80','#e33'].forEach(function(c,i){g.addColorStop(i/5,c);});ctx.save();ctx.globalAlpha=.85;ctx.strokeStyle=g;ctx.lineWidth=2.5;ctx.lineCap='round';ctx.beginPath();ctx.moveTo(s.x-s.vx*160,s.y-s.vy*160);ctx.lineTo(s.x,s.y);ctx.stroke();ctx.restore();star(s.x,s.y,s.r,1,{d:1});s.x+=s.vx;s.y+=s.vy;});
  requestAnimationFrame(draw);}
 size();addEventListener('resize',size);draw();
})();
</script>

<?php wp_footer(); ?>
</body>
</html>
