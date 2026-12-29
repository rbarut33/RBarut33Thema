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
<?php wp_footer(); ?>
</body>
</html>
