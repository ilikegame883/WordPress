<?php
/**
 * Plugin Name: Nalkkul Withdrawn Highway Toll Lookup
 * Description: Closes the unsupported fixed-toll lookup; no automatic page/menu recreation.
 * Version: 2.0.0
 */
if ( ! defined( 'ABSPATH' ) ) { http_response_code( 404 ); exit; }

function nalkkul_hw_retired_response() {
    nocache_headers();
    header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0', true );
    wp_send_json_error( array(
        'code' => 'service_retired',
        'message' => '고속도로 통행료 조회 서비스는 현재 제공하지 않습니다.',
    ), 410 );
}
foreach ( array( 'wp_ajax_', 'wp_ajax_nopriv_' ) as $prefix ) {
    add_action( $prefix . 'nalkkul_hw_search', 'nalkkul_hw_retired_response' );
}

function nalkkul_hw_retired_notice() {
    return '<p role="status">고속도로 통행료 조회 서비스는 현재 제공하지 않습니다.</p>';
}
add_shortcode( 'nalkkul_highway', 'nalkkul_hw_retired_notice' );
