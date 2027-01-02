<?php
/** Profildeki odalar (salt goruntuleme). $args: uid, yonet (kendi profili)
 *  Oda kurma/duzenleme/silme sohbet bolumunden yapilir; burada yalniz listelenir. */
if (!defined('ABSPATH')) exit;
$uid = (int) ($args['uid'] ?? 0);
$yonet = !empty($args['yonet']);
$odalar = rb_uye_odalari($uid);
if (!$odalar) return;
?>
<div class="ozellik-kutu">
  <h3><?php echo $yonet ? 'Odalarım' : 'Sohbet odaları'; ?></h3>
  <?php foreach ($odalar as $o) : ?>
    <div class="ozellik-satir"><div><?php echo esc_html($o->ad); ?><small><?php echo esc_html($o->duyuru); ?></small></div><div class="dugmeler"><a class="dugme" href="<?php echo esc_url(rb_oda_url($o->id)); ?>">Odaya gir</a></div></div>
  <?php endforeach; ?>
  <?php if ($yonet) : ?><p style="font-size:13px;color:var(--soluk);margin-top:8px">Yeni oda kurmak, düzenlemek veya silmek için <a href="<?php echo esc_url(rb_sayfa_url('sohbet')); ?>">sohbet bölümüne</a> git.</p><?php endif; ?>
</div>
