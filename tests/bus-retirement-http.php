<?php
/** wp eval-file tests/bus-retirement-http.php [full-surface]. Anonymous own-site requests, no provider query or ads. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { http_response_code( 404 ); exit; }
if ( get_post_status( 674 ) !== 'draft' || get_post_status( 825 ) !== 'draft' || has_action( 'wp_ajax_nopriv_nalkkul_bus_arrival', 'nalkkul_bus_retired_response' ) === false ) { WP_CLI::error( 'Closed runtime/page/menu required before old requests.' ); }
$checks = 0; $ok = static function ( $v, $label ) use ( &$checks ) { if ( ! $v ) { WP_CLI::error( $label ); } $checks++; };
foreach ( array( 'nalkkul_bus_search_stops', 'nalkkul_bus_arrival' ) as $action ) {
    foreach ( array( array(), array( 'nonce'=>'old-tab','city'=>'대전','stop_name'=>'대전역','node_id'=>'old-selection' ) ) as $input ) {
        $r = wp_safe_remote_post( admin_url( 'admin-ajax.php' ), array( 'timeout'=>20,'redirection'=>0,'body'=>array_merge( $input,array( 'action'=>$action ) ) ) );
        $ok( ! is_wp_error( $r ) && wp_remote_retrieve_response_code( $r ) === 410, 'Actual anonymous410:' . $action );
        $j = json_decode( wp_remote_retrieve_body( $r ), true );
        $ok( ( $j['success']??null ) === false && ( $j['data']['code']??null ) === 'service_retired', 'No success/normal-empty masquerade' );
        $keys = array_keys( $j['data']??array() ); sort( $keys ); $ok( $keys === array( 'code','message' ), 'No stops/arrivals/nonce/private transport payload' );
        $ok( str_contains( (string)wp_remote_retrieve_header( $r,'cache-control' ),'no-store' ), 'Closed response not cached' );
    }
}
foreach ( array( '/bus-arrival/','/?page_id=674','/bus-arrival/embed/','/scripts/retire-bus-674-20261025.php','/scripts/retire-bus-menu-825-20261025.php','/tests/bus-retirement.php','/tests/bus-retirement-content.php','/tests/bus-retirement-http.php','/tests/bus-retirement-browser.php' ) as $path ) {
    $r = wp_safe_remote_get( home_url( $path ), array( 'timeout'=>20,'redirection'=>0 ) );
    $ok( ! is_wp_error( $r ) && wp_remote_retrieve_response_code( $r ) === 404, 'Actual404:' . $path );
}
$rest = wp_safe_remote_get( home_url( '/wp-json/wp/v2/pages/674' ), array( 'timeout'=>20,'redirection'=>0 ) );
$ok( ! is_wp_error( $rest ) && wp_remote_retrieve_response_code( $rest ) === 401, 'Anonymous REST draft lookup denied, not a public page' );
$json = json_decode( wp_remote_retrieve_body( $rest ), true );
$ok( ( $json['code']??null ) === 'rest_forbidden' && ! isset( $json['content'] ) && ! isset( $json['title'] ), 'REST denies without draft content/title' );
foreach ( array( 'nalkkul-before-bus-674-20261025.sql','bus-674-before-20261025.xml','bus-menu-825-before-20261025.xml','bus-arrival-before-20261025.txt' ) as $file ) {
    $r = wp_safe_remote_get( home_url( '/wp-content/ai-backups/' . $file ), array( 'timeout'=>20,'redirection'=>0 ) );
    $ok( ! is_wp_error( $r ) && wp_remote_retrieve_response_code( $r ) === 403, 'Private403:' . $file );
}
foreach ( array( 'page','post' ) as $type ) {
    $r = wp_safe_remote_get( home_url( '/' . $type . '-sitemap.xml' ), array( 'timeout'=>20,'redirection'=>0 ) );
    $ok( ! is_wp_error( $r ) && wp_remote_retrieve_response_code( $r ) === 200 && ! str_contains( wp_remote_retrieve_body( $r ),'/bus-arrival/' ), 'No withdrawn URL in ordinary sitemap' );
}
if ( in_array( 'full-surface', $args??array(), true ) ) {
    $posts = get_posts( array( 'post_type'=>array('post','page'),'post_status'=>'publish','numberposts'=>-1,'suppress_filters'=>true ) );
    $urls = array();
    foreach ( $posts as $post ) {
        $url = get_permalink( $post );
        foreach ( array_unique( array( $url,preg_replace_callback('/%[a-f0-9]{2}/i',static fn($m)=>strtoupper($m[0]),$url),preg_replace_callback('/%[a-f0-9]{2}/i',static fn($m)=>strtolower($m[0]),$url) ) ) as $variant ) { $urls[$variant] = $post->ID; }
    }
    $stale = array(); $unavailable = array(); $codes = array(); $done = 0;
    // curl_multi preserves literal URI escape case, unlike normalized WP Requests.
    foreach ( array_chunk( $urls,6,true ) as $chunk ) {
        $multi = curl_multi_init(); $handles = array();
        foreach ( $chunk as $url=>$id ) {
            if ( wp_parse_url($url,PHP_URL_SCHEME)!=='https'||wp_parse_url($url,PHP_URL_HOST)!=='nalkkul.com' ) { WP_CLI::error('Unexpected scope'); }
            $h = curl_init($url);curl_setopt_array($h,array(CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_TIMEOUT=>20,CURLOPT_CONNECTTIMEOUT=>10));curl_multi_add_handle($multi,$h);$handles[]=array($h,$url,$id);
        }
        do { $status=curl_multi_exec($multi,$running);if($running){curl_multi_select($multi,1);} } while($running&&$status===CURLM_OK);
        foreach($handles as[$h,$url,$id]){
            $html=curl_multi_getcontent($h);$code=(int)curl_getinfo($h,CURLINFO_RESPONSE_CODE);$done++;$codes[$code]=($codes[$code]??0)+1;
            if(curl_errno($h)||!in_array($code,array(200,302),true)){$unavailable[]=$id;}
            if(is_string($html)){
                $d=new DOMDocument();$prev=libxml_use_internal_errors(true);$d->loadHTML('<?xml encoding="utf-8" ?>'.$html,LIBXML_NONET);libxml_clear_errors();libxml_use_internal_errors($prev);
                foreach((new DOMXPath($d))->query('//a[@href]')as$link){$href=$link->getAttribute('href');$host=wp_parse_url($href,PHP_URL_HOST);if($host&&!in_array(strtolower($host),array('nalkkul.com','www.nalkkul.com'),true)){continue;}parse_str(wp_parse_url($href,PHP_URL_QUERY)??'',$q);if(in_array(rtrim(rawurldecode(wp_parse_url($href,PHP_URL_PATH)??''),'/'),array('/bus-arrival','/highway'),true)||in_array((string)($q['p']??$q['page_id']??''),array('674','768'),true)){$stale[]=$id;}}
                if(str_contains($html,'id="tg-bus-city"')||str_contains($html,'id="tg-bus-stop-name"')||str_contains($html,'id="tg-hw-highway"')||str_contains($html,'id="tg-hw-keyword"')){$stale[]=$id;}
            }
            curl_multi_remove_handle($multi,$h);curl_close($h);
        }
        curl_multi_close($multi);
        if($done%24===0){WP_CLI::log($done.'/'.count($urls).' ordinary literal URIs checked; stale='.count($stale));}
    }
    WP_CLI::log(wp_json_encode(array('objects'=>count($posts),'literal_uris'=>$done,'http_codes'=>$codes,'stale_ids'=>array_values(array_unique($stale)),'unavailable_ids'=>array_values(array_unique($unavailable)))));
    $ok($unavailable===array(),'All current ordinary inventory routes reachable;302 reported notfollowed');
    $ok($stale===array(),'No bus674/highway768 links/forms in ordinary percent-case variants');
}
WP_CLI::success( "$checks actual closure/privacy/sitemap/route checks; optional inventory is link/form hygiene, not whole-site functionality or AdSense certification." );
