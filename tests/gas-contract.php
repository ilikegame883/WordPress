<?php
/** Offline synthetic XML only. No WordPress/config, credentials, HTTP, cache or DB. */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('ABSPATH', '/isolated-gas-contract/');
require dirname(__DIR__).'/wp-content/mu-plugins/includes/gas-contract.php';
use Nalkkul\Gas\Contract as C;
use Nalkkul\Gas\ContractError;

$checks = 0;
function eq($actual, $expected, $label) {
    $GLOBALS['checks']++;
    if ($actual !== $expected) throw new RuntimeException($label.': '.json_encode($actual, JSON_UNESCAPED_UNICODE));
}
function rejects($fn, $label) {
    try { $fn(); } catch (ContractError $e) {
        eq($e->getMessage(), '유가 응답의 형식·값·조회 조건을 확인하지 못했습니다.', $label.' safe fixed error');
        return;
    }
    throw new RuntimeException('Expected contract rejection: '.$label);
}
function xml($rows) {
    $body = '<?xml version="1.0" encoding="UTF-8"?><RESULT>';
    foreach ($rows as $row) {
        $body .= '<OIL>';
        foreach ($row as $key => $value) $body .= '<'.$key.'>'.htmlspecialchars($value, ENT_XML1, 'UTF-8').'</'.$key.'>';
        $body .= '</OIL>';
    }
    return $body.'</RESULT>';
}
function station($overrides = []) {
    return array_replace(['UNI_ID'=>'SYNTHETIC1','OS_NM'=>'합성 시험 시설 — 방문 정보 아님','PRICE'=>'1600.25',
        'POLL_DIV_CD'=>'SYNTHETIC','NEW_ADR'=>'합성 시험 주소'], $overrides);
}
$now = (new DateTimeImmutable('2026-10-23 20:00:00', new DateTimeZone('Asia/Seoul')))->getTimestamp();
$regionRows = [['AREA_CD'=>'01','AREA_NM'=>'시험 서울'],['AREA_CD'=>'10','AREA_NM'=>'시험 부산'],
    ['AREA_CD'=>'14','AREA_NM'=>'시험 대구'],['AREA_CD'=>'19','AREA_NM'=>'시험 세종'],['AREA_CD'=>'20','AREA_NM'=>'시험 통합지역']];
$regions = C::regions(C::xml(200, xml($regionRows)));
eq(array_column($regions, 'code'), ['01','10','14','19','20'], 'String IDs including >=10 preserved');
eq(C::query('B027', '10', '10', $regions), ['product'=>'B027','area'=>'10','limit'=>10], 'Busan does not become Seoul');
eq(C::query('D047', '14', 20, $regions)['area'], '14', 'Uses source-provided mapping not old app constant');
eq(C::query('B034', '', 1, $regions)['area'], '', 'Explicit national scope');
foreach (['B027','D047','B034'] as $product) foreach ($regions as $r) foreach ([1,10,20,'1','10','20'] as $limit)
    eq(C::query($product, $r['code'], $limit, $regions), ['product'=>$product,'area'=>$r['code'],'limit'=>(int)$limit], 'Supported combinations');
foreach (['K015','K105','C004','b027',' B027','',[],null,1] as $p) rejects(fn()=>C::query($p,'10',10,$regions),'Unsupported product');
foreach (['00','1','010','12',10,[],null,'10 ','%31%30'] as $a) rejects(fn()=>C::query('B027',$a,10,$regions),'Invalid/unknown area');
foreach ([0,21,-1,1.5,true,null,[],'01','1.0','1e1','10 ','-1','21'] as $n) rejects(fn()=>C::query('B027','10',$n,$regions),'Invalid result limit');
foreach ([[],[$regionRows[0],$regionRows[0]],[['AREA_CD'=>10,'AREA_NM'=>'시험']],
    [['AREA_CD'=>'00','AREA_NM'=>'시험']],[['AREA_CD'=>'10','AREA_NM'=>'']],
    [['AREA_CD'=>'10','AREA_NM'=>[]]],[['AREA_CD'=>'10','AREA_NM'=>'<script>시험</script>']],
    [['AREA_CD'=>'10','AREA_NM'=>"시험\n지역"]],['x'=>$regionRows[0]]] as $r) rejects(fn()=>C::regions($r),'Region contract');

foreach ([['1600.25',160025],['1600.2',160020],['1600',160000],[1600,160000],['0.01',1],['999999.99',99999999]] as [$v,$expected]) eq(C::price($v),$expected,'Exact hundredths');
foreach ([null,'','0','0.00',0,1600.25,-1,'-1','1e3','1,600','1600.001',' 1600','1600 ','01600','+1600',[],true,INF,NAN,'1000000'] as $v) eq(C::price($v),null,'Unknown/invalid price not zero');
// Independent arithmetic oracle for integer/fractional hundredths, not source prices.
for ($whole=1;$whole<=15;$whole++) for ($fraction=0;$fraction<=99;$fraction+=7)
    eq(C::price($whole.'.'.sprintf('%02d',$fraction)), $whole*100+$fraction,'Independent decimal oracle');

