<?php
/** wp eval-file tests/whois-content.php; no provider query/intentional DB writes. */
if(!defined('WP_CLI')||!WP_CLI){http_response_code(404);exit;}
$checks=0;$ok=static function($v,$m)use(&$checks){$checks++;if(!$v){WP_CLI::error($m);}};
$body=require dirname(__DIR__).'/content/pages/671-whois.php';$p=get_post(671);
$xml=simplexml_load_file(WP_CONTENT_DIR.'/ai-backups/whois-671-before-20261025.xml',SimpleXMLElement::class,LIBXML_NONET);$item=$xml->channel->item;
$ok(count($xml->channel->item)===1&&(int)$item->children('http://wordpress.org/export/1.2/')->post_id===671,'One original671');
$ok(hash('sha256',(string)$item->children('http://purl.org/rss/1.0/modules/content/')->encoded)==='79d2d9984f4f9d6aa2d0e3d30b88ed0c20d59756d2f65b9730aa7def4461d0b7','Original671 body retained');
$ok(hash_file('sha256',WP_CONTENT_DIR.'/ai-backups/whois-lookup-before-20261025.txt')==='aba079c2f9dc7a7b686be83c3749aaafd126d9c8784d26d57156c220df0f9b76','Complete original runtime retained');
$ok($p->post_content===$body,'Versioned body published');
$ok($p->post_title==='도메인/IP 조회'&&$p->post_name==='whois'&&$p->post_status==='publish'&&get_post_meta(671,'_yoast_wpseo_meta-robots-noindex',true)==='1','Identity/visibility/noindex retained');
$ok(get_post_status(835)==='publish'&&get_post_meta(835,'_menu_item_url',true)==='https://nalkkul.com/whois/','Menu retained');
$ok(get_post_meta(671,'_yoast_wpseo_metadesc',true)==='.kr·.한국 도메인의 등록기관·네임서버와 공인 IPv4 할당기관 정보를 조회합니다. 수신 시각·캐시·지원 범위를 표시하며 소유자 신원·위치·안전성은 판단하지 않습니다.','Current supported description');
foreach(array('한 화면에서','현재 A·AAAA 응답은 조회하지 않습니다','개인 도메인의 소유자를 확인한 사례나 실제 이용자의 후기는 아닙니다','도메인 구매 가능 여부','최대 1시간 캐시','새 요청 횟수에 포함하지 않습니다','최대 20회','서버 수신','새 캐시에는','이전 형식 캐시는 읽지 않고','자동 조회하지 않습니다','9999','출처 시각이 없는 이전 형식') as $s){$ok(str_contains($body,$s),'Explicit supported scope '.$s);}
$ok(substr_count($body,'[nalkkul_whois]')===1&&shortcode_exists('nalkkul_whois'),'Single retained working tool');
$source=file_get_contents(WPMU_PLUGIN_DIR.'/whois-lookup.php');$js=file_get_contents(WPMU_PLUGIN_DIR.'/assets/whois.js');$html=do_shortcode('[nalkkul_whois]');
foreach(array('get_error_message() )','api.ipify.org','calcDday','|| \'unsigned\'','등록자</div>','adminEmail') as $s){$ok(!str_contains($js.$html,$s),'No unnecessary contact/my-IP/expiry/default path '.$s);}
foreach(array('received_at','source_state','agency','nameServers',"array('ISP','PI','user')",'limit_response_size','redirection','rawurlencode($api_key)','nalkkul_whois_v2_','X-Accel-Expires: 0') as $s){$ok(str_contains($source,$s),'Actual checked data contract '.$s);}
foreach(array('AbortController','seq!==sequence','output.replaceChildren()','input.addEventListener(\'input\',clear)','textContent','aria-live="polite"','noscript') as $s){$ok(str_contains($js.$html,$s),'Safe/accessible current UI '.$s);}
$twice=do_shortcode('[nalkkul_whois][nalkkul_whois]');preg_match_all('/id="(nalkkul-whois-\d+)"/',$twice,$m);$ok(count($m[1])===2&&count(array_unique($m[1]))===2,'Multiple tool instances have unique IDs');
foreach(array(693=>'946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5',770=>'cf2403b37a142ebc458e14f10427363a6dc0bc18b51538cb0faa4bd6002b5c94',774=>'b594e32cb3dc5a1f3934ab1fc221bf8ccbf9b2d920347a1f56ef483267f3849d') as $id=>$sha){$ok(hash('sha256',get_post_field('post_content',$id))===$sha,'Protected/prior body unchanged '.$id);}
WP_CLI::success("$checks WHOIS content contracts; no provider query/intentional DB writes. Not human publisher or AdSense certification.");
