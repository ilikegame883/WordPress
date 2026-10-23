<?php
/** wp eval-file tests/capital-gains-content.php — read-only deployed contract. */
if(!defined('WP_CLI')||!WP_CLI){http_response_code(404);exit;}
$checks=0;$ok=function($v,$m)use(&$checks){$checks++;if(!$v)WP_CLI::error($m);};$p=get_post(778);$body=require dirname(__DIR__).'/content/pages/778-capital-gains-tax.php';
$ok($p&&$p->post_content===$body,'Source matches DB');$ok($p->post_title==='양도소득세 계산기'&&$p->post_status==='publish'&&rawurldecode($p->post_name)==='양도소득세-계산기','Existing identity retained');$ok(get_post_meta(778,'_yoast_wpseo_meta-robots-noindex',true)==='1','Noindex retained');
$html=do_shortcode('[nalkkul_capital_gains_tax]');$doc=new DOMDocument();$old=libxml_use_internal_errors(true);$doc->loadHTML('<?xml encoding="UTF-8">'.$html,LIBXML_NONET);libxml_clear_errors();libxml_use_internal_errors($old);$x=new DOMXPath($doc);
foreach(['//form'=>2,'//button[@type="submit" and @disabled]'=>2,'//noscript//a'=>2,'//*[@role="status" and @aria-live="polite"]'=>2,'//input[@name]|//select[@name]|//textarea[@name]'=>0,'//h1'=>0,'//input[@type="checkbox" and not(@checked)]'=>2]as$q=>$count)$ok($x->query($q)->length===$count,'DOM contract '.$q);
foreach(['acquired','contract','sold']as$key)$ok($x->query('//input[@data-field="'.$key.'" and @type="date" and @value="" and @required]')->length===1,'Required actual date '.$key);
foreach(['sell','buy','expense']as$key)$ok($x->query('//form[@data-calculator="housing"]//input[@data-field="'.$key.'" and @value="" and @required]')->length===1,'No invented amount '.$key);
$ok($x->query('//input[@data-field="residenceStart" and @disabled]|//input[@data-field="residenceEnd" and @disabled]')->length===2,'Residence enabled only for confirmed interval');$ok(wp_script_is('nalkkul-capital-gains','enqueued'),'Versioned local script');
foreach(['2023-01-01','2026-10-23','2026-05-09','단독 전체 지분','250만원','12억원','20%','20개','가상','국세청','지방세 참고','신고 의무','경과조치','서버 전송','2월 29일','원 미만','다른 공유공제 거래','5년 이상','80%']as$text)$ok(str_contains($html.$body,$text),'Documented scope '.$text);
foreach(['onclick=','<script>','모든 비과세 조건을 충족','공동명의로 절세','매도 시점을 조절']as$text)$ok(!str_contains($html.$body,$text),'No old unconditional advice '.$text);
foreach(['/sitemap-page/','/contact/','/개인정보처리방침/']as$path){$t=get_page_by_path(trim($path,'/'));$ok($t&&$t->post_status==='publish'&&str_contains($body,'href="'.$path.'"'),'Published internal link '.$path);}
$ok(hash('sha256',get_post_field('post_content',693))==='946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5','Protected693 unchanged');$ok(hash('sha256',get_post_field('post_content',777))==='10880368c4e6435d3a3e956f773d3c3dc2d38ed1c50786ddf78b8b7981e8a19b','2025 simulator777 unchanged');
WP_CLI::success("$checks capital-gains content assertions passed; no DB/API writes.");