$avg = ['PRODCD'=>'B027','PRICE'=>'1600.25','DIFF'=>'-0.02','TRADE_DT'=>'20261023'];
$national = C::national(C::xml(200,xml([$avg,array_replace($avg,['PRODCD'=>'D047'])])),'B027',$now);
eq([$national['scope'],$national['priceHundredths'],$national['changeHundredths'],$national['sourceDate'],$national['sourceTime'],$national['receivedAt']],
    ['national',160025,-2,'2026-10-23',null,$now],'National statistic and source date separate from receipt');
foreach (['+0.01'=>1,'0'=>0,'-0.00'=>0,'12.3'=>1230] as $diff=>$expected)
    eq(C::national([array_replace($avg,['DIFF'=>(string)$diff])],'B027',$now)['changeHundredths'],$expected,'Signed changes');
$noChange=$avg;unset($noChange['DIFF']);eq(C::national([$noChange],'B027',$now)['changeHundredths'],null,'Missing change remains unknown');
foreach (['20260230','20261024','20261301','20261023000000','00000000','00000101','bad',null,[]] as $date)
    rejects(fn()=>C::national([array_replace($avg,['TRADE_DT'=>$date])],'B027',$now),'Invalid/future trade date');
foreach (['0','',null,'1e3',-1] as $p) rejects(fn()=>C::national([array_replace($avg,['PRICE'=>$p])],'B027',$now),'Bad national price');
foreach (['oops','1e2','1.001',[],true] as $d) rejects(fn()=>C::national([array_replace($avg,['DIFF'=>$d])],'B027',$now),'Bad change');
rejects(fn()=>C::national([$avg,$avg],'B027',$now),'Duplicate selected product');
rejects(fn()=>C::national([],'B027',$now),'No national quote not a free quote');
rejects(fn()=>C::national([$avg],'D047',$now),'Wrong selected product');
rejects(fn()=>C::national([$avg],'B027',0),'Invalid receipt');
eq(C::national([array_replace($avg,['TRADE_DT'=>'20261022'])],'B027',$now)['sourceDate'],'2026-10-22','Old source date not renewed by receipt');

$all=C::query('B027','',10,$regions);$busan=C::query('B027','10',10,$regions);
$area=['SIDOCD'=>'10','SIDONM'=>'시험 부산','PRODCD'=>'B027','PRICE'=>'1600.25','DIFF'=>'0'];
$partial=C::regional([$area],$all,$regions,$now);
eq([$partial['complete'],$partial['expectedCount'],$partial['returnedCount']],[false,5,1],'Partial region coverage explicit');
eq(array_key_exists('nationalAverage',$partial),false,'No invented national aggregate');
eq([$partial['sourceDate'],$partial['sourceTime']],[null,null],'No invented measurement date/time');
eq(C::regional([$area],$busan,$regions,$now)['complete'],true,'One requested region complete for that scope');
$empty=C::regional([],$all,$regions,$now);
eq([$empty['items'],$empty['complete'],$empty['returnedCount']],[[],false,0],'Explicit empty response no fabricated rows');
$completeRows=[];foreach($regions as$r)$completeRows[]=array_replace($area,['SIDOCD'=>$r['code'],'SIDONM'=>$r['name']]);
eq(C::regional($completeRows,$all,$regions,$now)['complete'],true,'Complete defined source set');
foreach ([['SIDOCD'=>10],['SIDOCD'=>'01'],['SIDONM'=>'시험 서울'],['PRODCD'=>'D047'],['PRICE'=>null],['PRICE'=>'0']] as $change)
    rejects(fn()=>C::regional([array_replace($area,$change)],$busan,$regions,$now),'Region/product/price mismatch');
rejects(fn()=>C::regional([$area,$area],$all,$regions,$now),'Duplicate region');
rejects(fn()=>C::regional([$area],['product'=>'B027','area'=>10,'limit'=>10],$regions,$now),'Tampered query');

