<?php
/**
 * Yorum şablonu — tek yazı sayfasında single.php kendi yorum listesini
 * gösterir; bu dosya başka bağlamlarda (örn. sayfa yorumları) kullanılır.
 */
if (!defined('ABSPATH')) exit;
if (post_password_required()) return;
?>
<div class="yorumlar" id="yorumlar">
  <h3>Yorumlar</h3>
  <?php if (have_comments()) : ?>
    <div id="yorumListe">
    <?php wp_list_comments(array('style' => 'div', 'avatar_size' => 44)); ?>
    </div>
  <?php endif; ?>
  <?php comment_form(array(
      'title_reply' => '',
      'class_submit' => 'dugme',
      'label_submit' => 'Gönder',
  )); ?>
</div>
