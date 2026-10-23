<?php
/** Current EV backend acceptance: isolated synthetic responses, NOT live provider proof. */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('ABSPATH','/isolated-ev-tests/'); define('NALKKUL_DATA_GO_KR_KEY','SYNTHETIC-TEST-KEY');
class WP_Error {
    public function __construct(public $code, public $message) {}
    public function get_error_code() { return $this->code; }
    public function get_error_message() { return $this->message; }
}
function is_wp_error($value) { return $value instanceof WP_Error; }
function sanitize_text_field($value) { return trim(strip_tags($value)); }
function wp_json_encode($value) { return json_encode($value); }
$cache=$requests=[]; $remote=null; $checks=0;
function get_transient($key) { return $GLOBALS['cache'][$key]??false; }
function set_transient($key,$value,$ttl) { $GLOBALS['cache'][$key]=$value; }
function delete_transient($key) { unset($GLOBALS['cache'][$key]); }
function wp_remote_get($url,$args) { $GLOBALS['requests'][]=[$url,$args]; return ($GLOBALS['remote'])($url); }
function wp_remote_retrieve_response_code($response) { return $response['code']; }
function wp_remote_retrieve_body($response) { return $response['body']; }
require dirname(__DIR__).'/wp-content/mu-plugins/includes/ev-charger-data.php';
function eq($value,$expected,$label) { $GLOBALS['checks']++; if($value!==$expected) throw new RuntimeException($label.': '.json_encode($value)); }
function row($values=[]) { return array_replace(['statNm'=>'합성 시험 충전소','statId'=>'TEST0001','chgerId'=>'01','addr'=>'합성 시험 주소',
    'zcode'=>'11','zscode'=>'11110','stat'=>'2','statUpdDt'=>stamp(),
    'output'=>'100','chgerType'=>'10','limitYn'=>'N','delYn'=>'N','busiId'=>'TEST'], $values); }
