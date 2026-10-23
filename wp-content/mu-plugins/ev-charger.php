<?php
/**
 * Plugin Name: Nalkkul EV Charger Finder
 * Description: 한국환경공단 실제 충전기 정보, 출처·수신 시각·페이지·미확인 상태 구분.
 * Author: Nalkkul
 * Version: 2.0.0
 */
if (!defined('ABSPATH')) { http_response_code(404); exit; }
require_once __DIR__.'/includes/ev-charger-data.php';

function nalkkul_ev_ajax() {
    check_ajax_referer('nalkkul_ev_nonce','nonce');
    nocache_headers();
    $query=nalkkul_ev_validate_query($_POST['region']??null,$_POST['district']??'',$_POST['page']??'1');
    if (is_wp_error($query)) wp_send_json_error(['message'=>$query->get_error_message()]);
    $key='nalkkul_ev_rate_v2_'.hash('sha256',$_SERVER['REMOTE_ADDR']??'unknown');
    $now=time(); $rate=get_transient($key);
    if (!is_array($rate) || ($rate['start']??0)<=$now-60) $rate=['start'=>$now,'count'=>0];
    if ($rate['count']>=30) wp_send_json_error(['message'=>'1분 동안 조회 횟수가 많습니다. 잠시 후 다시 시도하세요.'],429);
    $rate['count']++; set_transient($key,$rate,max(1,60-($now-$rate['start'])));
    $data=nalkkul_ev_search($query['region'],$query['district'],$query['page']);
    if (is_wp_error($data)) wp_send_json_error(['message'=>$data->get_error_message()]);
    wp_send_json_success($data);
}
add_action('wp_ajax_nalkkul_ev_search','nalkkul_ev_ajax');
add_action('wp_ajax_nopriv_nalkkul_ev_search','nalkkul_ev_ajax');

function nalkkul_ev_render() {
    wp_enqueue_script('nalkkul-ev-charger',plugins_url('assets/ev-charger.js',__FILE__),[], '2.0.0',true);
    ob_start(); require __DIR__.'/includes/ev-charger-view.php'; return ob_get_clean();
}
add_shortcode('nalkkul_evcharger','nalkkul_ev_render');
add_action('template_redirect',function() {
    if (is_page(766)) {
        if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE',true);
        nocache_headers();
    }
},0);
// Existing page766 is managed explicitly. Do not auto-create published pages or menus.
