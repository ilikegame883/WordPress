<?php
/** Isolated withdrawal checks. No WP/config, provider calls, or production writes. */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('ABSPATH','/isolated-gas-retirement/');
$actions=$shortcodes=[];$checks=$networkCalls=$noCacheCalls=0;
function add_action($hook,$callback) {$GLOBALS['actions'][$hook]=$callback;}
function add_shortcode($tag,$callback) {$GLOBALS['shortcodes'][$tag]=$callback;}
function nocache_headers() {$GLOBALS['noCacheCalls']++;}
function wp_remote_get(...$args) {$GLOBALS['networkCalls']++;throw new RuntimeException('Unexpected upstream call.');}
class RetiredJson extends RuntimeException {public function __construct(public $data,public $status){parent::__construct('Simulated JSON exit.');}}
function wp_send_json_error($data,$status=200){throw new RetiredJson($data,$status);}
function eq($a,$b,$m){$GLOBALS['checks']++;if($a!==$b)throw new RuntimeException($m);}
require dirname(__DIR__).'/wp-content/mu-plugins/gas-station.php';
foreach(['wp_ajax_','wp_ajax_nopriv_']as$prefix)foreach(['nalkkul_gas_avg','nalkkul_gas_low10']as$action){
    $callback=$actions[$prefix.$action]??null;eq($callback,'nalkkul_gas_retired_response','Former handler closes');
    foreach([[],['nonce'=>'old','prodcd'=>'B027','area'=>'10'],['prodcd'=>[],'area'=>[]]]as$post){
        $_POST=$post;
        try{$callback();throw new RuntimeException('Expected JSON exit.');}catch(RetiredJson $r){
            eq($r->status,410,'Gone for anonymous/authenticated and stale/invalid requests');
            eq($r->data['code'],'service_retired','Stable status code');
            eq(array_keys($r->data),['code','message'],'No stations/prices/key payload');
        }
    }
}
eq($noCacheCalls,12,'Retired responses request no caching');
eq($networkCalls,0,'Zero upstream calls');
eq($shortcodes['nalkkul_gasstation']??null,'nalkkul_gas_retired_notice','Legacy embed registered');
eq(nalkkul_gas_retired_notice(),'<p role="status">주유소 가격 비교 서비스는 현재 제공하지 않습니다.</p>','Inert embed notice');
foreach(['nalkkul_gas_fetch_avg_all','nalkkul_gas_fetch_low10','nalkkul_gas_demo_avg_data','nalkkul_gas_demo_low10_data','nalkkul_gas_area_codes']as$f)eq(function_exists($f),false,'No active price/demo function');
foreach(['NALKKUL_GAS_API_AVG','NALKKUL_GAS_API_LOW10','NALKKUL_DATA_GO_KR_KEY','NALKKUL_OPINET_API_KEY']as$c)eq(defined($c),false,'No credentials/endpoints loaded');
$source=file_get_contents(dirname(__DIR__).'/wp-content/mu-plugins/gas-station.php');
foreach(['rand(','http://','https://','wp_remote_get(','get_transient(','<script','<form','wp_create_nonce(']as$s)eq(str_contains($source,$s),false,'No live UI/transport/cache');
echo json_encode(['checks'=>$checks,'scope'=>'Isolated withdrawal handlers/shortcode, NOT authentication or live provider certification','upstreamCalls'=>$networkCalls,'productionWrites'=>0]).PHP_EOL;
