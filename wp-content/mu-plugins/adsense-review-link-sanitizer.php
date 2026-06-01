<?php
/**
 * Plugin Name: AdSense Review Link Sanitizer
 * Description: Removes links to temporary noindex/thin utility pages from public HTML while AdSense review is in progress.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action( 'template_redirect', function () {
    if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || is_feed() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
        return;
    }

    $request_path = parse_url( $_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH ) ?: '/';
    $hidden_paths = array(
        '/salary-calculator/',
        '/loan-calculator/',
        '/exchange-calculator/',
        '/qr-generator/',
        '/password-generator/',
    );

    // Do not rewrite the tool page itself; these pages are already noindex/no-ad.
    if ( in_array( trailingslashit( $request_path ), $hidden_paths, true ) ) {
        return;
    }

    ob_start( function ( $html ) use ( $hidden_paths ) {
        foreach ( $hidden_paths as $path ) {
            $safe = '#adsense-review';
            $html = str_replace( 'https://nalkkul.com' . $path, $safe, $html );
            $html = str_replace( 'https://www.nalkkul.com' . $path, $safe, $html );
            $html = str_replace( $path, $safe, $html );
        }
        return $html;
    } );
}, 0 );
