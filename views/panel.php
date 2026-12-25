<?php
if (!defined('ABSPATH')) exit;
if (!is_user_logged_in()) { wp_safe_redirect(wp_login_url(rb_url('panel'))); exit; }
global $wpdb;
$ben = get_current_user_id();
$r = rb_rutbe($ben);
$yt = rb_yt_yonetebilir($ben);

/* ---- İşlemler ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_admin_referer('rb_panel');
    $p = wp_unslash($_POST);
    $islem = isset($p['islem']) ? sanitize_key($p['islem']) : '';
    $id = absint($p['id'] ?? 0);
    $sonuc = rb_hata('Yetkin yok.');
    if ($islem === 'foto') {
        rb_foto_kaydet($ben, $p['foto'] ?? '');
        $sonuc = true;
        if (!empty($_FILES['rb_foto_dosya']['name'])) {
            $foto = rb_profil_foto_yukle($ben);
            if (is_wp_error($foto)) $sonuc = $foto;
        }
        $bio = mb_substr(sanitize_textarea_field($p['bio'] ?? ''), 0, 240);
        update_user_meta($ben, 'rb_bio', $bio);
        update_user_meta($ben, 'rb_bildirim_tercih', ['sohbet' => !empty($p['bildirim_sohbet']), 'ozel' => !empty($p['bildirim_ozel'])]);
        $ad = mb_substr(sanitize_text_field($p['ad'] ?? ''), 0, 40);
        if (!is_wp_error($sonuc)) $sonuc = true;
        if ($ad !== '') { $x = wp_update_user(['ID' => $ben, 'display_name' => $ad]); if (is_wp_error($x)) $sonuc = $x; }
    }
    elseif ($islem === 'oturumlar') {
        if (class_exists('WP_Session_Tokens')) {
            WP_Session_Tokens::get_instance($ben)->destroy_others(wp_get_session_token());
            $sonuc = true;
        }
    }
    elseif ($islem === 'yayin' && $yt) {
        $ac = !empty($p['ac']);
        update_option('rb_canli_elle', $ac ? time() + 6 * HOUR_IN_SECONDS : 0, false);
        delete_transient('rb_canli');
        rb_kayit($ben, $ac ? 'Canlı yayın bildirimi açtı' : 'Canlı yayın bildirimini kapattı');
        $sonuc = true;
    }
    elseif ($islem === 'canli' && $yt) {
        $link = esc_url_raw($p['link'] ?? '');
        if ($link && !rb_yt_id($link)) $sonuc = rb_hata('Geçerli bir YouTube bağlantısı yaz.');
        else { set_theme_mod('rb_yt_canli', $link); rb_kayit($ben, 'Canlı yayın bağlantısını değiştirdi', 0, $link); $sonuc = true; }
    }
    elseif ($r >= 2 && rb_onayli($ben)) {
        if ($islem === 'onayla' || $islem === 'reddet') $sonuc = rb_uyelik($ben, $id, $islem === 'onayla');
        elseif ($islem === 'ceza') $sonuc = rb_ceza_ver($ben, $id, sanitize_key($p['tur'] ?? ''), absint($p['dk'] ?? 0), sanitize_text_field($p['sebep'] ?? ''));
        elseif ($islem === 'af') $sonuc = rb_af($ben, $id, 0);
        elseif ($islem === 'indirim') $sonuc = absint($p['dk'] ?? 0) ? rb_af($ben, $id, absint($p['dk'])) : rb_hata('İndirim için dakika yaz.');
        elseif ($islem === 'mod' || $islem === 'modal') $sonuc = rb_mod_ata($ben, $id, $islem === 'mod');
        elseif ($islem === 'asistan') $sonuc = rb_asistan_ata($ben, $id, array_map('sanitize_key', (array) ($p['yetki'] ?? [])), absint($p['amir'] ?? 0));
        elseif ($islem === 'asistanal') $sonuc = rb_asistan_al($ben, $id);
        elseif ($islem === 'rol') $sonuc = rb_rol_ver($ben, $id, sanitize_key($p['web'] ?? ''), sanitize_key($p['ytrol'] ?? ''));
        elseif ($islem === 'sikayet' && rb_yetki($ben, 'sil')) {
            $s = (array) get_option('rb_sikayet', []);
            $k = sanitize_text_field($p['anahtar'] ?? '');
            if (isset($s[$k])) {
                if (!empty($p['sil'])) {
                    if (rb_rutbe($s[$k]['kim']) < $r) { $wpdb->delete(rb_t('mesaj'), ['id' => $s[$k]['mesaj']]); rb_silindi([$s[$k]['mesaj']]); rb_kayit($ben, 'Şikayetli mesajı sildi', $s[$k]['kim'], $s[$k]['metin']); }
                }
                unset($s[$k]);
                update_option('rb_sikayet', $s, false);
                $sonuc = true;
            }
        }
        elseif ($islem === 'oda' && $r >= 3) {
            $oda = sanitize_title($p['oda'] ?? '');
            if (isset(rb_odalar()[$oda])) {
                $a = get_option('rb_oda_ayar', []);
                $a[$oda] = ['yavas' => min(300, absint($p['yavas'] ?? 0)), 'kilit' => empty($p['kilit']) ? 0 : 1, 'duyuru' => mb_substr(sanitize_text_field($p['duyuru'] ?? ''), 0, 200)];
                update_option('rb_oda_ayar', $a, false);
                rb_kayit($ben, 'Oda ayarı değiştirdi', 0, rb_odalar()[$oda]);
                if (!empty($p['temizle'])) {
                    $t = rb_t('mesaj');
                    rb_silindi(array_map('intval', $wpdb->get_col($wpdb->prepare("SELECT id FROM $t WHERE hedef=0 AND oda=%s ORDER BY id DESC LIMIT 200", $oda))));
                    $wpdb->delete($t, ['oda' => $oda, 'hedef' => 0]);
                    rb_kayit($ben, 'Odayı temizledi', 0, rb_odalar()[$oda]);
                }
                $sonuc = true;
            }
        }
    }
    $msj = is_wp_error($sonuc) ? $sonuc->get_error_message() : 'İşlem tamam.';
    set_transient('rb_msj_'.$ben, $msj, 60);
    wp_safe_redirect(add_query_arg('sekme', sanitize_key($p['sekme'] ?? 'profil'), rb_url('panel')));
    exit;
}

/* ---- Görünüm ---- */
$sekmeler = ['profil' => 'Profilim'];
if (current_user_can('manage_options')) $sekmeler['sunucu'] = 'Sunucu ve tema durumu';
if ($r >= 2 && rb_onayli($ben)) {
    $sekmeler += ['uyeler' => 'Üyeler', 'cezalar' => 'Cezalar ve Af'];
    if (rb_yetki($ben, 'sil')) $sekmeler['sikayet'] = 'Şikayetler';
    if ($r >= 3) $sekmeler += ['odalar' => 'Odalar', 'rapor' => 'Raporlar'];
}
$sekme = isset($_GET['sekme']) ? sanitize_key($_GET['sekme']) : 'profil';
if (!isset($sekmeler[$sekme])) $sekme = 'profil';

