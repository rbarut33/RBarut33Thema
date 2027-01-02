<?php
/**
 * Bakım sayfası: bakım modu açıkken ziyaretçilere gösterilir.
 * Yöneticiler ve giriş ekranı bu sayfadan etkilenmez.
 */
if (!defined('ABSPATH')) exit;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?php bloginfo('name'); ?> — Bakım</title>
<?php wp_head(); ?>
</head>
<body>
<div class="govde">
  <div class="bas-ve-kollar">
    <section class="sayfa" style="display:flex;align-items:center;justify-content:center;min-height:100vh">
      <div class="pencere" style="position:static">
        <h2><?php bloginfo('name'); ?></h2>
        <p><?php echo esc_html(get_theme_mod('rb_bakim_metni', 'Site şu an bakımda. Kısa süre sonra geri döneceğiz.')); ?></p>
      </div>
    </section>
  </div>
</div>
<?php wp_footer(); ?>
</body>
</html>
