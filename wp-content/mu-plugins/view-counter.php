<?php
/**
 * Plugin Name: Nalkkul View Counter
 * Description: 페이지뷰 카운터 (REST API + JS ping). 봇 제외, 관리자 제외, 단일 글에만 작동.
 */

if (!defined('ABSPATH')) exit;

const NALKKUL_VIEW_META_KEY = '_nalkkul_views';
const NALKKUL_VIEW_BOT_PATTERNS = [
    'bot', 'spider', 'crawler', 'slurp', 'curl', 'wget', 'python',
    'lighthouse', 'pingdom', 'gtmetrix', 'pagespeed', 'headless',
    'preview', 'monitor', 'fetch', 'http', 'java/', 'go-http',
];

/**
 * REST API: POST /wp-json/nalkkul/v1/view
 * body: { post_id: int }
 */
add_action('rest_api_init', function () {
    register_rest_route('nalkkul/v1', '/view', [
        'methods'  => 'POST',
        'callback' => 'nalkkul_view_increment',
        'permission_callback' => '__return_true',
        'args' => [
            'post_id' => [
                'required' => true,
                'sanitize_callback' => 'absint',
            ],
        ],
    ]);
});

function nalkkul_view_increment($request) {
    $post_id = (int) $request->get_param('post_id');
    if (!$post_id) return new WP_REST_Response(['ok' => false], 400);

    $post = get_post($post_id);
    if (!$post || $post->post_status !== 'publish' || !in_array($post->post_type, ['post', 'page'], true)) {
        return new WP_REST_Response(['ok' => false], 404);
    }

    if (is_user_logged_in() && current_user_can('manage_options')) {
        return new WP_REST_Response(['ok' => true, 'skipped' => 'admin'], 200);
    }

    $ua = strtolower($_SERVER['HTTP_USER_AGENT'] ?? '');
    foreach (NALKKUL_VIEW_BOT_PATTERNS as $pat) {
        if (strpos($ua, $pat) !== false) {
            return new WP_REST_Response(['ok' => true, 'skipped' => 'bot'], 200);
        }
    }

    $ip = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? '';
    $dedupe_key = 'nalkkul_view_' . md5($ip . '|' . $post_id);
    if (get_transient($dedupe_key)) {
        return new WP_REST_Response(['ok' => true, 'skipped' => 'dedupe'], 200);
    }
    set_transient($dedupe_key, 1, HOUR_IN_SECONDS);

    $current = (int) get_post_meta($post_id, NALKKUL_VIEW_META_KEY, true);
    update_post_meta($post_id, NALKKUL_VIEW_META_KEY, $current + 1);

    return new WP_REST_Response(['ok' => true, 'views' => $current + 1], 200);
}

/**
 * 단일 글 페이지에 view ping JS 삽입.
 */
add_action('wp_footer', function () {
    if (!is_singular(['post', 'page'])) return;
    if (is_user_logged_in() && current_user_can('manage_options')) return;

    $post_id = get_queried_object_id();
    if (!$post_id) return;

    $endpoint = esc_url_raw(rest_url('nalkkul/v1/view'));
    ?>
    <script>
    (function () {
        if (navigator.webdriver) return;
        var sent = false;
        var send = function () {
            if (sent) return; sent = true;
            try {
                fetch(<?php echo wp_json_encode($endpoint); ?>, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ post_id: <?php echo (int) $post_id; ?> }),
                    keepalive: true,
                });
            } catch (e) {}
        };
        if (document.readyState === 'complete') {
            setTimeout(send, 1500);
        } else {
            window.addEventListener('load', function () { setTimeout(send, 1500); });
        }
    })();
    </script>
    <?php
});

/**
 * 인기글 위젯에서 사용할 헬퍼: view 기준 인기 글 (폴백: 무작위).
 */
function nalkkul_get_popular_posts($count = 5) {
    $posts = get_posts([
        'posts_per_page' => $count,
        'post_status'    => 'publish',
        'post_type'      => 'post',
        'meta_key'       => NALKKUL_VIEW_META_KEY,
        'orderby'        => 'meta_value_num',
        'order'          => 'DESC',
        'meta_query'     => [
            [
                'key'     => NALKKUL_VIEW_META_KEY,
                'value'   => 0,
                'compare' => '>',
                'type'    => 'NUMERIC',
            ],
        ],
    ]);

    if (count($posts) >= $count) return $posts;

    $existing_ids = wp_list_pluck($posts, 'ID');
    $need = $count - count($posts);
    $random = get_posts([
        'posts_per_page' => $need,
        'post_status'    => 'publish',
        'post_type'      => 'post',
        'orderby'        => 'rand',
        'post__not_in'   => $existing_ids,
    ]);

    return array_merge($posts, $random);
}