function rb_form($islem, $sekme, $id = 0) {
    echo '<form method="post" class="rb-form" enctype="multipart/form-data">';
    wp_nonce_field('rb_panel');
    foreach (['islem' => $islem, 'sekme' => $sekme, 'id' => $id] as $k => $v) echo '<input type="hidden" name="'.esc_attr($k).'" value="'.esc_attr($v).'">';
}
function rb_secim($ad, $liste, $secili = '') {
    echo '<select name="'.esc_attr($ad).'">';
    foreach ($liste as $k => $v) echo '<option value="'.esc_attr($k).'"'.selected($k, $secili, false).'>'.esc_html($v).'</option>';
    echo '</select>';
}
function rb_ad($id) { $u = get_userdata($id); return $u ? $u->display_name : '(silinmiş)'; }
function rb_zaman($z) { return wp_date('d.m.Y H:i', $z); }

get_header();
echo '<div class="rb-yonetim"><h1>Panel <span class="rb-etiket r'.(int) $r.'">'.esc_html(RB_RUTBE[$r]).'</span></h1>';
$msj = get_transient('rb_msj_'.$ben);
if ($msj) { echo '<p class="rb-bildiri">'.esc_html($msj).'</p>'; delete_transient('rb_msj_'.$ben); }
echo '<nav class="rb-cipler">';
foreach ($sekmeler as $k => $v) echo '<a class="'.($k === $sekme ? 'secili' : '').'" href="'.esc_url(add_query_arg('sekme', $k, rb_url('panel'))).'">'.esc_html($v).'</a>';
echo '</nav>';

