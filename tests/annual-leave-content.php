<?php
/** wp eval-file tests/annual-leave-content.php — read-only deployment checks. */
if(!defined('WP_CLI')||!WP_CLI){http_response_code(404);exit;}
$checks=0;$assert=function($ok,$message)use(&$checks){++$checks;if(!$ok)WP_CLI::error($message);};
$p=get_post(539);$body=require dirname(__DIR__).'/content/pages/539-annual-leave-calculator.php';
$assert($p->post_content===$body,'Deployed body equals versioned source');
$assert($p->post_title==='연차 계산기'&&$p->post_name==='annual-leave-calculator'&&$p->post_status==='publish','Title/URL/publish retained');
$assert(get_post_meta(539,'_yoast_wpseo_meta-robots-noindex',true)==='1','Noindex retained');
$assert(($GLOBALS['shortcode_tags']['nalkkul_annual_leave']??null)==='nalkkul_annual_leave_shortcode','Annual-only callback override');
$html=do_shortcode('[nalkkul_annual_leave]');$doc=new DOMDocument();$old=libxml_use_internal_errors(true);$doc->loadHTML('<?xml encoding="UTF-8">'.$html,LIBXML_NONET);libxml_clear_errors();libxml_use_internal_errors($old);$x=new DOMXPath($doc);
$assert($x->query('//input[@name]|//select[@name]')->length===0,'No native input serialization');
$assert($x->query('//button[@type="submit" and @disabled]')->length===1,'Disabled until handler ready');
$assert($x->query('//noscript')->length===1,'No JS explanation');
$assert($x->query('//*[@role="status" and @aria-live="polite"]')->length===1,'Accessible status');
$assert($x->query('//input[@id="nk-leave-asof"]')->item(0)->getAttribute('value')===wp_date('Y-m-d',null,new DateTimeZone('Asia/Seoul')),'Default reference date KST');
$assert(wp_script_is('nalkkul-annual-leave-reference','enqueued')&&!wp_script_is('nalkkul-annual-leave-calc','enqueued'),'New asset only');
foreach(['salary_calc'=>'nalkkul_salary_shortcode','loan_calc'=>'nalkkul_loan_shortcode','retirement_calc'=>'nalkkul_retirement_shortcode']as$tag=>$cb)$assert(($GLOBALS['shortcode_tags']['nalkkul_'.$tag]??null)===$cb,'Other calculator callback retained');
foreach(['<h1>','onclick=','사용한 만큼 차감됩니다','반드시 지급해야','3년차 16일','&divide; 209시간']as$old)$assert(!str_contains($body.$html,$old),'Obsolete/unsupported copy removed');
foreach(['상시 근로자 5인 이상','주 40시간','80%','첫해 사용 일수','현재 부여분','2.5일','12.5일','만 3년','26일','퇴직 정산','단시간','출근 간주','2월 29일','2026-10-22','서버 전송·저장 기능']as$piece)$assert(str_contains($body.$html,$piece),'Scope/method disclosed: '.$piece);
foreach(['/sitemap-page/','/contact/']as$path){$page=get_page_by_path(trim($path,'/'));$assert($page&&$page->post_status==='publish'&&str_contains($body,'href="'.$path.'"'),'Related target exists: '.$path);}
$assert(hash('sha256',get_post_field('post_content',693))==='946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5','Protected693 unchanged');
WP_CLI::success("$checks annual-leave content assertions passed; read-only.");
