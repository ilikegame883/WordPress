<?php
/** wp eval-file tests/loan-content.php — read-only deployed content/shortcode checks. */
if(!defined('WP_CLI')||!WP_CLI){http_response_code(404);exit;}
$checks=0;$assert=function($ok,$message)use(&$checks){++$checks;if(!$ok)WP_CLI::error($message);};
$p=get_post(414);$body=require dirname(__DIR__).'/content/pages/414-loan-calculator.php';
$assert($p->post_content===$body,'Published body matches reviewed source');
$assert($p->post_status==='publish'&&$p->post_title==='대출 이자 계산기','Title/status retained');
$assert($p->post_name==='loan-calculator'&&get_post_meta(414,'_yoast_wpseo_meta-robots-noindex',true)==='1','URL/noindex retained');
$assert(($GLOBALS['shortcode_tags']['nalkkul_loan_calc']??null)==='nalkkul_loan_shortcode','Only loan callback overridden');
$html=do_shortcode('[nalkkul_loan_calc]');$doc=new DOMDocument();$prior=libxml_use_internal_errors(true);$doc->loadHTML('<?xml encoding="UTF-8">'.$html,LIBXML_NONET);libxml_clear_errors();libxml_use_internal_errors($prior);$x=new DOMXPath($doc);
$assert($x->query('//input[@name]|//select[@name]')->length===0,'No native serialization');
$assert($x->query('//button[@type="submit" and @disabled]')->length===1,'Disabled until handler ready');
$assert($x->query('//noscript')->length===1,'JS-disabled explanation');
$assert($x->query('//select[@id="nk-loan-unit"]/option')->length===2,'Months/years explicit');
$assert($x->query('//select[@id="nk-loan-method"]/option')->length===3,'Three supported methods');
$assert($x->query('//*[@role="status" and @aria-live="polite"]')->length===1,'Accessible feedback');
$assert(wp_script_is('nalkkul-loan-projection','enqueued')&&!wp_script_is('nalkkul-loan-calc','enqueued'),'New versioned script only');
$assert(($GLOBALS['shortcode_tags']['nalkkul_salary_calc']??null)==='nalkkul_salary_shortcode','Salary override preserved');
foreach(['원 단위 반올림','600개월','마지막 회차','79,423원','78,000원','144,000원','1~50년','법정 한도','일할 계산','DSR·스트레스 DSR','큰 정수','같은 원금','확인 경로']as$piece)$assert(str_contains($body.$html,$piece),'Scope/model disclosed: '.$piece);
foreach(['<h1>','수도권은 DSR 40%','현재 1단계','1.2~1.5%','0.3~0.5%p','거절당해도 불이익은 전혀','onclick=']as$old)$assert(!str_contains($body.$html,$old),'Unsupported/legacy claim removed');
$assert(hash('sha256',get_post_field('post_content',693))==='946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5','Protected dashboard unchanged');
WP_CLI::success("$checks assertions passed; no API or database writes.");
