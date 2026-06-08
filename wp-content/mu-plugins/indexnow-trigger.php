<?php
/**
 * IndexNow Auto Trigger
 * 글 발행/수정 시 IndexNow에 자동 푸시 (Bing, Yandex, Naver 등)
 */

if (!defined('ABSPATH')) exit;

define('NALKKUL_INDEXNOW_KEY', '8a7595efbf89a924e47c4d5485a47e04');
define('NALKKUL_INDEXNOW_HOST', 'nalkkul.com');

function nalkkul_indexnow_submit($urls) {
    if (empty($urls)) return;
    if (!is_array($urls)) $urls = [$urls];

    $payload = [
        'host' => NALKKUL_INDEXNOW_HOST,
        'key' => NALKKUL_INDEXNOW_KEY,
        'keyLocation' => 'https://' . NALKKUL_INDEXNOW_HOST . '/' . NALKKUL_INDEXNOW_KEY . '.txt',
        'urlList' => array_values(array_unique($urls)),
    ];

    wp_remote_post('https://api.indexnow.org/IndexNow', [
        'body' => wp_json_encode($payload),
        'headers' => ['Content-Type' => 'application/json; charset=utf-8'],
        'timeout' => 10,
        'blocking' => false,
    ]);
}

add_action('transition_post_status', function ($new_status, $old_status, $post) {
    if (wp_is_post_revision($post) || wp_is_post_autosave($post)) return;
    if (!in_array($post->post_type, ['post', 'page'], true)) return;

    if ($new_status === 'publish' || ($old_status === 'publish' && $new_status !== 'publish')) {
        $url = get_permalink($post->ID);
        if ($url) nalkkul_indexnow_submit([$url, home_url('/')]);
    }
}, 10, 3);
