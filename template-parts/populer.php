<?php if (!defined('ABSPATH')) exit;
$p = rb_populer();
$uye = !empty($p['uye']) ? get_userdata((int) $p['uye']['user_id']) : false;
?>
<?php if ($p['yazilar']) : ?>
<div class="bolum">
  <h3>En çok yorumlanan</h3>
  <?php foreach ($p['yazilar'] as $y) : ?>
    <div class="satir"><a href="<?php echo esc_url(get_permalink($y['ID'])); ?>"><?php echo esc_html(get_the_title($y['ID'])); ?><small><?php echo (int) $y['comment_count']; ?> yorum<?php $g = (int) get_post_meta($y['ID'], 'rb_goruntulenme', true); if ($g) echo ' · ' . $g . ' görüntülenme'; ?></small></a></div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<?php if ($uye) : ?>
<div class="bolum">
  <h3>En popüler üye</h3>
  <div class="satir" data-profil-kart="<?php echo (int) $uye->ID; ?>"><?php echo rb_foto($uye->ID, 28); ?><div><?php echo esc_html($uye->display_name); ?><small><?php echo (int) $p['uye']['sayi']; ?> yorum</small></div></div>
</div>
<?php endif; ?>
