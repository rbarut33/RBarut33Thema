<?php
/**
 * Galaxy Bordo — tema ici e-posta sistemi (eklenti gerekmez).
 * E-posta sablonlari, gonderim testleri, gonderim kayitlari ve gorunum ayarlari.
 * Eski "E-posta" eklentisi (RB33_Mail) ile ayni sablon/ayar yapisi kullanilir;
 * eklenti kuruluysa tema onun ayarlarini da okur, ancak bu dosya tek basina calisir.
 *
 * Ayarlar: rb33_mail_v101 (genel), rb33_tpl_<id> (sablonlar)
 * Kayitlar: wp_rb33_mail_v101_log
 */
if (!defined('ABSPATH')) exit;

final class RB_Eposta {
    const OPT = 'rb33_mail_v101';
    const LOG = 'rb33_mail_v101_log';

    static function defaults() {
        return array(
            'site'       => get_bloginfo('name') ?: 'RBarut33',
            'url'        => home_url('/'),
            'logo'       => get_template_directory_uri() . '/assets/img/logo.png',
            'from_name'  => get_bloginfo('name') ?: 'RBarut33',
            'from_email' => get_option('admin_email'),
            'background' => '#F7F1E5',
            'button'     => '#800020',
            'line'       => '#D6B66A',
            'test_email' => get_option('admin_email'),
        );
    }
    static function settings() {
        return wp_parse_args((array) get_option(self::OPT, array()), self::defaults());
    }

