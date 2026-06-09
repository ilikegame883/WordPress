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
        '/land-price/',
        '/gas-price/',
        '/ev-charger/',
        '/parking/',
        '/highway/',
        '/stock-price/',
        '/travel-safety/',
        '/%ec%9b%8c%eb%93%9c%ed%94%84%eb%a0%88%ec%8a%a4%ec%97%90%ec%84%9c-%ea%b3%b5%ea%b3%b5%eb%8d%b0%ec%9d%b4%ed%84%b0-api-%ed%99%9c%ec%9a%a9%ed%95%98%ea%b8%b0-4-%ec%88%98%ec%9d%b5%ed%99%94/',
    );

    $remove_list_item_paths = array(
        '/%ec%9b%8c%eb%93%9c%ed%94%84%eb%a0%88%ec%8a%a4%ec%97%90%ec%84%9c-%ea%b3%b5%ea%b3%b5%eb%8d%b0%ec%9d%b4%ed%84%b0-api-%ed%99%9c%ec%9a%a9%ed%95%98%ea%b8%b0-4-%ec%88%98%ec%9d%b5%ed%99%94/',
    );

    // Do not rewrite the tool page itself; these pages are already noindex/no-ad.
    if ( in_array( trailingslashit( $request_path ), $hidden_paths, true ) ) {
        return;
    }

    ob_start( function ( $html ) use ( $hidden_paths, $remove_list_item_paths ) {
        foreach ( $remove_list_item_paths as $path ) {
            $path_pattern = preg_quote( $path, '#' );
            $href_pattern = '(?:(?:https?:)?//(?:www\.)?nalkkul\.com' . $path_pattern . '|' . $path_pattern . ')';
            $html = preg_replace(
                '#<li>\s*<a\b[^>]*href=(["\'])' . $href_pattern . '\1[^>]*>.*?</a>\s*</li>#isu',
                '',
                $html
            );
        }

        foreach ( $hidden_paths as $path ) {
            $safe = '#adsense-review';
            $html = str_replace( 'https://nalkkul.com' . $path, $safe, $html );
            $html = str_replace( 'https://www.nalkkul.com' . $path, $safe, $html );
            $html = str_replace( $path, $safe, $html );
        }
        return $html;
    } );
}, 0 );