if ($sekme === 'profil') {
    echo '<div class="rb-kutu"><h3>Hesap bilgilerim</h3>'.rb_avatar_img(rb_foto($ben), 'rb-buyuk');
    rb_form('foto', 'profil');
    echo '<input type="hidden" name="MAX_FILE_SIZE" value="5242880">';
    echo '<label>Profil fotoğrafı yükle (en fazla 5 MB) <input type="file" name="rb_foto_dosya" accept="image/jpeg,image/png,image/webp"></label>';
    echo '<label>Görünen ad <input name="ad" maxlength="40" value="'.esc_attr(wp_get_current_user()->display_name).'"></label>';
    $tercih = (array) get_user_meta($ben, 'rb_bildirim_tercih', true);
    echo '<input type="url" name="foto" placeholder="İsteğe bağlı fotoğraf bağlantısı" value="'.esc_attr(get_user_meta($ben, 'rb_foto', true)).'">';
    echo '<label>Kısa tanıtım <textarea name="bio" maxlength="240" rows="3" placeholder="Kendinden kısaca bahset">'.esc_textarea(get_user_meta($ben, 'rb_bio', true)).'</textarea></label>';
    echo '<label><input type="checkbox" name="bildirim_sohbet" value="1"'.checked($tercih['sohbet'] ?? true, true, false).'> Genel sohbet bildirimleri</label>';
    echo '<label><input type="checkbox" name="bildirim_ozel" value="1"'.checked($tercih['ozel'] ?? true, true, false).'> Özel mesaj bildirimleri</label>';
    echo '<button class="rb-abone-btn">Kaydet</button></form>';
    echo '<p><a class="rb-cip" href="'.esc_url(admin_url('profile.php')).'">E-posta ve parola değiştir</a></p>';
    $giris = (int) get_user_meta($ben, 'rb_son_giris', true);
    echo '<p><small>Son oturum açma: '.($giris ? esc_html(rb_zaman($giris)) : 'Henüz kayıt yok').'</small></p>';
    rb_form('oturumlar', 'profil'); echo '<button class="rb-cip" onclick="return confirm(\'Diğer açık oturumlar kapatılsın mı?\')">Diğer oturumları kapat</button></form></div>';
    echo '<div class="rb-kutu"><h3>Etkinliğim</h3><h4>Son yorumlar</h4>';
    $yorumlar = get_comments(['user_id' => $ben, 'number' => 5, 'status' => 'approve']);
    if ($yorumlar) foreach ($yorumlar as $c) echo '<p><a href="'.esc_url(get_comment_link($c)).'">'.esc_html(wp_trim_words($c->comment_content, 18)).'</a></p>';
    else echo '<p class="rb-bos">Henüz onaylı yorum yok.</p>';
    echo '<h4>Son sohbet mesajlarım</h4>';
    $son_mesajlar = $wpdb->get_results($wpdb->prepare('SELECT metin,zaman FROM '.rb_t('mesaj').' WHERE user_id=%d ORDER BY id DESC LIMIT 5', $ben));
    if ($son_mesajlar) foreach ($son_mesajlar as $m) echo '<p>'.esc_html(wp_trim_words($m->metin, 18)).' <small>'.esc_html(rb_zaman($m->zaman)).'</small></p>';
    else echo '<p class="rb-bos">Henüz sohbet mesajı yok.</p>';
    echo '</div>';
    if ($yt) {
        $acik = (int) get_option('rb_canli_elle', 0) > time();
        echo '<div class="rb-kutu"><h3>🔔 Canlı yayın bildirimi</h3><p>'.($acik ? '🔴 Bildirim açık (en geç 6 saat sonra kapanır).' : 'Yayın otomatik algılanmazsa buradan haber ver.').'</p>';
        rb_form('yayin', 'profil');
        echo '<button class="rb-abone-btn" name="ac" value="1">Canlı yayındayım</button><button class="rb-cip">Yayın bitti</button></form></div>';
        echo '<div class="rb-kutu"><h3>YouTube: canlı yayın bağlantısı</h3>';
        rb_form('canli', 'profil');
        echo '<input type="url" name="link" value="'.esc_attr(get_theme_mod('rb_yt_canli')).'" placeholder="https://youtube.com/watch?v=…"><button class="rb-abone-btn">Yayınla</button></form></div>';
    }
}

