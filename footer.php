</main>
<?php if (rb_bolum() === 'yt'): ?>
<nav class="rb-alt">
  <a href="<?php echo esc_url(rb_url('web')); ?>" title="Web sitesi" aria-label="Web sitesi"><?php echo rb_ikon('ev'); ?><span>Web</span></a>
<?php foreach (rb_menu_ogeleri() as $o): ?>
  <a class="<?php echo rb_aktif_sayfa() === $o[0] ? 'secili' : ''; ?>"<?php echo rb_aktif_sayfa() === $o[0] ? ' aria-current="page"' : ''; ?> href="<?php echo esc_url(rb_url($o[0])); ?>"><?php echo rb_ikon($o[1]); ?><span><?php echo esc_html($o[2]); ?></span><?php if ($o[0] === 'mesajlar') echo '<em class="rb-sayac" data-rozet="mesajlar" hidden></em>'; ?></a>
<?php endforeach; ?>
</nav>
<?php endif; ?>
<?php wp_footer(); ?>
</body>
</html>
