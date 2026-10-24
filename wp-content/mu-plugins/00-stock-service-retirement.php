<?php
/**
 * Plugin Name: Nalkkul Stock Service Retirement
 * Description: Owner-authorized withdrawal, 2026-10-24. Preserves original code/data; no provider fallback.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

// Loaded before the legacy stock modules. Restoration requires a new owner decision.
define( 'NALKKUL_STOCK_SERVICE_WITHDRAWN', true );

function nalkkul_stock_retired_response() {
    nocache_headers();
    wp_send_json_error( array( 'code' => 'service_retired', 'message' => '주식 시세·분석 서비스는 현재 제공하지 않습니다.' ), 410 );
}

function nalkkul_stock_retired_shortcode() {
    return '<p role="status">주식 시세·분석 서비스는 현재 제공하지 않습니다.</p>';
}

foreach ( array( 'search', 'ai', 'market', 'screening', 'history', 'auto_post', 'chart_data' ) as $suffix ) {
    foreach ( array( 'wp_ajax_', 'wp_ajax_nopriv_' ) as $prefix ) {
        add_action( $prefix . 'nalkkul_sa_' . $suffix, 'nalkkul_stock_retired_response' );
    }
}
foreach ( array( 'wp_ajax_', 'wp_ajax_nopriv_' ) as $prefix ) {
    add_action( $prefix . 'nalkkul_stockprice_search', 'nalkkul_stock_retired_response' );
}
// Also close unknown legacy actions in this retired namespace before AJAX dispatch.
add_action( 'admin_init', static function () {
    $action = $_REQUEST['action'] ?? '';
    if ( wp_doing_ajax() && is_string( $action ) && ( str_starts_with( $action, 'nalkkul_sa_' ) || $action === 'nalkkul_stockprice_search' ) ) {
        nalkkul_stock_retired_response();
    }
}, -100 );

add_shortcode( 'nalkkul_stock_analysis', 'nalkkul_stock_retired_shortcode' );
add_shortcode( 'nalkkul_stockprice', 'nalkkul_stock_retired_shortcode' );
add_shortcode( 'nalkkul_stock', '__return_empty_string' );

// Do not let stale events or another scheduler reactivate stock collection/cleanup.
add_filter( 'pre_schedule_event', static function ( $pre, $event, $wp_error ) {
    if ( in_array( $event->hook, array( 'nalkkul_sa_cron_screening', 'nalkkul_sa_cron_cleanup' ), true ) ) {
        return $wp_error ? new WP_Error( 'service_retired', 'Stock service withdrawn.' ) : false;
    }
    return $pre;
}, 10, 3 );
