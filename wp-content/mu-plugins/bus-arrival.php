<?php
/**
 * Plugin Name: Nalkkul Withdrawn Bus Arrival Service
 * Description: Closes former search/refresh requests while the station-search dependency is unavailable.
 * Version: 2.0.0
 */
if ( ! defined( 'ABSPATH' ) ) { http_response_code( 404 ); exit; }

/** Public and logged-in callers, including old tabs, receive no data and cause no API calls. */
function nalkkul_bus_retired_response() {
    nocache_headers();
    header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0', true );
    wp_send_json_error( array(
        'code' => 'service_retired',
        'message' => '버스 도착정보 서비스는 현재 제공하지 않습니다.',
    ), 410 );
}
foreach ( array( 'nalkkul_bus_search_stops', 'nalkkul_bus_arrival' ) as $action ) {
    add_action( 'wp_ajax_' . $action, 'nalkkul_bus_retired_response' );
    add_action( 'wp_ajax_nopriv_' . $action, 'nalkkul_bus_retired_response' );
}

/** Keep a legacy embed inert, not a broken form or an unexpanded shortcode. */
function nalkkul_bus_retired_notice() {
    return '<p role="status">버스 도착정보 서비스는 현재 제공하지 않습니다.</p>';
}
add_shortcode( 'nalkkul_bus', 'nalkkul_bus_retired_notice' );
