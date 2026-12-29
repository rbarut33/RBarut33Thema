<?php
if (!defined('ABSPATH')) { exit; }

/* Hata bilgileri URL'den güvenli biçimde alınır; serbest HTML gösterilmez. */
$rb_bolum_adi = sanitize_text_field(wp_unslash($_GET['bolum'] ?? ''));
$rb_bolum_adi = preg_replace('~[^\p{L}\p{N} \-]~u', '', mb_substr($rb_bolum_adi, 0, 40));
$rb_neden = !empty($rb_hata_404) ? '404' : sanitize_key(wp_unslash($_GET['neden'] ?? ($rb_hata_neden ?? 'bilinmiyor')));
$rb_from = esc_url_raw(wp_unslash($_GET['from'] ?? ''));
$rb_from = $rb_from ? wp_validate_redirect($rb_from, '') : '';
if ($rb_from && wp_parse_url($rb_from, PHP_URL_HOST) !== wp_parse_url(home_url('/'), PHP_URL_HOST)) { $rb_from = ''; }

$rb_nedenler = [
    'feed' => ['veri kaynağına ulaşılamadı', '502', [
        'Sunucu veya veri kaynağı geçici olarak yanıt vermiyor olabilir.',
        'İçerik isteği zaman aşımına uğramış olabilir.',
        'Bağlantıda geçici bir kesinti yaşanmış olabilir.',
    ]],
    'ag' => ['internet bağlantısı kesildi', '', [
        'Mobil veri ya da Wi-Fi bağlantısı kopmuş olabilir.',
        'Bağlantı yavaş olduğunda istek tamamlanamamış olabilir.',
    ]],
    'sunucu' => ['sunucu yanıt vermedi', '503', [
        'Sunucu geçici olarak yoğun veya bakımda olabilir.',
        'Sunucu tarafındaki işlem şu anda tamamlanamıyor olabilir.',
    ]],
    'yasak' => ['bu adrese erişilemiyor', '403', [
        'Bu adres veya içerik için erişim izni bulunmuyor olabilir.',
        'Bağlantı eski ya da hatalı olabilir.',
    ]],
    '404' => ['aradığınız sayfa bulunamadı', '404', [
        'Adres değiştirilmiş veya kaldırılmış olabilir.',
        'Bağlantıda yazım hatası bulunabilir.',
    ]],
    '500' => ['sunucu içinde beklenmeyen bir hata oluştu', '500', [
        'İstek işlenirken sunucu tarafında beklenmeyen bir durum oluştu.',
        'Bir süre sonra yeniden deneyebilirsiniz.',
    ]],
    '502' => ['sunucudan geçersiz yanıt alındı', '502', [
        'Sunucu ile bağlantı kurulan hizmet geçerli yanıt vermemiş olabilir.',
        'Sorun geçici olabilir; daha sonra yeniden deneyebilirsiniz.',
    ]],
    '503' => ['hizmet geçici olarak kullanılamıyor', '503', [
        'Site bakımda veya geçici olarak yoğun olabilir.',
        'Lütfen bir süre sonra yeniden deneyin.',
    ]],
    '504' => ['sunucu yanıtı zaman aşımına uğradı', '504', [
        'İstek için ayrılan süre dolmuş olabilir.',
        'Bağlantı veya sunucu yoğunluğu nedeniyle işlem tamamlanamamış olabilir.',
    ]],
    'bilinmiyor' => ['beklenmeyen bir sorun oluştu', '', [
        'Sayfa beklenmeyen bir durumla karşılaştı.',
        'Sayfayı yenileyerek yeniden deneyebilirsiniz.',
    ]],
];
$rb_hata = $rb_nedenler[$rb_neden] ?? $rb_nedenler['bilinmiyor'];
$rb_baslik = ($rb_bolum_adi !== '' ? $rb_bolum_adi . ' bölümünde ' : 'Bu sayfada ') . $rb_hata[0];
$rb_pg['title'] = $rb_bolum_adi !== '' ? $rb_bolum_adi . ' açılamadı' : 'Bir Sorun Oluştu';
$rb_pg['desc'] = 'RBarut33 hata bilgilendirme sayfası.';
$rb_hata_kodu = $rb_hata[1];
?>
<section class="rb-hata-sayfasi" aria-labelledby="rb-hata-baslik">
  <div class="rb-hata-ust">
    <span class="rb-hata-isaret" aria-hidden="true">!</span>
    <div>
      <p class="rb-hata-etiket">RBARUT33 · HATA BİLGİLENDİRME</p>
      <h1 id="rb-hata-baslik"><?php echo esc_html($rb_hata_kodu ? $rb_hata_kodu . ' · ' : ''); ?><?php echo esc_html(ucfirst($rb_baslik)); ?></h1>
    </div>
  </div>
  <div class="rb-hata-icerik">
    <h2>Ne oldu?</h2>
    <p><?php echo esc_html(ucfirst($rb_baslik)); ?>.</p>
    <h2>Olası nedenler</h2>
    <ul>
      <?php foreach ($rb_hata[2] as $rb_madde): ?>
        <li><?php echo esc_html($rb_madde); ?></li>
      <?php endforeach; ?>
    </ul>
    <?php if (!empty($rb_bakim_mesaji)): ?>
      <p class="rb-hata-bilgi"><?php echo esc_html($rb_bakim_mesaji); ?></p>
    <?php endif; ?>
    <p>Sayfayı yenileyerek tekrar deneyebilirsiniz. Sorun devam ederse aşağıdaki bilgileri kopyalayıp bize iletebilirsiniz.</p>
    <div class="rb-hata-eylemler">
      <a class="rb-hata-ana" href="<?php echo esc_url(rb_url('web')); ?>">Ana sayfaya dön</a>
      <button type="button" class="rb-hata-yenile" onclick="window.location.reload()">Yeniden dene</button>
    </div>
    <?php
      $rb_hf = [
        'tur' => trim(($rb_hata_kodu ? $rb_hata_kodu . ' - ' : '') . ucfirst($rb_baslik)),
        'bolum' => $rb_bolum_adi,
        'neden' => $rb_neden,
        'adres' => $rb_from,
      ];
      require get_template_directory() . '/inc/hata-formu.php';
    ?>
  </div>
</section>
