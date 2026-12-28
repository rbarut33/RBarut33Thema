<?php
if (!defined('ABSPATH')) exit;

/* Otomatik çeviri. Yalnızca sitedeki içerik (yazı, başlık, yorum, sohbet mesajı) kimlik numarasıyla çevrilir;
   dışarıdan serbest metin kabul edilmez. Özelleştir'de Google anahtarı varsa resmi servis, yoksa anahtarsız servis. */
const RB_DILLER = ['tr' => 'Türkçe', 'en' => 'English', 'de' => 'Deutsch', 'fr' => 'Français', 'es' => 'Español', 'it' => 'Italiano', 'nl' => 'Nederlands', 'pt' => 'Português', 'ru' => 'Русский', 'az' => 'Azərbaycanca', 'ar' => 'العربية', 'fa' => 'فارسی', 'ku' => 'Kurdî', 'zh' => '中文', 'ja' => '日本語', 'ko' => '한국어'];

/* Translation is paused until links and full-page content are safely verified. */
function rb_ceviri_acik() { return false; }

/* Metin listesi -> [[çeviri, kaynak dil], ...] ya da null. */
function rb_cevir_servis(array $m, $hedef) {
    $tl = $hedef === 'zh' ? 'zh-CN' : $hedef;
    $anahtar = trim((string) get_theme_mod('rb_ceviri_anahtar'));
    $son = [];
    if ($anahtar) {
        foreach (array_chunk($m, 50) as $parca) {
            $r = wp_remote_post('https://translation.googleapis.com/language/translate/v2?key='.rawurlencode($anahtar), ['timeout' => 12, 'headers' => ['Content-Type' => 'application/json'], 'body' => wp_json_encode(['q' => $parca, 'target' => $tl, 'format' => 'text'])]);
            $j = is_wp_error($r) ? null : json_decode(wp_remote_retrieve_body($r), true);
            if (empty($j['data']['translations']) || count($j['data']['translations']) !== count($parca)) return null;
            foreach ($j['data']['translations'] as $c) $son[] = [$c['translatedText'], $c['detectedSourceLanguage'] ?? ''];
        }
        return $son;
    }
    foreach ($m as $metin) {
        $r = wp_remote_post('https://translate.googleapis.com/translate_a/single?client=gtx&sl=auto&dt=t&tl='.rawurlencode($tl), ['timeout' => 8, 'body' => ['q' => $metin]]);
        $j = is_wp_error($r) || wp_remote_retrieve_response_code($r) !== 200 ? null : json_decode(wp_remote_retrieve_body($r), true);
        if (empty($j[0])) return null;
        $son[] = [implode('', array_column($j[0], 0)), (string) ($j[2] ?? '')];
    }
    return $son;
}

function rb_ayni_dil($kaynak, $hedef) {
    $k = strtolower(substr($kaynak, 0, 2));
    /* Kısa Türkçe sözler bazen Azerice sanılır; Türkçe Türkçeye çevrilmez. */
    return $k === $hedef || ($hedef === 'tr' && in_array($k, ['az', 'tk', 'cr'], true));
}
function rb_duz($x) { return preg_replace('/[^\p{L}\p{N}]+/u', '', mb_strtolower($x)); }

/* Parçaları çevirir; bağlantılar ve @adlar olduğu gibi kalır. Dönen: [yeni parçalar, kaynak] | false (gerek yok) | null (hata). */
function rb_cevir_parcalar(array $parcalar, $hedef) {
    $is = [];
    $bolum = [];
    foreach ($parcalar as $n => $p) {
        $b = preg_split('~(https?://\S+|@[\p{L}\p{N}_.-]+)~u', $p, -1, PREG_SPLIT_DELIM_CAPTURE);
        foreach ($b as $i => $x) if ($i % 2 === 0 && preg_match('/\p{L}{2}/u', $x)) $is[] = [$n, $i, trim($x)];
        $bolum[$n] = $b;
    }
    if (!$is) return false;
    $c = rb_cevir_servis(array_column($is, 2), $hedef);
    if ($c === null) return null;
    $kaynak = '';
    foreach ($is as $k => [$n, $i, $asil]) {
        [$yeni, $dil] = $c[$k];
        if (rb_ayni_dil($dil, $hedef) || rb_duz($yeni) === rb_duz($asil)) continue;
        $kaynak = $kaynak ?: strtolower(substr($dil, 0, 2));
        $ham = $bolum[$n][$i];
        $bolum[$n][$i] = (preg_match('/^\s/u', $ham) ? ' ' : '').$yeni.(preg_match('/\s$/u', $ham) ? ' ' : '');
    }
    if (!$kaynak) return false;
    return [array_map(function ($b) { return implode('', $b); }, $bolum), $kaynak];
}

