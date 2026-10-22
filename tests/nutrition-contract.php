<?php
/** php tests/nutrition-contract.php — isolated upstream/cache/input contract. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
define('ABSPATH','/isolated/');define('NALKKUL_DATA_GO_KR_KEY','fixture%2Bkey%3D');
class WP_Error{public function __construct(public $code='',public $message=''){}public function get_error_message(){return $this->message;}}
class Sent extends RuntimeException{public function __construct(public $success,public $data){parent::__construct('captured');}}
function wp_send_json_error($r){throw new Sent(false,$r);}function wp_send_json_success($r){throw new Sent(true,$r);}function check_ajax_referer(...$a){return 1;}function wp_unslash($s){return $s;}
function add_action(...$a){}function add_shortcode(...$a){}function is_wp_error($r){return $r instanceof WP_Error;}
$cache=[];$calls=0;$ttls=[];$checks=0;$optionsRead=0;
function get_transient($k){global $cache;return $cache[$k]??false;}function set_transient($k,$v,$ttl){global $cache,$ttls;$cache[$k]=$v;$ttls[$k]=$ttl;}
function get_option(...$a){global $optionsRead;$optionsRead++;throw new RuntimeException('Legacy fallback must never be read');}
function wp_strip_all_tags($s){return strip_tags($s);}function wp_remote_get($url,$args){global $response,$calls,$request;$calls++;$request=[$url,$args];return $response;}
function wp_remote_retrieve_response_code($r){return $r['status'];}function wp_remote_retrieve_body($r){return $r['body'];}function wp_date($f,$t,$tz){return(new DateTimeImmutable('@'.$t))->setTimezone($tz)->format($f);}
require dirname(__DIR__).'/wp-content/mu-plugins/food-nutrition.php';
function ok($v,$m){global $checks;$checks++;if(!$v)throw new RuntimeException($m);}
function fixture($total=1,$page=1){$items=[];for($i=0;$i<min(20,max(0,$total-($page-1)*20));$i++)$items[]=['FOOD_CD'=>'F-'.(($page-1)*20+$i),'FOOD_NM_KR'=>'가상 식품','SERVING_SIZE'=>'100mL','NUTRI_AMOUNT_SERVING'=>'250mL','SUB_REF_NAME'=>'가상 출처','RESEARCH_YMD'=>'2024-01-01','UPDATE_DATE'=>'2025-01-01','AMT_NUM1'=>'130.000','AMT_NUM6'=>'19.17','AMT_NUM3'=>'4.30','AMT_NUM4'=>'4.03','AMT_NUM7'=>'','AMT_NUM8'=>'<0.1','AMT_NUM13'=>'349.000','AMT_NUM23'=>'0','AMT_NUM24'=>'-'];return ['header'=>['resultCode'=>'00'],'body'=>['totalCount'=>$total,'pageNo'=>$page,'numOfRows'=>20,'items'=>$items]];}
$f=fixture();$response=['status'=>200,'body'=>json_encode($f)];$r=nalkkul_nutrition_fetch('가상 식품',1);ok(!is_wp_error($r)&&count($r['items'])===1&&$r['total']===1,'Provider success');
$row=$r['items'][0];ok($row['SERVING_SIZE']==='100mL'&&$row['NUTRI_AMOUNT_SERVING']==='250mL','Basis and serving reference not conflated');
foreach(['calories'=>'130.000','carbs'=>'19.17','protein'=>'4.30','fat'=>'4.03','sugar'=>'','fiber'=>'<0.1','sodium'=>'349.000','cholesterol'=>'0','saturated_fat'=>'-','trans_fat'=>'']as$key=>$value)ok($row['nutrients'][$key]===$value,'Exact nutrient/missing/qualifier mapping '.$key);
ok(str_starts_with($request[0],'https://apis.data.go.kr/1471000/FoodNtrCpntDbInfo03/'),'Current official HTTPS service');parse_str(parse_url($request[0],PHP_URL_QUERY),$q);ok($q['serviceKey']==='fixture+key='&&$q['FOOD_NM_KR']==='가상 식품'&&!isset($q['desc_kor']),'Encode once/current filter');
ok($request[1]['timeout']===12&&$request[1]['redirection']===0&&$request[1]['limit_response_size']===2000000,'Bounded verified transport');
$ck='nalkkul_nutrition_v3_'.md5('가상 식품_1');ok($ttls[$ck]===3600&&abs(time()-$r['fetchedAt'])<3,'Success-only cache actual receipt');$before=$calls;$again=nalkkul_nutrition_fetch('가상 식품',1);ok($again['fromCache']&&$calls===$before&&$again['fetchedAt']===$r['fetchedAt'],'Normal cache reuse no restamp');
foreach(['past','future','old-version','wrong-query','wrong-page','bad-row','bad-count','bad-pages']as$kind){$bad=$r;if($kind==='past')$bad['fetchedAt']=time()-3601;if($kind==='future')$bad['fetchedAt']=time()+1;if($kind==='old-version')$bad['version']=2;if($kind==='wrong-query')$bad['keyword']='other';if($kind==='wrong-page')$bad['page']=2;if($kind==='bad-row')$bad['items'][0]['nutrients']['sugar']=0;if($kind==='bad-count')$bad['total']=20;if($kind==='bad-pages')$bad['totalPages']=99;$cache[$ck]=$bad;$before=$calls;nalkkul_nutrition_fetch('가상 식품',1);ok($calls===$before+1,'Reject bad cache '.$kind);}
$bads=['json'=>'not json','provider'=>['header'=>['resultCode'=>'12'],'body'=>['totalCount'=>0,'items'=>[]]],'noheader'=>['body'=>$f['body']],'nobody'=>['header'=>$f['header']]];
foreach(['totalCount'=>-1,'pageNo'=>2,'numOfRows'=>8,'items'=>'bad']as$key=>$v){$b=$f;$b['body'][$key]=$v;$bads[$key]=$b;}
foreach(['FOOD_CD'=>'','FOOD_NM_KR'=>'','SERVING_SIZE'=>[],'AMT_NUM3'=>[],'UPDATE_DATE'=>[]]as$key=>$v){$b=$f;$b['body']['items'][0][$key]=$v;$bads['row'.$key]=$b;}
$b=fixture(2);$b['body']['items'][1]['FOOD_CD']=$b['body']['items'][0]['FOOD_CD'];$bads['duplicate']=$b;$b=$f;$b['body']['totalCount']=2;$bads['partial']=$b;
foreach($bads as$name=>$b){$cache=[];$response=['status'=>200,'body'=>is_string($b)?$b:json_encode($b)];$out=nalkkul_nutrition_fetch('가상 식품',1);ok(is_wp_error($out),'Error not empty '.$name);ok(!isset($cache[$ck]),'Error not cached '.$name);}
foreach([new WP_Error('timeout','private URL'),['status'=>400,'body'=>'secret key'],['status'=>503,'body'=>'']]as$bad){$cache=[];$response=$bad;$out=nalkkul_nutrition_fetch('김치',1);ok(is_wp_error($out)&&!str_contains($out->get_error_message(),'secret'),'Failure no invented builtin/private error');ok($cache===[]&&$optionsRead===0,'No success/legacy fallback on failure');}
$cache=[];$response=['status'=>200,'body'=>json_encode(fixture(0))];$out=nalkkul_nutrition_fetch('가상 식품',1);ok(!is_wp_error($out)&&$out['total']===0&&$out['items']===[],'True empty distinct');
for($page=1;$page<=3;$page++){$out=nalkkul_nutrition_parse(json_encode(fixture(41,$page)),$page);ok(!is_wp_error($out)&&count($out['items'])===($page===3?1:20)&&$out['totalPages']===3,'Page counts41/'.$page);}
$single=$f;$single['body']['items']=['item'=>$f['body']['items'][0]];ok(!is_wp_error(nalkkul_nutrition_parse(json_encode(['response'=>$single]),1)),'Nested single/envelope supported');
foreach([['',1],[[],1],[str_repeat('가',51),1],["a\nb",1],['<b>김치</b>',1],['김치','1.2'],['김치','0'],['김치',[]],['김치','100000'],['김치',true]]as[$kw,$page]){$before=$calls;ok(is_wp_error(nalkkul_nutrition_fetch($kw,$page))&&$before===$calls,'Invalid input before network');}
$cache=[];$response=new WP_Error('timeout','private URL');$_POST=['keyword'=>'김치','page'=>'1'];try{nalkkul_nutrition_ajax_search();throw new RuntimeException('Expected failure');}catch(Sent $s){ok(!$s->success&&!str_contains($s->data['message'],'private'),'AJAX failure envelope, no gateway502 or fake food');}
ok(!function_exists('nalkkul_nutrition_builtin_db')&&!function_exists('nalkkul_nutrition_daily_values'),'Unverified builtin/recommendation removed');
echo "Nutrition contract: $checks assertions passed; isolated fixtures, no DB/API.\n";
