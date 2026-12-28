<?php get_header(); $videolar = rb_yt_videolar(15); ?>
<section class="rb-kanal">
  <img src="<?php echo esc_url(rb_kanal_foto()); ?>" data-yedek="<?php echo esc_url(get_template_directory_uri().'/assets/profil.png'); ?>" alt="" referrerpolicy="no-referrer">
  <div>
    <h1>RBarut33</h1>
    <p>@RBarut33<?php echo ' · '.esc_html(rb_platform_listesi()['yt']['sayi']).' abone'; ?></p>
    <p><a class="rb-abone-btn" href="<?php echo esc_url(RB_YT_KANAL.'?sub_confirmation=1'); ?>" target="_blank" rel="noopener">Abone ol</a>
       <a class="rb-cip" href="<?php echo esc_url(RB_YT_KANAL); ?>" target="_blank" rel="noopener">YouTube’da aç</a></p>
  </div>
</section>
<nav class="rb-kanal-sekmeler" aria-label="YouTube kanal bölümleri">
  <a class="secili" href="<?php echo esc_url(rb_url('youtube')); ?>">Videolar</a>
  <a href="<?php echo esc_url(rb_url('canli')); ?>">Canlı yayın</a>
  <a href="<?php echo esc_url(RB_YT_KANAL.'/live'); ?>" target="_blank" rel="noopener">YouTube'da aç</a>
</nav>
<div class="rb-cipler">
  <button type="button" class="secili" data-sirala="tarih">En yeni</button>
  <button type="button" data-sirala="izlenme">Popüler</button>
</div>
<?php if ($videolar): ?>
<div class="rb-izgara" id="rb-videolar">
<?php foreach ($videolar as $v) {
    echo '<div data-tarih="'.(int) $v['tarih'].'" data-izlenme="'.(int) $v['izlenme'].'">';
    rb_video_karti($v);
    echo '</div>';
} ?>
</div>
<?php else: ?>
<p class="rb-bos">Videolar şu an alınamadı.<?php if (current_user_can('manage_options')) echo ' Özelleştir → RBarut33 Ayarları bölümüne kanal kimliğini (UC…) yaz.'; ?></p>
<?php endif; ?>
<?php get_footer(); ?>
