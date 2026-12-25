<?php
$secilen = isset($_GET['v']) ? sanitize_text_field(wp_unslash($_GET['v'])) : '';
if (!preg_match('/^[\w-]{11}$/', $secilen)) $secilen = '';
$durum = rb_canli_durum();
$canli = $durum['canli'] && $durum['vid'] ? $durum['vid'] : rb_yt_id(get_theme_mod('rb_yt_canli'));
$videolar = rb_yt_videolar(9);
$vid = $secilen ?: ($canli ?: ($videolar[0]['id'] ?? ''));
$baslik = $vid === $canli && $canli ? 'Canlı yayın' : 'RBarut33';
foreach (rb_yt_videolar() as $v) if ($v['id'] === $vid) $baslik = $v['baslik'];
get_header();
?>
<div class="rb-izle">
  <div class="rb-izle-sol">
    <div class="rb-oynatici">
    <?php if ($vid): ?>
      <iframe src="<?php echo esc_url('https://www.youtube.com/embed/'.$vid.'?rel=0'); ?>" title="<?php echo esc_attr($baslik); ?>" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
    <?php else: ?>
      <p>Şu an yayın yok.</p>
    <?php endif; ?>
    </div>
    <h1><?php echo esc_html($baslik); ?></h1>
    <div class="rb-yazar"><?php echo rb_avatar_img(rb_kanal_foto()); ?><div><b>RBarut33</b><small><?php echo esc_html(rb_platform_listesi()['yt']['sayi'].' abone'); ?></small></div>
      <a class="rb-abone-btn" href="<?php echo esc_url(RB_YT_KANAL.'?sub_confirmation=1'); ?>" target="_blank" rel="noopener">Abone ol</a>
      <button type="button" class="rb-cip" id="rb-paylas">Paylaş</button></div>
  </div>
  <aside class="rb-izle-sag">
    <?php if ($vid && $vid === $canli): ?>
    <div class="rb-sekme">
      <button type="button" class="secili" data-sekme="rb-site">Site sohbeti</button>
      <button type="button" data-sekme="rb-yt">YouTube sohbeti</button>
    </div>
    <?php endif; ?>
    <div id="rb-site">
      <?php if (is_user_logged_in() && rb_onayli(get_current_user_id())) rb_sohbet_kutusu(false);
      else { echo '<div class="rb-orta-kutu"><p>Sohbet onaylı üyelere açık.</p><p><a class="rb-cip" href="'.esc_url(rb_url('chat')).'">Sohbete katıl</a></p></div>'; } ?>
    </div>
    <?php if ($vid && $vid === $canli): ?>
    <div id="rb-yt" hidden><iframe title="YouTube sohbeti" src="<?php echo esc_url('https://www.youtube.com/live_chat?v='.$vid.'&embed_domain='.wp_parse_url(home_url(), PHP_URL_HOST)); ?>"></iframe></div>
    <?php endif; ?>
  </aside>
  <?php if ($videolar): ?>
  <div class="rb-izle-alt"><h2>Diğer videolar</h2><div class="rb-izgara">
    <?php foreach ($videolar as $v) if ($v['id'] !== $vid) rb_video_karti($v); ?>
  </div></div>
  <?php endif; ?>
</div>
<?php get_footer(); ?>
