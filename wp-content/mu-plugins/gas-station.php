<?php
/**
 * Plugin Name: Nalkkul Retired Gas Price Service
 * Description: Keeps former gas-price requests closed without upstream calls or generated prices.
 * Version: 2.0.0
 */
if (!defined('ABSPATH')) { http_response_code(404); exit; }

/** Also closes requests from old HTML/browser caches; no nonce/key required to retire. */
function nalkkul_gas_retired_response() {
    nocache_headers();
    wp_send_json_error([
        'code' => 'service_retired',
        'message' => '주유소 가격 비교 서비스는 현재 제공하지 않습니다.',
    ], 410);
}
foreach (['nalkkul_gas_avg', 'nalkkul_gas_low10'] as $action) {
    add_action('wp_ajax_'.$action, 'nalkkul_gas_retired_response');
    add_action('wp_ajax_nopriv_'.$action, 'nalkkul_gas_retired_response');
}

/** Compatibility only: no raw shortcode or active form if an old embed survives. */
add_shortcode('nalkkul_gasstation', 'nalkkul_gas_retired_notice');
function nalkkul_gas_retired_notice() {
    return '<p role="status">주유소 가격 비교 서비스는 현재 제공하지 않습니다.</p>';
}
