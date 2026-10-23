<?php
/**
 * Plugin Name: Nalkkul Parking Records and Tariff Assumptions
 * Description: 공식 공개 다운로드 저장자료 검색과 단일 방문 요금 가정 계산.
 * Author: Nalkkul
 * Version: 2.0.2
 */
if(!defined('ABSPATH')){http_response_code(404);exit;}
require_once __DIR__.'/includes/parking-data.php';
function nalkkul_parking_ajax(){
    check_ajax_referer('nalkkul_parking_nonce','nonce');nocache_headers();
    if(($_POST['version']??null)!=='2')wp_send_json_error(['message'=>'도구가 갱신되었습니다. 페이지를 새로고침하세요.']);
    $key='nalkkul_pk_rate_v2_'.hash('sha256',$_SERVER['REMOTE_ADDR']??'unknown');$now=time();$r=get_transient($key);
    if(!is_array($r)||($r['start']??0)<=$now-60)$r=['start'=>$now,'count'=>0];
    if($r['count']>=30)wp_send_json_error(['message'=>'조회 횟수가 많습니다. 1분 뒤 다시 시도하세요.'],429);
    $r['count']++;set_transient($key,$r,max(1,60-($now-$r['start'])));
    $result=nalkkul_parking_search($_POST['city']??null,$_POST['district']??'',isset($_POST['keyword'])&&is_string($_POST['keyword'])?wp_unslash($_POST['keyword']):($_POST['keyword']??''),$_POST['page']??'1');
    if(is_wp_error($result))wp_send_json_error(['message'=>$result->get_error_message()]);
    wp_send_json_success($result);
}
add_action('wp_ajax_nalkkul_parking_search','nalkkul_parking_ajax');
add_action('wp_ajax_nopriv_nalkkul_parking_search','nalkkul_parking_ajax');
function nalkkul_parking_render(){
    wp_enqueue_script('nalkkul-parking-v2',plugins_url('assets/parking-info.js',__FILE__),[],'2.0.2',true);
    ob_start();require __DIR__.'/includes/parking-view.php';return ob_get_clean();
}
add_shortcode('nalkkul_parking','nalkkul_parking_render');
add_action('nalkkul_pk_weekly_refresh','nalkkul_pk_refresh');
add_action('init',function(){
    if(!is_wp_error(nalkkul_pk_manifest())&&!wp_next_scheduled('nalkkul_pk_weekly_refresh'))wp_schedule_event(time()+7*DAY_IN_SECONDS,'weekly','nalkkul_pk_weekly_refresh');
});
add_action('template_redirect',function(){if(is_page(772)){if(!defined('DONOTCACHEPAGE'))define('DONOTCACHEPAGE',true);nocache_headers();}},0);
// Existing772 stays explicitly managed. Do not recreate public pages or menu entries.
