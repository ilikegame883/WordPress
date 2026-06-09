<?php
/**
 * IndexNow Auto Trigger
 * 글 발행/수정 시 IndexNow에 자동 푸시 (Bing, Naver 등)
 */

if (!defined('ABSPATH')) exit;

define('NALKKUL_INDEXNOW_HOST', 'nalkkul.com');

function nalkkul_indexnow_key() {
    static $key = null;

    if ($key !== null) {
        return $key;
    }

    $key_file = ABSPATH . '.indexnow-key';
    if (!is_readable($key_file)) {
        $key = '';
        return $key;
    }

    $key = trim((string) file_get_contents($key_file));
    if (!preg_match('/^[A-Za-z0-9-]{8,128}$/', $key)) {
        $key = '';
    }

    return $key;
}

function nalkkul_indexnow_is_indexable_post($post_id) {
    if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
        return false;
    }

    $post = get_post($post_id);
    if (!$post || !in_array($post->post_type, ['post', 'page'], true)) {
        return false;
    }

    if ($post->post_status !== 'publish') {
        return false;
    }

    $robots = get_post_meta($post_id, '_yoast_wpseo_meta-robots-noindex', true);
    if ($robots === '1') {
        return false;
    }

    return true;
}

function nalkkul_indexnow_submit($urls) {
    if (empty($urls)) return;
    if (!is_array($urls)) $urls = [$urls];

    $key = nalkkul_indexnow_key();
    if ($key === '') return;

    $urls = array_values(array_unique(array_filter(array_map('esc_url_raw', $urls))));
    $urls = array_values(array_filter($urls, function ($url) {
        $host = wp_parse_url($url, PHP_URL_HOST);
        return $host === NALKKUL_INDEXNOW_HOST || $host === 'www.' . NALKKUL_INDEXNOW_HOST;
    }));

    if (empty($urls)) return;

    $cache_key = 'nalkkul_indexnow_' . md5(implode('|', $urls));
    if (get_transient($cache_key)) return;
    set_transient($cache_key, 1, 10 * MINUTE_IN_SECONDS);

    $payload = [
        'host' => NALKKUL_INDEXNOW_HOST,
        'key' => $key,
        'keyLocation' => 'https://' . NALKKUL_INDEXNOW_HOST . '/' . $key . '.txt',
        'urlList' => $urls,
    ];

    wp_remote_post('https://api.indexnow.org/indexnow', [
        'body' => wp_json_encode($payload),
        'headers' => ['Content-Type' => 'application/json; charset=utf-8'],
        'timeout' => 10,
        'blocking' => false,
    ]);
}

add_action('transition_post_status', function ($new_status, $old_status, $post) {
    if (!$post || !in_array($post->post_type, ['post', 'page'], true)) return;

    if ($new_status === 'publish' && nalkkul_indexnow_is_indexable_post($post->ID)) {
        $url = get_permalink($post->ID);
        if ($url) nalkkul_indexnow_submit([$url]);
    } elseif ($old_status === 'publish' && $new_status !== 'publish') {
        $url = get_permalink($post->ID);
        if ($url) nalkkul_indexnow_submit([$url]);
    }
}, 10, 3);
