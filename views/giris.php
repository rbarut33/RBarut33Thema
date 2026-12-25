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
<div class="rb-kor" aria-hidden="true"><i></i><i></i><i></i></div>
<?php
$bu = get_query_var('rb_sayfa');
$don = rb_giris_donus();
$islem = isset($_GET['islem']) ? sanitize_key($_GET['islem']) : 'giris';
if (!in_array($islem, ['giris', 'kayit', 'parola'], true) || ($islem === 'kayit' && !get_option('users_can_register'))) $islem = 'giris';
$yt = in_array($bu, ['chat', 'mesajlar'], true) || preg_match('/rb_sayfa=(chat|mesajlar)/', $don);
$basliklar = ['giris' => $yt ? 'YouTube Sohbet Girişi' : 'Üye Girişi', 'kayit' => 'Üye Ol', 'parola' => 'Parolamı Unuttum'];
$not = rb_giris_not();
?>
<div class="rb-giris">
  <?php echo rb_logo(); ?>
  <h2><?php echo esc_html($basliklar[$islem]); ?></h2>
  <?php if ($yt): ?>
  <p><a class="rb-abone-btn rb-parla" href="<?php echo esc_url(RB_YT_KANAL.'?sub_confirmation=1'); ?>" target="_blank" rel="noopener">▶ Abone ol</a></p>
  <p>Yalnızca abonelere özel. Web üyeliği sohbeti açmaz.</p>
  <?php endif; ?>
  <?php if ($not): ?><p class="rb-giris-not<?php echo $not[1] ? ' iyi' : ''; ?>" role="alert"><?php echo esc_html($not[0]); ?></p><?php endif; ?>
  <?php if ($uye): $id = get_current_user_id(); $ceza = rb_ceza_aktif($id, ['yasak', 'at']); ?>
    <?php if ($ceza || rb_ip_yasakli()): ?>
      <h3>Sohbete erişimin kapalı.</h3>
      <?php if ($ceza): ?><p><?php echo esc_html(($ceza->bitis ? 'Bitiş: '.wp_date('d.m.Y H:i', $ceza->bitis) : 'Süresiz').($ceza->sebep ? ' · Sebep: '.$ceza->sebep : '')); ?></p><?php endif; ?>
    <?php elseif (get_user_meta($id, 'rb_sohbet_istek', true)): ?>
      <h3>İsteğin alındı, onay bekliyor.</h3>
    <?php else: ?>
      <form method="post"><?php wp_nonce_field('rb_erisim'); ?><input type="hidden" name="rb_erisim" value="1"><button class="rb-abone-btn">🔑 Sohbet erişimi iste</button></form>
    <?php endif; ?>
    <p><a class="rb-cip" href="<?php echo esc_url(rb_url('web')); ?>">Siteye dön</a> <a class="rb-cip" href="<?php echo esc_url(wp_logout_url(rb_url('chat'))); ?>">Başka hesapla gir</a></p>
  <?php else: ?>
    <form class="rb-giris-form" method="post" action="<?php echo esc_url(rb_giris_url($don, $islem)); ?>">
      <?php wp_nonce_field('rb_giris'); ?><input type="hidden" name="rb_giris_islem" value="<?php echo esc_attr($islem); ?>">
      <label><?php echo $islem === 'kayit' ? 'Kullanıcı adı' : 'Kullanıcı adı veya e-posta'; ?><input type="text" name="rb_ad" autocomplete="username" autocapitalize="none" required></label>
      <?php if ($islem === 'kayit'): ?><label>E-posta<input type="email" name="rb_eposta" autocomplete="email" required></label><?php endif; ?>
      <?php if ($islem === 'giris'): ?>
      <label>Parola<input type="password" name="rb_parola" autocomplete="current-password" required></label>
      <label class="rb-hatirla"><input type="checkbox" name="rb_hatirla" value="1" checked> Beni hatırla</label>
      <?php endif; ?>
      <button type="submit" class="rb-abone-btn"><?php echo $islem === 'kayit' ? 'Üye ol' : ($islem === 'parola' ? 'Bağlantı gönder' : ($yt ? 'Sohbete gir' : 'Giriş yap')); ?></button>
    </form>
    <p>
      <?php if ($islem !== 'giris'): ?><a class="rb-cip" href="<?php echo esc_url(rb_giris_url($don)); ?>">Giriş yap</a><?php endif; ?>
      <?php if ($islem !== 'kayit' && get_option('users_can_register')): ?><a class="rb-cip" href="<?php echo esc_url(rb_giris_url($don, 'kayit')); ?>">Üye ol</a><?php endif; ?>
      <?php if ($islem !== 'parola'): ?><a class="rb-cip" href="<?php echo esc_url(rb_giris_url($don, 'parola')); ?>">Parolamı unuttum</a><?php endif; ?>
      <a class="rb-cip" href="<?php echo esc_url(rb_url('web')); ?>">Siteye dön</a>
    </p>
  <?php endif; ?>
</div>
<?php wp_footer(); ?>
</body>
</html>