/* Yazı gövdesi: yalnızca görünen metin düğümleri çevrilir, etiketler korunur. */
function rb_cevir_html($html, $hedef) {
    if (!class_exists('DOMDocument')) return false;
    $d = new DOMDocument();
    libxml_use_internal_errors(true);
    $d->loadHTML('<?xml encoding="utf-8"?><div id="rb-k">'.$html.'</div>', LIBXML_NONET);
    libxml_clear_errors();
    $x = new DOMXPath($d);
    $dugum = [];
    $metin = [];
    foreach ($x->query('//div[@id="rb-k"]//text()[not(ancestor::script or ancestor::style or ancestor::code or ancestor::pre)]') as $t) {
        if (!preg_match('/\p{L}{2}/u', $t->nodeValue)) continue;
        $dugum[] = $t;
        $metin[] = preg_replace('/\s+/u', ' ', $t->nodeValue);
    }
    if (!$dugum || mb_strlen(implode('', $metin)) > 30000) return false;
    $c = rb_cevir_parcalar($metin, $hedef);
    if (!$c) return $c;
    foreach ($dugum as $n => $t) $t->nodeValue = $c[0][$n];
    $son = '';
    foreach ($d->getElementById('rb-k')->childNodes as $e) $son .= $d->saveHTML($e);
    return [$son, $c[1]];
}

/* Tek öğe. $tur: m mesaj, y yorum, i yazı içeriği, b başlık. */
function rb_cevir_oge($tur, $id, $hedef) {
    global $wpdb;
    $ozel = false;
    if ($tur === 'm') {
        $ben = get_current_user_id();
        if (!rb_onayli($ben)) return null;
        $m = $wpdb->get_row($wpdb->prepare('SELECT * FROM '.rb_t('mesaj').' WHERE id=%d AND (hedef=0 OR hedef=%d OR user_id=%d)', $id, $ben, $ben));
        if (!$m) return null;
        $ham = strpos($m->metin, '/me ') === 0 ? substr($m->metin, 4) : $m->metin;
        $ozel = (int) $m->hedef > 0;
    } elseif ($tur === 'y') {
        $y = get_comment($id);
        if (!$y || $y->comment_approved !== '1' || !is_post_publicly_viewable($y->comment_post_ID) || post_password_required($y->comment_post_ID)) return null;
        $ham = wp_strip_all_tags($y->comment_content);
    } else {
        $p = get_post($id);
        if (!$p || $p->post_status !== 'publish' || $p->post_password !== '' || !is_post_type_viewable($p->post_type)) return null;
        $ham = $tur === 'b' ? wp_strip_all_tags(get_the_title($p)) : apply_filters('the_content', $p->post_content);
    }
    $anahtar = 'rb_c_'.md5($hedef.'|'.$tur.'|'.$ham);
    $s = get_transient($anahtar);
    if ($s !== false) return $s;
    /* Önbellekte yoksa servise gidilir; bir bağlantıdan saatte en çok 600 yeni çeviri. */
    $sinir = 'rb_cs_'.md5(rb_ip());
    $n = (int) get_transient($sinir);
    if ($n >= 600) return null;
    set_transient($sinir, $n + 1, HOUR_IN_SECONDS);
    if ($tur === 'i') $c = rb_cevir_html($ham, $hedef);
    else {
        $c = rb_cevir_parcalar([$ham], $hedef);
        if ($c) $c = [$c[0][0], $c[1]];
    }
    if ($c === null) return null;
    $s = $c ? ['metin' => $c[0], 'kaynak' => $c[1]] : ['ayni' => true];
    set_transient($anahtar, $s, $ozel ? DAY_IN_SECONDS : 30 * DAY_IN_SECONDS);
    return $s;
}