if ($sekme === 'sunucu' && current_user_can('manage_options')) {
    $yedek = wp_nonce_url(admin_url('admin-post.php?action=rb_tema_yedek'), 'rb_tema_yedek');
    if (($_GET['yedek'] ?? '') === 'olustu') {
        $indir = wp_nonce_url(admin_url('admin-post.php?action=rb_tema_yedek_indir'), 'rb_tema_yedek_indir');
        echo '<p class="rb-bildiri">Tema yedeği oluşturuldu. <a href="'.esc_url($indir).'">ZIP yedeğini indir</a></p>';
    }
    echo '<div class="rb-kutu"><h3>Sunucu durumu</h3><div class="rb-tablo"><table>';
    $durumlar = rb_sunucu_durumu();
    foreach ($durumlar as $ad => $deger) echo '<tr><th>'.esc_html($ad).'</th><td>'.esc_html($deger).'</td></tr>';
    echo '</table></div></div>';
    echo '<div class="rb-kutu"><h3>Tema yedeği</h3><p>Güncelleme öncesinde tema dosyalarının ZIP yedeğini oluşturabilirsin.</p><a class="rb-abone-btn" href="'.esc_url($yedek).'">Tema dosyalarını yedekle</a></div>';
}

if ($sekme === 'uyeler') {
    $ara = isset($_GET['ara']) ? sanitize_text_field(wp_unslash($_GET['ara'])) : '';
    $sayfa = max(1, absint($_GET['s_no'] ?? 1));
    echo '<form method="get" class="rb-form" action="'.esc_url(home_url('/')).'"><input type="hidden" name="rb_sayfa" value="panel"><input type="hidden" name="sekme" value="uyeler"><input type="search" name="ara" value="'.esc_attr($ara).'" placeholder="Üye ara"><button class="rb-search-submit" type="submit">Ara</button></form>';
    $args = ['number' => 20, 'paged' => $sayfa, 'orderby' => 'registered', 'order' => 'DESC', 'count_total' => true];
    if ($ara !== '') $args += ['search' => '*'.$ara.'*', 'search_columns' => ['user_login', 'display_name']];
    $q = new WP_User_Query($args);
    $modlar = [];
    if ($r === 4) foreach (get_users(['meta_key' => 'rb_rutbe', 'meta_value' => 'mod']) as $m) $modlar[$m->ID] = $m->display_name;
    foreach ($q->get_results() as $u) {
        $ur = rb_rutbe($u->ID);
        $onay = get_user_meta($u->ID, 'rb_onay', true) === '1' || $ur === 4;
        $durum = rb_engelli($u->ID) ? 'Yasaklı' : ($onay ? 'Onaylı' : 'Onay bekliyor');
        if (!$onay && get_user_meta($u->ID, 'rb_sohbet_istek', true)) $durum = 'Sohbet erişimi istedi';
        echo '<details class="rb-kutu"'.($onay ? '' : ' open').'><summary>'.rb_avatar_img(rb_foto($u->ID)).' <b>'.esc_html($u->display_name).'</b> <span class="rb-etiket r'.(int) $ur.'">'.esc_html(RB_RUTBE[$ur]).'</span> <small>'.esc_html($durum).'</small></summary>';
        if ($u->ID === $ben || $ur >= $r) { echo '<p><small>Bu hesap üzerinde işlem yapamazsın.</small></p></details>'; continue; }
        if (!$onay && rb_yetki($ben, 'onay')) {
            rb_form('onayla', 'uyeler', $u->ID); echo '<button class="rb-abone-btn">Onayla</button></form>';
            rb_form('reddet', 'uyeler', $u->ID); echo '<button class="rb-cip">Reddet</button></form>';
        }
        $turler = [];
        if (rb_yetki($ben, 'sustur')) $turler += ['uyari' => 'Uyarı', 'sustur' => 'Susturma'];
        if (rb_yetki($ben, 'at')) $turler['at'] = 'Atma (5 dk)';
        if (rb_yetki($ben, 'yasak')) { $turler['yasak'] = 'Yasak'; if ($r >= 3) $turler['ip'] = 'IP yasağı'; }
        if ($turler) {
            echo '<h4>Ceza ver</h4>'; rb_form('ceza', 'uyeler', $u->ID); rb_secim('tur', $turler);
            rb_secim('dk', ['10' => '10 dakika', '60' => '1 saat', '1440' => '1 gün', '10080' => '1 hafta', '43200' => '30 gün', '0' => 'Süresiz']);
            echo '<input name="sebep" placeholder="Sebep" maxlength="200"><button class="rb-cip">Uygula</button></form>';
        }
        if ($r >= 3) {
            echo '<h4>Web ve YouTube rolü</h4>'; rb_form('rol', 'uyeler', $u->ID);
            echo '<label>Web '; rb_secim('web', ['' => 'Değiştirme'] + RB_WEB_ROL, ''); echo '</label><label>YouTube '; rb_secim('ytrol', RB_YT_ROL, get_user_meta($u->ID, 'rb_yt_rol', true) ?: 'abone'); echo '</label><button class="rb-cip">Rolü ver</button></form>';
            echo '<h4>Moderatör asistanlığı (moderatör başına 2)</h4>'; rb_form('asistan', 'uyeler', $u->ID);
            $var = (array) get_user_meta($u->ID, 'rb_yetkiler', true);
            foreach (RB_YETKILER as $k => $v) echo '<label><input type="checkbox" name="yetki[]" value="'.esc_attr($k).'"'.checked(in_array($k, $var, true), true, false).'> '.esc_html($v).'</label>';
            if ($r === 4) { echo '<label>Bağlı moderatör '; rb_secim('amir', $modlar ? $modlar : ['0' => 'Önce moderatör ata'], get_user_meta($u->ID, 'rb_amiri', true)); echo '</label>'; }
            echo '<button class="rb-cip">'.($ur === 2 ? 'Yetkileri güncelle' : 'Asistan yap').'</button></form>';
            if ($ur === 2) { rb_form('asistanal', 'uyeler', $u->ID); echo '<button class="rb-cip">Asistanlığı al</button></form>'; }
        }
        if ($r === 4) { rb_form($ur === 3 ? 'modal' : 'mod', 'uyeler', $u->ID); echo '<button class="rb-abone-btn">'.($ur === 3 ? 'Moderatörlüğü al' : 'Moderatör yap').'</button></form>'; }
        echo '</details>';
    }
    $toplam = (int) ceil($q->get_total() / 20);
    if ($toplam > 1) { echo '<nav class="nav-links">'; for ($i = 1; $i <= $toplam; $i++) echo '<a class="page-numbers'.($i === $sayfa ? ' current' : '').'" href="'.esc_url(add_query_arg(['sekme' => 'uyeler', 's_no' => $i, 'ara' => $ara], rb_url('panel'))).'">'.(int) $i.'</a>'; echo '</nav>'; }
}

