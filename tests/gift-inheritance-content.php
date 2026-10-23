<?php
/** wp eval-file tests/gift-inheritance-content.php — read-only published contract. */
if(!defined('WP_CLI')||!WP_CLI){http_response_code(404);exit;}
$checks=0;$ok=function($v,$m)use(&$checks){$checks++;if(!$v)WP_CLI::error($m);};$p=get_post(779);$body=require dirname(__DIR__).'/content/pages/779-gift-inheritance-tax.php';
$ok($p&&$p->post_content===$body,'DB body matches source');$ok($p->post_title==='증여세·상속세 계산기'&&$p->post_status==='publish'&&rawurldecode($p->post_name)==='증여세·상속세-계산기','Identity retained');$ok(get_post_meta(779,'_yoast_wpseo_meta-robots-noindex',true)==='1','Noindex retained');
$html=do_shortcode('[nalkkul_gift_tax]');$d=new DOMDocument();$old=libxml_use_internal_errors(true);$d->loadHTML('<?xml encoding="UTF-8">'.$html,LIBXML_NONET);libxml_clear_errors();libxml_use_internal_errors($old);$x=new DOMXPath($d);
foreach(['//form'=>2,'//button[@type="submit" and @disabled]'=>2,'//noscript//a'=>2,'//*[@role="status" and @aria-live="polite"]'=>2,'//input[@name]|//select[@name]'=>0,'//h1'=>0,'//input[@type="checkbox" and not(@checked)]'=>2]as$q=>$n)$ok($x->query($q)->length===$n,'Safe DOM '.$q);
foreach(['amount','debt','estate','publicDues','funeral','facility','spouseActual','finance','financeDebt','children']as$key)$ok($x->query('//input[@data-field="'.$key.'" and @value="" and @required]')->length>=1,'Required unknown not0 '.$key);
$ok($x->query('//input[@data-field="date" and @type="date"]')->length===2,'Separate event dates');$ok($x->query('//select[@data-field="priorAge"]')->length===1,'Prior age band cannot be silently reused');$ok(wp_script_is('nalkkul-gift-inheritance','enqueued'),'Versioned asset enqueued');
foreach(['2026-01-02','2026-10-23','종전 산출세액','1천만원','10년 경계일','4촌','3촌','20억원','40%','대습','법정상속분','봉안','1천만원','6억원','적격 주택 순가액','50만원 미만','원 미만','서버 전송','신고 불필요','가상','배우자 단독','전체 유산','기한 후 신고']as$text)$ok(str_contains($html.$body,$text),'Scope/source '.$text);
foreach(['<script>','onclick=','2024년 세법','10년 주기를 활용하세요','현금보다 부동산을 증여하면','금융재산은 사전에 부동산','자동으로 유리한 방식을 선택']as$text)$ok(!str_contains($html.$body,$text),'No old unsupported promise '.$text);
foreach(['/sitemap-page/','/contact/','/개인정보처리방침/']as$path){$t=get_page_by_path(trim($path,'/'));$ok($t&&$t->post_status==='publish'&&str_contains($body,'href="'.$path.'"'),'Published internal link '.$path);}
foreach([693=>'946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5',777=>'10880368c4e6435d3a3e956f773d3c3dc2d38ed1c50786ddf78b8b7981e8a19b',778=>'68cd287e026a4f96d0af518e191607424a5f6c58a8f8e013e18a8a234ea001a1']as$id=>$hash)$ok(hash('sha256',get_post_field('post_content',$id))===$hash,'Protected/prior body unchanged '.$id);
WP_CLI::success("$checks gift/inheritance content assertions passed; no DB/API writes.");