/* Görünen arayüz metinleri: yalnız kısa, düz metin; aynı IP saatlik 600 sınırını içerik çevirisiyle paylaşır. */
function rb_cevir_ui_metni($metin, $hedef) {
    $ham = trim(preg_replace('/\s+/u', ' ', wp_strip_all_tags((string) $metin)));
    if (!$ham || mb_strlen($ham, 'UTF-8') > 240 || !preg_match('/\p{L}{2}/u', $ham)) return null;
    $anahtar = 'rb_c_ui_'.md5($hedef.'|'.$ham);
    $s = get_transient($anahtar);
    if ($s !== false) return $s;
    $sinir = 'rb_cs_'.md5(rb_ip());
    $n = (int) get_transient($sinir);
    if ($n >= 600) return null;
    set_transient($sinir, $n + 1, HOUR_IN_SECONDS);
    $c = rb_cevir_parcalar([$ham], $hedef);
    if ($c === null) return null;
    $s = $c ? ['metin' => $c[0][0], 'kaynak' => $c[1]] : ['ayni' => true];
    set_transient($anahtar, $s, 30 * DAY_IN_SECONDS);
    return $s;
}

add_action('rest_api_init', function () {
    register_rest_route('rb/v1', '/cevir', ['methods' => 'POST', 'permission_callback' => 'rb_ceviri_acik', 'callback' => function ($q) {
        $hedef = (string) $q['hedef'];
        if (!isset(RB_DILLER[$hedef])) return rb_hata('Dil desteklenmiyor.', 400);
        $son = [];
        $basla = time();
        foreach (array_slice((array) $q['oge'], 0, 20) as $o) {
            $tur = (string) ($o['t'] ?? '');
            $id = absint($o['id'] ?? 0);
            if (!$id || !in_array($tur, ['m', 'y', 'i', 'b'], true) || time() - $basla > 20) continue;
            $c = rb_cevir_oge($tur, $id, $hedef);
            if ($c === null) continue;
            $son[] = ['t' => $tur, 'id' => $id] + $c;
        }
        return $son;
    }]);
    register_rest_route('rb/v1', '/cevir-ui', ['methods' => 'POST', 'permission_callback' => 'rb_ceviri_acik', 'callback' => function ($q) {
        $hedef = (string) $q['hedef'];
        if (!isset(RB_DILLER[$hedef])) return rb_hata('Dil desteklenmiyor.', 400);
        $metinler = (array) $q['metinler'];
        if (count($metinler) > 8) return rb_hata('Bir istekte en fazla 8 arayüz metni çevrilebilir.', 400);
        $son = []; $basla = time();
        foreach (array_values($metinler) as $i => $metin) {
            if (!is_string($metin) || mb_strlen($metin, 'UTF-8') > 240 || time() - $basla > 15) continue;
            $c = rb_cevir_ui_metni($metin, $hedef);
            if ($c && empty($c['ayni']) && isset($c['metin'])) $son[] = ['i' => $i, 'metin' => $c['metin'], 'kaynak' => $c['kaynak'] ?? ''];
        }
        return $son;
    }]);
});

/* Dil seçimi: cihaz dili varsayılan. */
function rb_dil_secici() {
    if (!rb_ceviri_acik()) return '';
    $h = '<label class="rb-dil-kutu"><span aria-hidden="true">'.rb_ikon('cevir').'</span><select class="rb-dil" aria-label="Çeviri dili" translate="no"><option value="oto">Cihaz dili</option><option value="kapali">Çeviri kapalı</option>';
    foreach (RB_DILLER as $k => $v) $h .= '<option value="'.$k.'">'.esc_html($v).'</option>';
    return $h.'</select></label>';
}

add_filter('comment_text', function ($metin, $c = null) {
    if (is_admin() || !$c || $c->comment_approved !== '1') return $metin;
    return '<div class="rb-yorum-metni" data-cevir="y" data-id="'.(int) $c->comment_ID.'">'.$metin.'</div>';
}, 19, 2);

add_action('wp_enqueue_scripts', function () {
    if (!rb_ceviri_acik()) return;
    wp_enqueue_script('rb-ceviri', get_template_directory_uri().'/assets/ceviri.js', ['rb-app'], RB_VERSION, true);
}, 11);
