<?php
/** wp eval-file tests/salary-content.php; read-only content/shortcode contract. */
if(!defined('WP_CLI')||!WP_CLI){http_response_code(404);exit;}
$checks=0;$assert=function($ok,$message)use(&$checks){++$checks;if(!$ok)WP_CLI::error($message);};
$p=get_post(413);$body=require dirname(__DIR__).'/content/pages/413-salary-calculator.php';
$assert($p->post_content===$body,'Published body matches versioned source');
$assert($p->post_status==='publish'&&$p->post_title==='연봉 실수령액 계산기','Published status/title preserved');
$assert($p->post_name==='salary-calculator','URL unchanged');
$assert(get_post_meta(413,'_yoast_wpseo_meta-robots-noindex',true)==='1','Noindex retained');
$assert(($GLOBALS['shortcode_tags']['nalkkul_salary_calc']??null)==='nalkkul_salary_shortcode','Only salary callback replaced after legacy plugin registration');
$html=do_shortcode('[nalkkul_salary_calc]');$doc=new DOMDocument();$prior=libxml_use_internal_errors(true);$doc->loadHTML('<?xml encoding="UTF-8">'.$html,LIBXML_NONET);libxml_clear_errors();libxml_use_internal_errors($prior);$xpath=new DOMXPath($doc);
$assert($xpath->query('//input[@name]|//select[@name]')->length===0,'No native input serialization');
$assert($xpath->query('//button[@type="submit" and @disabled]')->length===1,'Button disabled until JS handler ready');
$assert($xpath->query('//noscript')->length===1,'JS-disabled explanation');
$assert($xpath->query('//select[@id="nk-salary-month"]/option')->length===12,'2026 monthly choices');
$assert($xpath->query('//select[@id="nk-salary-family"]/option')->length===11,'Family scope explicit');
$assert($xpath->query('//fieldset[@id="nk-salary-actual"]//input[@disabled]')->length===4,'Inactive manual inputs disabled');
$assert($xpath->query('//*[@role="status" and @aria-live="polite"]')->length===1,'Accessible feedback');
$assert(!str_contains($html,'onclick=')&&!str_contains($body,'<h1>'),'No legacy inline action or duplicate H1');
$assert(wp_script_is('nalkkul-salary-projection','enqueued')&&wp_script_is('nalkkul-salary-tax-table','enqueued'),'Versioned new local scripts enqueued');
$assert(!wp_script_is('nalkkul-salary-calc','enqueued'),'Legacy approximate tax script not enqueued');
foreach(['3,510원','3,156,040원','2024-03-01','2026-03-01','2026-10-22','동일 조건 12개월 환산','원천징수 비율','실제 사업장의 고지','세액표 제외액과 보험별 제외액이 항상 같다는 뜻이 아닙니다','원본 다운로드','가족 수 11명 초과']as$piece)$assert(str_contains($body,$piece),'Documented scope: '.$piece);
foreach(['265500','277,650','2026년 기준 간이세액표를 적용한 추정치','국민연금 4.5%','연말정산 공략','포괄연봉제']as$obsolete)$assert(!str_contains($body,$obsolete),'Obsolete/irrelevant claim removed');
$assert(hash('sha256',get_post_field('post_content',693))==='946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5','Protected 693 unchanged');
WP_CLI::success("$checks assertions passed; no API/database writes.");
