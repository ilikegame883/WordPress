<?php
/** Isolated contracts: no WordPress bootstrap, real cache/DB, network or secrets. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
define('ABSPATH',dirname(__DIR__).'/');define('NALKKUL_DATA_GO_KR_KEY','isolated-fake-key-with-plus+and/slash=');
class WP_Error{public function __construct(public $code,public $message){}public function get_error_message(){return $this->message;}public function get_error_code(){return $this->code;}}
class WhoisSent extends Exception{public function __construct(public $data,public $status,public $success){parent::__construct('Intercepted isolated JSON');}}
$cache=[];$requests=[];$ttls=[];$response=null;$valid_nonce=true;$actions=[];
function is_wp_error($v){return $v instanceof WP_Error;}
function sanitize_text_field($v){return trim(strip_tags($v));}
function get_transient($k){return $GLOBALS['cache'][$k]??false;}
function set_transient($k,$v,$ttl){$GLOBALS['cache'][$k]=$v;$GLOBALS['ttls'][$k]=$ttl;return true;}
function wp_remote_get($url,$args){$GLOBALS['requests'][]=[$url,$args];return $GLOBALS['response'];}
function wp_remote_retrieve_response_code($v){return $v['code'];}function wp_remote_retrieve_body($v){return $v['body'];}
function add_action($name,$callback,...$args){$GLOBALS['actions'][$name]=$callback;}function add_shortcode(...$args){}
function wp_verify_nonce(...$args){return $GLOBALS['valid_nonce'];}function wp_unslash($v){return $v;}function nocache_headers(){}
function wp_send_json_error($v,$s=200){throw new WhoisSent($v,$s,false);}function wp_send_json_success($v,$s=200){throw new WhoisSent($v,$s,true);}
require dirname(__DIR__).'/wp-content/mu-plugins/whois-lookup.php';
$checks=0;$ok=static function($v,$m)use(&$checks){if(!$v){throw new RuntimeException($m);}$checks++;};
$domain=['response'=>['result'=>['result_code'=>'10000'],'whois'=>['krdomain'=>['name'=>'kisa.or.kr','agency'=>'Fixture registrar','regDate'=>'1996. 07. 20.','endDate'=>'9999. 12. 31.','lastUpdatedDate'=>'2025. 05. 09.','dnssec'=>'signed','ns'=>['ns1.fixture.kr','ns2.fixture.kr'],'regName'=>'private fixture','adminEmail'=>'private fixture','addr'=>'private fixture']]]];
$ip=['response'=>['result'=>['result_code'=>'10000'],'whois'=>['query'=>'202.30.50.51','queryType'=>'IPv4','registry'=>'KRNIC','countryCode'=>'KR','korean'=>['PI'=>['netinfo'=>['orgName'=>'Fixture PI','range'=>'202.30.50.0 - 202.30.50.255','prefix'=>'202.30.50.0/24','addr'=>'Fixture institution address','regDate'=>'19960101']],'user'=>['netinfo'=>['orgName'=>'Fixture user','range'=>'202.30.50.0 - 202.30.50.255','prefix'=>'202.30.50.0/24']]]]]];
$parse=static fn($j,$type='domain',$q='kisa.or.kr')=>nalkkul_whois_parse(json_encode($j),$type,$q);
$reset=static function()use(&$cache,&$requests,&$ttls,&$valid_nonce){$cache=$requests=$ttls=[];$valid_nonce=true;$_SERVER['REMOTE_ADDR']='192.0.2.12';};
$set=static function($j,$code=200)use(&$response){$response=['code'=>$code,'body'=>is_string($j)?$j:json_encode($j)];};
$d=$parse($domain);$ok(!is_wp_error($d)&&$d['registrar']==='Fixture registrar','agency mapped, not nonexistent registrar field');
$ok($d['nameServers']===['ns1.fixture.kr','ns2.fixture.kr'],'Actual ns array supported');
$ok($d['expirationDate']==='9999. 12. 31.','Sentinel preserved as source, no invented expiry/date math');
foreach(['registrant','adminEmail','adminPhone','registrantAddress','administrativeContact'] as $f){$ok(!array_key_exists($f,$d),'Personal contact not returned/cached:'.$f);}
$d2=$domain;unset($d2['response']['whois']['krdomain']['ns']);$d2['response']['whois']['krdomain']['ns1']='ns1.fixture.kr';$ok($parse($d2)['nameServers']===['ns1.fixture.kr'],'Documented numbered nameserver supported');
$d2=$domain;unset($d2['response']['whois']['krdomain']['dnssec']);$ok($parse($d2)['dnssec']==='','Missing DNSSEC not unsigned');
$d2=$domain;$d2['response']['whois']['krdomain']['name']='other.or.kr';$ok(is_wp_error($parse($d2)),'Mismatched domain rejected');
$d2=$domain;$d2['response']['whois']['krdomain']['ns']=['unsafe'=>['array']];$ok(is_wp_error($parse($d2)),'Malformed nameserver shape rejected');
foreach([null,'',10000,'10001'] as $code){$bad=$domain;$bad['response']['result']['result_code']=$code;$ok(is_wp_error($parse($bad)),'Explicit string success code required');}
$ok(is_wp_error(nalkkul_whois_parse('not json','domain','kisa.or.kr')),'Invalid JSON not success');
$ok(is_wp_error($parse(['response'=>['result'=>['result_code'=>'10000']]])),'No result-as-data fallback');
$p=$parse($ip,'ip','202.30.50.51');$ok(!is_wp_error($p)&&count($p['networks'])===2,'PI and user preserved separately');
$ok($p['networks'][0]['orgName']==='Fixture PI'&&$p['networks'][0]['regDate']==='19960101','PI netinfo mapping');
$i2=$ip;$i2['response']['whois']['korean']['ISP']=$i2['response']['whois']['korean']['PI'];unset($i2['response']['whois']['korean']['PI']);$ok(count($parse($i2,'ip','202.30.50.51')['networks'])===2,'ISP and user separately supported');
$i2=$ip;$i2['response']['whois']['korean']['PI']=[$i2['response']['whois']['korean']['PI']];$ok(count($parse($i2,'ip','202.30.50.51')['networks'])===2,'List of networks supported');
$i2=$ip;$i2['response']['whois']['english']=$i2['response']['whois']['korean'];unset($i2['response']['whois']['korean']);$ok(count($parse($i2,'ip','202.30.50.51')['networks'])===2,'English-only network schema supported');
$i2=$ip;unset($i2['response']['whois']['korean']);$ok(is_wp_error($parse($i2,'ip','202.30.50.51')),'Empty domestic card rejected');
$i2=$ip;unset($i2['response']['whois']['korean']['PI']['netinfo']['range']);$ok(is_wp_error($parse($i2,'ip','202.30.50.51')),'Required network range missing rejected');
$i2=$ip;$i2['response']['whois']['query']='1.1.1.1';$ok(is_wp_error($parse($i2,'ip','202.30.50.51')),'Mismatched IP rejected');
$foreign=['response'=>['result'=>['result_code'=>'10000'],'whois'=>['query'=>'1.1.1.1','queryType'=>'IPv4','registry'=>'APNIC','countryCode'=>'AU']]];
$p=$parse($foreign,'ip','1.1.1.1');$ok(!is_wp_error($p)&&$p['networks']===[]&&$p['countryCode']==='AU','Foreign country-only result explicit, not invented institution');
foreach(['','x','naver.com','example.net',str_repeat('a',64).'.kr','user:pass@kisa.or.kr','kisa.or.kr:8080',[],null] as $q){$reset();$ok(is_wp_error(nalkkul_whois_lookup('domain',$q))&&$requests===[]&&$cache===[],'Bad/unsupported domain stops before quota/network');}
$ok(nalkkul_whois_normalize('domain','HTTPS://KISA.OR.KR/path?q=1')==='kisa.or.kr','URL host normalization');
if(function_exists('idn_to_ascii')){$ok(!is_wp_error(nalkkul_whois_normalize('domain','한국인터넷진흥원.한국')),'National IDN accepted via UTS46');}
foreach(['192.168.1.1','127.0.0.1','10.0.0.1','100.64.0.1','192.0.2.1','198.51.100.1','203.0.113.1','198.18.0.1','224.1.2.3','239.255.255.255','240.0.0.1','255.255.255.255','::1','999.1.1.1',[]] as $q){$reset();$ok(is_wp_error(nalkkul_whois_lookup('ip',$q))&&$requests===[]&&$cache===[],'Invalid/special input never calls provider');}
$reset();$set($domain);$fresh=nalkkul_whois_lookup('domain','kisa.or.kr');$ok($fresh['source_state']==='live'&&count($requests)===1,'One current source response');
parse_str(parse_url($requests[0][0],PHP_URL_QUERY),$params);$ok($params['serviceKey']===NALKKUL_DATA_GO_KR_KEY&&$params['query']==='kisa.or.kr','Preserved single encoding key/query');
$ok(str_starts_with($requests[0][0],'https://apis.data.go.kr/')&&$requests[0][1]['redirection']===0&&$requests[0][1]['limit_response_size']===524288,'Bounded HTTPS/no redirect');
$again=nalkkul_whois_lookup('domain','kisa.or.kr');$ok($again['source_state']==='cache'&&$again['received_at']===$fresh['received_at']&&count($requests)===1,'Cache preserves original receipt, not refresh time');
$ok(!str_contains(json_encode($cache),'private fixture'),'No contact information cached');
$key='nalkkul_whois_v2_domain_'.md5('kisa.or.kr');
foreach(['schema'=>1,'received_at'=>time()+100,'payload'=>[]] as $field=>$value){$bad=$fresh;$bad[$field]=$value;$ok(!nalkkul_whois_envelope_valid($bad,'domain','kisa.or.kr'),'Invalid cache envelope rejected');}
$bad=$fresh;$bad['received_at']=time()-3601;$ok(!nalkkul_whois_envelope_valid($bad,'domain','kisa.or.kr'),'Old cache expires, no fallback promoted');
$bad=$fresh;$bad['payload']['name']='other.or.kr';$ok(!nalkkul_whois_envelope_valid($bad,'domain','kisa.or.kr'),'Mismatched cached domain rejected');
$bad=['schema'=>2,'received_at'=>time(),'payload'=>$p];$bad['payload']['countryCode']=[];$ok(!nalkkul_whois_envelope_valid($bad,'ip','1.1.1.1'),'Malformed cache country type rejected safely');
$reset();$cache['nalkkul_whois_d_'.md5('kisa.or.kr')]=['name'=>'old unverified'];$set('bad JSON');$r=nalkkul_whois_lookup('domain','kisa.or.kr');$ok(is_wp_error($r)&&!isset($cache[$key]),'Legacy cache and failure not reused as successful result');
$reset();$response=new WP_Error('transport','key-bearing-URL-DO-NOT-EXPOSE');$r=nalkkul_whois_lookup('domain','kisa.or.kr');$ok(is_wp_error($r)&&!str_contains($r->get_error_message(),'DO-NOT-EXPOSE'),'Transport detail never exposed');
foreach([403,429,500] as $http){$reset();$set(['error'=>'DO-NOT-EXPOSE'],$http);$r=nalkkul_whois_lookup('domain','kisa.or.kr');$ok(is_wp_error($r)&&!str_contains($r->get_error_message(),'DO-NOT-EXPOSE'),'HTTP errors fixed safe message');}
$reset();for($n=0;$n<20;$n++){$ok(nalkkul_whois_check_rate_limit(),'Twenty bounded provider attempts allowed');}$ok(!nalkkul_whois_check_rate_limit(),'21st blocked');
$rk='nalkkul_whois_rl_v2_'.md5($_SERVER['REMOTE_ADDR']);$cache[$rk]=['start'=>time()-100,'count'=>1];$ok(nalkkul_whois_check_rate_limit()&&$ttls[$rk]<=3500,'Fixed window does not slide on every request');
$reset();$valid_nonce=false;$_POST=['query'=>'kisa.or.kr','nonce'=>'expired'];try{nalkkul_whois_domain_ajax();}catch(WhoisSent $e){$ok($e->status===403&&!$e->success&&$requests===[],'Invalid nonce JSON403 before any provider attempt');}
$reset();$set($ip);$_POST=['query'=>'202.30.50.51','nonce'=>'fixture'];try{nalkkul_whois_ip_ajax();}catch(WhoisSent $e){$ok($e->status===200&&$e->success&&count($e->data['payload']['networks'])===2,'AJAX successful IP contract');}
$reset();$set(['response'=>['result'=>['result_code'=>'100']]]);$_POST=['query'=>'kisa.or.kr','nonce'=>'fixture'];try{nalkkul_whois_domain_ajax();}catch(WhoisSent $e){$ok($e->status===422&&!$e->success&&$e->data['code']==='lookup_unavailable','Completed unsuccessful source query JSON422, not gateway failure');}
$ok(count(array_intersect(array_keys($actions),['wp_ajax_nalkkul_whois_domain','wp_ajax_nopriv_nalkkul_whois_domain','wp_ajax_nalkkul_whois_ip','wp_ajax_nopriv_nalkkul_whois_ip']))===4,'Public/authenticated actions retained');
echo "$checks isolated WHOIS checks passed; no real DB/network/API key.\n";
