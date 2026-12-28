<?php
if (!defined('ABSPATH')) exit;

add_action('wp_enqueue_scripts', function () {
    $play = trim((string) get_theme_mod('rb_app_play_url', ''));
    $apk = trim((string) get_theme_mod('rb_app_apk_url', ''));
    if ($play === '' && $apk === '') return;

    $u = get_template_directory_uri();
    wp_enqueue_script('rb-app-install', $u.'/assets/app-install.js', [], RB_VERSION, true);
});

add_action('wp_footer', function () {
    if (is_admin()) return;
    $play = esc_url(get_theme_mod('rb_app_play_url', ''));
    $apk = esc_url(get_theme_mod('rb_app_apk_url', ''));
    if ($play === '' && $apk === '') return;
    ?>
    <aside id="rb-app-install" class="rb-app-install" aria-labelledby="rb-app-install-title" hidden>
      <div class="rb-app-install__card">
        <button class="rb-app-install__close" type="button" data-rb-app-dismiss aria-label="Uygulama duyurusunu 30 gün gizle">×</button>
        <span class="rb-app-install__eyebrow">ANDROID UYGULAMASI</span>
        <h2 id="rb-app-install-title">RBarut33 uygulamasını yükleyin</h2>
        <p>Sitenizi Android uygulamasında açın.</p>
        <div class="rb-app-install__actions">
          <?php if ($play !== ''): ?><a class="rb-app-install__button rb-app-install__button--play" href="<?php echo $play; ?>" target="_blank" rel="noopener noreferrer">Google Play</a><?php endif; ?>
          <?php if ($apk !== ''): ?><a class="rb-app-install__button rb-app-install__button--apk" href="<?php echo $apk; ?>" target="_blank" rel="noopener noreferrer">APK indir</a><?php endif; ?>
        </div>
      </div>
    </aside>
    <?php
}, 30);
