<?php
get_header();
$p = rb_platform_listesi()['fb'] ?? null;
if (!$p) {
    echo '<p class="rb-bos">Facebook bağlantısı henüz ayarlanmamış.</p>';
    get_footer();
    return;
}
$facebook_url = $p['link'];
$plugin_url = add_query_arg([
    'href' => $facebook_url,
    'tabs' => 'timeline',
    'width' => '500',
    'height' => '720',
    'small_header' => 'false',
    'adapt_container_width' => 'true',
    'hide_cover' => 'false',
    'show_facepile' => 'true'
], 'https://www.facebook.com/plugins/page.php');
?>
<section class="rb-facebook-sayfa">
  <header class="rb-facebook-baslik">
    <?php echo rb_platform_resmi($p); ?>
    <div>
      <h1><?php echo esc_html($p['kanal'] ?: 'Facebook'); ?></h1>
      <p><?php echo esc_html($p['sayi'].' '.$p['birim']); ?></p>
      <a class="rb-abone-btn" href="<?php echo esc_url($facebook_url); ?>" target="_blank" rel="noopener">Facebook'ta takip et</a>
      <a class="rb-cip" href="<?php echo esc_url($facebook_url); ?>" target="_blank" rel="noopener">Facebook sayfasını aç</a>
    </div>
  </header>
  <h2>Son paylaşımlar</h2>
  <iframe class="rb-facebook-akis" src="<?php echo esc_url($plugin_url); ?>" title="Facebook son paylaşımlar" loading="lazy" scrolling="no" allow="encrypted-media; picture-in-picture"></iframe>
</section>
<?php get_footer(); ?>
