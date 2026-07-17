<?php
/**
 * Plugin Name: Performance Optimizations
 * Description: Disable unnecessary WordPress features for better performance.
 * Version: 1.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Disable WordPress emoji scripts and styles.
 */
function perf_disable_emojis() {
    remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
    remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
    remove_action( 'wp_print_styles', 'print_emoji_styles' );
    remove_action( 'admin_print_styles', 'print_emoji_styles' );
    remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
    remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
    remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );

    // Remove emoji CDN hostname from DNS prefetching hints.
    add_filter( 'wp_resource_hints', 'perf_disable_emojis_remove_dns_prefetch', 10, 2 );

    // Remove emoji from TinyMCE.
    add_filter( 'tiny_mce_plugins', 'perf_disable_emojis_tinymce' );
}
add_action( 'init', 'perf_disable_emojis' );

function perf_disable_emojis_tinymce( $plugins ) {
    if ( is_array( $plugins ) ) {
        return array_diff( $plugins, array( 'wpemoji' ) );
    }
    return array();
}

function perf_disable_emojis_remove_dns_prefetch( $urls, $relation_type ) {
    if ( 'dns-prefetch' === $relation_type ) {
        $emoji_svg_url = apply_filters( 'emoji_svg_url', 'https://s.w.org/images/core/emoji/2/svg/' );
        $urls = array_filter( $urls, function ( $url ) use ( $emoji_svg_url ) {
            return ! str_contains( $url, $emoji_svg_url );
        } );
    }
    return $urls;
}

/**
 * Disable oEmbed discovery and related scripts (embeds).
 */
function perf_disable_embeds() {
    // Remove oEmbed discovery links.
    remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
    remove_action( 'wp_head', 'wp_oembed_add_host_js' );

    // Remove oEmbed REST API route.
    remove_action( 'rest_api_init', 'wp_oembed_register_route' );

    // Turn off oEmbed auto-discovery.
    add_filter( 'embed_oembed_discover', '__return_false' );

    // Don't filter oEmbed results.
    remove_filter( 'oembed_dataparse', 'wp_filter_oembed_result', 10 );

    // Remove oEmbed-specific JavaScript from the front-end and back-end.
    remove_action( 'wp_head', 'wp_oembed_add_host_js' );

    // Deregister wp-embed script.
    add_action( 'wp_footer', function () {
        wp_deregister_script( 'wp-embed' );
    } );
}
add_action( 'init', 'perf_disable_embeds', 9999 );

/**
 * Remove unnecessary header bloat.
 */
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wlwmanifest_link' );
remove_action( 'wp_head', 'wp_shortlink_wp_head' );
remove_action( 'wp_head', 'wp_generator' );

/**
 * Disable XML-RPC (already blocked by Nginx, but belt-and-suspenders).
 */
add_filter( 'xmlrpc_enabled', '__return_false' );

/**
 * Disable self-pingbacks.
 */
function perf_disable_self_pingback( &$links ) {
    $home = get_option( 'home' );
    foreach ( $links as $l => $link ) {
        if ( 0 === strpos( $link, $home ) ) {
            unset( $links[ $l ] );
        }
    }
}
add_action( 'pre_ping', 'perf_disable_self_pingback' );

/**
 * Mobile padding overrides for GeneratePress theme.
 */