    /** Sablonlar: id => [etiket, konu, baslik, mesaj, buton] */
    static function presets() {
        return array(
            'signup_verify'    => array('Yeni üyelik doğrulama', 'Doğrulama kodunuz: {{dogrulama_kodu}}', 'Hesap Oluşturma Doğrulama Sistemi', "Merhaba {{kullanici_adi}},\nRBarut33 hesabınızı oluşturma isteğinizi doğrulamak için aşağıdaki bağlantıyı kullanın.\nDoğrulama bağlantısı: {{dogrulama_baglantisi}}\nBağlantı {{baglanti_son_gecerlilik}} tarihine kadar geçerlidir.\nKodu veya bağlantıyı kimseyle paylaşmayın. Bu işlemi siz başlatmadıysanız bu e-postayı dikkate almayıp silebilirsiniz.", ''),
            'welcome'          => array('Üyelik tamamlandı', 'RBarut33 üyeliğiniz tamamlandı', 'RBarut33 Ailesine Hoş Geldiniz', "Merhaba {{kullanici_adi}},\nÜyeliğiniz başarıyla tamamlandı. RBarut33 içeriklerini keşfedebilir ve hesabınızı kullanmaya başlayabilirsiniz.", 'Siteyi ziyaret et'),
            'weekly_digest'    => array('Haftalık yazı özeti', 'RBarut33 haftalık özet', 'Son bir haftanın yazıları', "Merhaba {{kullanici_adi}},\nSon bir haftada yayımlanan yazılar:\n{{yazi_listesi_html}}\nTercihlerinizi değiştirmek için: {{abonelik_yonetim_baglantisi}}\nAboneliğinizi sonlandırmak için: {{abonelikten_ayrilma_baglantisi}}", 'Yazılara git'),
            'author_published' => array('Yazar yazısı yayınlandı', 'Yazınız yayınlandı: {{yazi_basligi}}', 'Yazınız yayınlandı', "Merhaba {{kullanici_adi}},\nGöndermiş olduğunuz \"{{yazi_basligi_html}}\" başlıklı yazınız {{gonderim_tarihi}} saat {{gonderim_saati}} itibarıyla yayınlanmıştır.\nKatkınız için teşekkür ederiz.\nSaygılarımla,\n{{imza_adi}}", 'Yazıyı oku'),
            'new_member_admin' => array('Yöneticiye yeni üye', 'Yeni üye kaydı – RBarut33', 'Yeni Üyelik Bildirimi', "RBarut33 üzerinde yeni bir üyelik kaydı gerçekleşti.\nKullanıcı adı: {{kullanici_adi}}\nİşlem zamanı: {{gonderim_tarihi}} {{gonderim_saati}}\nÜyelik bilgilerini yönetim panelinden kontrol edebilirsiniz.", 'Üyeleri görüntüle'),
            'password_reset'   => array('Şifre sıfırlama', 'Şifre sıfırlama isteğiniz – RBarut33', 'Şifre Sıfırlama Sistemi', "Merhaba {{kullanici_adi}},\nHesabınız için şifre sıfırlama isteği alındı. Şifrenizi yenilemek için aşağıdaki güvenli bağlantıyı kullanın.\nBağlantının son geçerlilik zamanı: {{baglanti_son_gecerlilik}}\nBu isteği siz yapmadıysanız bağlantıyı açmayın; mevcut şifreniz bu e-posta nedeniyle değişmez.", 'Şifremi sıfırla'),
            'password_changed' => array('Şifre değiştirildi', 'Şifreniz değiştirildi – RBarut33', 'Şifre Değişikliği Bilgilendirmesi', "Merhaba {{kullanici_adi}},\nRBarut33 hesabınızın şifresi değiştirildi.\nİşlem zamanı: {{gonderim_tarihi}} {{gonderim_saati}}\nBu değişikliği siz yapmadıysanız hesabınızın güvenliğini kontrol edin ve yöneticiyle iletişime geçin.", 'Hesabımı kontrol et'),
            'email_verify'     => array('E-posta değişikliği doğrulama', 'Yeni e-posta adresinizi doğrulayın – RBarut33', 'E-posta Değişikliği Doğrulama', "Merhaba {{kullanici_adi}},\nHesabınızın e-posta adresini değiştirmek için doğrulama istendi.\nDoğrulama bağlantısı: {{dogrulama_baglantisi}}\nBağlantının son geçerlilik zamanı: {{baglanti_son_gecerlilik}}\nBu isteği siz yapmadıysanız bağlantıyı kullanmayın.", 'E-postamı doğrula'),
            'email_changed'    => array('E-posta değiştirildi', 'E-posta adresiniz güncellendi – RBarut33', 'E-posta Adresi Değişikliği', "Merhaba {{kullanici_adi}},\nHesabınıza bağlı e-posta adresi güncellendi.\nİşlem zamanı: {{gonderim_tarihi}} {{gonderim_saati}}\nBu işlem size ait değilse hesap güvenliğinizi kontrol edin.", 'Hesap ayarları'),
            'account_changed'  => array('Hesap bilgileri değişikliği', 'Hesap bilgileriniz güncellendi – RBarut33', 'Hesap Bilgileri Güncellendi', "Merhaba {{kullanici_adi}},\nHesap bilgilerinizde bir değişiklik kaydedildi.\nİşlem zamanı: {{gonderim_tarihi}} {{gonderim_saati}}\nBu değişiklik size ait değilse site yönetimiyle iletişime geçin.", 'Hesabımı görüntüle'),
            'new_post'         => array('Yeni yazı yayımlandı', 'Yeni yazı: {{yazi_basligi}} – RBarut33', 'Yeni Bir Yazı Yayımlandı', "Merhaba {{kullanici_adi}},\nRBarut33 üzerinde yeni bir yazı yayımlandı.\n{{yazi_basligi}}\n{{yazi_ozeti}}\nYazının bağlantısı: {{yazi_baglantisi}}\nAbonelikten ayrılma: {{abonelikten_ayrilma_baglantisi}}", 'Yazıyı oku'),
            'subscribe_verify' => array('Yayın aboneliği doğrulama', 'Yayın aboneliğinizi doğrulayın – RBarut33', 'Yayın Aboneliği Doğrulama', "Merhaba {{kullanici_adi}},\nYeni yazı bildirimlerini almak için abonelik doğrulamanız gerekiyor.\nDoğrulama bağlantısı: {{dogrulama_baglantisi}}\nBu bağlantı {{baglanti_son_gecerlilik}} tarihine kadar geçerlidir.\nİsteği siz yapmadıysanız bu e-postayı dikkate almayın.", ''),
            'unsubscribe'      => array('Abonelikten ayrılma', 'Yayın aboneliğiniz sonlandırıldı – RBarut33', 'Abonelikten Ayrılma Bilgilendirmesi', "Merhaba {{kullanici_adi}},\nRBarut33 yeni yazı bildirimleri aboneliğiniz sonlandırıldı. Bu adrese yeni yazı bildirimleri gönderilmeyecek.\nYeniden abone olmak isterseniz sitemizi ziyaret edebilirsiniz.", 'Siteyi ziyaret et'),
            'system_admin'     => array('Önemli sistem bildirimi', 'Önemli sistem bildirimi – RBarut33', 'Yönetici Sistem Bildirimi', "RBarut33 sisteminde yönetici incelemesi gerektiren bir durum bildirildi.\nBildirim: {{mesaj}}\nZaman: {{gonderim_tarihi}} {{gonderim_saati}}\nAyrıntıları yönetim panelinden kontrol edin.", 'Yönetim paneli'),
            'security'         => array('Hesap güvenliği', 'Hesap güvenliği bildirimi – RBarut33', 'Hesap Güvenliği Bilgilendirmesi', "Merhaba {{kullanici_adi}},\nHesabınızın güvenliğiyle ilgili bir bildirim oluşturuldu.\n{{mesaj}}\nZaman: {{gonderim_tarihi}} {{gonderim_saati}}\nŞüpheli bir durum fark ederseniz şifrenizi değiştirin.", 'Hesabımı koru'),
            'admin_notice'     => array('Yönetici kullanıcı bilgilendirmesi', 'RBarut33 yönetiminden bilgilendirme', 'Yönetici Bilgilendirmesi', "Merhaba {{kullanici_adi}},\nRBarut33 yönetiminden size bir bilgilendirme gönderildi.\n{{mesaj}}\nGönderim zamanı: {{gonderim_tarihi}} {{gonderim_saati}}", 'Siteyi ziyaret et'),
            'comment_received' => array('Misafir yorum alındı', 'Yorumun alındı – RBarut33', 'Yorumun Alındı', "Merhaba {{kullanici_adi}},\n\"{{yazi_basligi}}\" yazısına yaptığın yorum alındı.\n{{onay_bilgisi}}\nYorumlarını ve yanıt bildirimlerini aşağıdaki bağlantıdan yönetebilirsin.", 'Yorumlarımı yönet'),
            'comment_reply'    => array('Yoruma yanıt geldi', 'Yorumuna yanıt geldi – RBarut33', 'Yorumuna Yanıt Geldi', "Merhaba {{kullanici_adi}},\n\"{{yazi_basligi}}\" yazısındaki yorumuna yeni bir yanıt geldi:\n{{yanit_ozeti}}\nYanıtı okumak için aşağıdaki düğmeyi kullan.\nYorumu kaldırırsan yanıt bildirimi de sona erer.", 'Yanıtı oku'),
            'username_changed' => array('Kullanıcı adı değişti', 'Kullanıcı adın değişti – RBarut33', 'Kullanıcı Adı Değiştirildi', "Merhaba {{kullanici_adi}},\nKullanıcı adın {{eski_ad}} yerine {{yeni_ad}} oldu. Bundan sonra bu adla giriş yap.\nBu sen değilsen hemen bize ulaş.", 'Hesabımı görüntüle'),
            'extra_email_verify' => array('Ek e-posta doğrulama', 'Ek e-postanı doğrula – RBarut33', 'Ek E-posta Doğrulama', "Merhaba {{kullanici_adi}},\nBu adresi ({{yeni_eposta}}) hesabına ek (kurtarma) e-postası olarak eklemek için aşağıdaki bağlantıya dokun.\nDoğrulama bağlantısı: {{dogrulama_baglantisi}}\nBağlantı {{baglanti_son_gecerlilik}} tarihine kadar geçerlidir. Sen istemediysen bu e-postayı yok say.", 'E-postamı doğrula'),
            'extra_email_request' => array('Ek e-posta ekleme isteği', 'Ek e-posta ekleme isteği – RBarut33', 'Ek E-posta Ekleme İsteği', "Merhaba {{kullanici_adi}},\nHesabına {{yeni_eposta}} adresi eklenmek isteniyor. Bu sen değilsen hemen şifreni değiştir.", 'Hesabımı görüntüle'),
            'extra_email_removed' => array('E-posta kaldırıldı', 'E-posta hesaptan kaldırıldı – RBarut33', 'E-posta Hesaptan Kaldırıldı', "Merhaba {{kullanici_adi}},\n{{yeni_eposta}} adresi hesabından kaldırıldı. Bu sen değilsen hemen şifreni değiştir.", 'Hesabımı görüntüle'),
        );
    }
    static function tpl($id) {
        $p = self::presets();
        $base = isset($p[$id]) ? $p[$id] : array('', '', '', '', '');
        return wp_parse_args((array) get_option('rb33_tpl_' . $id, array()), array('enabled' => '1', 'subject' => $base[1], 'title' => $base[2], 'message' => str_replace('\\n', "\n", $base[3]), 'button' => $base[4]));
    }
    static function variables($vars) {
        $s = self::settings();
        return wp_parse_args($vars, array(
            'kullanici_adi' => 'Değerli okurumuz', 'baslik' => '', 'konu' => '', 'mesaj' => '',
            'gonderim_tarihi' => wp_date('d.m.Y'), 'gonderim_saati' => wp_date('H:i'),
            'buton_metni' => '', 'buton_baglantisi' => '', 'dogrulama_kodu' => '', 'dogrulama_baglantisi' => '',
            'baglanti_son_gecerlilik' => '', 'site_adi' => $s['site'], 'site_adresi' => $s['url'],
            'yazi_basligi' => '', 'yazi_basligi_html' => '', 'yazi_ozeti' => '', 'yazi_baglantisi' => '',
            'abonelikten_ayrilma_baglantisi' => '', 'yazi_listesi_html' => '', 'abonelik_yonetim_baglantisi' => '',
            'yanit_ozeti' => '', 'onay_bilgisi' => '', 'eski_ad' => '', 'yeni_ad' => '', 'yeni_eposta' => '',
            'imza_adi' => $s['site'],
        ));
    }
    static function fill($text, $vars) {
        return preg_replace_callback('/\{\{([a-z_]+)\}\}/u', function ($m) use ($vars) {
            return isset($vars[$m[1]]) ? (substr($m[1], -5) === '_html' ? (string) $vars[$m[1]] : esc_html((string) $vars[$m[1]])) : '';
        }, $text);
    }
    static function render($id, $vars = array()) {
        $s = self::settings(); $t = self::tpl($id); $vars = self::variables($vars);
        $vars['baslik'] = $t['title']; $vars['konu'] = $t['subject']; $vars['buton_metni'] = $t['button'];
        $title = self::fill($t['title'], $vars);
        $raw = str_replace(array("\r\n", "\r"), "\n", $t['message']);
        $body = '';
        foreach (explode("\n", $raw) as $line) {
            $trim = trim($line);
            if ($trim === '') { $body .= '<div style="height:8px;line-height:8px;font-size:1px">&nbsp;</div>'; continue; }
            if ($trim === '{{yazi_listesi_html}}') { $body .= '<div style="margin:8px 0 14px">' . self::fill('{{yazi_listesi_html}}', $vars) . '</div>'; continue; }
            if (strpos($line, '{{abonelik') !== false || strpos($line, '{{imza_adi}}') !== false || $trim === 'Saygılarımla,') continue;
            if (strpos($trim, '{{dogrulama_kodu}}') !== false) {
                $code = self::fill('{{dogrulama_kodu}}', $vars);
                $body .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:12px 0 18px;border:1px solid ' . esc_attr($s['line']) . ';border-left:4px solid ' . esc_attr($s['button']) . ';background:#fff"><tr><td align="center" style="padding:16px 12px"><div style="font-size:12px;font-weight:bold;letter-spacing:1px;color:#655b4c">DOĞRULAMA KODUNUZ</div><div style="padding:8px 0;font-family:Consolas,Monaco,monospace;font-size:30px;line-height:1.4;font-weight:bold;letter-spacing:7px;color:#000;user-select:all">' . esc_html($code) . '</div><div style="font-size:12px;line-height:1.5;color:#655b4c">Kodu seçerek kopyalayabilir ve doğrulama alanına yapıştırabilirsiniz.</div></td></tr></table>';
                continue;
            }
            if (strpos($trim, '{{dogrulama_baglantisi}}') !== false) {
                $verify = esc_url($vars['dogrulama_baglantisi']);
                if ($verify) {
                    $body .= '<div style="margin:12px 0 4px;font-size:14px;line-height:1.6;text-align:center">Doğrulama bağlantısı:</div>';
                    $body .= '<div style="margin:0 0 14px;font-size:14px;line-height:1.6;text-align:center;overflow-wrap:anywhere"><a href="' . $verify . '" style="color:#123c70;text-decoration:underline">' . esc_html($vars['dogrulama_baglantisi']) . '</a></div>';
                }
                continue;
            }
            $safe = self::fill($line, $vars);
            $safe = preg_replace_callback('~(https?://[^\s<]+)~u', function ($m) {
                $url = esc_url($m[1]);
                return '<a href="' . $url . '" style="color:#123c70;text-decoration:underline;overflow-wrap:anywhere">' . $m[1] . '</a>';
            }, $safe);
            $body .= '<div style="margin:0 0 7px;font-size:15px;line-height:1.75;color:#000;overflow-wrap:anywhere">' . $safe . '</div>';
        }
        $link = esc_url($vars['buton_baglantisi']);
        $button = '';
        $btnLabel = $t['button'] !== '' ? $t['button'] : 'Devam et';
        $textLink = '';
        if ($link && strpos($raw, '{{dogrulama_baglantisi}}') === false) {
            $textLink = '<table role="presentation" align="center" cellpadding="0" cellspacing="0" style="margin:18px auto 6px"><tr><td><a href="' . $link . '" style="display:inline-block;background:#8e0e2b;color:#fdf8e6;text-decoration:none;padding:12px 24px;border-radius:6px;font-weight:bold;font-size:15px">' . esc_html($btnLabel) . '</a></td></tr></table>';
        }
        $imza = strpos($raw, '{{imza_adi}}') !== false ? '<div style="margin:20px 0 0;font-size:15px;line-height:1.75;color:#000">Saygılarımla,<br>' . esc_html($vars['imza_adi'] ?? '') . '</div>' : '';
        $priv = esc_url((function_exists('get_privacy_policy_url') && get_privacy_policy_url()) ? get_privacy_policy_url() : $s['url']);
        $ad = esc_url($vars['abonelik_yonetim_baglantisi']);
        $sil = esc_url($vars['abonelikten_ayrilma_baglantisi']);
        if ($ad || $sil) {
            $textLink .= '<table role="presentation" align="center" cellpadding="0" cellspacing="0" style="margin:22px auto 6px"><tr>'
                . ($ad ? '<td style="padding:0 5px"><a href="' . $ad . '" style="display:inline-block;background:#8e0e2b;color:#fdf8e6;text-decoration:none;padding:11px 18px;border-radius:6px;font-size:14px">Tercihleri değiştir</a></td>' : '')
                . ($sil ? '<td style="padding:0 5px"><a href="' . $sil . '" style="display:inline-block;background:#fff;color:#8e0e2b;border:1px solid #8e0e2b;text-decoration:none;padding:10px 18px;border-radius:6px;font-size:14px">Aboneliği sonlandır</a></td>' : '')
                . '</tr></table>';
        }
        return '<!doctype html><html lang="tr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>@media only screen and (max-width:480px){.rb33-hdr,.rb33-hdr tbody,.rb33-hdr tr,.rb33-hdr td{display:block!important;width:100%!important}.rb33-logo-cell{text-align:center!important;padding:0 0 12px!important}.rb33-logo{width:180px!important;max-width:180px!important;margin:0 auto!important}.rb33-baslik-cell{text-align:center!important;font-size:20px!important}}</style></head><body style="margin:0;background:' . esc_attr($s['background']) . ';color:#000"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:' . esc_attr($s['background']) . ';font-family:Arial,sans-serif"><tr><td align="center" style="padding:16px"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:640px"><tr><td style="padding:20px 0 18px;border-bottom:2px solid ' . esc_attr($s['line']) . '"><table class="rb33-hdr" role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:640px"><tr><td class="rb33-logo-cell" width="130" valign="middle" style="width:130px;padding-right:16px"><img class="rb33-logo" src="' . esc_url($s['logo']) . '" width="120" alt="' . esc_attr($s['site']) . '" style="display:block;width:120px;max-width:120px;height:auto;border:0"></td><td class="rb33-baslik-cell" valign="middle" align="left" style="font-size:22px;font-weight:bold;line-height:1.3;color:#21170f">' . $title . '</td></tr></table></td></tr><tr><td style="padding:25px 8px;font-size:16px;line-height:1.75;overflow-wrap:anywhere">' . $body . $textLink . $imza . '</td></tr><tr><td style="border-top:2px solid ' . esc_attr($s['line']) . ';padding:16px 8px;font-size:13px">' . esc_html($s['site']) . ' · <a href="' . esc_url($s['url']) . '" style="color:#123c70">' . esc_html($s['url']) . '</a> · <a href="' . $priv . '" style="color:#123c70">KVKK</a> · <a href="' . $priv . '" style="color:#123c70">Aydınlatma metni</a></td></tr></table></td></tr></table></body></html>';
    }
    /** Gönderim başlıkları (From + HTML). */
    static function headers($ek = array()) {
        $s = self::settings();
        $h = array('Content-Type: text/html; charset=UTF-8');
        if (is_email($s['from_email'])) $h[] = 'From: ' . sanitize_text_field($s['from_name']) . ' <' . $s['from_email'] . '>';
        return array_merge($h, (array) $ek);
    }
    /** Şablonlu gönderim + kayıt. $vars: kullanici_adi, dogrulama_baglantisi, buton_baglantisi vb. */
    static function send($tpl_id, $alici, $vars = array(), $ek_baslik = array()) {
        global $wpdb;
        $t = self::tpl($tpl_id);
        $v = self::variables($vars);
        $konu = wp_strip_all_tags(self::fill($t['subject'], $v));
        $govde = self::render($tpl_id, $v);
        $ok = wp_mail($alici, $konu, $govde, self::headers($ek_baslik));
        $wpdb->insert($wpdb->prefix . self::LOG, array('kind' => $tpl_id, 'recipient' => (string) $alici, 'subject' => $konu, 'status' => $ok ? 'accepted' : 'failed', 'created' => current_time('mysql')));
        return $ok;
    }
    static function author_published($new, $old, $post) {
        if ($new !== 'publish' || $old === 'publish' || !$post || $post->post_type !== 'post') return;
        if (get_post_meta($post->ID, 'rb33_yazar_bildirildi', true)) return;
        if (get_current_user_id() === (int) $post->post_author) return;
        $u = get_userdata((int) $post->post_author);
        if (!$u || !is_email($u->user_email)) return;
        $tpl = self::tpl('author_published');
        if ($tpl['enabled'] !== '1') return;
        $yayinlayan = get_userdata(get_current_user_id());
        $imza = ($yayinlayan && $yayinlayan->display_name) ? $yayinlayan->display_name : self::settings()['site'];
        self::send('author_published', $u->user_email, array(
            'imza_adi' => $imza, 'kullanici_adi' => $u->display_name ?: $u->user_login,
            'yazi_basligi' => wp_strip_all_tags(get_the_title($post)), 'yazi_baglantisi' => get_permalink($post),
            'buton_baglantisi' => get_permalink($post),
            'yazi_basligi_html' => '<a href="' . esc_url(get_permalink($post)) . '" style="color:#123c70;text-decoration:underline">' . esc_html(wp_strip_all_tags(get_the_title($post))) . '</a>',
        ));
        if (self::son_durum() === 'accepted') update_post_meta($post->ID, 'rb33_yazar_bildirildi', current_time('mysql'));
    }
    static function son_durum() {
        global $wpdb;
        return $wpdb->get_var("SELECT status FROM {$wpdb->prefix}" . self::LOG . " ORDER BY id DESC LIMIT 1");
    }
    static function demo($id) {
        $s = self::settings();
        return array('kullanici_adi' => 'Örnek Kullanıcı', 'dogrulama_kodu' => '123456', 'dogrulama_baglantisi' => $s['url'] . 'ornek-dogrulama', 'baglanti_son_gecerlilik' => 'Örnek: 31.12.2026 23:59', 'buton_baglantisi' => $s['url'], 'yazi_basligi' => 'Örnek Yazı Başlığı', 'yazi_ozeti' => 'Yeni yazımızın kısa açıklaması burada gösterilir.', 'yazi_baglantisi' => $s['url'], 'abonelikten_ayrilma_baglantisi' => $s['url'] . 'ornek-ayrilma', 'mesaj' => 'Örnek bilgilendirme mesajı.', 'yazi_listesi_html' => '<ul style="padding-left:18px"><li><strong>Örnek Yazı Başlığı</strong><br>Kısa açıklama.</li></ul>', 'abonelik_yonetim_baglantisi' => $s['url'] . 'ornek-yonetim', 'eski_ad' => 'eski_ad', 'yeni_ad' => 'yeni_ad', 'yeni_eposta' => 'ornek@eposta.com');
    }
    static function menu() {
        add_menu_page('E-posta', 'E-posta', 'manage_options', 'rb-eposta', array(__CLASS__, 'page'), 'dashicons-email-alt2', 6.2);
        add_submenu_page('rb-eposta', 'E-posta Taslakları', 'E-posta Taslakları', 'manage_options', 'rb-eposta-templates', array(__CLASS__, 'page'));
        add_submenu_page('rb-eposta', 'E-posta Gönderim Geçmişi', 'E-posta Gönderim Geçmişi', 'manage_options', 'rb-eposta-history', array(__CLASS__, 'page'));
        add_submenu_page('rb-eposta', 'E-posta Test Merkezi', 'E-posta Test Merkezi', 'manage_options', 'rb-eposta-test', array(__CLASS__, 'page'));
        add_submenu_page('rb-eposta', 'E-posta Ayarları', 'E-posta Ayarları', 'manage_options', 'rb-eposta-settings', array(__CLASS__, 'page'));
    }
    static function page() {
        if (!current_user_can('manage_options')) wp_die('Yetkisiz');
        $tab = sanitize_key($_GET['page'] ?? 'rb-eposta');
        $s = self::settings();
        echo '<div class="wrap"><h1>E-posta</h1>';
        if (isset($_GET['result'])) echo '<div class="notice notice-info"><p>' . esc_html(sanitize_text_field(wp_unslash($_GET['result']))) . '</p></div>';
        if ($tab === 'rb-eposta') {
            global $wpdb; $log = $wpdb->prefix . self::LOG;
            echo '<h2>Genel Bakış</h2><p>Bu sistem temanın içindedir; ayrı eklenti gerekmez. Kayıtlar yalnızca bu temanın gönderimlerini tutar. SMTP bağlantısı FluentSMTP gibi bir eklentiyle yapılır; bu ekran gönderim durumunu gösterir.</p>';
            foreach (array('Toplam gönderim' => 'SELECT COUNT(*)', 'Kabul edilen' => "SELECT COUNT(*) WHERE status='accepted'", 'Başarısız' => "SELECT COUNT(*) WHERE status='failed'") as $label => $sql)
                echo '<p><strong>' . esc_html($label) . ':</strong> ' . (int) $wpdb->get_var(str_replace('COUNT(*)', 'COUNT(*) FROM ' . $log, $sql)) . '</p>';
            echo '<p>Son 5 gönderim:</p><ul>';
            foreach ((array) $wpdb->get_results("SELECT * FROM $log ORDER BY id DESC LIMIT 5") as $r)
                echo '<li>' . esc_html($r->created) . ' — ' . esc_html($r->kind) . ' → ' . esc_html($r->recipient) . ' (' . esc_html($r->status) . ')</li>';
            echo '</ul>';
        }
        if ($tab === 'rb-eposta-templates') {
            foreach (self::presets() as $id => $preset) {
                $t = self::tpl($id);
                echo '<details style="background:#fbf4d8;border:1px solid #D6B66A;border-radius:8px;padding:12px;margin:8px 0"><summary><strong>' . esc_html($preset[0]) . '</strong></summary><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="rb_eposta_save"><input type="hidden" name="kind" value="template"><input type="hidden" name="id" value="' . esc_attr($id) . '">'; wp_nonce_field('rb_eposta_save');
                foreach (array('subject' => 'Konu', 'title' => 'Başlık', 'message' => 'Mesaj', 'button' => 'Buton metni') as $key => $label) {
                    echo '<p><label>' . esc_html($label) . '<br>';
                    if ($key === 'message') echo '<textarea name="message" rows="9" style="width:100%;max-width:750px">' . esc_textarea($t[$key]) . '</textarea>';
                    else echo '<input class="regular-text" name="' . esc_attr($key) . '" value="' . esc_attr($t[$key]) . '"></label></p>';
                }
                echo '<label><input type="checkbox" name="enabled" value="1" ' . checked($t['enabled'], '1', false) . '> Etkin</label><p>'; submit_button('Taslağı kaydet', 'secondary', 'submit', false); echo '</p></form><h3>Önizleme</h3><div style="max-width:650px">' . self::render($id, self::demo($id)) . '</div></details>';
            }
        }
        if ($tab === 'rb-eposta-test') {
            echo '<h2>Test Merkezi</h2><p>Şablon önizlemesi örnek verilerle yapılır. Doğrulama kodları yalnızca görsel örnektir; gerçek üyelik tokenı üretmez.</p><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="rb_eposta_test">'; wp_nonce_field('rb_eposta_test');
            echo '<p><label>Test alıcısı <input type="email" required name="email" value="' . esc_attr($s['test_email']) . '"></label></p><p><label>E-posta türü <select name="id">'; foreach (self::presets() as $id => $p) echo '<option value="' . esc_attr($id) . '">' . esc_html($p[0]) . '</option>'; echo '</select></label></p>'; submit_button('Test e-postası gönder'); echo '</form><p>Başarılı sonuç, yalnızca wp_mail() tarafından kabul edildiği anlamına gelir. Gelen kutusuna teslimat kanıtı değildir.</p>';
        }
        if ($tab === 'rb-eposta-settings') {
            $section = sanitize_key($_GET['section'] ?? 'general');
            $sections = array('general' => 'Genel', 'design' => 'Görünüm', 'sender' => 'Gönderici');
            echo '<h2>Ayarlar</h2><nav class="nav-tab-wrapper">';
            foreach ($sections as $key => $label) echo '<a class="nav-tab ' . ($section === $key ? 'nav-tab-active' : '') . '" href="' . esc_url(add_query_arg(array('page' => 'rb-eposta-settings', 'section' => $key), admin_url('admin.php'))) . '">E-posta ' . esc_html($label) . '</a>';
            echo '</nav><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="rb_eposta_save"><input type="hidden" name="kind" value="settings">'; wp_nonce_field('rb_eposta_save');
            $fields = $section === 'design' ? array('logo' => 'Logo adresi', 'background' => 'Arka plan rengi', 'button' => 'Buton rengi', 'line' => 'Ayırıcı rengi') : ($section === 'sender' ? array('from_name' => 'Gönderen adı', 'from_email' => 'Gönderen e-posta', 'test_email' => 'Test alıcısı') : array('site' => 'Site adı', 'url' => 'Site adresi'));
            foreach ($fields as $key => $label) echo '<p><label>' . esc_html($label) . '<br><input class="regular-text" name="' . esc_attr($key) . '" value="' . esc_attr($s[$key]) . '"></label></p>';
            submit_button('Değişiklikleri kaydet'); echo '</form>';
        }
        if ($tab === 'rb-eposta-history') {
            global $wpdb; $log = $wpdb->prefix . self::LOG;
            echo '<h2>Gönderim Geçmişi</h2><table class="widefat striped"><tr><th>Tür</th><th>Alıcı</th><th>Konu</th><th>Durum</th><th>Tarih</th></tr>';
            foreach ((array) $wpdb->get_results("SELECT * FROM $log ORDER BY id DESC LIMIT 100") as $r) echo '<tr><td>' . esc_html($r->kind) . '</td><td>' . esc_html($r->recipient) . '</td><td>' . esc_html($r->subject) . '</td><td>' . esc_html($r->status) . '</td><td>' . esc_html($r->created) . '</td></tr>';
            echo '</table>';
        }
        echo '</div>';
    }
    static function save() {
        if (!current_user_can('manage_options')) wp_die('Yetkisiz');
        check_admin_referer('rb_eposta_save');
        $kind = sanitize_key($_POST['kind'] ?? '');
        if ($kind === 'template') {
            $id = sanitize_key($_POST['id'] ?? '');
            if (!isset(self::presets()[$id])) wp_die('Geçersiz tür');
            $t = array('enabled' => isset($_POST['enabled']) ? '1' : '0');
            foreach (array('subject', 'title', 'button') as $key) $t[$key] = sanitize_text_field(wp_unslash($_POST[$key] ?? ''));
            $t['message'] = sanitize_textarea_field(wp_unslash($_POST['message'] ?? ''));
            update_option('rb33_tpl_' . $id, $t);
        } elseif ($kind === 'settings') {
            $s = self::settings();
            foreach (array('logo', 'url') as $key) if (isset($_POST[$key])) $s[$key] = esc_url_raw(wp_unslash($_POST[$key]));
            foreach (array('site', 'from_name') as $key) if (isset($_POST[$key])) $s[$key] = sanitize_text_field(wp_unslash($_POST[$key]));
            foreach (array('from_email', 'test_email') as $key) if (isset($_POST[$key])) $s[$key] = sanitize_email(wp_unslash($_POST[$key]));
            foreach (array('background', 'button', 'line') as $key) if (isset($_POST[$key])) $s[$key] = sanitize_hex_color(wp_unslash($_POST[$key])) ?: self::defaults()[$key];
            update_option(self::OPT, $s);
        }
        self::redirect('Kaydedildi');
    }
    static function test() {
        if (!current_user_can('manage_options')) wp_die('Yetkisiz');
        check_admin_referer('rb_eposta_test');
        $id = sanitize_key($_POST['id'] ?? '');
        $email = sanitize_email(wp_unslash($_POST['email'] ?? ''));
        if (!isset(self::presets()[$id]) || !is_email($email)) wp_die('Geçersiz seçim');
        $t = self::tpl($id);
        if ($t['enabled'] !== '1') wp_die('Taslak kapalı');
        $vars = self::demo($id);
        $ok = self::send($id, $email, $vars);
        self::redirect($ok ? 'Sunucu gönderimi kabul etti. Gelen kutusuna teslimat doğrulanmadı.' : 'Gönderim başarısız. SMTP ayarlarını (FluentSMTP) kontrol edin.');
    }
    static function redirect($msg) { wp_safe_redirect(add_query_arg(array('page' => 'rb-eposta', 'result' => $msg), admin_url('admin.php'))); exit; }
    static function table_ensure() {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $table = $wpdb->prefix . self::LOG;
        $charset = $wpdb->get_charset_collate();
        dbDelta("CREATE TABLE $table (id bigint(20) unsigned NOT NULL AUTO_INCREMENT,kind varchar(50) NOT NULL,recipient varchar(190) NOT NULL,subject varchar(255) NOT NULL,status varchar(20) NOT NULL,created datetime NOT NULL,PRIMARY KEY  (id)) $charset;");
    }
}

