<?php
/** php tests/company-business-contract.php — isolated current behavior, not a security certification. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
define('ABSPATH','/isolated/');define('HOUR_IN_SECONDS',3600);
define('NALKKUL_DATA_GO_KR_KEY','fixture-only');define('NALKKUL_CACHE_COMPANY',3600);define('NALKKUL_CACHE_BIZ',3600);
class WP_Error{}
class ContractJson extends RuntimeException{public function __construct(public bool $success,public mixed $data){parent::__construct();}}
$cache=array();$ttls=array();$calls=array();$checks=0;
function add_action(...$args){}function add_shortcode(...$args){}
function get_transient($k){global$cache;return$cache[$k]??false;}
function set_transient($k,$v,$t){global$cache,$ttls;$cache[$k]=$v;$ttls[$k]=$t;}
function wp_remote_get($url,$args){global$calls,$company_response;$calls[]=array('GET',$url,$args);return$company_response;}
function wp_remote_post($url,$args){global$calls,$biz_response;$calls[]=array('POST',$url,$args);return$biz_response;}
function wp_remote_retrieve_response_code($r){return$r['code'];}function wp_remote_retrieve_body($r){return$r['body'];}
function is_wp_error($r){return$r instanceof WP_Error;}function wp_json_encode($v){return json_encode($v);}
function sanitize_text_field($v){return trim(preg_replace('/\s+/',' ',strip_tags($v)));}function wp_unslash($v){return$v;}
function check_ajax_referer(...$args){return true;}
function wp_send_json_error($v,...$args){throw new ContractJson(false,$v);}function wp_send_json_success($v,...$args){throw new ContractJson(true,$v);}
function esc_html($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}function esc_attr($v){return esc_html($v);}
require dirname(__DIR__).'/wp-content/mu-plugins/company-info.php';
require dirname(__DIR__).'/wp-content/mu-plugins/biz-check.php';
function contract_assert($ok,$message){global$checks;++$checks;if(!$ok)throw new RuntimeException($message);}
$company_response=array('code'=>200,'body'=>json_encode(array('response'=>array('body'=>array('totalCount'=>500,'items'=>array('item'=>array(
 array('corpNm'=>'예시','crno'=>'test-a','corpRegMrktDcdNm'=>'코스닥','enpEmpeCnt'=>9999),
 array('corpNm'=>'예시','crno'=>'test-b','corpRegMrktDcdNm'=>'유가증권','enpEmpeCnt'=>10),
 array('corpNm'=>'예시','crno'=>'test-c','corpRegMrktDcdNm'=>'유가증권','enpEmpeCnt'=>20),
 array('corpNm'=>'예시(주)','crno'=>'test-d','corpRegMrktDcdNm'=>'유가증권','enpEmpeCnt'=>30),
)))))));
$r=nalkkul_company_fetch('예시');
contract_assert($r['totalCount']===2,'Local displayed count is not provider total 500.');
contract_assert($r['items'][0]['crno']==='test-c','Same-name grouping favors market then employees, not legal ID.');
contract_assert($r['items'][1]['corpNm']==='예시(주)','Legal suffix is not normalized to an exact name match.');
$query=parse_url($calls[0][1],PHP_URL_QUERY);parse_str($query,$params);
contract_assert($params['numOfRows']==='20'&&$params['pageNo']==='1','First-page scope is 20.');
$before=count($calls);nalkkul_company_fetch('예시');contract_assert(count($calls)===$before,'Company cache reused.');
contract_assert(in_array(3600,$ttls,true),'Observed company TTL matches dated article.');
$biz_response=array('code'=>200,'body'=>json_encode(array('data'=>array(array('b_no'=>'1234567890','b_stt_cd'=>'01','tax_type_cd'=>'01')))));
$r=nalkkul_biz_fetch_status(array('1234567890'));$before=count($calls);
contract_assert($r[0]['b_stt_cd']==='01','Status result returned.');
nalkkul_biz_fetch_status(array('1234567890'));contract_assert(count($calls)===$before,'Single-number cache reused.');
nalkkul_biz_fetch_status(array('1234567890','1234567890'));contract_assert(count($calls)===$before+1,'Multi-number query still calls API even if singles cached.');
$sent=json_decode(end($calls)[2]['body'],true);
contract_assert($sent['b_no']===array('1234567890','1234567890'),'Duplicate numbers not automatically removed.');
contract_assert($ttls['nalkkul_biz_st_1234567890']===3600,'Effective business TTL is one hour in this fixture.');
$businesses=array(array('b_no'=>'1234567890','start_dt'=>'20260101','p_nm'=>'격리 테스트'));
$biz_response=array('code'=>200,'body'=>json_encode(array('data'=>array(array('valid'=>'01')))));
$before=count($calls);nalkkul_biz_fetch_validate($businesses);nalkkul_biz_fetch_validate($businesses);
contract_assert(count($calls)===$before+2,'Validation results are not cached by current helper.');
$_POST=array('b_nos'=>implode(',',array_fill(0,6,'1234567890')));
try{nalkkul_biz_ajax_status();throw new RuntimeException('Expected limit error');}catch(ContractJson $e){contract_assert(!$e->success&&str_contains($e->data,'최대 5개'),'Five-number site limit enforced.');}
$cache=array();$biz_response=array('code'=>200,'body'=>json_encode(array('data'=>array(array('b_no'=>'1234567890','b_stt_cd'=>'01')))));
$_POST=array('b_nos'=>"bad,123-45-67890\n1234567890");ob_start();
try{nalkkul_biz_ajax_status();throw new RuntimeException('Expected response');}catch(ContractJson $e){ob_end_clean();$sent=json_decode(end($calls)[2]['body'],true);contract_assert($e->success&&$sent['b_no']===array('1234567890','1234567890'),'Current parser ignores invalid fragment and preserves duplicates.');}
foreach(array('01'=>true,'02'=>false)as$code=>$matches){ob_start();nalkkul_biz_render_validate_results(array(array('valid'=>$code)),'1234567890','격리 테스트');$html=ob_get_clean();contract_assert(str_contains($html,$matches?'일치 (확인됨)':'불일치'),'Current renderer result class documented; not an endorsement for unknown codes.');}
echo "Company/business contract: $checks assertions passed; fixtures only, no live DB/API.\n";
