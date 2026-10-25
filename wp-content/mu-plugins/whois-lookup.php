<?php
/**
 * Plugin Name: Thisgun WHOIS Lookup (도메인/IP 조회)
 * Description: KISA WHOIS의 국가 도메인 등록정보 및 공인 IPv4 할당정보 조회.
 * Author: Nalkkul
 * Version: 1.1.0
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
define( 'NALKKUL_WHOIS_DOMAIN_API', 'https://apis.data.go.kr/B551505/whois/domain_name' );
define( 'NALKKUL_WHOIS_IP_API', 'https://apis.data.go.kr/B551505/whois/ip_address' );
define( 'NALKKUL_WHOIS_RATE_LIMIT', 20 );

function nalkkul_whois_cache_ttl() {
    return max( 0, min( 3600, defined( 'NALKKUL_CACHE_WHOIS' ) ? (int) NALKKUL_CACHE_WHOIS : 3600 ) );
}
function nalkkul_whois_text( $v ) {
    return is_string( $v ) && strlen( $v ) <= 2000 ? sanitize_text_field( $v ) : '';
}
function nalkkul_whois_is_private_ip( $ip ) {
    if ( ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) { return true; }
    // Deliberately exclude these special-purpose ranges from this public-IPv4 tool.
    $n = ip2long( $ip );
    foreach ( array( array('100.64.0.0',10),array('192.0.0.0',24),array('192.0.2.0',24),array('192.88.99.0',24),array('198.18.0.0',15),array('198.51.100.0',24),array('203.0.113.0',24),array('224.0.0.0',4) ) as $range ) {
        $mask = -1 << ( 32 - $range[1] );
        if ( ( $n & $mask ) === ( ip2long( $range[0] ) & $mask ) ) { return true; }
    }
    return false;
}
function nalkkul_whois_normalize( $type, $input ) {
    if ( ! is_string( $input ) || strlen( $input ) > 1000 ) { return new WP_Error( 'invalid_input', '도메인 또는 공인 IPv4 주소를 하나만 입력하세요.' ); }
    $q = trim( $input );
    if ( $type === 'ip' ) {
        return nalkkul_whois_is_private_ip( $q ) ? new WP_Error( 'invalid_input', '공인 IPv4 주소를 입력하세요. 사설·공유·시험용·멀티캐스트 등 일부 특수 용도 대역과 IPv6는 지원하지 않습니다.' ) : $q;
    }
    if ( $type !== 'domain' ) { return new WP_Error( 'invalid_input', '지원하지 않는 조회 종류입니다.' ); }
    $url = parse_url( preg_match( '~^https?://~i', $q ) ? $q : 'https://' . $q );
    if ( ! $url || empty( $url['host'] ) || isset( $url['user'] ) || isset( $url['pass'] ) || isset( $url['port'] ) || preg_match( '/\s/u', $q ) ) { return new WP_Error( 'invalid_input', '도메인을 입력하세요. 계정정보나 포트가 포함된 주소는 지원하지 않습니다.' ); }
    $q = strtolower( rtrim( $url['host'], '.' ) );
    if ( preg_match( '/[^\x00-\x7f]/', $q ) ) {
        if ( ! function_exists( 'idn_to_ascii' ) ) { return new WP_Error( 'invalid_input', '이 환경에서는 한글 도메인을 변환할 수 없습니다. 공식 WHOIS를 이용하세요.' ); }
        $q = idn_to_ascii( $q, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46 );
    }
    if ( ! is_string( $q ) || strlen( $q ) > 253 || ! preg_match( '/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+(?:kr|xn--3e0b707e)$/D', $q ) ) {
        return new WP_Error( 'invalid_input', '.kr·.한국 도메인만 지원합니다. .com·.net 등은 공식 WHOIS에서 확인하세요.' );
    }
    return $q;
}
function nalkkul_whois_check_rate_limit() {
    $key = 'nalkkul_whois_rl_v2_' . md5( (string) ( $_SERVER['REMOTE_ADDR'] ?? 'unknown' ) );
    $now = time(); $d = get_transient( $key );
    if ( ! is_array( $d ) || ! isset( $d['start'], $d['count'] ) || $d['start'] > $now || $d['start'] <= $now - 3600 ) { $d = array( 'start' => $now, 'count' => 0 ); }
    if ( $d['count'] >= NALKKUL_WHOIS_RATE_LIMIT ) { return false; }
    $d['count']++;
    set_transient( $key, $d, max( 1, $d['start'] + 3600 - $now ) );
    return true;
}
/** Parse only explicit successful documented envelopes, no guessed result-as-data fallback. */
function nalkkul_whois_parse( $raw, $type, $query ) {
    $j = json_decode( $raw, true );
    if ( ! is_array( $j ) || ( $j['response']['result']['result_code'] ?? null ) !== '10000' ) {
        return new WP_Error( 'lookup_unavailable', '원자료에서 정보를 확인하지 못했습니다. 미등록·등록 가능·안전한 주소라는 뜻은 아닙니다. 공식 WHOIS에서 확인하세요.' );
    }
    $w = $j['response']['whois'] ?? null;
    if ( ! is_array( $w ) ) { return new WP_Error( 'invalid_response', '조회 응답의 필수 정보가 누락되었습니다. 공식 WHOIS에서 확인하세요.' ); }
    $out = array( 'type' => $type, 'query' => $query );
    if ( $type === 'domain' ) {
        $d = $w['krdomain'] ?? null;
        if ( ! is_array( $d ) || nalkkul_whois_normalize( 'domain', $d['name'] ?? null ) !== $query ) { return new WP_Error( 'invalid_response', '요청한 도메인과 응답 정보가 일치하지 않습니다.' ); }
        foreach ( array( 'name'=>'name', 'registrar'=>'agency', 'registDate'=>'regDate', 'lastUpdatedDate'=>'lastUpdatedDate', 'expirationDate'=>'endDate', 'dnssec'=>'dnssec' ) as $target => $key ) { $out[$target] = nalkkul_whois_text( $d[$key] ?? '' ); }
        $ns = $d['ns'] ?? array();
        if ( is_string( $ns ) ) { $ns = array( $ns ); }
        if ( ! is_array( $ns ) || ! array_is_list( $ns ) ) { return new WP_Error( 'invalid_response', '네임서버 응답 형식을 확인할 수 없습니다.' ); }
        for ( $i=1; $i<=10; $i++ ) { if ( isset( $d['ns'.$i] ) ) { $ns[] = $d['ns'.$i]; } }
        $out['nameServers'] = array_values( array_unique( array_filter( array_map( 'nalkkul_whois_text', $ns ) ) ) );
        if ( ! $out['registrar'] && ! $out['registDate'] && ! $out['expirationDate'] && ! $out['nameServers'] ) { return new WP_Error( 'invalid_response', '도메인의 표시 가능한 등록정보가 없습니다.' ); }
        // No registrant/administrator names, home addresses, emails or telephone numbers are returned/cached.
        return $out;
    }
    if ( nalkkul_whois_text( $w['query'] ?? '' ) !== $query || ( $w['queryType'] ?? '' ) !== 'IPv4' ) { return new WP_Error( 'invalid_response', '요청한 IPv4와 응답 정보가 일치하지 않습니다.' ); }
    $out['registry'] = nalkkul_whois_text( $w['registry'] ?? '' );
    $out['countryCode'] = nalkkul_whois_text( $w['countryCode'] ?? '' );
    if ( ! preg_match( '/^[A-Z]{2}$/D', $out['countryCode'] ) ) { return new WP_Error( 'invalid_response', 'IP 응답의 국가코드를 확인할 수 없습니다.' ); }
    $out['networks'] = array();
    $group = $w['korean'] ?? $w['english'] ?? null;
    if ( $out['countryCode'] === 'KR' ) {
        if ( ! is_array( $group ) ) { return new WP_Error( 'invalid_response', '국내 IP 할당정보가 누락되었습니다.' ); }
        foreach ( array('ISP','PI','user') as $role ) {
            if ( ! isset( $group[$role] ) ) { continue; }
            $rows = $group[$role];
            if ( ! is_array( $rows ) ) { return new WP_Error( 'invalid_response', 'IP 할당 응답 형식을 확인할 수 없습니다.' ); }
            if ( ! array_is_list( $rows ) ) { $rows = array($rows); }
            foreach ( $rows as $row ) {
                $n = is_array($row) ? ( $row['netinfo'] ?? $row['netInfo'] ?? null ) : null;
                if ( ! is_array( $n ) ) { return new WP_Error( 'invalid_response', 'IP 네트워크 정보가 누락되었습니다.' ); }
                $network = array( 'role'=>$role );
                foreach ( array('range','prefix','servName','orgName','addr','regDate') as $key ) { $network[$key] = nalkkul_whois_text( $n[$key] ?? '' ); }
                if ( ! $network['orgName'] || ! $network['range'] ) { return new WP_Error( 'invalid_response', 'IP 기관명 또는 할당 범위가 누락되었습니다.' ); }
                $out['networks'][] = $network;
            }
        }
        if ( ! $out['networks'] ) { return new WP_Error( 'invalid_response', '국내 IP의 표시 가능한 할당정보가 없습니다.' ); }
    }
    return $out;
}
function nalkkul_whois_envelope_valid( $v, $type, $query ) {
    if ( ! is_array($v) || ($v['schema']??null)!==2 || !is_int($v['received_at']??null) || $v['received_at']>time() || time()-$v['received_at']>=nalkkul_whois_cache_ttl() || !is_array($v['payload']??null) ) { return false; }
    $p=$v['payload'];
    if ( ($p['type']??null)!==$type || ($p['query']??null)!==$query ) { return false; }
    if ( $type==='domain' ) {
        foreach(array('name','registrar','registDate','lastUpdatedDate','expirationDate','dnssec') as $k){if(!is_string($p[$k]??null)){return false;}}
        if(!is_array($p['nameServers']??null)||array_filter($p['nameServers'],static fn($n)=>!is_string($n))){return false;}
        return nalkkul_whois_normalize('domain',$p['name'])===$query && ($p['registrar']!==''||$p['registDate']!==''||$p['expirationDate']!==''||$p['nameServers']);
    }
    if(!is_string($p['registry']??null)||!is_string($p['countryCode']??null)||!preg_match('/^[A-Z]{2}$/D',$p['countryCode'])||!is_array($p['networks']??null)){return false;}
    foreach($p['networks'] as $n){if(!is_array($n)){return false;}foreach(array('role','range','prefix','servName','orgName','addr','regDate') as $k){if(!is_string($n[$k]??null)){return false;}}if(!$n['orgName']||!$n['range']){return false;}}
    return $p['countryCode']!=='KR'||count($p['networks'])>0;
}
function nalkkul_whois_lookup( $type, $input ) {
    $query=nalkkul_whois_normalize($type,$input);
    if(is_wp_error($query)){return $query;}
    $key='nalkkul_whois_v2_'.$type.'_'.md5($query);$cached=get_transient($key);
    if(nalkkul_whois_envelope_valid($cached,$type,$query)){$cached['source_state']='cache';return $cached;}
    if(!nalkkul_whois_check_rate_limit()){return new WP_Error('site_rate_limit','이 접속 경로의 새 원자료 조회가 시간당 20회를 초과했습니다. 시간 경과 후 다시 시도하세요. 같은 접속 IP를 공유하면 한도도 공유될 수 있습니다.');}
    $api_key=defined('NALKKUL_DATA_GO_KR_KEY')?NALKKUL_DATA_GO_KR_KEY:'';
    if(!is_string($api_key)||$api_key===''){return new WP_Error('upstream_unavailable','현재 원자료에 연결할 수 없습니다. 공식 WHOIS를 이용하세요.');}
    $base=$type==='domain'?NALKKUL_WHOIS_DOMAIN_API:NALKKUL_WHOIS_IP_API;
    // Preserve the deployed single rawurlencode convention; add_query_arg alone alters this key's encoding.
    $url=$base.'?serviceKey='.rawurlencode($api_key).'&query='.rawurlencode($query).'&answer=json';
    $r=wp_remote_get($url,array('timeout'=>15,'redirection'=>0,'limit_response_size'=>524288));
    if(is_wp_error($r)||wp_remote_retrieve_response_code($r)!==200){return new WP_Error('upstream_unavailable','현재 원자료에 연결할 수 없습니다. 잠시 후 다시 조회하거나 공식 WHOIS에서 확인하세요.');}
    $payload=nalkkul_whois_parse(wp_remote_retrieve_body($r),$type,$query);
    if(is_wp_error($payload)){return $payload;}
    $out=array('schema'=>2,'received_at'=>time(),'payload'=>$payload);
    $ttl=nalkkul_whois_cache_ttl();if($ttl>0){set_transient($key,$out,$ttl);}
    $out['source_state']='live';return $out;
}
function nalkkul_whois_ajax( $type ) {
    nocache_headers();header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    $nonce=isset($_POST['nonce'])&&is_string($_POST['nonce'])?wp_unslash($_POST['nonce']):'';
    if(!wp_verify_nonce($nonce,'nalkkul_whois_nonce')){wp_send_json_error(array('code'=>'invalid_nonce','message'=>'조회 화면이 오래되었거나 요청을 확인할 수 없습니다. 페이지를 새로 열어 다시 시도하세요.'),403);}
    $q=isset($_POST['query'])?wp_unslash($_POST['query']):'';
    $r=nalkkul_whois_lookup($type,$q);
    if(is_wp_error($r)){
        $code=$r->get_error_code();
        // A completed source query with an application-level failure is not a broken gateway.
        $status=$code==='invalid_input'?400:($code==='site_rate_limit'?429:($code==='lookup_unavailable'?422:502));
        wp_send_json_error(array('code'=>$code,'message'=>$r->get_error_message()),$status);
    }
    wp_send_json_success($r);
}
function nalkkul_whois_domain_ajax(){nalkkul_whois_ajax('domain');}
function nalkkul_whois_ip_ajax(){nalkkul_whois_ajax('ip');}
add_action('wp_ajax_nalkkul_whois_domain','nalkkul_whois_domain_ajax');
add_action('wp_ajax_nopriv_nalkkul_whois_domain','nalkkul_whois_domain_ajax');
add_action('wp_ajax_nalkkul_whois_ip','nalkkul_whois_ip_ajax');
add_action('wp_ajax_nopriv_nalkkul_whois_ip','nalkkul_whois_ip_ajax');
function nalkkul_whois_shortcode(){
    ob_start();require __DIR__.'/includes/whois-view.php';return ob_get_clean();
}
add_shortcode('nalkkul_whois','nalkkul_whois_shortcode');
add_action('template_redirect',static function(){
    if(is_singular()&&has_shortcode((string)get_post_field('post_content',get_queried_object_id()),'nalkkul_whois')){
        if(!defined('DONOTCACHEPAGE')){define('DONOTCACHEPAGE',true);}
        nocache_headers();header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');header('X-Accel-Expires: 0');
    }
});
