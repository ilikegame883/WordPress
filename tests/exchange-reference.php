<?php
/** Isolated XML/cache/AJAX contracts; no real WordPress, database, network or credentials. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
define('ABSPATH',dirname(__DIR__).'/');
class WP_Error{public function __construct(public $code,public $message){}public function get_error_code(){return $this->code;}public function get_error_message(){return $this->message;}}
class ExchangeSent extends Exception{public function __construct(public $data,public $status,public $success){parent::__construct('isolated response');}}
$cache=[];$requests=[];$ttls=[];$response=null;$nonce=true;$clock=strtotime('2026-10-25 10:00:00 UTC');
function add_action(...$v){}function is_wp_error($v){return $v instanceof WP_Error;}
function get_transient($k){return $GLOBALS['cache'][$k]??false;}function set_transient($k,$v,$ttl){$GLOBALS['cache'][$k]=$v;$GLOBALS['ttls'][$k]=$ttl;}
function wp_remote_get($u,$a){$GLOBALS['requests'][]=[$u,$a];return $GLOBALS['response'];}function wp_remote_retrieve_response_code($r){return $r['code'];}function wp_remote_retrieve_body($r){return $r['body'];}
function wp_date($f,$t=null,$tz=null){return(new DateTimeImmutable('@'.($t??$GLOBALS['clock'])))->setTimezone($tz??new DateTimeZone('UTC'))->format($f);}
function nocache_headers(){}function wp_verify_nonce(...$v){return $GLOBALS['nonce'];}function wp_unslash($v){return $v;}
function wp_send_json_error($v,$s=200){throw new ExchangeSent($v,$s,false);}function wp_send_json_success($v,$s=200){throw new ExchangeSent($v,$s,true);}
require dirname(__DIR__).'/wp-content/mu-plugins/exchange-reference.php';
$checks=0;$ok=static function($v,$m)use(&$checks){if(!$v){throw new RuntimeException($m);}$checks++;};
$quote=['KRW'=>'1400','USD'=>'1.25','JPY'=>'200','CNY'=>'8','GBP'=>'0.8','THB'=>'40','PHP'=>'60'];
$xml=static function($rates,$date='2026-10-23'){$rows='';foreach($rates as $c=>$r){$rows.='<Cube currency="'.$c.'" rate="'.$r.'"/>'; }return '<gesmes:Envelope xmlns:gesmes="http://www.gesmes.org/xml/2002-08-01" xmlns="http://www.ecb.int/vocabulary/2002-08-01/eurofxref"><Cube><Cube time="'.$date.'">'.$rows.'</Cube></Cube></gesmes:Envelope>';};
$raw=$xml($quote);$p=nalkkul_ecb_parse($raw);$ok(!is_wp_error($p)&&$p['base']==='EUR'&&$p['rates']['EUR']==='1','Actual namespace/attributes parser, defined EUR base1');
$ok(array_keys($p['rates'])===nalkkul_ecb_currencies()&&count($p['rates'])===8,'Exactly eight source-supported currencies');
$ok($p['rates']['JPY']==='200','JPY original per-EUR value, no hundred-yen scaling');
foreach(['',' ',false,'not xml','<!DOCTYPE e [<!ENTITY x SYSTEM "file:///not-read">]><x>&x;</x>'] as $bad){$ok(is_wp_error(nalkkul_ecb_parse($bad)),'Malformed/DTD input fails safely');}
foreach(['2026-02-30','2026-13-01','2026-10-26','2026-10-17','not-date'] as $date){$ok(is_wp_error(nalkkul_ecb_parse($xml($quote,$date))),'Impossible/future/overage reference refused');}
$ok(!is_wp_error(nalkkul_ecb_parse($xml($quote,'2026-10-18'))),'Seven-day operational boundary accepted');
foreach(['0','-1','NaN','INF','1e2','2,000','1000000001'] as $rate){$q=$quote;$q['USD']=$rate;$ok(is_wp_error(nalkkul_ecb_parse($xml($q))),'Invalid/nonpositive quote rejected');}
foreach(array_keys($quote) as $currency){$q=$quote;unset($q[$currency]);$ok(is_wp_error(nalkkul_ecb_parse($xml($q))),'Missing required currency fails closed '.$currency);}
$ok(is_wp_error(nalkkul_ecb_parse(str_replace('</Cube></Cube>','<Cube currency="USD" rate="1"/></Cube></Cube>',$raw))),'Duplicate currency rejected');
$q=$quote;$q['EUR']='2';$ok(is_wp_error(nalkkul_ecb_parse($xml($q))),'Wrong EUR base refused');
$ok(is_wp_error(nalkkul_ecb_parse(str_replace('2026-10-23','2026-10-23T16:00:00',$raw))),'Reference date not interpreted as received timestamp');
$reset=static function()use(&$cache,&$requests,&$ttls,&$nonce){$cache=$requests=$ttls=[];$nonce=true;};
$reset();$response=['code'=>200,'body'=>$raw];$live=nalkkul_ecb_reference();$ok($live['source_state']==='live'&&count($requests)===1,'Single fresh ECB request');
$ok($requests[0][0]==='https://www.ecb.europa.eu/stats/eurofxref/eurofxref-daily.xml'&&$requests[0][1]['redirection']===0&&$requests[0][1]['timeout']===12&&$requests[0][1]['limit_response_size']===262144,'Fixed bounded HTTPS transport, no user query/key');
$cached=nalkkul_ecb_reference();$ok($cached['source_state']==='cache'&&$cached['received_at']===$live['received_at']&&count($requests)===1,'Cache reuse keeps actual receipt');
$ok($ttls['nalkkul_ecb_reference_v1']===3600,'One-hour configured cache');
foreach(['schema'=>2,'base'=>'USD','date'=>'2026-10-26','received_at'=>time()+100,'rates'=>[]] as $field=>$v){$bad=$live;$bad[$field]=$v;$ok(!nalkkul_ecb_envelope_valid($bad),'Bad/future envelope rejected '.$field);}
$bad=$live;$bad['received_at']=time()-3600;$ok(!nalkkul_ecb_envelope_valid($bad),'One-hour-old cache not silently current');
$bad=$live;$bad['rates']['EUR']='2';$ok(!nalkkul_ecb_envelope_valid($bad),'Tampered base currency rejected');
$bad=$live;$bad['rates']['USD']=[];$ok(!nalkkul_ecb_envelope_valid($bad),'Malformed cached rate refused without PHP error');
foreach([403,500] as $http){$reset();$response=['code'=>$http,'body'=>'private diagnostic'];$r=nalkkul_ecb_reference();$ok(is_wp_error($r)&&!isset($cache['nalkkul_ecb_reference_v1']),'HTTP failure not successful rates');$ok($ttls['nalkkul_ecb_backoff_v1']===300,'Five-minute failure backoff');$n=count($requests);nalkkul_ecb_reference();$ok(count($requests)===$n,'Backoff suppresses repeated source requests');}
$reset();$response=new WP_Error('transport','private URL DO-NOT-EXPOSE');$r=nalkkul_ecb_reference();$ok(is_wp_error($r)&&!str_contains($r->get_error_message(),'DO-NOT-EXPOSE'),'Raw transport detail never returned');
$reset();$cache['nalkkul_ecb_reference_v1']=$live;$cache['nalkkul_ecb_reference_v1']['received_at']=time()-3601;$response=['code'=>200,'body'=>'broken XML'];$r=nalkkul_ecb_reference();$ok(is_wp_error($r),'No expired success fallback after source failure');
$reset();$nonce=false;$_POST=['nonce'=>'expired'];try{nalkkul_ecb_reference_ajax();}catch(ExchangeSent $e){$ok($e->status===403&&!$e->success&&$requests===[],'Nonce rejected before source call');}
$reset();$response=['code'=>200,'body'=>$raw];$_POST=['nonce'=>'fixture'];try{nalkkul_ecb_reference_ajax();}catch(ExchangeSent $e){$ok($e->status===200&&$e->success&&$e->data['base']==='EUR','Actual AJAX success envelope');}
$reset();$response=new WP_Error('transport','private');try{nalkkul_ecb_reference_ajax();}catch(ExchangeSent $e){$ok($e->status===503&&!$e->success,'Unavailable source never successful zero values');}
$clock=strtotime('2026-12-31 23:30:00 UTC');$ok(nalkkul_ecb_today()==='2027-01-01','Reference-day guard uses Europe/Berlin date boundary, not PHP UTC');
echo "$checks isolated ECB reference checks passed; no real DB/network.\n";
