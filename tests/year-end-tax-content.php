<?php
/** wp eval-file tests/year-end-tax-content.php — deployed scope/form/source read-only checks. */
if(!defined('WP_CLI')||!WP_CLI){http_response_code(404);exit;}
$checks=0;$ok=function($v,$m)use(&$checks){$checks++;if(!$v)WP_CLI::error($m);};$p=get_post(777);$body=require dirname(__DIR__).'/content/pages/777-year-end-tax.php';
$ok($body===$p->post_content,'Deployed body equals versioned source');$ok($p->post_title==='연말정산 환급액 시뮬레이터'&&$p->post_status==='publish','Title/publish preserved');$ok(get_post_meta(777,'_yoast_wpseo_meta-robots-noindex',true)==='1','Existing noindex retained');
$html=do_shortcode('[nalkkul_yearend_tax]');$doc=new DOMDocument();$old=libxml_use_internal_errors(true);$doc->loadHTML('<?xml encoding="UTF-8">'.$html,LIBXML_NONET);libxml_clear_errors();libxml_use_internal_errors($old);$x=new DOMXPath($doc);
$ok($x->query('//input[@name]|//select[@name]|//textarea[@name]')->length===0,'No native input serialization');$ok($x->query('//button[@type="submit" and @disabled]')->length===1,'Disabled until handler ready');$ok($x->query('//noscript//a')->length===1,'JS-off official alternative');$ok($x->query('//h1')->length===0,'No duplicate widgetH1');$ok($x->query('//*[@role="status" and @aria-live="polite"]')->length===1,'Live feedback');
foreach(['salary','prepaid']as$key)$ok($x->query('//input[@data-field="'.$key.'" and @value="" and @required]')->length===1,'Required not invented: '.$key);
foreach(['nps','health','employ','credit','debit','market','transit','culture','lease','medGeneral','medUnlimited','eduSelf','donation','insurance','rent','savings','irp']as$key)$ok($x->query('//input[@data-field="'.$key.'" and @value="0"]')->length===1,'Explicit visible default0: '.$key);
$ok($x->query('//input[@type="checkbox" and not(@checked)]')->length===2,'Independent unconfirmed scope acknowledgements');$ok($x->query('//textarea')->length===2,'Separate per-person school/college entries');$ok(wp_script_is('nalkkul-yearend-2025','enqueued'),'Versioned local asset enqueued');
foreach(['2025년','기납부','지방소득세','농어촌특별세','2026-10-23','1인','600만원','900만원','40%','700만원','3%','표준','동시에','10원','원 미만','실제 0','가상','산정특례','세부 품목별']as$text)$ok(str_contains($html.$body,$text),'Scope/source explained: '.$text);
foreach(['onclick=','<script>','자동추정','절세 팁 제공']as$text)$ok(!str_contains($html.$body,$text),'No legacy injected/unverified promise: '.$text);
foreach(['/sitemap-page/','/contact/','/개인정보처리방침/']as$path){$target=get_page_by_path(trim($path,'/'));$ok($target&&$target->post_status==='publish'&&str_contains($body,'href="'.$path.'"'),'Published relevant internal target: '.$path);}
$ok(hash('sha256',get_post_field('post_content',693))==='946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5','Protected693 unchanged');
WP_CLI::success("$checks year-end content assertions passed; no DB/API writes.");
