<?php
/** wp eval-file tests/exchange-reference-content.php; no source request/intentional database writes. */
if(!defined('WP_CLI')||!WP_CLI){http_response_code(404);exit;}
$checks=0;$ok=static function($v,$m)use(&$checks){$checks++;if(!$v){WP_CLI::error($m);}};
$body=require dirname(__DIR__).'/content/pages/538-exchange.php';$p=get_post(538);$base=WP_CONTENT_DIR.'/plugins/thisgun-tools/';
$xml=simplexml_load_file(WP_CONTENT_DIR.'/ai-backups/exchange-538-before-20261025.xml',SimpleXMLElement::class,LIBXML_NONET);$item=$xml->channel->item;
$ok(count($xml->channel->item)===1&&(int)$item->children('http://wordpress.org/export/1.2/')->post_id===538,'One original538 preserved');
$ok(hash('sha256',(string)$item->children('http://purl.org/rss/1.0/modules/content/')->encoded)==='eb266d3cb6b456bdc5e4c65085032408a548c2348e2e599918883654a6136880','Entire original body retained');
$ok($p->post_content===$body,'Published matches reviewed body');$ok($p->post_title==='환율 계산기'&&$p->post_name==='exchange-calculator'&&$p->post_status==='publish'&&get_post_meta(538,'_yoast_wpseo_meta-robots-noindex',true)==='1','Original identity/visibility/noindex retained');
$ok(get_post_meta(538,'_yoast_wpseo_metadesc',true)==='ECB의 같은 기준일 EUR 자료로 8개 통화를 참고 환산합니다. 기준일·서버 수신 시각·캐시·계산식을 표시하며 실시간 시세나 실제 환전 견적은 제공하지 않습니다.','Honest description');
$ok(get_post_status(804)==='publish'&&get_post_meta(804,'_menu_item_url',true)==='https://nalkkul.com/exchange-calculator/','Menu unchanged');
$ok(substr_count($body,'[nalkkul_exchange]')===1&&shortcode_exists('nalkkul_exchange'),'Original shortcode exactly once');
foreach(array('8개 통화','실시간 시세','VND·TWD는 지원하지 않으며','7일은 이 도구의 사용 제한','실제 환전 견적은 아닙니다','서버 수신','1엔 단위','입력 금액 ÷ 입력 통화 기준값 × 변환 통화 기준값','전송·저장하지 않습니다','최대 5분','수신 자료가 1시간을 넘으면') as $s){$ok(str_contains($body,$s),'Current supported scope '.$s);}
foreach(array('실시간 환율로 외화 변환','약 900~1,000원','1.5~1.75%','50~90%','출국 전 50~70%','약 0.2~0.3%') as $s){$ok(!str_contains($body,$s),'Unsupported timeless number/advice removed '.$s);}
$js=file_get_contents(WPMU_PLUGIN_DIR.'/assets/exchange-reference.js');$runtime=file_get_contents(WPMU_PLUGIN_DIR.'/exchange-reference.php');$html=do_shortcode('[nalkkul_exchange]');
$ok(!str_contains($body,'<h1')&&!str_contains($html,'<h1'),'No duplicate H1');
foreach(array('USD: 1350','JPY: 9','VND: 0.055','parseKoreanNumber','window.calcExchange') as $s){$ok(!str_contains($js,$s),'Old unsourced model/global handler removed '.$s);}
foreach(array('Europe/Berlin','LIBXML_NONET','<!DOCTYPE|<!ENTITY','received_at','source_state','limit_response_size','redirection','X-Accel-Expires: 0') as $s){$ok(str_contains($runtime,$s),'Source/age/transport contract '.$s);}
$ok(hash_file('sha256',$base.'thisgun-tools.php')==='244f2a2cecc698841d3b099e56f8361539e22056635f3ac731ff5c568837b5db','Legacy plugin file unchanged; other calculator enqueue/registration retained');
$ok(hash_file('sha256',$base.'templates/exchange-calc.php')==='076a1f8ac02df29d088de734debd863360386b04c54cffb00ba6e298753fe059'&&hash_file('sha256',$base.'assets/exchange-calc.js')==='113de56d6eed118e0ba228d7175394b4a176c62aa111701c7c3ef493ae304155','Legacy exchange source preserved, not loaded by current shortcode');
$ok(($GLOBALS['shortcode_tags']['nalkkul_exchange']??null)==='nalkkul_ecb_shortcode','Only exchange shortcode overridden');
foreach(array('tools-plugin-before-exchange-538-20261025.txt'=>'244f2a2cecc698841d3b099e56f8361539e22056635f3ac731ff5c568837b5db','exchange-template-before-538-20261025.txt'=>'076a1f8ac02df29d088de734debd863360386b04c54cffb00ba6e298753fe059','exchange-script-before-538-20261025.txt'=>'113de56d6eed118e0ba228d7175394b4a176c62aa111701c7c3ef493ae304155') as $file=>$sha){$ok(hash_file('sha256',WP_CONTENT_DIR.'/ai-backups/'.$file)===$sha,'Complete original code retained '.$file);}
$twice=do_shortcode('[nalkkul_exchange][nalkkul_exchange]');preg_match_all('/id="(nalkkul-exchange-\d+)"/',$twice,$m);$ok(count($m[1])===2&&count(array_unique($m[1]))===2,'Multiple instances have unique IDs');
foreach(array(693=>'946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5',671=>'69247953ccdb5d282453f6bc6e1d1f003fcfdb007a8ebff7263b71bf9b48fc10',770=>'cf2403b37a142ebc458e14f10427363a6dc0bc18b51538cb0faa4bd6002b5c94') as $id=>$sha){$ok(hash('sha256',get_post_field('post_content',$id))===$sha,'Protected/prior body preserved '.$id);}
WP_CLI::success("$checks exchange content checks; no source request/intentional writes. Not publisher, transaction-price or AdSense certification.");
