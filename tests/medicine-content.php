<?php
/** wp eval-file tests/medicine-content.php — read-only content/deployment checks. */
if(!defined('WP_CLI')||!WP_CLI){http_response_code(404);exit;}
$checks=0;$assert=function($ok,$message)use(&$checks){++$checks;if(!$ok)WP_CLI::error($message);};
$p=get_post(683);$body=require dirname(__DIR__).'/content/pages/683-medicine.php';
$assert($p->post_content===$body,'Deployed683 matches source');
$assert($p->post_status==='publish'&&$p->post_name==='medicine'&&$p->post_title==='의약품 정보 검색','Title/URL/status retained');
$assert(get_post_meta(683,'_yoast_wpseo_meta-robots-noindex',true)==='1','Noindex retained');
$assert(str_starts_with(NALKKUL_MEDICINE_API,'https://'),'HTTPS transport');
$html=do_shortcode('[nalkkul_medicine]');$doc=new DOMDocument();$old=libxml_use_internal_errors(true);$doc->loadHTML('<?xml encoding="UTF-8">'.$html,LIBXML_NONET);libxml_clear_errors();libxml_use_internal_errors($old);$x=new DOMXPath($doc);
$assert($x->query('//input[@name]')->length===0,'No native form serialization');
$assert($x->query('//button[@type="submit" and @disabled]')->length===1,'Submit disabled until handler ready');
$assert($x->query('//noscript//a')->length===1,'No JS direct official alternative');
$assert($x->query('//*[@role="status" and @aria-live="polite"]')->length===1,'Accessible feedback');
$assert(wp_script_is('nalkkul-medicine-v2','enqueued'),'Local versioned asset');
$assert(!function_exists('nalkkul_medicine_inline_assets'),'Old inline handlers removed');
foreach(['일반의약품(OTC)과 전문의약품(ETC) 구분이 표시됩니다','서비스 준비 중','onclick=','<h1>']as$old)$assert(!str_contains($body.$html,$old),'Unsupported/legacy claim removed');
foreach(['품목기준코드','공급실적','일반의약품','8개','3,600초','수신 시각','회수','DUR','전문/일반','입력하지 마세요','2026-10-22','가상','서버 캐시','개인정보']as$piece)$assert(str_contains($body.$html,$piece),'Truthful scope: '.$piece);
$privacy=get_post_field('post_content',297);$assert(str_contains($privacy,'<strong>의약품 검색</strong>')&&str_contains($privacy,'첫 허용 요청부터 최대 1시간'),'Privacy transmission/cache/counter alignment');
$assert(get_post(297)->post_status==='publish'&&get_post_meta(297,'_yoast_wpseo_meta-robots-noindex',true)!=='1','Privacy public/index setting retained');
foreach(['/pharmacy/','/sitemap-page/','/contact/','/개인정보처리방침/']as$path){$target=get_page_by_path(trim($path,'/'));$assert($target&&$target->post_status==='publish'&&str_contains($body,'href="'.$path.'"'),'Useful link exists: '.$path);}
$assert(hash('sha256',get_post_field('post_content',693))==='946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5','Protected693 untouched');
WP_CLI::success("$checks medicine content assertions passed; no API/DB writes.");