if ($sekme === 'cezalar') {
    $t = rb_t('ceza');
    $liste = $wpdb->get_results("SELECT * FROM $t ORDER BY id DESC LIMIT 100");
    if (!$liste) echo '<p class="rb-bos">Ceza kaydı yok.</p>';
    foreach ($liste as $c) {
        $aktif = $c->durum === 'aktif' && (!$c->bitis || $c->bitis > time());
        echo '<div class="rb-kutu"><b>'.esc_html(rb_ad($c->user_id)).'</b> · '.esc_html(RB_CEZA[$c->tur]).' <span class="rb-etiket">'.($aktif ? 'Aktif' : ($c->durum === 'af' ? 'Affedildi' : 'Süresi doldu')).'</span>';
        echo '<p><small>'.esc_html(rb_zaman($c->basla).' · veren: '.rb_ad($c->veren).' · bitiş: '.($c->bitis ? rb_zaman($c->bitis) : 'süresiz').($c->sebep ? ' · '.$c->sebep : '').($c->affeden ? ' · affeden: '.rb_ad($c->affeden) : '').($c->ip && $r === 4 ? ' · IP: '.$c->ip : '')).'</small></p>';
        if ($aktif && rb_yetki($ben, 'af')) {
            rb_form('af', 'cezalar', $c->id); echo '<button class="rb-abone-btn">Affet</button></form>';
            rb_form('indirim', 'cezalar', $c->id); echo '<input type="number" name="dk" min="1" placeholder="Kalan dakika" required><button class="rb-cip">İndirim yap</button></form>';
        }
        echo '</div>';
    }
}

if ($sekme === 'sikayet') {
    $s = array_reverse((array) get_option('rb_sikayet', []), true);
    if (!$s) echo '<p class="rb-bos">Bekleyen şikayet yok.</p>';
    foreach ($s as $k => $v) {
        echo '<div class="rb-kutu"><b>'.esc_html(rb_ad($v['kim'])).'</b>: '.esc_html($v['metin']).'<p><small>Şikayet eden: '.esc_html(rb_ad($v['eden']).' · '.rb_zaman($v['zaman'])).'</small></p>';
        rb_form('sikayet', 'sikayet'); echo '<input type="hidden" name="anahtar" value="'.esc_attr($k).'">';
        echo '<button class="rb-abone-btn" name="sil" value="1">Mesajı sil</button><button class="rb-cip">Şikayeti kapat</button></form></div>';
    }
}

