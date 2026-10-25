<?php
/** Isolated closure test. No WordPress, real counters/cache, data API or database. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
define('ABSPATH',dirname(__DIR__).'/');$actions=array();$shortcodes=array();$attempts=0;$reads=0;$writes=0;$headers=0;
function add_action($tag,$callback){$GLOBALS['actions'][$tag][]=$callback;}
function add_shortcode($tag,$callback){$GLOBALS['shortcodes'][$tag]=$callback;}
function nocache_headers(){$GLOBALS['headers']++;}
function wp_remote_get(...$v){$GLOBALS['attempts']++;throw new RuntimeException('Unexpected provider');}
function get_transient(...$v){$GLOBALS['reads']++;throw new RuntimeException('Unexpected old data read');}
function set_transient(...$v){$GLOBALS['writes']++;throw new RuntimeException('Unexpected counter write');}
class HighwayReply extends RuntimeException{public function __construct(public $data,public $status){parent::__construct('Captured');}}
function wp_send_json_error($data,$status){throw new HighwayReply($data,$status);}
require dirname(__DIR__).'/wp-content/mu-plugins/highway-traffic.php';
$checks=0;$ok=static function($v,$label)use(&$checks){if(!$v){throw new RuntimeException($label);}$checks++;};
$ok(count($actions)===2,'Only public/authenticated old search hooks registered, no init page creator');
foreach(array('wp_ajax_','wp_ajax_nopriv_')as$prefix){
    $ok($actions[$prefix.'nalkkul_hw_search']===array('nalkkul_hw_retired_response'),'Only closed handler registered');
    foreach(array(array(),array('nonce'=>'old-tab','highway'=>'경부고속도로','keyword'=>'서울'),array('nonce'=>'bad','highway'=>array('invalid')) )as$input){
        $_POST=$input;
        try{($actions[$prefix.'nalkkul_hw_search'][0])();throw new RuntimeException('No closed reply');}catch(HighwayReply $r){$ok($r->status===410,'410 regardless of nonce/input');$ok($r->data===array('code'=>'service_retired','message'=>'고속도로 통행료 조회 서비스는 현재 제공하지 않습니다.'),'No fixed prices/distances/private error or nonce payload');}
    }
}
$ok($attempts===0&&$reads===0&&$writes===0&&$headers===6,'No provider/static-cache/counter operations; all replies nocache');
$ok($shortcodes===array('nalkkul_highway'=>'nalkkul_hw_retired_notice'),'Legacy shortcode inert');
$html=nalkkul_hw_retired_notice();$ok(str_contains($html,'현재 제공하지 않습니다')&&!preg_match('/<script|<form|<select|fetch\(|통행료 할인 제도|toll_1/i',$html),'No old form/discounts/price table/JS');
foreach(array('nalkkul_hw_toll_data','nalkkul_hw_ajax_search','nalkkul_hw_setup_page')as$name){$ok(!function_exists($name),'Old callable implementation not loaded:'.$name);}
echo "$checks highway closure checks passed; isolated, zero real DB/API.\n";
