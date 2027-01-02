<?php
/**
 * Misafir yorumları ve yanıt bildirimleri (E-posta eklentisiyle uyumlu).
 * - Misafir ad, e-posta ve yorumla yazar. Yorumlar 'rb_misafir_onay' ayarına göre önce onaya düşer.
 * - "Bu yoruma gelen yanıtları e-postayla bana bildir" seçilirse, yoruma yanıt gelince e-posta gider.
 * - E-postaya özel bir yönetim bağlantısı vardır (anahtarlı). Bağlantıyla o e-postanın yorumları listelenir.
 * - Yorum kaldırılınca yanıt aboneliği de kalkar; abonelik kaldırılınca yorum da kaldırılır (ikisi eşdeğer).
 * Gönderim ve şablonlar RB33_Mail (E-posta eklentisi) üzerinden yapılır; eklenti yoksa düz metin gider.
 */
if (!defined('ABSPATH')) exit;

/** Şablonlu gönderim; eklenti yoksa yedek düz metin kullanılır. */
function rb_misafir_gonder($sablon, $vars, $alici, $yedek_konu, $yedek_govde) {
    if (class_exists('RB33_Mail') && method_exists('RB33_Mail', 'render')) {
        $t = RB33_Mail::tpl($sablon);
        $konu = wp_strip_all_tags(RB33_Mail::fill($t['subject'], RB33_Mail::variables($vars)));
        $govde = RB33_Mail::render($sablon, $vars);
        $st = RB33_Mail::settings();
    } else {
        $konu = $yedek_konu;
        $govde = $yedek_govde;
        $st = null;
    }
    $basliklar = array('Content-Type: text/html; charset=UTF-8');
    if ($st && is_email($st['from_email'])) {
        $basliklar[] = 'From: ' . sanitize_text_field($st['from_name']) . ' <' . $st['from_email'] . '>';
    }
    return wp_mail($alici, $konu, $govde, $basliklar);
}

/** Misafir yorumları onaya düşsün mü? (varsayılan: evet) */
function rb_misafir_onay_modu() {
    return (bool) get_option('rb_misafir_onay', 1);
}

/* ---------------- Onay ayarı ---------------- */

add_filter('pre_comment_approved', function ($onay, $veri) {
    if ($onay === 'spam' || $onay === 'trash') return $onay;
    if (is_user_logged_in() || !empty($veri['user_id'])) return $onay;
    return rb_misafir_onay_modu() ? 0 : 1;
}, 10, 2);

/* ---------------- E-postaya özel anahtar ---------------- */

/** E-posta için anahtar döner; yoksa üretir. Anahtar: e-posta => anahtar. */
function rb_misafir_anahtar_al($eposta) {
    $eposta = strtolower($eposta);
    $harita = get_option('rb_misafir_anahtarlar', array());
    if (!is_array($harita)) $harita = array();
    if (empty($harita[$eposta])) {
        $harita[$eposta] = wp_generate_password(40, false);
        update_option('rb_misafir_anahtarlar', $harita, false);
    }
    return $harita[$eposta];
}

/** Anahtarın bağlı olduğu e-postayı döner; yoksa boş. */
function rb_misafir_anahtardan_eposta($anahtar) {
    $harita = get_option('rb_misafir_anahtarlar', array());
    if (!is_array($harita) || $anahtar === '') return '';
    foreach ($harita as $eposta => $k) {
        if (hash_equals((string) $k, (string) $anahtar)) return (string) $eposta;
    }
    return '';
}

function rb_misafir_yonetim_url($eposta) {
    return add_query_arg(array('rb' => 'misafir-yonetim', 'key' => rb_misafir_anahtar_al($eposta)), home_url('/'));
}

/** E-postanın misafir yorumu kalmadıysa anahtarını siler; e-posta bilgisi de yorumlarla birlikte gider. Kalan yorum sayısını döner. */
function rb_misafir_kayit_temizle($eposta) {
    $eposta = strtolower($eposta);
    $kalan = 0;
    foreach (get_comments(array('author_email' => $eposta, 'status' => 'all', 'number' => 500)) as $c) {
        if ((int) $c->user_id === 0 && strtolower($c->comment_author_email) === $eposta) $kalan++;
    }
    if ($kalan === 0) {
        $harita = get_option('rb_misafir_anahtarlar', array());
        if (is_array($harita) && isset($harita[$eposta])) {
            unset($harita[$eposta]);
            update_option('rb_misafir_anahtarlar', $harita, false);
        }
    }
    return $kalan;
}

/** Yorum kaldırma bağlantısındaki belirteçle yorumu bulur (yalnızca misafir yorumları). */
function rb_misafir_tokdan_yorum($tok) {
    if ($tok === '') return null;
    $yorumlar = get_comments(array('meta_key' => 'rb_abone_tok', 'meta_value' => $tok, 'status' => 'all', 'number' => 1));
    $c = $yorumlar ? $yorumlar[0] : null;
    return ($c && (int) $c->user_id === 0) ? $c : null;
}

