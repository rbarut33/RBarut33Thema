<?php if (!defined('ABSPATH')) exit;
$kod = '<input name="kod" class="kod" inputmode="numeric" autocomplete="one-time-code" pattern="\d{6}" maxlength="6" placeholder="6 haneli kod" required>';
$ad  = '<input name="ad" placeholder="Kullanıcı adı" autocomplete="username" autocapitalize="none" required>';
$rb_parca = isset($_GET['parca']);
if (!$rb_parca) { get_header(); echo '<div class="kollar"><main class="sol"><div id="otpKutu" class="otp-kutu">'; }
?>
<div data-otp-parca><h2><?php echo esc_html(array('giris'=>'OTP ile giriş','kayit'=>'OTP ile kayıt','kur'=>'Uygulamayı bağla','soru'=>'Gizli soru','kurtar'=>'Hesap kurtarma','cevap'=>'Gizli sorun','hesap'=>'OTP ayarları')[$s]); ?></h2>
<?php if ($hata) echo '<p class="hata">' . esc_html($hata) . '</p>'; ?>

<?php if ($s === 'kur') :
    $yeni = $d['mod'] === 'kayit';
    $anahtar = rb_otp_b32(rb_otp_coz($yeni ? $d['anahtar'] : rb_otp_m($d['uid'], 'pending')));
    $site = get_bloginfo('name'); $kim = $yeni ? $d['ad'] : get_userdata($d['uid'])->user_login;
    $uri = 'otpauth://totp/' . rawurlencode($site) . ':' . rawurlencode($kim) . '?secret=' . $anahtar . '&issuer=' . rawurlencode($site) . '&algorithm=SHA1&digits=6&period=30'; ?>
  <a class="btn uyg" href="<?php echo esc_attr($uri); ?>">Uygulamaya Ekle</a>
  <div id="qr" data-uri="<?php echo esc_attr($uri); ?>"></div>
  <p>Yedek anahtar: <code id="an"><?php echo esc_html($anahtar); ?></code></p>
  <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('an').textContent)">Anahtarı kopyala</button>
<?php elseif ($s === 'soru') : ?>
  <p>Aşağıdaki alana, hesabını kurtarmak için sadece senin anlayacağın bir soru hazırla ve aşağısına cevabını yaz.</p>
  <p class="hata"><b>Uyarı:</b> Cevabı sadece senin bildiğinden emin ol. Bu soruyu cevaplayabilen kişi “Koduma erişemiyorum” yoluyla hesabını ele geçirebilir ve hesabını kaybedebilirsin. Cevabını ve doğrulama kodunu kimseye verme. Böyle bir durum yaşarsan <a href="mailto:<?php echo esc_attr(antispambot(get_theme_mod('rb_iletisim_eposta', get_option('admin_email')))); ?>">iletişim</a> bölümünden destek almayı unutma.</p>
<?php elseif ($s === 'cevap') : ?>
  <p><b><?php echo esc_html($gsoru); ?></b></p>
<?php elseif ($s === 'hesap') : ?>
  <p>Doğrulama uygulamasını sıfırlamak için mevcut kodu yaz.</p>
<?php endif; ?>

<form method="post" action="<?php echo esc_url(rb_otp_url($s)); ?>">
<?php wp_nonce_field('rb_otp', '_rbotp');
if ($s === 'giris') echo $ad . $kod . '<button>Giriş yap</button>';
elseif ($s === 'kayit' || $s === 'kurtar') echo $ad . '<button>Devam</button>';
elseif ($s === 'kur') echo $kod . '<button>Doğrula</button>';
elseif ($s === 'soru') echo '<textarea name="soru" minlength="10" maxlength="200" placeholder="Sorun" required></textarea><input name="cevap" minlength="3" placeholder="Cevabın" autocomplete="off" required>' . ($kod_iste ? $kod : '') . '<button>Kaydet</button>';
elseif ($s === 'cevap') echo '<input name="cevap" placeholder="Cevabın" autocomplete="off" required><button>Gönder</button>';
elseif ($s === 'hesap') echo $kod . '<button>Uygulamayı sıfırla</button>';
?>
</form>
<?php if ($s === 'giris') : ?><p><a href="<?php echo esc_url(rb_otp_url('kurtar')); ?>">Koduma erişemiyorum</a> · <a href="<?php echo esc_url(rb_otp_url('kayit')); ?>">OTP ile kayıt ol</a></p>
<?php elseif ($s === 'hesap') : ?><p><a href="<?php echo esc_url(rb_otp_url('soru')); ?>">Gizli soruyu değiştir</a></p><?php endif; ?>
<p><a href="<?php echo esc_url(home_url('/')); ?>">Vazgeç</a></p>
</div>
<?php if (!$rb_parca) { echo '</div></main>'; get_template_part('template-parts/sag-menu'); echo '</div>'; get_footer(); }