function perf_mobile_padding_fix() {
    echo '<style>
@media (max-width: 768px) {
    .inside-header { padding-right: 10px !important; padding-left: 10px !important; }
    .inside-navigation { padding-right: 10px !important; padding-left: 10px !important; }
    .separate-containers .inside-article,
    .separate-containers .comments-area,
    .separate-containers .page-header,
    .separate-containers .paging-navigation,
    .one-container .site-content,
    .inside-page-header { padding: 15px !important; }
    .site-main .wp-block-group__inner-container { padding: 15px !important; }
    .entry-content .alignwide,
    body:not(.no-sidebar) .entry-content .alignfull { margin-left: -15px !important; width: calc(100% + 30px) !important; max-width: calc(100% + 30px) !important; }
}

/* ── 모던 메가메뉴 ── */
@media (min-width: 769px) {
    .main-navigation .main-nav ul { display: flex; flex-wrap: nowrap; }
    .main-navigation .main-nav > ul > li > a { font-size: 15.5px; font-weight: 600; padding: 12px 14px; white-space: nowrap; transition: color 0.2s; }
    .main-navigation .main-nav > ul > li:hover > a { color: #3498db !important; }

    /* 기본 서브메뉴 숨기고 메가메뉴로 대체 */
    .main-navigation .main-nav > ul > li.menu-item-has-children > ul.sub-menu {
        visibility: hidden; opacity: 0; pointer-events: none;
        position: absolute; top: 100%; left: 0;
        background: #fff; border-radius: 0 0 12px 12px;
        box-shadow: 0 12px 40px rgba(0,0,0,0.12);
        border-top: 3px solid #3498db;
        padding: 20px 24px;
        display: flex !important; flex-wrap: wrap;
        min-width: 200px;
        transition: opacity 0.25s, visibility 0.25s, transform 0.25s;
        transform: translateY(10px);
        z-index: 9999;
    }
    .main-navigation .main-nav > ul > li.menu-item-has-children:hover > ul.sub-menu {
        visibility: visible; opacity: 1; pointer-events: auto;
        transform: translateY(0);
    }

    /* 하위 5개 이하: 1열 */
    .main-navigation .main-nav > ul > li.menu-item-has-children > ul.sub-menu > li {
        flex: 0 0 100%; padding: 0;
    }
    .main-navigation .main-nav > ul > li.menu-item-has-children > ul.sub-menu > li > a {
        display: block; padding: 9px 14px; font-size: 14px; color: #444;
        border-radius: 8px; transition: all 0.15s; text-decoration: none;
        border-left: 3px solid transparent;
    }
    .main-navigation .main-nav > ul > li.menu-item-has-children > ul.sub-menu > li > a:hover {
        background: #f0f7ff; color: #2980b9; border-left-color: #3498db; padding-left: 18px;
    }

    /* 6개 이상: 2열 메가메뉴 */
    .main-navigation .main-nav > ul > li.tg-mega > ul.sub-menu {
        width: 480px; max-width: 90vw;
    }
    .main-navigation .main-nav > ul > li.tg-mega > ul.sub-menu > li {
        flex: 0 0 50%; max-width: 50%;
    }

    /* 12개 이상: 3열 메가메뉴 */
    .main-navigation .main-nav > ul > li.tg-mega-wide > ul.sub-menu {
        width: 680px; max-width: 90vw;
    }
    .main-navigation .main-nav > ul > li.tg-mega-wide > ul.sub-menu > li {
        flex: 0 0 33.33%; max-width: 33.33%;
    }

    /* 20개 이상: 4열 메가메뉴 */
    .main-navigation .main-nav > ul > li.tg-mega-xxl > ul.sub-menu {
        width: 860px; max-width: 92vw;
    }
    .main-navigation .main-nav > ul > li.tg-mega-xxl > ul.sub-menu > li {
        flex: 0 0 25%; max-width: 25%;
    }

    /* 오른쪽 메뉴: 왼쪽으로 열림 */
    .main-navigation .main-nav > ul > li.tg-right > ul.sub-menu {
        left: auto; right: 0;
    }

    /* 도구 메뉴: 가운데 정렬 */
    .main-navigation .main-nav > ul > li.tg-center > ul.sub-menu {
        left: 50%; transform: translateX(-50%);
    }
    .main-navigation .main-nav > ul > li.tg-center:hover > ul.sub-menu {
        transform: translateX(-50%) translateY(0);
    }

    /* 다크모드 */
    body.dark-mode .main-navigation .main-nav > ul > li.menu-item-has-children > ul.sub-menu {
        background: #1f2937; border-top-color: #3498db; box-shadow: 0 12px 40px rgba(0,0,0,0.5);
    }
    body.dark-mode .main-navigation .main-nav > ul > li.menu-item-has-children > ul.sub-menu > li > a {
        color: #d1d5db;
    }
    body.dark-mode .main-navigation .main-nav > ul > li.menu-item-has-children > ul.sub-menu > li > a:hover {
        background: #2d3748; color: #60a5fa; border-left-color: #60a5fa;
    }
}
</style>';
}
add_action( 'wp_head', 'perf_mobile_padding_fix', 999 );

/**
 * Yoast Breadcrumbs output for GeneratePress theme.
 */
function perf_yoast_breadcrumbs() {
    // 홈페이지, 관리자 페이지에서는 표시 안 함
    if ( is_front_page() || is_admin() ) return;

    if ( function_exists( 'yoast_breadcrumb' ) ) {
        echo '<div class="tg-breadcrumbs-wrap"><div class="tg-breadcrumbs">';
        yoast_breadcrumb( '', '' );
        echo '</div></div>';
    }
}
add_action( 'generate_after_header', 'perf_yoast_breadcrumbs', 15 );

/**
 * Posts belong to a small set of tool guides, while the WordPress posts page is
 * intentionally noindexed. Point the visible breadcrumb to the indexable tool
 * hub instead of sending users and crawlers to the empty blog archive.
 */
function nalkkul_tool_hub_breadcrumb_for_posts( $links ) {
    if ( ! is_singular( 'post' ) || ! is_array( $links ) ) {
        return $links;
    }

    foreach ( $links as &$link ) {
        if ( isset( $link['url'] ) && untrailingslashit( $link['url'] ) === untrailingslashit( home_url( '/blog/' ) ) ) {
            $link['url']  = home_url( '/sitemap-page/' );
            $link['text'] = '도구 모음';
        }
    }
    unset( $link );

    return $links;
}
add_filter( 'wpseo_breadcrumb_links', 'nalkkul_tool_hub_breadcrumb_for_posts' );

function perf_breadcrumbs_css() {
    echo '<style>
.tg-breadcrumbs-wrap {
    background: #f8f9fa;
    border-bottom: 1px solid #eee;
    padding: 10px 0;
    font-size: 13px;
}
.tg-breadcrumbs {
    max-width: 1320px;
    margin: 0 auto;
    padding: 0 20px;
    color: #888;
}
.tg-breadcrumbs a {
    color: #475569;
    text-decoration: underline;
    text-underline-offset: 2px;
}
.tg-breadcrumbs a:hover {
    color: #3498db;
    text-decoration: underline;
}
.tg-breadcrumbs .breadcrumb_last {
    color: #333;
    font-weight: 600;
}
body.dark-mode .tg-breadcrumbs-wrap {
    background: #16213e;
    border-bottom-color: #2d3748;
}
body.dark-mode .tg-breadcrumbs { color: #71717a; }
body.dark-mode .tg-breadcrumbs a { color: #a1a1aa; }
body.dark-mode .tg-breadcrumbs a:hover { color: #60a5fa; }
body.dark-mode .tg-breadcrumbs .breadcrumb_last { color: #e4e4e7; }
@media (max-width: 768px) {
    .tg-breadcrumbs { padding: 0 10px; font-size: 12px; }
}
</style>';
}
add_action( 'wp_head', 'perf_breadcrumbs_css', 998 );

/**
 * Auto-apply mega menu classes based on sub-menu item count.
 */
function perf_mega_menu_script() {
    echo '<script>
document.addEventListener("DOMContentLoaded", function(){
    var navUl = document.querySelector("#primary-menu > ul");
    if(!navUl) return;
    var allTopLis = navUl.querySelectorAll(":scope > li");
    var totalTop = allTopLis.length;

    navUl.querySelectorAll(":scope > li.menu-item-has-children").forEach(function(li){
        var sub = li.querySelector("ul.sub-menu");
        if(!sub) return;
        var count = sub.querySelectorAll(":scope > li").length;

        // 하위 수에 따라 클래스 추가
        if(count >= 20) li.classList.add("tg-mega", "tg-mega-wide", "tg-mega-xxl");
        else if(count >= 12) li.classList.add("tg-mega", "tg-mega-wide");
        else if(count >= 6) li.classList.add("tg-mega");

        // 오른쪽 끝 메뉴: 왼쪽으로 열림
        var idx = Array.from(allTopLis).indexOf(li);
        if(idx >= totalTop - 3) li.classList.add("tg-right");

        // 하위 20개 이상이고 오른쪽 끝이 아닌 메뉴: 가운데 정렬
        if(count >= 15 && idx < totalTop - 3) li.classList.add("tg-center");
    });
});
</script>';
}
add_action( 'wp_footer', 'perf_mega_menu_script', 5 );