$low=C::lowest([station(['UNI_ID'=>'TEST_B','PRICE'=>'1600.26']),station(['UNI_ID'=>'TEST_A']),station(['UNI_ID'=>'TEST_C'])],$busan,$regions,$now);
eq(array_column($low['items'],'id'),['TEST_A','TEST_C','TEST_B'],'Exact price ordering with deterministic ties');
eq([$low['totalStations'],$low['stationRegionVerification'],$low['sourceTime'],$low['sourceDate']],[null,'query-only',null,null],'No completeness/independent-location/update-time invention');
eq(C::lowest([],$busan,$regions,$now)['items'],[],'Empty lowest remains empty');
eq(C::lowest([station(['NEW_ADR'=>'','VAN_ADR'=>'합성 지번'])],$busan,$regions,$now)['items'][0]['address'],'합성 지번','Land address fallback');
$unknown=station();unset($unknown['NEW_ADR'],$unknown['POLL_DIV_CD']);
eq([C::lowest([$unknown],$busan,$regions,$now)['items'][0]['address'],C::lowest([$unknown],$busan,$regions,$now)['items'][0]['brandCode']],[null,null],'Missing address/brand not made up');
$alias=station(['POLL_DIV_CO'=>'SYNTHETIC']);eq(C::lowest([$alias],$busan,$regions,$now)['items'][0]['brandCode'],'SYNTHETIC','Matching documented/example brand alias');
foreach ([['UNI_ID'=>null],['UNI_ID'=>[]],['UNI_ID'=>'../x'],['OS_NM'=>''],['OS_NM'=>'<img src=x>'],['PRICE'=>null],['PRICE'=>'0'],['PRICE'=>'-1'],
    ['PRICE'=>'1e3'],['NEW_ADR'=>[]],['POLL_DIV_CO'=>'CONFLICT'],['PRODCD'=>'D047']] as $change)
    rejects(fn()=>C::lowest([station($change)],$busan,$regions,$now),'Bad station/price/condition');
$noPrice=station();unset($noPrice['PRICE']);rejects(fn()=>C::lowest([$noPrice],$busan,$regions,$now),'Missing price');
rejects(fn()=>C::lowest([station(),station()],$busan,$regions,$now),'Duplicate station');
rejects(fn()=>C::lowest([station(),station(['UNI_ID'=>'TWO'])],C::query('B027','10',1,$regions),$regions,$now),'Response exceeds requested limit');

foreach ([301,302,400,401,403,429,500,503] as $s) rejects(fn()=>C::xml($s,xml([station()])), 'HTTP non200 even plausible body');
foreach (['','not xml','{"RESULT":{"OIL":[]}}','<html/>','<RESULT><CODE>30</CODE></RESULT>',
    '<RESULT><ERROR>secret-key-must-not-leak</ERROR></RESULT>','<RESULT><OIL><PRICE>1</PRICE><PRICE>2</PRICE></OIL></RESULT>',
    '<RESULT><OIL><PRICE><nested>1</nested></PRICE></OIL></RESULT>','<RESULT><OIL/></RESULT>',
    '<RESULT xmlns="urn:test"/>','<RESULT><OIL a="1"><PRICE>1</PRICE></OIL></RESULT>',
    '<RESULT><OIL><PRICE a="1">1</PRICE></OIL></RESULT>','<RESULT>not whitespace</RESULT>',
    '<!DOCTYPE RESULT [<!ENTITY x SYSTEM "file:///nonexistent-test-only">]><RESULT><OIL><PRICE>&x;</PRICE></OIL></RESULT>',
    '<!DOCTYPE RESULT SYSTEM "https://invalid.example/test-only"><RESULT/>',
    mb_convert_encoding('<?xml version="1.0" encoding="UTF-16"?><!DOCTYPE RESULT [<!ENTITY x "1">]><RESULT><OIL><PRICE>&x;</PRICE></OIL></RESULT>', 'UTF-16','UTF-8'),
    '<RESULT><OIL xmlns="urn:test"><PRICE>1</PRICE></OIL></RESULT>',
    '<RESULT><OIL><PRICE xmlns="urn:test">1</PRICE></OIL></RESULT>',str_repeat('x',1048577)] as $i=>$bad)
    rejects(fn()=>C::xml(200,$bad),'Malformed/error/DTD/entity/oversized XML case '.$i);
eq(C::xml(200,'<RESULT/>'),[],'Structurally explicit empty XML');
eq(C::xml(200,'<RESULT><OIL><OS_NM><![CDATA[합성 & 시험]]></OS_NM></OIL></RESULT>'),[['OS_NM'=>'합성 & 시험']],'Literal CDATA text');
foreach ([$all,$busan] as $q) {
    rejects(fn()=>C::lowest(['key'=>station()],$q,$regions,$now),'Associative row collection');
    rejects(fn()=>C::regional([null],$q,$regions,$now),'Non-row element');
}
$source=file_get_contents(dirname(__DIR__).'/wp-content/mu-plugins/gas-station.php');
eq(str_contains($source,'gas-contract.php'),false,'Offline module not linked into public plugin');
eq(str_contains($source,'Nalkkul\\Gas'),false,'Offline class not referenced by public plugin');
eq(function_exists('get_option'),false,'WordPress/config not loaded');
echo json_encode(['checks'=>$checks,'mode'=>'Offline synthetic contract preparation, NOT live service or deployed-tool acceptance',
    'providerRequests'=>0,'wordpressLoaded'=>false,'productionWrites'=>0,'offlineModuleConnected'=>false],JSON_UNESCAPED_SLASHES).PHP_EOL;
