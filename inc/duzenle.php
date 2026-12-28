<?php
if (!defined('ABSPATH')) exit;

/* Üye kendi sohbet mesajını ve yorumunu düzenler. */
add_action('rest_api_init', function () {
    register_rest_route('rb/v1', '/duzenle/(?P<id>\d+)', ['methods' => 'POST', 'permission_callback' => function () { return is_user_logged_in() && rb_onayli(get_current_user_id()); }, 'callback' => function ($q) {
        global $wpdb;
        $ben = get_current_user_id();
        $m = $wpdb->get_row($wpdb->prepare('SELECT * FROM '.rb_t('mesaj').' WHERE id=%d AND user_id=%d', absint($q['id']), $ben));
        if (!$m) return rb_hata('Yalnızca kendi mesajını düzenleyebilirsin.');
        if (rb_ceza_aktif($ben, ['sustur'])) return rb_hata('Susturuldun, şu an düzenleyemezsin.');
        $metin = rb_yildizla(rb_temizle_metin($q['metin']));
        if ($metin === '') return rb_hata('Boş mesaj.', 400);
        if (rb_etiket_engelli_mi($metin, $ben)) return rb_hata('Bu kişiyi etiketleyemezsiniz.', 400);
        if (strpos($m->metin, '/me ') === 0 && strpos($metin, '/me ') !== 0) $metin = '/me '.$metin;
        $wpdb->update(rb_t('mesaj'), ['metin' => $metin], ['id' => $m->id]);
        $l = (array) get_option('rb_duzenlenen', []);
        unset($l[$m->id]);
        $l[(int) $m->id] = time();
        update_option('rb_duzenlenen', array_slice($l, -300, null, true), false);
        return ['metin' => $metin];
    }]);
    register_rest_route('rb/v1', '/yorum/(?P<id>\d+)', ['methods' => 'POST', 'permission_callback' => 'is_user_logged_in', 'callback' => function ($q) {
        $c = get_comment(absint($q['id']));
        if (!$c || (int) $c->user_id !== get_current_user_id() || !in_array($c->comment_approved, ['0', '1'], true)) return rb_hata('Yalnızca kendi yorumunu düzenleyebilirsin.');
        $metin = trim((string) $q['metin']);
        if ($metin === '' || mb_strlen($metin) > 2000) return rb_hata('Yorum 1-2000 harf olmalı.', 400);
        if (rb_etiket_engelli_mi($metin, get_current_user_id())) return rb_hata('Bu kişiyi etiketleyemezsiniz.', 400);
        if (wp_check_comment_disallowed_list($c->comment_author, $c->comment_author_email, $c->comment_author_url, $metin, '', '')) return rb_hata('Bu yorum kaydedilemiyor.', 400);
        $r = wp_update_comment(wp_slash(['comment_ID' => (int) $c->comment_ID, 'comment_content' => $metin]), true);
        if (is_wp_error($r)) return rb_hata('Yorum kaydedilemedi.', 400);
        return ['tamam' => true];
    }]);
});

/* Kendi yorumunun altında "Düzenle". */
add_filter('comment_text', function ($metin, $c = null) {
    if (is_admin() || !$c || !$c->user_id || (int) $c->user_id !== get_current_user_id()) return $metin;
    return $metin.'<button type="button" class="rb-duzenle" data-id="'.(int) $c->comment_ID.'" data-ham="'.esc_attr($c->comment_content).'">✎ Düzenle</button> ';
}, 21, 2);

/* Üyenin yorumu beklemeden yayınlanır (çok bağlantılı olanlar, spam ve yasaklılar hariç). */
add_filter('pre_comment_approved', function ($onay, $c) {
    $id = (int) ($c['user_id'] ?? 0);
    if (($onay === 0 || $onay === '0') && $id && rb_onayli($id) && !rb_ceza_aktif($id, ['sustur']) && substr_count(strtolower($c['comment_content'] ?? ''), 'http') < 2) return 1;
    return $onay;
}, 20, 2);
