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

/* ── 패널형 메가메뉴 ── */
@media (min-width: 769px) {
    .main-navigation .main-nav ul { display: flex; flex-wrap: nowrap; }
    .main-navigation .main-nav > ul > li > a { font-size: 15.5px; font-weight: 600; padding: 12px 14px; white-space: nowrap; }

    /* 기본 드롭다운 숨김 (패널로 대체) */
    .main-navigation .main-nav > ul > li.menu-item-has-children > ul.sub-menu {
        display: none !important;
    }

    /* 패널 메가메뉴 */
    .tg-megapanel {
        display: none;
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        background: #fff;
        border-top: 3px solid #3498db;
        box-shadow: 0 8px 30px rgba(0,0,0,0.12);
        z-index: 9999;
        padding: 24px 0;
    }
    .tg-megapanel.tg-megapanel-open {
        display: block;
        animation: tgPanelSlide 0.2s ease-out;
    }
    @keyframes tgPanelSlide {
        from { opacity: 0; transform: translateY(-8px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .tg-megapanel-inner {
        max-width: 1320px;
        margin: 0 auto;
        padding: 0 20px;
        display: flex;
        gap: 0;
    }
    .tg-megapanel-group {
        flex: 1;
        padding: 0 16px;
        border-right: 1px solid #f0f0f0;
    }
    .tg-megapanel-group:last-child { border-right: none; }
    .tg-megapanel-group-title {
        font-size: 14px;
        font-weight: 800;
        color: #3498db;
        padding: 0 8px 10px;
        margin-bottom: 6px;
        border-bottom: 2px solid #ebf5fb;
    }
    .tg-megapanel-group a {
        display: block;
        padding: 7px 8px;
        font-size: 13.5px;
        color: #444;
        text-decoration: none;
        border-radius: 6px;
        transition: all 0.15s;
    }
    .tg-megapanel-group a:hover {
        background: #ebf5fb;
        color: #2980b9;
        padding-left: 14px;
    }

    /* 1차 메뉴 활성 표시 */
    .main-navigation .main-nav > ul > li.tg-mega-active > a {
        color: #3498db !important;
        position: relative;
    }
    .main-navigation .main-nav > ul > li.tg-mega-active > a::after {
        content: "";
        position: absolute;
        bottom: 0;
        left: 14px;
        right: 14px;
        height: 3px;
        background: #3498db;
        border-radius: 3px 3px 0 0;
    }

    /* 다크모드 */
    body.dark-mode .tg-megapanel {
        background: #1f2937;
        border-top-color: #3498db;
        box-shadow: 0 8px 30px rgba(0,0,0,0.5);
    }
    body.dark-mode .tg-megapanel-group { border-right-color: #374151; }
    body.dark-mode .tg-megapanel-group-title { color: #60a5fa; border-bottom-color: #2d3748; }
    body.dark-mode .tg-megapanel-group a { color: #d1d5db; }
    body.dark-mode .tg-megapanel-group a:hover { background: #2d3748; color: #60a5fa; }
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
    color: #666;
    text-decoration: none;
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
    var siteNav = document.getElementById("site-navigation");
    if(!siteNav) return;
    var navUl = siteNav.querySelector("#primary-menu > ul");
    if(!navUl) return;

    var topItems = navUl.querySelectorAll(":scope > li.menu-item-has-children");
    if(!topItems.length) return;

    // 패널 생성 — siteNav 바로 뒤에 삽입
    var panel = document.createElement("div");
    panel.className = "tg-megapanel";
    panel.id = "tg-megapanel";
    panel.innerHTML = "<div class=tg-megapanel-inner id=tg-megapanel-inner></div>";
    siteNav.parentNode.insertBefore(panel, siteNav.nextSibling);

    var panelInner = document.getElementById("tg-megapanel-inner");
    var closeTimer = null;

    // 메뉴 데이터 수집
    var menuData = {};
    var menuOrder = [];
    topItems.forEach(function(li){
        var a = li.querySelector(":scope > a");
        var sub = li.querySelector("ul.sub-menu");
        if(!a || !sub) return;
        var title = a.textContent.trim();
        var items = [];
        sub.querySelectorAll(":scope > li > a").forEach(function(link){
            items.push({text: link.textContent.trim(), url: link.href});
        });
        menuData[title] = {li: li, items: items};
        menuOrder.push(title);

        li.addEventListener("mouseenter", function(){ clearTimeout(closeTimer); openPanel(title); });
        li.addEventListener("mouseleave", function(){ closeTimer = setTimeout(closePanel, 250); });
    });

    panel.addEventListener("mouseenter", function(){ clearTimeout(closeTimer); });
    panel.addEventListener("mouseleave", function(){ closeTimer = setTimeout(closePanel, 250); });

    function openPanel(activeTitle){
        topItems.forEach(function(li){ li.classList.remove("tg-mega-active"); });
        if(menuData[activeTitle]) menuData[activeTitle].li.classList.add("tg-mega-active");

        var html = "";
        menuOrder.forEach(function(key){
            var isActive = (key === activeTitle);
            var d = menuData[key];
            html += "<div class=tg-megapanel-group" + (isActive ? " style=background:#f0f7ff" : "") + ">";
            html += "<div class=tg-megapanel-group-title" + (isActive ? " style=color:#2471a3" : "") + ">" + key + "</div>";
            d.items.forEach(function(item){
                html += "<a href=" + item.url + ">" + item.text + "</a>";
            });
            html += "</div>";
        });
        panelInner.innerHTML = html;
        panel.classList.add("tg-megapanel-open");
    }

    function closePanel(){
        panel.classList.remove("tg-megapanel-open");
        topItems.forEach(function(li){ li.classList.remove("tg-mega-active"); });
    }

    document.addEventListener("keydown", function(e){ if(e.key==="Escape") closePanel(); });
    document.addEventListener("click", function(e){
        if(!siteNav.contains(e.target) && !panel.contains(e.target)) closePanel();
    });
});
</script>';
}
add_action( 'wp_footer', 'perf_mega_menu_script', 5 );