/* Eski eklenti (RB33_Mail) kuruluysa cift kayit olmasin diye tema motoru devre disi kalir;
   eklenti silinirse tema motoru otomatik devreye girer. */
if (!class_exists('RB33_Mail')) {
    add_action('admin_menu', array('RB_Eposta', 'menu'));
    add_action('admin_post_rb_eposta_save', array('RB_Eposta', 'save'));
    add_action('admin_post_rb_eposta_test', array('RB_Eposta', 'test'));
    add_action('transition_post_status', array('RB_Eposta', 'author_published'), 10, 3);
    add_action('init', function () {
        if (get_option('rb_eposta_tablo') === '1') return;
        RB_Eposta::table_ensure();
        update_option('rb_eposta_tablo', '1');
    });
}

/* HTML postalara duz metin karsiligi (spam filtresine yardimci) */
add_action('phpmailer_init', function ($m) {
    if ($m->ContentType === 'text/html' && empty($m->AltBody)) {
        $txt = str_replace(array('<br>', '<br/>', '<br />', '</p>', '</div>', '</tr>', '</li>'), "\n", (string) $m->Body);
        $m->AltBody = trim(preg_replace("/\n{3,}/", "\n\n", html_entity_decode(wp_strip_all_tags($txt), ENT_QUOTES, 'UTF-8')));
    }
});

/** Tema ici e-posta gonderimi (auth/ek-eposta vb. kullanir). */
function rb_eposta_gonder($sablon, $alici, $vars = array(), $ek_baslik = array()) {
    if (class_exists('RB33_Mail') && method_exists('RB33_Mail', 'render')) {
        $t = RB33_Mail::tpl($sablon);
        $konu = wp_strip_all_tags(RB33_Mail::fill($t['subject'], RB33_Mail::variables($vars)));
        $govde = RB33_Mail::render($sablon, $vars);
        $basliklar = array('Content-Type: text/html; charset=UTF-8');
        $st = RB33_Mail::settings();
        if (is_email($st['from_email'])) $basliklar[] = 'From: ' . sanitize_text_field($st['from_name']) . ' <' . $st['from_email'] . '>';
        return wp_mail($alici, $konu, $govde, array_merge($basliklar, (array) $ek_baslik));
    }
    return RB_Eposta::send($sablon, $alici, $vars, $ek_baslik);
}
