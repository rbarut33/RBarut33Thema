</main>
<?php if (rb_bolum() === 'yt'): ?>
<nav class="rb-alt">
<?php foreach (rb_menu_ogeleri() as $o): ?>
  <a class="<?php echo rb_aktif_sayfa() === $o[0] ? 'secili' : ''; ?>" href="<?php echo esc_url(rb_url($o[0])); ?>"><?php echo rb_ikon($o[1]); ?><span><?php echo esc_html($o[2]); ?></span><?php if ($o[0] === 'mesajlar') echo '<em class="rb-sayac" data-rozet="mesajlar" hidden></em>'; ?></a>
<?php endforeach; ?>
</nav>
<?php endif; ?>
<button type="button" id="rb-yukari" aria-label="Yukarı çık" title="Yukarı çık" hidden>↑</button>
<?php wp_footer(); ?>
</body>
</html>