/* ---------------- Misafir yorumu gönderildiğinde ---------------- */

add_action('comment_post', function ($id, $onay) {
    $c = get_comment($id);
    if (!$c || (int) $c->user_id !== 0) return; // yalnızca misafir yorumları
    if (!empty($_POST['abone'])) {
        update_comment_meta($id, 'rb_abone', 1);
        update_comment_meta($id, 'rb_abone_tok', rb_token_uret('yorum-kaldir', 0, $id));
    }
    $eposta = strtolower($c->comment_author_email);
    if (!is_email($eposta)) return;
    $ad = $c->comment_author;
    $yazi = wp_strip_all_tags(get_the_title($c->comment_post_ID));
    $yonetim = rb_misafir_yonetim_url($eposta);
    rb_misafir_gonder('comment_received', array(
        'kullanici_adi' => $ad,
        'yazi_basligi' => $yazi,
        'onay_bilgisi' => ((string) $onay === '1') ? 'Yorumun yayında.' : 'Yorumun yayımlanmadan önce incelenecek.',
        'buton_baglantisi' => $yonetim,
    ), $eposta,
        'Yorumun alındı – ' . get_bloginfo('name'),
        '<p>Merhaba ' . esc_html($ad) . ',</p><p>"' . esc_html($yazi) . '" yazısına yaptığın yorum alındı.</p><p><a href="' . esc_url($yonetim) . '">Yorumlarımı yönet</a></p>'
    );
}, 10, 2);

/* ---------------- Yanıt bildirimi ---------------- */

function rb_misafir_yanit_bildir($yanit) {
    if (!$yanit || (int) $yanit->comment_parent === 0 || (string) $yanit->comment_approved !== '1') return;
    if (get_comment_meta($yanit->comment_ID, 'rb_yanit_bildirildi', true)) return;
    $ust = get_comment((int) $yanit->comment_parent);
    if (!$ust || (int) $ust->user_id !== 0 || !get_comment_meta($ust->comment_ID, 'rb_abone', true)) return;
    $eposta = strtolower($ust->comment_author_email);
    if (!is_email($eposta) || $eposta === strtolower($yanit->comment_author_email)) return;

    $tok = get_comment_meta($ust->comment_ID, 'rb_abone_tok', true);
    if (!$tok) {
        $tok = rb_token_uret('yorum-kaldir', 0, $ust->comment_ID);
        update_comment_meta($ust->comment_ID, 'rb_abone_tok', $tok);
    }
    $yazi = wp_strip_all_tags(get_the_title($yanit->comment_post_ID));
    $ozet = $yanit->comment_author . ': ' . wp_trim_words(wp_strip_all_tags($yanit->comment_content), 30);
    rb_misafir_gonder('comment_reply', array(
        'kullanici_adi' => $ust->comment_author,
        'yazi_basligi' => $yazi,
        'yanit_ozeti' => $ozet,
        'buton_baglantisi' => get_comment_link($yanit),
        'abonelik_yonetim_baglantisi' => rb_misafir_yonetim_url($eposta),
        'abonelikten_ayrilma_baglantisi' => add_query_arg(array('rb' => 'yorum-kaldir', 'tok' => $tok), home_url('/')),
    ), $eposta,
        'Yorumuna yanıt geldi – ' . get_bloginfo('name'),
        '<p>Merhaba ' . esc_html($ust->comment_author) . ',</p><p>"' . esc_html($yazi) . '" yazısındaki yorumuna yanıt geldi:</p><p>' . esc_html($ozet) . '</p><p><a href="' . esc_url(get_comment_link($yanit)) . '">Yanıtı oku</a></p>'
    );
    update_comment_meta($yanit->comment_ID, 'rb_yanit_bildirildi', 1);
}
add_action('comment_post', function ($id) { rb_misafir_yanit_bildir(get_comment($id)); }, 10, 1);
add_action('comment_unapproved_to_approved', 'rb_misafir_yanit_bildir', 10, 1);

/* ---------------- Sayfalar: yönetim ve yorum kaldırma ---------------- */

function rb_misafir_sayfa($baslik, $govde) {
    status_header(200);
    get_header();
    echo '<main class="misafir-sayfa"><section class="kart misafir-kart"><h1>' . esc_html($baslik) . '</h1>' . $govde . '</section></main>';
    get_footer();
    exit;
}

add_action('template_redirect', function () {
    if (empty($_GET['rb'])) return;
    if ($_GET['rb'] === 'misafir-yonetim') rb_misafir_yonetim_sayfasi();
    if ($_GET['rb'] === 'yorum-kaldir') rb_misafir_kaldir_sayfasi();
});

