<?php
/** wp eval-file tests/nutrition-content.php — read-only deployed source checks. */
if(!defined('WP_CLI')||!WP_CLI){http_response_code(404);exit;}
$checks=0;$assert=function($v,$m)use(&$checks){$checks++;if(!$v)WP_CLI::error($m);};$p=get_post(658);$body=require dirname(__DIR__).'/content/pages/658-nutrition.php';
$assert($p->post_content===$body,'Published body equals versioned source');$assert($p->post_title==='식품 영양정보 검색'&&$p->post_name==='nutrition'&&$p->post_status==='publish','Title/URL/publish retained');$assert(get_post_meta(658,'_yoast_wpseo_meta-robots-noindex',true)==='1','Noindex retained');
$html=do_shortcode('[nalkkul_nutrition]');$doc=new DOMDocument();$old=libxml_use_internal_errors(true);$doc->loadHTML('<?xml encoding="UTF-8">'.$html,LIBXML_NONET);libxml_clear_errors();libxml_use_internal_errors($old);$x=new DOMXPath($doc);
$assert($x->query('//input[@name]')->length===0,'No native quantity/search serialization');$assert($x->query('//button[@type="submit" and @disabled]')->length===1,'Disabled until ready');$assert($x->query('//noscript//a')->length===1,'JS-off official alternative');$assert($x->query('//*[@role="status" and @aria-live="polite"]')->length===1,'Accessible feedback');$assert($x->query('//h1')->length===0,'No widget H1');
$assert(wp_script_is('nalkkul-nutrition-v3','enqueued')&&!wp_script_is('nalkkul-nutrition-script','enqueued'),'Only local versioned asset');$assert(!function_exists('nalkkul_nutrition_builtin_db')&&!function_exists('nalkkul_nutrition_daily_values'),'No unverified fallback/recommendation');
foreach(['AMT_NUM6','AMT_NUM3','AMT_NUM4','AMT_NUM13','AMT_NUM23']as$field)$assert(in_array($field,array_column(nalkkul_nutrition_fields(),0),true),'Official mapping '.$field);
foreach(['onclick=','<h1>']as$old)$assert(!str_contains($html.$body,$old),'No legacy/injected heading/handler');
foreach(['20건','100mL','g와 mL','큰 정수 분수','0으로 채우지','523.5mg','개인별','미확인','소수 둘째','3,600초','2026-10-22','sessionStorage','현재 화면','API 오류','가상']as$text)$assert(str_contains($body.$html,$text),'Supported scope explained: '.$text);
$privacy=get_post_field('post_content',297);$assert(str_contains($privacy,'<strong>식품 영양정보</strong>')&&str_contains($privacy,'섭취량·선택 목록은 현재 화면 메모리'),'Nutrition processing disclosure aligned');
foreach(['/sitemap-page/','/contact/','/개인정보처리방침/']as$path){$target=get_page_by_path(trim($path,'/'));$assert($target&&$target->post_status==='publish'&&str_contains($body,'href="'.$path.'"'),'Internal target published: '.$path);}
$assert(hash('sha256',get_post_field('post_content',693))==='946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5','Protected693 unchanged');
WP_CLI::success("$checks nutrition content assertions passed; no DB/API writes.");