function stamp($offset=0) { return (new DateTimeImmutable('@'.(time()+$offset)))->setTimezone(new DateTimeZone('Asia/Seoul'))->format('YmdHis'); }
function body($rows,$values=[]) { return json_encode(array_replace(['resultCode'=>'00','resultMsg'=>'NORMAL SERVICE.','numOfRows'=>100,'pageNo'=>1,'totalCount'=>count($rows),'items'=>['item'=>$rows]],$values)); }
function reset_test($rows=null,$values=[]) {
    $GLOBALS['cache']=$GLOBALS['requests']=[];
    $GLOBALS['remote']=fn()=>['code'=>200,'body'=>body($rows??[row(['statUpdDt'=>stamp()])],$values)];
}
$q=nalkkul_ev_validate_query('11','11110','1');
eq($q,['region'=>'11','district'=>'11110','page'=>1,'size'=>100],'Validated literal query');
foreach(nalkkul_ev_sido_codes() as $code=>$name) eq(is_wp_error(nalkkul_ev_validate_query((string)$code)),false,'Current guide region');
foreach([['', '',1],[[], '',1],['42','',1],['45','',1],['11',[],'1'],['11','26110',1],['11','','01'],['11','',0],['11','',-1],['11','',1.1],['11','',[]],['11','','1e2'],['11','','10000'],['11 ','',1]] as $args) eq(is_wp_error(nalkkul_ev_validate_query(...$args)),true,'Invalid input rejected without correction');
foreach(nalkkul_ev_districts() as $region=>$districts) foreach($districts as $code=>$name) eq(is_wp_error(nalkkul_ev_validate_query((string)$region,(string)$code)),false,'Provider district membership');
eq(nalkkul_ev_timestamp('20260230010101',time()),null,'Impossible calendar day');
eq(nalkkul_ev_timestamp(stamp(301),time()),null,'Future change time rejected');
eq(nalkkul_ev_timestamp('20260101000000',time())!==null,true,'Old event change time is NOT a last-heartbeat age');
eq(nalkkul_ev_charger_type_label('09'),'NACS','Current NACS code');
eq(nalkkul_ev_charger_type_label('11'),'DC콤보2(버스전용)','Current bus connector code');
eq(nalkkul_ev_charger_type_label(''),'종류 미확인','Unknown type not guessed DC combo');
$base=row(['statUpdDt'=>stamp()]);
$decoded=nalkkul_ev_decode_page(body([$base,array_replace($base,['chgerId'=>'02'])]),$q,time());
eq(count($decoded['items']),2,'Two chargers retained');
eq(count(array_unique(array_column($decoded['items'],'station_key'))),1,'Stable station grouping identity');
eq($decoded['items'][0]['output'],'100','Explicit capacity preserved');
eq(isset($decoded['items'][0]['available']),false,'No unobserved availability Boolean');
eq(nalkkul_ev_present($decoded)['items'][0]['status_label'],'충전대기 보고','Qualified reported status');
eq(nalkkul_ev_present($decoded,true)['items'][0]['status_label'],'현 상태 미확인','Failure snapshot cannot report current waiting');
$decoded['fetched_at']=time()-61;
eq(nalkkul_ev_present($decoded)['items'][0]['status_label'],'현 상태 미확인','Aging cache evaluated on every presentation');
foreach(['0'=>'상태 미확인','1'=>'통신이상 보고','2'=>'충전대기 보고','3'=>'충전중 보고','4'=>'운영중지 보고','5'=>'점검중 보고','6'=>'예약중 보고','9'=>'상태 미확인','99'=>'상태 미확인'] as $code=>$label) {
    $d=nalkkul_ev_decode_page(body([array_replace($base,['stat'=>(string)$code])]),$q,time());
    eq(nalkkul_ev_present($d)['items'][0]['status_label'],$label,'Distinct provider status or unknown');
}
foreach(['','0','-5','abc','50kW','Infinity','10001'] as $output) {
    $d=nalkkul_ev_decode_page(body([array_replace($base,['output'=>$output])]),$q,time());
    eq([$d['items'][0]['output'],$d['items'][0]['speed']],[null,'unknown'],'Missing/invalid output not classified slow');
}
foreach(['7'=>'slow','49.9'=>'slow','50'=>'fast','100'=>'fast'] as $output=>$speed) {
    $d=nalkkul_ev_decode_page(body([array_replace($base,['output'=>(string)$output])]),$q,time()); eq($d['items'][0]['speed'],$speed,'Literal output threshold');
}
foreach([['statUpdDt'=>''],['statUpdDt'=>'20260230000000'],['delYn'=>'']] as $change) {
    $d=nalkkul_ev_decode_page(body([array_replace($base,$change)]),$q,time());
    eq(nalkkul_ev_present($d)['items'][0]['status_label'],'현 상태 미확인','Missing provenance cannot be current state');
}
$mixed=nalkkul_ev_decode_page(body([$base,$base,array_replace($base,['delYn'=>'Y']),array_replace($base,['zcode'=>'26'])]),$q,time());
eq([count($mixed['items']),$mixed['duplicate_count'],$mixed['deleted_count'],$mixed['invalid_count']],[1,1,1,1],'Duplicates/deletions/wrong-region counts');
foreach([array_replace($base,['zcode'=>'26']),array_replace($base,['zscode'=>'26110']),array_replace($base,['statId'=>'']),array_replace($base,['addr'=>[]])] as $bad) eq(is_wp_error(nalkkul_ev_decode_page(body([$bad]),$q,time())),true,'All invalid rows fail rather than become zero results');
foreach([['resultCode'=>'30'],['resultCode'=>0],['totalCount'=>-1],['totalCount'=>'1.0'],['pageNo'=>2],['numOfRows'=>30],['totalCount'=>0]] as $bad) eq(is_wp_error(nalkkul_ev_decode_page(body([$base],$bad),$q,time())),true,'Bad provider envelope rejected');
eq(is_wp_error(nalkkul_ev_decode_page('not JSON',$q,time())),true,'Non JSON response');
eq(is_wp_error(nalkkul_ev_decode_page(body([],['totalCount'=>10]),$q,time())),true,'Empty rows do not masquerade as total10');
$empty=nalkkul_ev_decode_page(body([]),$q,time()); eq([$empty['total'],$empty['items'],$empty['has_next']],[0,[],false],'Genuine zero rows remain zero');
$partial=nalkkul_ev_decode_page(body([$base],['totalCount'=>101]),$q,time()); eq([$partial['raw_count'],$partial['total'],$partial['has_next']],[1,101,true],'Partial coverage recorded, never all-results count');
$q2=nalkkul_ev_validate_query('11','11110','2');
$second=nalkkul_ev_decode_page(body([$base],['totalCount'=>101,'pageNo'=>2]),$q2,time()); eq([$second['offset'],$second['has_next']],[100,false],'Last page offset and end');
$lastRows=[];for($i=1;$i<=61;$i++)$lastRows[]=array_replace($base,['chgerId'=>str_pad((string)$i,2,'0',STR_PAD_LEFT)]);
$last=nalkkul_ev_decode_page(body($lastRows,['totalCount'=>161,'pageNo'=>2,'numOfRows'=>61]),$q2,time());
eq([$last['offset'],$last['raw_count'],$last['reported_rows'],$last['has_next']],[100,61,61,false],'Observed final-page actual-count header accepted only when totals reconcile');
eq(is_wp_error(nalkkul_ev_decode_page(body(array_slice($lastRows,0,30),['totalCount'=>161,'pageNo'=>2,'numOfRows'=>30]),$q2,time())),true,'Unexplained smaller middle-page size cannot skip rows');
eq(nalkkul_ev_decode_page(body([],['numOfRows'=>0]),$q,time())['items'],[],'Actual-count header0 accepted for verified empty total0');
eq(is_wp_error(nalkkul_ev_decode_page(body([],['pageNo'=>2]),$q2,time())),true,'Out of range after provider change');
reset_test(); $first=nalkkul_ev_search('11','11110');
eq(count($requests),1,'One basic-info call, no status-only fallback');
parse_str(parse_url($requests[0][0],PHP_URL_QUERY),$params);
eq([parse_url($requests[0][0],PHP_URL_SCHEME),parse_url($requests[0][0],PHP_URL_HOST),$params['zcode'],$params['zscode'],$params['numOfRows']],['https','apis.data.go.kr','11','11110','100'],'HTTPS exact-host scoped provider request');
eq([$requests[0][1]['redirection'],$requests[0][1]['timeout']],[0,12],'No credential redirects and bounded timeout');
nalkkul_ev_search('11','11110'); eq(count($requests),1,'Same condition cached without extra API call');
$keys=array_keys($cache); $fresh=array_values(array_filter($keys,fn($k)=>!str_ends_with($k,'_last')))[0];
unset($cache[$fresh]); $remote=fn()=>new WP_Error('network','Synthetic secret URL MUST NOT be returned');
$fallback=nalkkul_ev_search('11','11110');
eq([$fallback['api_failed'],$fallback['stale'],$fallback['fetched_at']],[true,true,$first['fetched_at']],'Only actual last success reused, time not renewed');
eq($fallback['items'][0]['status_label'],'현 상태 미확인','Fallback status never live');
$count=count($requests); nalkkul_ev_search('11','11110'); eq(count($requests),$count,'Failed service backoff avoids immediate retries');
$wrong=nalkkul_ev_search('26','26110'); eq(is_wp_error($wrong),true,'Other query cannot borrow Seoul snapshot');
eq(str_contains($wrong->get_error_message(),'secret'),false,'Raw transport error/URL not exposed');
reset_test([],[]); $empty=nalkkul_ev_search('11','11110'); eq([$empty['items'],$empty['total']],[[],0],'Successful empty lookup never hardcoded fallback');
reset_test(); $remote=fn()=>['code'=>500,'body'=>body([$base])]; eq(is_wp_error(nalkkul_ev_search('11')),true,'HTTP500 with data rejected');
reset_test(); nalkkul_ev_search('11','11110'); foreach($cache as $k=>&$value) if(is_array($value)) $value['fetched_at']=time()-86401; unset($value);
$remote=fn()=>new WP_Error('network','Synthetic failure');eq(is_wp_error(nalkkul_ev_search('11','11110')),true,'Snapshot beyond24hours not displayed');
reset_test(); $cache['nalkkul_ev_'.md5('11_')]=[['available'=>true]]; $remote=fn()=>new WP_Error('network','Synthetic failure');
eq(is_wp_error(nalkkul_ev_search('11')),true,'Legacy unverified cache excluded by version namespace');
reset_test(); eq(is_wp_error(nalkkul_ev_search('not-a-region')),true,'Invalid query returns error');eq(count($requests),0,'Invalid query sends no network request');
// Real AJAX handler logic with simulated JSON exits/nonces, not an authentication test.
function add_action(...$args) {}
function add_shortcode(...$args) {}
function check_ajax_referer(...$args) {}
function nocache_headers() {}
class EvJson extends RuntimeException { public function __construct(public $success,public $data,public $status=200) { parent::__construct('Simulated JSON exit'); } }
function wp_send_json_error($data,$status=200) { throw new EvJson(false,$data,$status); }
function wp_send_json_success($data) { throw new EvJson(true,$data); }
function ajax($post) { $_POST=$post; try { nalkkul_ev_ajax(); } catch(EvJson $response) { return $response; } throw new RuntimeException('Missing JSON exit'); }
require dirname(__DIR__).'/wp-content/mu-plugins/ev-charger.php';
reset_test([]);$_SERVER['REMOTE_ADDR']='192.0.2.1';
eq(ajax(['region'=>[]])->success,false,'Array POST rejected');eq(count($requests),0,'Invalid AJAX no provider call');
for($i=0;$i<30;$i++)eq(ajax(['region'=>'11','district'=>'11110','page'=>'1'])->success,true,'Bounded successful cached AJAX');
$limited=ajax(['region'=>'11','district'=>'11110','page'=>'1']);eq([$limited->success,$limited->status],[false,429],'31st request rate limited');
eq(count($requests),1,'Thirty repeated valid queries reuse one response');
echo json_encode(['checks'=>$checks,'mode'=>'Current isolated acceptance, synthetic provider responses; no WP/config bootstrap or real network']).PHP_EOL;
