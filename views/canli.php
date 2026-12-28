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
<div class="rb-izle<?php echo $vid && $vid === $canli ? '' : ' rb-izle-tek'; ?>">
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
      <button type="button" class="rb-cip" data-paylas="" title="Paylaş" aria-label="Paylaş"><?php echo rb_ikon('paylas'); ?></button>
      <?php echo rb_gonder_dugmesi($vid ? add_query_arg('v', $vid, rb_url('canli')) : rb_url('canli'), $baslik, 'rb-cip'); ?></div>
  </div>
  <?php if ($vid && $vid === $canli): ?>
  <aside class="rb-izle-sag">
    <div id="rb-yt">
      <p class="rb-yt-baslik">YouTube canlı sohbeti</p>
      <iframe title="YouTube sohbeti" src="<?php echo esc_url('https://www.youtube.com/live_chat?v='.$vid.'&embed_domain='.wp_parse_url(home_url(), PHP_URL_HOST)); ?>"></iframe>
      <p class="rb-yt-mobil"><a class="rb-abone-btn" href="<?php echo esc_url('https://www.youtube.com/watch?v='.$vid); ?>" target="_blank" rel="noopener">YouTube sohbetine yaz</a><small>YouTube, sohbetini telefonda site içine koymaya izin vermiyor.</small></p>
    </div>
  </aside>
  <?php endif; ?>
  <?php if ($videolar): ?>
  <div class="rb-izle-alt"><h2>Diğer videolar</h2><div class="rb-izgara">
    <?php foreach ($videolar as $v) if ($v['id'] !== $vid) rb_video_karti($v); ?>
  </div></div>
  <?php endif; ?>
</div>
<?php get_footer(); ?>