function rb_misafir_yonetim_sayfasi() {
    $anahtar = sanitize_text_field(wp_unslash($_GET['key'] ?? ''));
    $eposta = rb_misafir_anahtardan_eposta($anahtar);
    if ($eposta === '') {
        rb_misafir_sayfa('Bağlantı geçersiz', '<p>Bu yönetim bağlantısı geçerli değil. E-postandaki en son bağlantıyı kullan.</p>');
    }

    if (($_POST['islem'] ?? '') === 'kaldir') {
        $c = get_comment((int) ($_POST['yorum'] ?? 0));
        if ($c && (int) $c->user_id === 0 && strtolower($c->comment_author_email) === $eposta) {
            wp_delete_comment($c->comment_ID, true);
            if (rb_misafir_kayit_temizle($eposta) === 0) {
                rb_misafir_sayfa('Yorumların silindi', '<p>Bu e-postayla yaptığın tüm yorumlar silindi ve e-posta bilgilerin kaldırıldı.</p>');
            }
        }
        wp_safe_redirect(add_query_arg(array('rb' => 'misafir-yonetim', 'key' => $anahtar, 'ok' => '1'), home_url('/')));
        exit;
    }

    $mesaj = !empty($_GET['ok']) ? '<p class="misafir-ok">Yorumun kaldırıldı ve yanıt aboneliğin sonlandırıldı.</p>' : '';
    $yorumlar = get_comments(array('author_email' => $eposta, 'status' => 'all', 'number' => 200, 'orderby' => 'comment_date_gmt', 'order' => 'DESC'));
    $satirlar = '';
    foreach ($yorumlar as $c) {
        if ((int) $c->user_id !== 0 || strtolower($c->comment_author_email) !== $eposta) continue;
        $durum = (string) $c->comment_approved === '1' ? 'Yayında' : 'Onay bekliyor';
        $abone = get_comment_meta($c->comment_ID, 'rb_abone', true) ? 'Yanıt bildirimi açık' : 'Yanıt bildirimi kapalı';
        $satirlar .= '<li class="misafir-satir"><div><b>' . esc_html(get_the_title($c->comment_post_ID)) . '</b>'
            . '<small>' . esc_html(get_comment_date('d.m.Y H:i', $c)) . ' · ' . $durum . ' · ' . $abone . '</small>'
            . '<p>' . esc_html(wp_trim_words(wp_strip_all_tags($c->comment_content), 25)) . '</p></div>'
            . '<form method="post" action="' . esc_url(add_query_arg(array('rb' => 'misafir-yonetim', 'key' => $anahtar), home_url('/'))) . '">'
            . '<input type="hidden" name="islem" value="kaldir"><input type="hidden" name="yorum" value="' . (int) $c->comment_ID . '">'
            . '<button type="submit" class="misafir-sil" onclick="return confirm(\'Aboneliği kaldırırsan bu yorum silinir ve yanıt aboneliğin de sona erer. Onaylıyor musun?\')">Kaldır</button></form></li>';
    }
    $liste = $satirlar ? '<ul class="misafir-liste">' . $satirlar . '</ul>' : '<p>Bu e-postayla yapılmış bir yorum bulunmuyor.</p>';
    rb_misafir_sayfa('Yorumlarım', $mesaj . '<p class="misafir-not">Bir yorumun aboneliğini kaldırırsan o yorum silinir ve yanıt aboneliğin de sona erer.</p>' . $liste);
}

function rb_misafir_kaldir_sayfasi() {
    $tok = sanitize_text_field(wp_unslash($_GET['tok'] ?? ''));
    $c = rb_misafir_tokdan_yorum($tok);
    if (!$c) {
        rb_misafir_sayfa('Bağlantı geçersiz', '<p>Bu bağlantı artık geçerli değil. Yorum zaten kaldırılmış olabilir.</p>');
    }
    if (($_POST['onay'] ?? '') === '1') {
        $eposta = strtolower($c->comment_author_email);
        wp_delete_comment($c->comment_ID, true);
        rb_misafir_kayit_temizle($eposta);
        rb_misafir_sayfa('Yorumun kaldırıldı', '<p>Yorumun ve yanıt aboneliğin sonlandırıldı.</p>');
    }
    rb_misafir_sayfa('Yorumu kaldır', '<p>"' . esc_html(get_the_title($c->comment_post_ID)) . '" yazısındaki yorumun yanıt aboneliğini kaldırırsan <b>bu yorum silinir</b>. Yorum silinince yanıt aboneliğin de sona erer. Onaylıyor musun?</p>'
        . '<form method="post" action="' . esc_url(add_query_arg(array('rb' => 'yorum-kaldir', 'tok' => $tok), home_url('/'))) . '"><input type="hidden" name="onay" value="1"><button type="submit" class="misafir-sil">Evet, kaldır</button></form>');
}
