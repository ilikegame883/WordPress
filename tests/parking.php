<?php
/** Isolated synthetic download/cache acceptance. Never writes to production cache or DB. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
define('ABSPATH','/isolated-tests/');define('WP_CONTENT_DIR',sys_get_temp_dir().'/nalkkul-parking-test-'.bin2hex(random_bytes(8)));
class WP_Error{public function __construct(public $code,public $message){}public function get_error_message(){return $this->message;}}
function is_wp_error($v){return $v instanceof WP_Error;}function sanitize_text_field($v){return trim(strip_tags($v));}function wp_json_encode($v,$flags=0){return json_encode($v,$flags);}function wp_generate_uuid4(){return bin2hex(random_bytes(16));}
function wp_mkdir_p($p){return is_dir($p)||mkdir($p,0700,true);}function get_option($key,$default=false){return $GLOBALS['options'][$key]??$default;}function update_option($key,$v,...$a){$GLOBALS['options'][$key]=$v;}
function wp_remote_get($url,$args){$GLOBALS['requests'][]=[$url,$args];return ($GLOBALS['remote'])($url);}
function wp_remote_retrieve_response_code($r){return $r['status'];}function wp_remote_retrieve_body($r){return $r['body'];}
require dirname(__DIR__).'/wp-content/mu-plugins/includes/parking-data.php';
$checks=0;$options=$requests=[];
function eq($v,$e,$message){$GLOBALS['checks']++;if($v!==$e)throw new RuntimeException($message.': '.json_encode($v));}
function row($extra=[]){return array_replace(['PRKPLCE_NO'=>'TEST-01','PRKPLCE_NM'=>'합성 시험','RDNMADR'=>'서울특별시 종로구 가상로 1','LNMADR'=>'','PRKPLCE_SE'=>'민영','PRKPLCE_TYPE'=>'노외','PARKINGCHRGE_INFO'=>'유료','BASIC_TIME'=>'30','BASIC_CHARGE'=>'1000','ADD_UNIT_TIME'=>'15','ADD_UNIT_CHARGE'=>'500','REFERENCE_DATE'=>'2026-01-01','OPER_DAY'=>'평일','WEEKDAY_OPER_OPEN_HHMM'=>'09:00','WEEKDAY_OPER_COLSE_HHMM'=>'18:00'], $extra);}
function response($value,$status=200){return ['status'=>$status,'body'=>json_encode($value)];}
function remove_test_tree($path){foreach(scandir($path)as$name){if($name==='.'||$name==='..')continue;$p=$path.'/'.$name;if(is_dir($p)&&!is_link($p))remove_test_tree($p);else unlink($p);}rmdir($path);}
try{
$normal=nalkkul_pk_normalize(row(),time());eq([$normal['category'],$normal['type'],$normal['days'],$normal['weekday']],['민영','노외','평일',['09:00','18:00']],'Separate category/type/day/hours');
foreach([null,'','-1','1.2','1e3','유료',[],1000000001]as$v)eq(nalkkul_pk_integer($v),null,'Unknown/invalid number not0');eq(nalkkul_pk_integer('0'),0,'Explicit zero preserved');
$r=nalkkul_pk_normalize(row(['BASIC_CHARGE'=>'','ADD_UNIT_CHARGE'=>null,'PRKPLCE_SE'=>'','PRKCMPRT'=>'0','REFERENCE_DATE'=>'2026-02-30']),time());eq([$r['basic_fee'],$r['add_fee'],$r['category'],$r['capacity'],$r['reference_date']],[null,null,null,0,null],'No free/public/date guessing');
eq(nalkkul_pk_normalize(row(['RDNMADR'=>'오류주소','LNMADR'=>'부산광역시 중구 가상동 1']),time())['address'],'부산광역시 중구 가상동 1','Valid land fallback not bad road');
eq(nalkkul_pk_normalize(row(['PRKPLCE_NO'=>'']),time()),null,'Missing provider ID excluded');
eq(nalkkul_pk_normalize(row(['WEEKDAY_OPER_OPEN_HHMM'=>'25:00']),time())['weekday'][0],null,'Invalid clock not24h');
eq(nalkkul_pk_normalize(row(['WEEKDAY_OPER_COLSE_HHMM'=>'24:00']),time())['weekday'][1],'24:00','Explicit midnight end retained');
eq(nalkkul_pk_address_area('세종특별자치시 가상로 1'),['세종특별자치시','(시군구 없음)'],'No invented Sejong district');
eq(nalkkul_pk_address_area('경기도동두천시평화로'),null,'Malformed address not silently split');
$input=[row(),row(),row(['PRKPLCE_NO'=>'TEST-02','PRKPLCE_NM'=>'다른 합성','RDNMADR'=>'부산광역시 중구 시험로 1']),row(['PRKPLCE_NO'=>''])];
$built=nalkkul_pk_build($input,4,time());eq([$built['manifest']['indexed_count'],$built['manifest']['duplicate_count'],$built['manifest']['invalid_count']],[2,1,1],'Count and exact duplicate accounting');
eq(is_wp_error(nalkkul_pk_build($input,5,time())),true,'Incomplete download not published');
eq(nalkkul_pk_build([row(),row(['LATITUDE'=>'1'])],2,time())['manifest']['duplicate_count'],1,'Deduplication is displayed normalized fields, NOT equality of every raw source field');
$first=nalkkul_pk_publish($built);eq(is_wp_error($first),false,'Atomic snapshot publish');
eq((fileperms(nalkkul_pk_root())&0777),0700,'Private cache directory');eq((fileperms(nalkkul_pk_root().'/current.json')&0777),0600,'Private manifest');
$query=nalkkul_parking_search('서울특별시','종로구','합성');eq([$query['total'],$query['items'][0]['city'],$query['items'][0]['basic_fee']],[1,'서울특별시',1000],'Query region actual record, not relabeled');
eq(nalkkul_parking_search('부산광역시','중구')['items'][0]['address'],'부산광역시 중구 시험로 1','Second region');
eq(nalkkul_parking_search('서울특별시','종로구','없는합성')['items'],[],'Genuine no match remains empty');
foreach([[[], '', '',1],['서울특별시','중구','',1],['서울특별시','종로구',[],1],['서울특별시','','<b>',1],['서울특별시','','','01'],['서울특별시','','',0]]as$args)eq(is_wp_error(nalkkul_parking_search(...$args)),true,'Invalid query refused');
$options['nalkkul_pk_refresh_status']=['ok'=>false];$warning=nalkkul_parking_search('서울특별시');eq([$warning['refresh_failed'],$warning['downloaded_at']],[true,$first['downloaded_at']],'Failed refresh flags real old receipt, no new timestamp');
$more=[];for($i=0;$i<25;$i++)$more[]=row(['PRKPLCE_NO'=>'TEST-'.str_pad((string)$i,3,'0',STR_PAD_LEFT),'PRKPLCE_NM'=>'가상 '.$i]);
$second=nalkkul_pk_publish(nalkkul_pk_build($more,25,time()));$page=nalkkul_parking_search('서울특별시','종로구','',2);eq([count($page['items']),$page['offset'],$page['has_next']],[5,20,false],'Last-page count and offset');
eq(is_wp_error(nalkkul_parking_search('서울특별시','','',3)),true,'Outside actual page range');
$third=nalkkul_pk_publish(nalkkul_pk_build($more,25,time()));eq(is_dir(nalkkul_pk_root().'/'.$first['version']),false,'Old owned version cleaned');eq(is_dir(nalkkul_pk_root().'/'.$second['version']),true,'Previous version retained');
$original=file_get_contents(nalkkul_pk_root().'/current.json');$old=json_decode($original,true);$old['downloaded_at']=time()-9*86400;file_put_contents(nalkkul_pk_root().'/current.json',json_encode($old));eq(nalkkul_parking_search('서울特別市') instanceof WP_Error,true,'Unknown city never broadens');eq(nalkkul_parking_search('서울특별시')['old_snapshot'],true,'Older than8days warned');
$old['downloaded_at']=time()-31*86400;file_put_contents(nalkkul_pk_root().'/current.json',json_encode($old));eq(is_wp_error(nalkkul_parking_search('서울특별시')),true,'30day stop');file_put_contents(nalkkul_pk_root().'/current.json',$original);
$head=['totalCount'=>2,'tableVO'=>['svcTableNm'=>'tn_pubr_prkplce_info_svc','colNmList'=>['PRKPLCE_NO','REFERENCE_DATE']]];
$remote=fn($u)=>response(str_contains($u,'columList')?$head:[row(),row(['PRKPLCE_NO'=>'TEST-other'])]);
$download=nalkkul_pk_download();eq(is_wp_error($download),false,'Actual download-button contract with synthetic records');eq(count($requests),3,'Header/data/header, no second provenance fetch per query');
foreach($requests as[$url,$args]){eq(parse_url($url,PHP_URL_SCHEME),'https','HTTPS');eq(parse_url($url,PHP_URL_HOST),'www.data.go.kr','Exact public origin');eq(str_contains($url,'serviceKey'),false,'No key or authenticated API call');eq($args['redirection'],0,'No redirects');}
$before=file_get_contents(nalkkul_pk_root().'/current.json');$remote=fn()=>new WP_Error('network','Synthetic failure');$failed=nalkkul_pk_refresh();eq(is_wp_error($failed),true,'Refresh failure returned');eq(file_get_contents(nalkkul_pk_root().'/current.json'),$before,'Failure keeps exact current snapshot');eq($options['nalkkul_pk_refresh_status']['ok'],false,'Failure recorded separately');
echo json_encode(['checks'=>$checks,'scope'=>'Isolated synthetic download/cache; temporary private test directory only, no WP/config/network']).PHP_EOL;
}finally{if(is_dir(WP_CONTENT_DIR))remove_test_tree(WP_CONTENT_DIR);}
