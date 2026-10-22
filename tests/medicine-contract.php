<?php
/** php tests/medicine-contract.php — isolated provider/cache/input fixtures; no DB/API. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
define('ABSPATH','/isolated/');define('NALKKUL_DATA_GO_KR_KEY','isolated%2Bkey%3D');
class WP_Error{public function __construct(public $code='',public $message=''){}public function get_error_message(){return $this->message;}}
function add_shortcode(...$a){}function add_action(...$a){}function is_wp_error($v){return $v instanceof WP_Error;}
$cache=[];$ttls=[];$calls=0;$checks=0;$request=[];
function get_transient($k){global $cache;return $cache[$k]??false;}
function set_transient($k,$v,$ttl){global $cache,$ttls;$cache[$k]=$v;$ttls[$k]=$ttl;}
function sanitize_text_field($s){return strip_tags($s);}function wp_strip_all_tags($s){return preg_replace('~<(script|style)[^>]*>.*?</\1>~is','',strip_tags($s,'<script><style>'));}
function wp_remote_get($url,$args){global $response,$calls,$request;$calls++;$request=[$url,$args];return $response;}
function wp_remote_retrieve_response_code($r){return $r['status'];}function wp_remote_retrieve_body($r){return $r['body'];}
function wp_date($format,$timestamp,$tz){return (new DateTimeImmutable('@'.$timestamp))->setTimezone($tz)->format($format);}
class JsonSent extends RuntimeException{public function __construct(public $success,public $data,public $status){parent::__construct('JSON captured');}}
function wp_send_json_error($data,$status=200){throw new JsonSent(false,$data,$status);}function wp_send_json_success($data){throw new JsonSent(true,$data,200);}
function check_ajax_referer(...$args){return 1;}function wp_unslash($s){return $s;}
require dirname(__DIR__).'/wp-content/mu-plugins/medicine-info.php';
function ok($condition,$message){global $checks;$checks++;if(!$condition)throw new RuntimeException($message);}
function fixture($total=1,$page=1){$rows=[];for($i=0;$i<min(8,max(0,$total-($page-1)*8));$i++)$rows[]=['itemSeq'=>(string)(202000001+($page-1)*8+$i),'itemName'=>'테스트제품','entpName'=>'테스트업체','efcyQesitm'=>'<p>설명 첫 문단</p><p>설명 둘째 문단</p>','useMethodQesitm'=>'<p>원문 10 mg</p><p>간격은 원문 확인</p>','openDe'=>'20240229','updateDe'=>'2024-12-20','itemImage'=>'javascript:bad','bizrno'=>'not-needed'];return ['header'=>['resultCode'=>'00','resultMsg'=>'NORMAL SERVICE'],'body'=>['totalCount'=>$total,'pageNo'=>$page,'numOfRows'=>8,'items'=>$rows]];}
$f=fixture();$response=['status'=>200,'body'=>json_encode($f)];$r=nalkkul_medicine_fetch('테스트제품',1);
ok(!is_wp_error($r)&&count($r['items'])===1&&$r['totalCount']===1,'Valid provider success parsed');
ok($r['items'][0]['itemSeq']==='202000001','Stable item identity preserved');
ok($r['items'][0]['openDe']==='2024-02-29'&&$r['items'][0]['updateDe']==='2024-12-20','Date formats normalized without replacing source dates');
ok(str_contains($r['items'][0]['useMethodQesitm'],"10 mg\n")&&str_contains($r['items'][0]['efcyQesitm'],"문단\n"),'Paragraph boundaries and units retained');
ok(!isset($r['items'][0]['itemImage'],$r['items'][0]['bizrno']),'Unneeded URLs/company identifiers not returned');
ok($r['items'][0]['intrcQesitm']==='','Missing medical field remains missing, not safe');
ok(nalkkul_medicine_text('<p>나이 &lt;12</p><p>수치 < 15 mg</p>')==="나이 <12\n수치 < 15 mg",'Medical less-than comparisons survive text normalization');
ok(nalkkul_medicine_text('<table><tr><td>연령</td><td>용량</td></tr><tr><td>가상</td><td>원문</td></tr></table>')==="연령 용량 \n가상 원문",'Table cells do not silently concatenate medical labels');
ok(str_starts_with($request[0],'https://apis.data.go.kr/'),'Encrypted official endpoint');
parse_str(parse_url($request[0],PHP_URL_QUERY),$query);ok($query['serviceKey']==='isolated+key='&&$query['itemName']==='테스트제품','Key encoded once and itemName API filter');
ok($request[1]['timeout']===12&&$request[1]['redirection']===0&&$request[1]['limit_response_size']===2000000,'Bounded transport without credential redirects');
$key='nalkkul_medicine_v2_'.md5('테스트제품_1');ok($ttls[$key]===3600&&abs(time()-$r['fetchedAt'])<3,'Success cached with actual receipt timestamp');
$before=$calls;$again=nalkkul_medicine_fetch('테스트제품',1);ok($calls===$before&&$again['fromCache']&&$again['fetchedAt']===$r['fetchedAt'],'Cache hit never restamps collection');
foreach(['future','expired','wrong-keyword','wrong-page','bad-item','bad-total','bad-pages']as$kind){
 $bad=$r;if($kind==='future')$bad['fetchedAt']=time()+500;if($kind==='expired')$bad['fetchedAt']=time()-3601;if($kind==='wrong-keyword')$bad['keyword']='other';if($kind==='wrong-page')$bad['page']=2;if($kind==='bad-item')$bad['items'][0]['itemName']=[];if($kind==='bad-total')$bad['totalCount']=8;if($kind==='bad-pages')$bad['totalPages']=999;
 $cache[$key]=$bad;$before=$calls;nalkkul_medicine_fetch('테스트제품',1);ok($calls===$before+1,'Invalid cache not reused: '.$kind);
}
$badCases=['invalid-json'=>'not json','html-error'=>'<html>Error</html>','provider-error'=>['header'=>['resultCode'=>'22'],'body'=>['totalCount'=>0,'items'=>[]]],'no-header'=>['body'=>$f['body']],'no-body'=>['header'=>$f['header']]];
foreach(['totalCount'=>-1,'pageNo'=>2,'numOfRows'=>7,'items'=>'bad']as$field=>$value){$bad=$f;$bad['body'][$field]=$value;$badCases['bad-'.$field]=$bad;}
foreach(['itemSeq'=>null,'itemName'=>[],'entpName'=>[],'efcyQesitm'=>[],'updateDe'=>[],'itemName-empty'=>'']as$field=>$value){$bad=$f;$bad['body']['items'][0][$field==='itemName-empty'?'itemName':$field]=$value;$badCases['row-'.$field]=$bad;}
$bad=fixture(2);$bad['body']['items'][1]['itemSeq']=$bad['body']['items'][0]['itemSeq'];$badCases['duplicate']=$bad;
$bad=$f;$bad['body']['totalCount']=2;$badCases['partial-row-loss']=$bad;
foreach($badCases as$name=>$bad){$cache=[];$response=['status'=>200,'body'=>is_string($bad)?$bad:json_encode($bad)];$out=nalkkul_medicine_fetch('테스트제품',1);ok(is_wp_error($out),'Error distinct from empty: '.$name);ok(!isset($cache[$key]),'Error not cached: '.$name);}
foreach([new WP_Error('timeout','secret URL'),['status'=>403,'body'=>'secret'],['status'=>500,'body'=>'']]as$bad){$cache=[];$response=$bad;$out=nalkkul_medicine_fetch('테스트제품',1);ok(is_wp_error($out)&&!str_contains($out->get_error_message(),'secret'),'Transport error redacted');ok(!isset($cache[$key]),'Transport error not cached');}
$cache=[];$response=['status'=>200,'body'=>json_encode(fixture(0))];$out=nalkkul_medicine_fetch('없을법한가상제품',1);ok(!is_wp_error($out)&&$out['totalCount']===0&&$out['items']===[]&&$out['totalPages']===0,'True empty response retained as empty');
ok(is_wp_error(nalkkul_medicine_parse(json_encode(fixture(0)),2)),'Out-of-range page rejected');
$single=$f;$single['body']['items']=['item'=>$f['body']['items'][0]];ok(!is_wp_error(nalkkul_medicine_parse(json_encode($single),1)),'Nested singleton supported');
ok(!is_wp_error(nalkkul_medicine_parse(json_encode(['response'=>$f]),1)),'Documented response envelope variant supported');
foreach([8,9,16,17]as$total)for($page=1;$page<=ceil($total/8);$page++){$out=nalkkul_medicine_parse(json_encode(fixture($total,$page)),$page);ok(!is_wp_error($out)&&count($out['items'])===min(8,$total-($page-1)*8)&&$out['totalPages']===(int)ceil($total/8),'Exact pagination rows '.$total.'/'.$page);}
foreach([['',1],[[],1],[str_repeat('가',51),1],["a\nb",1],['<b>약</b>',1],['약','1.5'],['약','1x'],['약',[]],['약','0'],['약',0],['약','01'],['약','100000'],['약',true]]as[$kw,$page]){$before=$calls;ok(is_wp_error(nalkkul_medicine_fetch($kw,$page))&&$before===$calls,'Invalid input rejected before upstream');}
ok(nalkkul_medicine_date('20260230')===''&&nalkkul_medicine_date('2024-02-29')==='2024-02-29','Invalid source dates not silently normalized');
$_SERVER['REMOTE_ADDR']='192.0.2.10';$cache=[];for($i=1;$i<=30;$i++)ok(nalkkul_medicine_check_rate_limit(),'Allowed rate request '.$i);ok(!nalkkul_medicine_check_rate_limit(),'31st request blocked');
$rk='nalkkul_medicine_rl_v2_'.md5('192.0.2.10');$cache[$rk]=['start'=>time()-100,'count'=>1];nalkkul_medicine_check_rate_limit();ok($ttls[$rk]<=3500&&$ttls[$rk]>=3498,'Counter expiry anchored to first request, not sliding');
$cache[$rk]=['start'=>time()-3600,'count'=>30];ok(nalkkul_medicine_check_rate_limit(),'Expired counter resets');
$cache=[];$_POST=['keyword'=>'AJAX가상제품','page'=>'1'];$response=new WP_Error('timeout','private transport details');
try{nalkkul_medicine_ajax();throw new RuntimeException('Expected captured failure');}catch(JsonSent $e){ok(!$e->success&&$e->status===200,'Operational failure remains success:false JSON despite edge502 replacement');ok(!str_contains($e->data['message'],'private'),'AJAX does not leak transport details');}
$_POST=['keyword'=>[],'page'=>'1'];$before=$calls;try{nalkkul_medicine_ajax();throw new RuntimeException('Expected captured input error');}catch(JsonSent $e){ok(!$e->success&&$e->status===400&&$before===$calls,'Bad AJAX input rejected before fetch');}
echo "Medicine contract: $checks assertions passed; isolated fixtures, no live DB/API.\n";
