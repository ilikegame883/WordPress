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
