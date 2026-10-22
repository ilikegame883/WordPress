<?php
/** php tests/company-business-contract.php — isolated fixtures, no live API/DB. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
define('ABSPATH','/isolated/');define('HOUR_IN_SECONDS',3600);
define('NALKKUL_DATA_GO_KR_KEY','fixture-only');define('NALKKUL_CACHE_COMPANY',3600);define('NALKKUL_CACHE_BIZ',3600);
class WP_Error{
 public function __construct(private string $code='',private string $message=''){}
 public function get_error_message(){return $this->message;}
}
class ContractJson extends RuntimeException{public function __construct(public bool $success,public mixed $data,public int $status=200){parent::__construct();}}
$cache=[];$ttls=[];$calls=[];$checks=0;$nonce=true;
function add_action(...$args){}function add_shortcode(...$args){}
function get_transient($k){global $cache;return $cache[$k]??false;}
function set_transient($k,$v,$t){global $cache,$ttls;$cache[$k]=$v;$ttls[$k]=$t;}
function wp_remote_get($url,$args){global $calls,$company_response;$calls[]=['GET',$url,$args];return $company_response;}
function wp_remote_post($url,$args){global $calls,$biz_response;$calls[]=['POST',$url,$args];return $biz_response;}
function wp_remote_retrieve_response_code($r){return $r['code'];}function wp_remote_retrieve_body($r){return $r['body'];}
function is_wp_error($r){return $r instanceof WP_Error;}function wp_json_encode($v){return json_encode($v);}
function sanitize_text_field($v){return trim(preg_replace('/\s+/',' ',strip_tags($v)));}function wp_unslash($v){return $v;}
function check_ajax_referer(...$args){global $nonce;return $nonce;}
function wp_send_json_error($v,$s=200){throw new ContractJson(false,$v,$s);}function wp_send_json_success($v,$s=200){throw new ContractJson(true,$v,$s);}
function esc_html($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}function esc_attr($v){return esc_html($v);}
require dirname(__DIR__).'/wp-content/mu-plugins/company-info.php';
require dirname(__DIR__).'/wp-content/mu-plugins/biz-check.php';
function check($ok,$message){global $checks;++$checks;if(!$ok)throw new RuntimeException($message);}
function response($body,$code=200){return ['code'=>$code,'body'=>json_encode($body)];}
function ajax($name,$input){$_POST=$input;ob_start();try{$name();}catch(ContractJson $r){ob_end_clean();return $r;}ob_end_clean();throw new RuntimeException('No AJAX result');}
function company_body($items,$total=null){return ['response'=>['header'=>['resultCode'=>'00'],'body'=>['totalCount'=>$total??count($items),'items'=>['item'=>$items]]]];}
function status_row($bno='1234567890',$status='01'){return ['b_no'=>$bno,'b_stt_cd'=>$status,'b_stt'=>'계속사업자','tax_type'=>'일반과세자','tax_type_cd'=>'01'];}
function nts_body($rows){return ['status_code'=>'OK','request_cnt'=>count($rows),'data'=>$rows];}
function error_uncached($kind,$fixture){global $cache,$company_response,$biz_response;$cache=[];
 if($kind==='company'){$company_response=$fixture;$r=nalkkul_company_fetch('예시');}
 elseif($kind==='status'){$biz_response=$fixture;$r=nalkkul_biz_fetch_status(['1234567890']);}
 else{$biz_response=$fixture;$r=nalkkul_biz_fetch_validate([['b_no'=>'1234567890','start_dt'=>'20240229','p_nm'=>'격리 이름']]);}
 check(is_wp_error($r),'Error/malformed '.$kind.' response rejected');check($cache===[],'Error never cached');
 check(!str_contains($r->get_error_message(),'SECRET'),'Raw upstream error not exposed');
}
$company_response=response(company_body([
 ['corpNm'=>'예시','crno'=>'test-a','corpRegMrktDcdNm'=>'코스닥','enpEmpeCnt'=>9999],
 ['corpNm'=>'예시','crno'=>'test-b','corpRegMrktDcdNm'=>'유가증권','enpEmpeCnt'=>10],
 ['corpNm'=>'예시','crno'=>'test-c','corpRegMrktDcdNm'=>'유가증권','enpEmpeCnt'=>20],
 ['corpNm'=>'예시(주)','crno'=>'test-d','corpRegMrktDcdNm'=>'유가증권','enpEmpeCnt'=>30],
]));
$r=nalkkul_company_fetch('예시');
check($r['totalCount']===2&&$r['sourceCount']===4&&$r['providerTotal']===4,'Local, returned and provider counts distinct');
check($r['items'][0]['crno']==='test-c','Name grouping market/employee priority unchanged');
check($r['items'][1]['corpNm']==='예시(주)','Legal suffix not normalized');
check(str_ends_with($r['fetchedAt'],' KST'),'Actual receipt labeled KST');
parse_str(parse_url($calls[0][1],PHP_URL_QUERY),$params);
check($params['numOfRows']==='20'&&$params['pageNo']==='1'&&$params['corpNm']==='예시'&&$params['serviceKey']==='fixture-only','Original values encoded once');
$before=count($calls);nalkkul_company_fetch('예시');check(count($calls)===$before,'New company cache reused');
check($ttls['nalkkul_co_v2_'.md5('예시')]===3600,'Company TTL unchanged');
foreach(['','한',str_repeat('가',51),[],null]as$bad){$before=count($calls);check(is_wp_error(nalkkul_company_fetch($bad))&&count($calls)===$before,'Invalid company input never sent');}
$cache=[];$company_response=response(company_body(['corpNm'=>'단일','crno'=>'x'],1));check(nalkkul_company_fetch('단일')['totalCount']===1,'Singleton normalized');
$cache=[];$company_response=response(['response'=>['header'=>['resultCode'=>'000'],'body'=>['totalCount'=>'0','items'=>'']]]);check(nalkkul_company_fetch('없음')['items']===[],'Explicit valid zero allowed');
foreach([
 response(['response'=>['header'=>['resultCode'=>'30'],'body'=>['totalCount'=>0]]]),response(['response'=>['body'=>['totalCount'=>0]]]),
 ['code'=>200,'body'=>'<html>error</html>'],response(company_body([],1)),response(company_body([['corpNm'=>'x']],0)),
 response(company_body([['corpNm'=>'x']],100)),response(company_body([['corpNm'=>['bad']]],1)),
 response(company_body([['corpNm'=>'x','enpHmpgUrl'=>['bad']]],1)),response(['response'=>['header'=>['resultCode'=>'00'],'body'=>['totalCount'=>'1.5']]]),
 response([],503),response([],403),new WP_Error('transport','SECRET key-bearing URL')
]as$fixture){error_uncached('company',$fixture);}
check(nalkkul_biz_parse_bnos("123-45-67890,\n987-65-43210\t1234567890")===['1234567890','9876543210'],'Whitespace parsing plus deduplication');
foreach(['bad,1234567890','abc1234567890','123 45 67890','123456789','',[],str_repeat('1',201)]as$bad){check(is_wp_error(nalkkul_biz_parse_bnos($bad)),'Invalid fragment rejects whole request');}
check(is_wp_error(nalkkul_biz_parse_bnos(implode(',',array_fill(0,6,'1234567890')))),'Five input limit before dedup');
foreach(['20240229'=>true,'20260229'=>false,'20261301'=>false,'20260431'=>false,'00000101'=>false,'20260101'=>true,'2026-01-01'=>false]as$date=>$expected){check((bool)nalkkul_biz_valid_date((string)$date)===$expected,'Real calendar date validation');}
check(!nalkkul_biz_valid_date([]),'Array date safe');
$cache=[];$biz_response=response(nts_body([status_row()]));$r=nalkkul_biz_fetch_status(['1234567890']);
check($r[0]['b_stt_cd']==='01'&&str_ends_with($r[0]['_nalkkul_fetched_at'],' KST'),'Status receipt timestamp');
$before=count($calls);nalkkul_biz_fetch_status(['1234567890']);check(count($calls)===$before,'Single status cache');
check($ttls['nalkkul_biz_st_v2_'.md5('1234567890')]===3600,'Effective status TTL unchanged');
foreach([[],['1234567890','1234567890'],['bad'],[['1234567890']]]as$bad){$before=count($calls);check(is_wp_error(nalkkul_biz_fetch_status($bad))&&count($calls)===$before,'Invalid direct status input never sent');}
$cache=[];$biz_response=response(nts_body([status_row('9876543210','03'),status_row()]));$r=nalkkul_biz_fetch_status(['1234567890','9876543210']);check(array_column($r,'b_no')===['1234567890','9876543210'],'Provider order mapped to request order');
foreach(['status','validate']as$kind){foreach([
 response(['status_code'=>'INTERNAL_ERROR','data'=>[]]),response(['data'=>[]]),['code'=>200,'body'=>'null'],['code'=>200,'body'=>'<xml/>'],
 response(nts_body([])),response(nts_body([status_row('9876543210')])),response(nts_body([['b_no'=>'1234567890']])),response([],500),new WP_Error('transport','SECRET key-bearing URL')
]as$fixture){error_uncached($kind,$fixture);}}
$bad=nts_body([status_row()]);$bad['request_cnt']=2;error_uncached('status',response($bad));
$bad=nts_body([status_row()]);$bad['data'][0]['tax_type']=[];error_uncached('status',response($bad));
$cache=[];$biz_response=response(nts_body([['b_no'=>'1234567890','b_stt_cd'=>'','tax_type'=>'국세청에 등록되지 않은 사업자등록번호입니다']]));
$r=nalkkul_biz_fetch_status(['1234567890']);check(!is_wp_error($r),'Explicit unregistered/deleted row not transport error');
ob_start();nalkkul_biz_render_status_results($r);$html=ob_get_clean();check(str_contains($html,'등록 상태 미확인')&&str_contains($html,'등록되지 않은'),'Unregistered distinct from empty response');
$input=[['b_no'=>'1234567890','start_dt'=>'20240229','p_nm'=>'격리 이름','p_nm2'=>'']];
foreach(['01','02','99']as$code){
 $biz_response=response(nts_body([['b_no'=>'1234567890','valid'=>$code,'request_param'=>['p_nm'=>'SECRET'],'valid_msg'=>'SECRET','status'=>['b_no'=>'1234567890']]]));$cache=[];$before=count($calls);
 $r=nalkkul_biz_fetch_validate($input);nalkkul_biz_fetch_validate($input);check(count($calls)===$before+2&&$cache===[],'Validation not cached');
 check(!isset($r[0]['request_param']),'Provider personal echo discarded');
 $sent=json_decode(end($calls)[2]['body'],true);check(array_keys($sent['businesses'][0])===['b_no','start_dt','p_nm'],'Only three supported required fields sent');
 ob_start();nalkkul_biz_render_validate_results($r,'1234567890','격리 이름');$html=ob_get_clean();
 check(!str_contains($html,'SECRET')&&!str_contains($html,'>불일치<'),'Raw message / blanket mismatch absent');
 check(str_contains($html,['01'=>'일치 (확인됨)','02'=>'입력 정보 일치 확인 불가 (02)','99'=>'진위 결과 미확인'][$code]),'Distinct authenticity outcomes');
}
error_uncached('validate',response(nts_body([['b_no'=>'1234567890','valid'=>'01']])));
$bad=nts_body([['b_no'=>'1234567890','valid'=>'02']]);$bad['valid_cnt']=1;error_uncached('validate',response($bad));
$before=count($calls);$bad=$input;$bad[0]['start_dt']='20260229';check(is_wp_error(nalkkul_biz_fetch_validate($bad))&&count($calls)===$before,'Impossible date not sent');
$r=ajax('nalkkul_biz_ajax_validate',['b_no'=>'1234567890','start_dt'=>'2026-02-29','p_nm'=>'격리 이름']);check(!$r->success,'AJAX calendar validation');
$r=ajax('nalkkul_biz_ajax_validate',['b_no'=>[],'start_dt'=>[],'p_nm'=>[]]);check(!$r->success,'Array AJAX input safe');
$biz_response=response(nts_body([['b_no'=>'1234567890','valid'=>'02','request_param'=>['p_nm'=>'SECRET']]]));
$r=ajax('nalkkul_biz_ajax_validate',['b_no'=>'1234567890','start_dt'=>'2024-02-29','p_nm'=>'격리 이름']);check($r->success&&!isset($r->data['data']),'Validation AJAX no raw echo');
$before=count($calls);$r=ajax('nalkkul_biz_ajax_status',['b_nos'=>'bad,1234567890']);check(!$r->success&&count($calls)===$before,'Invalid mixed AJAX request never sent');
$nonce=false;$r=ajax('nalkkul_biz_ajax_status',['b_nos'=>'1234567890']);check(!$r->success&&$r->status===403,'Expired nonce JSON error');
echo "Company/business contract: $checks assertions passed; fixtures only, no live DB/API.\n";
