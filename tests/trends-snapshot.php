<?php
/** php tests/trends-snapshot.php — isolated fixtures, no WordPress or live RSS. */
if ( PHP_SAPI !== 'cli' ) { http_response_code( 404 ); exit; }
define( 'ABSPATH', '/isolated/' );
class WP_Widget {}
class WP_Error {}
$cache = array(); $options = array(); $ttl = array(); $calls = 0; $checks = 0;
function add_shortcode( ...$args ) {}
function add_action( ...$args ) {}
function get_transient( $key ) { global $cache; return $cache[$key] ?? false; }
function set_transient( $key, $value, $seconds ) { global $cache, $ttl; $cache[$key]=$value; $ttl[$key]=$seconds; }
function delete_transient( $key ) { global $cache; unset($cache[$key]); }
function get_option( $key, $default = false ) { global $options; return $options[$key] ?? $default; }
function update_option( $key, $value, $autoload ) { global $options; $options[$key]=$value; }
function wp_remote_get( $url, $args ) { global $response, $calls, $request_args; ++$calls; $request_args=$args; return $response; }
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function wp_remote_retrieve_response_code( $r ) { return $r['status']; }
function wp_remote_retrieve_body( $r ) { return $r['body']; }
function wp_strip_all_tags( $s ) { return strip_tags($s); }
function esc_html( $s ) { return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8'); }
function esc_url( $s ) { return esc_html($s); }
function esc_attr( $s ) { return esc_html($s); }
function home_url( $path ) { return 'https://example.test'.$path; }
function wp_date( $format, $timestamp, $timezone ) { return (new DateTimeImmutable('@'.$timestamp))->setTimezone($timezone)->format($format); }
require dirname(__DIR__).'/wp-content/mu-plugins/trends-widget.php';
function trends_assert( $ok, $message ) { global $checks; ++$checks; if(!$ok)throw new RuntimeException($message); }
$rss='<rss xmlns:ht="https://trends.google.com/trending/rss"><channel><item><title>검색어 &amp; 예시</title><pubDate>Thu, 22 Oct 2026 00:00:00 +0000</pubDate><ht:approx_traffic>1000+</ht:approx_traffic><ht:news_item><ht:news_item_title>외부 기사</ht:news_item_title><ht:news_item_url>https://example.test/article</ht:news_item_url></ht:news_item><ht:news_item><ht:news_item_title>invalid</ht:news_item_title><ht:news_item_url>javascript:bad()</ht:news_item_url></ht:news_item></item></channel></rss>';
$response=array('status'=>200,'body'=>$rss);
$snapshot=nalkkul_get_trends_snapshot();
trends_assert(count($snapshot['items'])===1,'Valid RSS parsed.');
trends_assert($snapshot['items'][0]['keyword']==='검색어 & 예시','XML entities decoded.');
trends_assert(count($snapshot['items'][0]['news'])===1,'Unsafe news scheme rejected.');
trends_assert(!$snapshot['is_stale']&&$snapshot['warning']==='','New collection has no stale warning.');
trends_assert(abs(time()-$snapshot['fetched_at'])<3,'Timestamp represents collection, not item publication.');
trends_assert($request_args['timeout']===8,'Upstream wait bounded.');
trends_assert($ttl['nalkkul_trends_v2']===1800,'Default cache is 30 minutes.');
$before=$calls;nalkkul_get_trends_data();trends_assert($calls===$before,'Compatibility wrapper reuses cache.');
trends_assert(str_contains(nalkkul_trends_collection_label($snapshot),'KST'),'KST label explicit.');
$stale=$snapshot;$stale['fetched_at']=time()-1900;$cache['nalkkul_trends_v2']=$stale;
trends_assert(nalkkul_get_trends_snapshot()['is_stale'],'Cached age is re-evaluated.');
unset($cache['nalkkul_trends_v2']);$options['nalkkul_trends_backup_v2']=$stale;
foreach(array(new WP_Error(),array('status'=>503,'body'=>''),array('status'=>200,'body'=>''),array('status'=>200,'body'=>'<html>bad</html>'),array('status'=>200,'body'=>'<rss><channel/></rss>'),array('status'=>200,'body'=>'<!DOCTYPE rss><rss/>')) as $bad){
    unset($cache['nalkkul_trends_retry_v2']);$response=$bad;$r=nalkkul_get_trends_snapshot();
    trends_assert($r['is_stale']&&count($r['items'])===1,'Failure preserves marked backup.');
    trends_assert($r['fetched_at']===$stale['fetched_at'],'Failure never restamps collection time.');
    trends_assert($ttl['nalkkul_trends_retry_v2']===300,'Five minute failure backoff.');
    trends_assert(!isset($cache['nalkkul_trends_v2']),'Failure not cached as fresh success.');
    $before=$calls;nalkkul_get_trends_snapshot();trends_assert($calls===$before,'Backoff avoids repeated RSS call.');
}
$cache=array();$options=array('nalkkul_trends_backup'=>$snapshot['items']);$response=new WP_Error();$r=nalkkul_get_trends_snapshot();
trends_assert($r['fetched_at']===0&&$r['is_stale'],'Legacy backup has unknown timestamp.');
trends_assert(nalkkul_trends_collection_label($r)==='수집 시각 미확인','Legacy time not fabricated.');
$cache=array();$options=array();$r=nalkkul_get_trends_snapshot();
trends_assert(!$r['items']&&str_contains($r['warning'],'가져오지 못했습니다'),'No backup is an honest unavailable state.');
$cache=array();$response=array('status'=>200,'body'=>$rss);$r=nalkkul_get_trends_snapshot();
trends_assert(!$r['is_stale']&&!isset($cache['nalkkul_trends_retry_v2']),'Recovery clears failure guard.');
$html=nalkkul_trends_render_full();
trends_assert(!str_contains($html,'window.open('),'News links have no inline JavaScript.');
trends_assert(str_contains($html,'전국 검색량 순위 아님'),'Scope is explicit.');
trends_assert(str_contains($html,'자동 갱신 아님'),'No timer update promise.');
trends_assert(!str_contains($html,'불러오는 중'),'Failure is not a permanent loading state.');
trends_assert(!str_contains($html,'30분마다 업데이트'),'No forced fixed-cycle promise.');
$dirty=nalkkul_trends_state(array('items'=>array('bad',array('keyword'=>'valid','pubDate'=>array(),'news'=>array(array('url'=>'javascript:bad()','title'=>'bad')))),'fetched_at'=>time()));
trends_assert(count($dirty['items'])===1&&$dirty['items'][0]['pubDate']==='','Malformed legacy fields normalized.');
trends_assert($dirty['items'][0]['news']===array(),'Legacy unsafe links rejected too.');
trends_assert(nalkkul_trends_state(array('items'=>array(),'fetched_at'=>time()))['is_stale'],'Empty snapshot is not a fresh result.');
trends_assert(nalkkul_trends_state(array('items'=>$snapshot['items'],'fetched_at'=>time()+3600))['is_stale'],'Future collection timestamp not trusted.');
if(in_array('render-stale',$argv,true)){
    $cache['nalkkul_trends_v2']=$stale;
    echo nalkkul_trends_render_full();
    return;
}
echo "Trends snapshot: $checks assertions passed; no live DB/RSS touched.\n";
