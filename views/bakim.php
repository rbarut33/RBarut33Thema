<!doctype html>
<html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Bakımdayız</title><?php wp_head(); ?></head>
<body class="rb-giris-sayfa">
<div class="rb-kor" aria-hidden="true"><i></i><i></i><i></i></div>
<div class="rb-giris">
<img src="<?php echo esc_url(get_template_directory_uri().'/assets/logo.png'); ?>" alt="RBarut33">
<h1>Bakımdayız</h1>
<p><?php echo esc_html(get_theme_mod('rb_bakim_mesaj') ?: 'Kısa bir bakım yapıyoruz, birazdan buradayız.'); ?></p>
<?php if (get_theme_mod('rb_bakim_bitis')): ?><p>Tahmini açılış: <b><?php echo esc_html(get_theme_mod('rb_bakim_bitis')); ?></b></p><?php endif; ?>
</div>
<?php wp_footer(); ?>
</body></html>
