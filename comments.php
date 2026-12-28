<?php if (post_password_required()) return; ?>
<section class="rb-yorumlar" id="comments">
  <div class="rb-baslik"><h2>💬 <?php echo (int) get_comments_number(); ?> yorum</h2>
  <?php if (get_comments_number() > 1): ?><span><button type="button" class="rb-kucuk secili" data-yorum="yeni">Sıralama: normal</button> <button type="button" class="rb-kucuk" data-yorum="begeni">En beğenilen</button></span><?php endif; ?></div>
  <?php if (!have_comments() && comments_open()): ?><p class="rb-bos rb-ilk-yorum">Henüz kimse yorum yapmamış. İlk yorumu sen yazmak ister misin?</p><?php endif; ?>
  <?php
  comment_form([
      'title_reply' => '', 'title_reply_to' => '%s kişisine yanıt yaz', 'logged_in_as' => '', 'comment_notes_before' => '', 'label_submit' => 'Yorumu gönder',
      'comment_field' => '<div class="rb-emojiler">'.implode('', array_map(function ($e) { return '<button type="button" class="rb-kucuk" data-emoji="'.$e.'">'.$e.'</button>'; }, ['👍', '❤️', '😂', '😍', '👏', '🙏', '🔥', '🤔'])).'</div><p class="comment-form-comment"><textarea id="comment" name="comment" rows="4" maxlength="2000" placeholder="Fikrini yaz…" aria-label="Yorum" required></textarea><small id="rb-sayi">0 / 2000</small></p>',
  ]);
  ?>
  <?php if (have_comments()): ?>
  <ol class="rb-yorum-liste"><?php wp_list_comments(['style' => 'ol', 'avatar_size' => 40]); ?></ol>
  <?php the_comments_pagination(); ?>
  <?php endif; ?>
</section>
