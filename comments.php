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
  <?php if (is_user_logged_in()) : ?>
    <?php comment_form(array(
        'title_reply' => '',
        'class_submit' => 'dugme',
        'label_submit' => 'Gönder',
    )); ?>
  <?php else : ?>
    <p style="font-size:14px">Yorum yapmak için <a href="<?php echo esc_url(add_query_arg('don', urlencode(get_permalink()), rb_sayfa_url('giris'))); ?>">giriş yap</a> ya da <a href="<?php echo esc_url(rb_sayfa_url('kayit')); ?>">kayıt ol</a>.</p>
  <?php endif; ?>
</div>
