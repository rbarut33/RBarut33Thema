<?php
/** Profildeki odalar. $args: uid, yonet (kendi profili) */
if (!defined('ABSPATH')) exit;
$uid = (int) ($args['uid'] ?? 0);
$yonet = !empty($args['yonet']);
$odalar = rb_uye_odalari($uid);
if (!$odalar && !$yonet) return;
?>
<div class="ozellik-kutu">
  <h3><?php echo $yonet ? 'Odalarım' : 'Sohbet odaları'; ?></h3>
  <?php foreach ($odalar as $o) : ?>
    <?php if ($yonet) : ?>
    <form class="iletisim-form oda-form" data-id="<?php echo (int) $o->id; ?>">
      <input name="ad" value="<?php echo esc_attr($o->ad); ?>" maxlength="30" aria-label="Oda adı" required>
      <input name="duyuru" value="<?php echo esc_attr($o->duyuru); ?>" maxlength="300" placeholder="Oda tanıtımı" aria-label="Oda tanıtımı">
      <div class="dugmeler" style="justify-content:flex-start"><a class="dugme" href="<?php echo esc_url(rb_oda_url($o->id)); ?>">Odaya gir</a><button class="dugme" type="submit">Kaydet</button><button class="dugme" type="button" data-oda-sil>Sil</button></div>
    </form>
    <?php else : ?>
    <div class="ozellik-satir"><div><?php echo esc_html($o->ad); ?><small><?php echo esc_html($o->duyuru); ?></small></div><div class="dugmeler"><a class="dugme" href="<?php echo esc_url(rb_oda_url($o->id)); ?>">Odaya katıl</a></div></div>
    <?php endif; ?>
  <?php endforeach; ?>
  <?php if ($yonet && (count($odalar) < RB_ODA_SINIR || rb_yetki_kontrol('asistan'))) : ?>
    <form class="iletisim-form oda-form" data-id="0">
      <input name="ad" placeholder="Yeni oda adı" aria-label="Yeni oda adı" maxlength="30" required>
      <input name="duyuru" placeholder="Oda tanıtımı (profilinde görünür)" aria-label="Oda tanıtımı" maxlength="300">
      <div class="dugmeler" style="justify-content:flex-start"><button class="dugme" type="submit">Oda kur</button></div>
    </form>
  <?php endif; ?>
</div>