if ($sekme === 'odalar') {
    foreach (rb_odalar() as $k => $ad) {
        $a = rb_oda_ayar($k);
        echo '<div class="rb-kutu"><h3># '.esc_html($ad).'</h3>'; rb_form('oda', 'odalar');
        echo '<input type="hidden" name="oda" value="'.esc_attr($k).'">';
        echo '<label>Duyuru <input name="duyuru" maxlength="200" value="'.esc_attr($a['duyuru']).'"></label><label>Yavaş mod (sn) <input type="number" name="yavas" min="0" max="300" value="'.(int) $a['yavas'].'"></label>';
        echo '<label><input type="checkbox" name="kilit" value="1"'.checked($a['kilit'], 1, false).'> Odayı kilitle</label><label><input type="checkbox" name="temizle" value="1"> Odadaki mesajları sil</label><button class="rb-abone-btn">Kaydet</button></form></div>';
    }
}

if ($sekme === 'rapor') {
    $t = rb_t('kayit');
    $kosul = '1=1';
    if ($r < 4) $kosul = 'yapan IN ('.implode(',', array_merge([$ben], rb_asistanlar($ben))).')';
    $islem_ara = sanitize_text_field(wp_unslash($_GET['islem_ara'] ?? ''));
    $uye_ara = absint($_GET['uye_ara'] ?? 0);
    $baslangic = sanitize_text_field(wp_unslash($_GET['baslangic'] ?? ''));
    $bitis = sanitize_text_field(wp_unslash($_GET['bitis'] ?? ''));
    if ($islem_ara !== '') $kosul .= $wpdb->prepare(' AND islem LIKE %s', '%'.$wpdb->esc_like($islem_ara).'%');
    if ($uye_ara) $kosul .= $wpdb->prepare(' AND yapan=%d', $uye_ara);
    if (preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $baslangic)) $kosul .= $wpdb->prepare(' AND zaman >= %d', strtotime($baslangic.' 00:00:00'));
    if (preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $bitis)) $kosul .= $wpdb->prepare(' AND zaman <= %d', strtotime($bitis.' 23:59:59'));
    echo '<div class="rb-kutu"><h3>İşlem geçmişi filtreleri</h3><form method="get" class="rb-form"><input type="hidden" name="rb_sayfa" value="panel"><input type="hidden" name="sekme" value="rapor"><input name="islem_ara" value="'.esc_attr($islem_ara).'" placeholder="İşlem türü"><input type="number" name="uye_ara" value="'.($uye_ara ?: '').'" placeholder="Üye ID"><label>Başlangıç <input type="date" name="baslangic" value="'.esc_attr($baslangic).'"></label><label>Bitiş <input type="date" name="bitis" value="'.esc_attr($bitis).'"></label><button class="rb-search-submit" type="submit">Filtrele</button></form></div>';
    echo '<div class="rb-kutu"><h3>Son 7 gün</h3><ul>';
    $ozet = $wpdb->get_results($wpdb->prepare("SELECT yapan, COUNT(*) AS n FROM $t WHERE $kosul AND zaman>%d GROUP BY yapan ORDER BY n DESC", time() - WEEK_IN_SECONDS));
    foreach ($ozet as $o) echo '<li>'.esc_html(rb_ad($o->yapan)).' ('.esc_html(RB_RUTBE[max(1, rb_rutbe($o->yapan))]).'): '.(int) $o->n.' işlem</li>';
    if (!$ozet) echo '<li>Henüz işlem yok.</li>';
    echo '</ul></div><div class="rb-tablo"><table><tr><th>Zaman</th><th>Yapan</th><th>İşlem</th><th>Kime</th><th>Ayrıntı</th></tr>';
    foreach ($wpdb->get_results("SELECT * FROM $t WHERE $kosul ORDER BY id DESC LIMIT 200") as $k) {
        echo '<tr><td>'.esc_html(rb_zaman($k->zaman)).'</td><td>'.esc_html(rb_ad($k->yapan)).'</td><td>'.esc_html($k->islem).'</td><td>'.esc_html($k->hedef ? rb_ad($k->hedef) : '—').'</td><td>'.esc_html($k->detay).'</td></tr>';
    }
    echo '</table></div>';
}
echo '</div>';
get_footer();
