<?php
/** wp eval-file tests/retirement-content.php — deployed content, read-only. */
if(!defined('WP_CLI')||!WP_CLI){http_response_code(404);exit;}
$checks=0;$assert=function($ok,$message)use(&$checks){++$checks;if(!$ok)WP_CLI::error($message);};
$p=get_post(415);$body=require dirname(__DIR__).'/content/pages/415-retirement-calculator.php';
$assert($p->post_content===$body,'Published body equality');
$assert($p->post_status==='publish'&&$p->post_title==='퇴직금 계산기'&&$p->post_name==='retirement-calculator','Title/URL/status retained');
$assert(get_post_meta(415,'_yoast_wpseo_meta-robots-noindex',true)==='1','Noindex retained');
$assert(($GLOBALS['shortcode_tags']['nalkkul_retirement_calc']??null)==='nalkkul_retirement_shortcode','Retirement callback override');
$html=do_shortcode('[nalkkul_retirement_calc]');$doc=new DOMDocument();$prior=libxml_use_internal_errors(true);$doc->loadHTML('<?xml encoding="UTF-8">'.$html,LIBXML_NONET);libxml_clear_errors();libxml_use_internal_errors($prior);$x=new DOMXPath($doc);
$assert($x->query('//input[@name]|//select[@name]')->length===0,'No native input serialization');
$assert($x->query('//button[@type="submit" and @disabled]')->length===1,'Disabled until JS bound');
$assert($x->query('//noscript')->length===1,'JS disabled explanation');
$assert($x->query('//*[@role="status" and @aria-live="polite"]')->length===1,'Accessible result status');
$assert($x->query('//input[@id="nk-retirement-ordinary" and @disabled]')->length===1,'Unknown wage not treated as zero');
$assert(wp_script_is('nalkkul-retirement-reference','enqueued')&&!wp_script_is('nalkkul-retirement-calc','enqueued'),'Only new retirement asset');
$assert(($GLOBALS['shortcode_tags']['nalkkul_salary_calc']??null)==='nalkkul_salary_shortcode'&&($GLOBALS['shortcode_tags']['nalkkul_loan_calc']??null)==='nalkkul_loan_shortcode','Other calculator overrides retained');
foreach(['<h1>','onclick=','5년 근속이면 500만','DC형이 유리','1년 이상 근무했다면 퇴직금을 받을 수 있습니다']as$old)$assert(!str_contains($html.$body,$old),'Legacy claim removed: '.$old);
foreach(['7,868,434원','8,876,712원','92일','15시간','통상임금','연간 총액 입력란이 아닙니다','월말 경계','DC형','퇴직소득세','가상 조건','2026-10-22','법정 한도 아님','전송·저장 기능','반올림 전 값','휴직','수급권']as$piece)$assert(str_contains($html.$body,$piece),'Disclosed: '.$piece);
$assert(hash('sha256',get_post_field('post_content',693))==='946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5','Protected693 unchanged');
foreach(['/sitemap-page/','/contact/']as$path){$page=get_page_by_path(trim($path,'/'));$assert($page&&$page->post_status==='publish'&&str_contains($body,'href="'.$path.'"'),'Related link target exists: '.$path);}
WP_CLI::success("$checks retirement content assertions passed; read-only.");
