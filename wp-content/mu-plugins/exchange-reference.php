<?php
/**
 * Plugin Name: Nalkkul ECB Exchange Reference
 * Description: 기존 환율 계산기에 ECB EUR 기준 공개 참고환율과 수신 시각을 제공합니다.
 * Version: 1.0.0
 */
if(!defined('ABSPATH')){exit;}
function nalkkul_ecb_currencies(){return array('KRW','USD','EUR','JPY','CNY','GBP','THB','PHP');}
function nalkkul_ecb_today(){return wp_date('Y-m-d',null,new DateTimeZone('Europe/Berlin'));}
function nalkkul_ecb_date_valid($date){
    if(!is_string($date)||!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D',$date,$m)||!checkdate((int)$m[2],(int)$m[3],(int)$m[1])){return false;}
    $today=new DateTimeImmutable(nalkkul_ecb_today(),new DateTimeZone('Europe/Berlin'));$day=new DateTimeImmutable($date,new DateTimeZone('Europe/Berlin'));
    return $day<=$today && $day>=$today->modify('-7 days');
}
function nalkkul_ecb_parse($raw){
    if(!is_string($raw)||trim($raw)===''||strlen($raw)>262144||preg_match('/<!DOCTYPE|<!ENTITY/i',$raw)){return new WP_Error('invalid_reference','환율 원자료의 형식을 확인할 수 없습니다.');}
    $doc=new DOMDocument();$prev=libxml_use_internal_errors(true);$loaded=$doc->loadXML($raw,LIBXML_NONET);libxml_clear_errors();libxml_use_internal_errors($prev);
    if(!$loaded){return new WP_Error('invalid_reference','환율 원자료를 읽을 수 없습니다.');}
    $xp=new DOMXPath($doc);$xp->registerNamespace('g','http://www.gesmes.org/xml/2002-08-01');$xp->registerNamespace('e','http://www.ecb.int/vocabulary/2002-08-01/eurofxref');
    $days=$xp->query('/g:Envelope/e:Cube/e:Cube[@time]');
    if($days->length!==1){return new WP_Error('invalid_reference','환율 원자료의 기준일을 확인할 수 없습니다.');}
    $date=$days->item(0)->getAttribute('time');
    if(!nalkkul_ecb_date_valid($date)){return new WP_Error('expired_reference','기준일이 미래이거나 7일을 초과한 환율 자료는 계산에 사용하지 않습니다.');}
    $quotes=array();
    foreach($xp->query('./e:Cube',$days->item(0)) as $row){
        $currency=$row->getAttribute('currency');$rate=$row->getAttribute('rate');
        if(!preg_match('/^[A-Z]{3}$/D',$currency)||isset($quotes[$currency])||!preg_match('/^(?:0|[1-9]\d*)(?:\.\d+)?$/D',$rate)||!is_finite((float)$rate)||(float)$rate<=0||(float)$rate>1e9){return new WP_Error('invalid_reference','환율 원자료에 잘못된 통화·단가 또는 중복 항목이 있습니다.');}
        $quotes[$currency]=$rate;
    }
    if(isset($quotes['EUR'])&&(float)$quotes['EUR']!==1.0){return new WP_Error('invalid_reference','EUR 기준값이 일치하지 않습니다.');}
    $quotes['EUR']='1';$selected=array();
    foreach(nalkkul_ecb_currencies() as $c){if(!isset($quotes[$c])){return new WP_Error('invalid_reference','지원 통화의 자료가 빠져 환산할 수 없습니다.');}$selected[$c]=$quotes[$c];}
    return array('date'=>$date,'base'=>'EUR','rates'=>$selected);
}
function nalkkul_ecb_envelope_valid($v){
    if(!is_array($v)||($v['schema']??null)!==1||($v['base']??null)!=='EUR'||!nalkkul_ecb_date_valid($v['date']??null)||!is_int($v['received_at']??null)||$v['received_at']>time()||time()-$v['received_at']>=3600||!is_array($v['rates']??null)||array_keys($v['rates'])!==nalkkul_ecb_currencies()){return false;}
    foreach($v['rates'] as $rate){if(!is_string($rate)||!preg_match('/^(?:0|[1-9]\d*)(?:\.\d+)?$/D',$rate)||!is_finite((float)$rate)||(float)$rate<=0||(float)$rate>1e9){return false;}}
    return $v['rates']['EUR']==='1';
}
function nalkkul_ecb_reference(){
    $key='nalkkul_ecb_reference_v1';$cached=get_transient($key);
    if(nalkkul_ecb_envelope_valid($cached)){$cached['source_state']='cache';return $cached;}
    if(get_transient('nalkkul_ecb_backoff_v1')){return new WP_Error('source_unavailable','원자료를 확인할 수 없습니다. 오류 후 최대 5분간 재요청을 쉬며, 이전 환율로 계산하지 않습니다.');}
    $r=wp_remote_get('https://www.ecb.europa.eu/stats/eurofxref/eurofxref-daily.xml',array('timeout'=>12,'redirection'=>0,'limit_response_size'=>262144));
    if(is_wp_error($r)||wp_remote_retrieve_response_code($r)!==200){set_transient('nalkkul_ecb_backoff_v1',true,300);return new WP_Error('source_unavailable','ECB 원자료에 연결할 수 없습니다. 잠시 후 다시 시도하거나 공식 자료를 확인하세요.');}
    $data=nalkkul_ecb_parse(wp_remote_retrieve_body($r));
    if(is_wp_error($data)){set_transient('nalkkul_ecb_backoff_v1',true,300);return $data;}
    $out=array_merge(array('schema'=>1,'received_at'=>time()),$data);set_transient($key,$out,3600);$out['source_state']='live';return $out;
}
function nalkkul_ecb_reference_ajax(){
    nocache_headers();header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    $nonce=isset($_POST['nonce'])&&is_string($_POST['nonce'])?wp_unslash($_POST['nonce']):'';
    if(!wp_verify_nonce($nonce,'nalkkul_ecb_reference')){wp_send_json_error(array('code'=>'invalid_nonce','message'=>'조회 화면이 오래되었거나 요청을 확인할 수 없습니다. 페이지를 다시 열어주세요.'),403);}
    $r=nalkkul_ecb_reference();if(is_wp_error($r)){wp_send_json_error(array('code'=>$r->get_error_code(),'message'=>$r->get_error_message()),503);}
    wp_send_json_success($r);
}
add_action('wp_ajax_nalkkul_ecb_reference','nalkkul_ecb_reference_ajax');
add_action('wp_ajax_nopriv_nalkkul_ecb_reference','nalkkul_ecb_reference_ajax');
function nalkkul_ecb_shortcode(){
    wp_enqueue_script('nalkkul-exchange-reference',plugins_url('assets/exchange-reference.js',__FILE__),array(),(string)filemtime(__DIR__.'/assets/exchange-reference.js'),true);
    ob_start();require __DIR__.'/includes/exchange-reference-view.php';return ob_get_clean();
}
// The legacy plugin registers on plugins_loaded10; keep its files untouched and replace this one shortcode only.
add_action('plugins_loaded',static function(){add_shortcode('nalkkul_exchange','nalkkul_ecb_shortcode');},30);
add_action('template_redirect',static function(){
    if(is_singular()&&has_shortcode((string)get_post_field('post_content',get_queried_object_id()),'nalkkul_exchange')){
        if(!defined('DONOTCACHEPAGE')){define('DONOTCACHEPAGE',true);}
        nocache_headers();header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');header('X-Accel-Expires: 0');
    }
});
