<?php
/** wp eval-file tests/jeonse-content.php — read-only published contract. */
if(!defined('WP_CLI')||!WP_CLI){http_response_code(404);exit;}
$checks=0;$ok=function($v,$m)use(&$checks){$checks++;if(!$v)WP_CLI::error($m);};$p=get_post(784);$body=require dirname(__DIR__).'/content/pages/784-jeonse-comparison.php';
$ok($p&&$p->post_content===$body,'Source equals DB');$ok($p->post_title==='전세 보증금·선순위 비교'&&$p->post_status==='publish'&&rawurldecode($p->post_name)==='전세-안전진단','Truthful title, existing URL/publish retained');$ok(get_post_meta(784,'_yoast_wpseo_meta-robots-noindex',true)==='1','Noindex retained');$ok(get_post_meta(784,'_yoast_wpseo_title',true)==='전세 보증금·선순위 비교 - 날꿀닷컴','SEO title aligned');
$html=do_shortcode('[nalkkul_jeonse_safety]');$d=new DOMDocument();$old=libxml_use_internal_errors(true);$d->loadHTML('<?xml encoding="UTF-8">'.$html,LIBXML_NONET);libxml_clear_errors();libxml_use_internal_errors($old);$x=new DOMXPath($d);
foreach(['//form'=>1,'//button[@type="submit" and @disabled]'=>1,'//noscript//a'=>1,'//*[@role="status" and @aria-live="polite"]'=>1,'//input[@name]|//select[@name]'=>0,'//h1'=>0,'//input[@type="checkbox" and not(@checked)]'=>1]as$q=>$n)$ok($x->query($q)->length===$n,'Safe DOM '.$q);
foreach(['asOf','deposit','reference','mortgage','otherDeposits','otherPrior','cost','saleA','saleB']as$key)$ok($x->query('//input[@data-field="'.$key.'" and @value="" and @required]')->length===1,'Required not invented0 '.$key);
$ok(wp_script_is('nalkkul-jeonse-comparison','enqueued'),'Versioned local script');
foreach(['2026-10-23','자료 확인일','1.2배','5%','채권최고액','가상 사례','미충당액','보증기관','체납','조회하지','원 단위','만원','소수 둘째','공동담보','배당요구','같은 담보','비용 0원','서버 전송','기한','자동 갱신','사기 가능성','조회 표본']as$text)$ok(str_contains($body.$html,$text),'Scope/source '.$text);
foreach(['onclick=','<script>','비교적 안전한 전세입니다','전세사기 위험이 높습니다','전세가율 150% 이하','계약 후 3개월 이내','위험도 점수 (100점 만점)','이 도구는 전세보증금, 매매 시세, 근저당 설정액 등을 종합적으로 분석']as$text)$ok(!str_contains($body.$html,$text),'Unsupported old promise removed '.$text);
foreach(['/rent-price/','/sitemap-page/','/contact/','/개인정보처리방침/']as$path){$t=get_page_by_path(trim($path,'/'));$ok($t&&$t->post_status==='publish'&&str_contains($body,'href="'.$path.'"'),'Published internal link '.$path);}
foreach([693=>'946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5',779=>'739d934f32fa1f432b0f469b776ba8a22203e3222257596d37e30939afddbe75']as$id=>$hash)$ok(hash('sha256',get_post_field('post_content',$id))===$hash,'Protected/prior body unchanged '.$id);
WP_CLI::success("$checks jeonse content assertions passed; no DB/API writes.");
