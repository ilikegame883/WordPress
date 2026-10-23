<?php
/** wp eval-file tests/ev-charger-content.php — deployed source/identity, no API query. */
if(!defined('WP_CLI')||!WP_CLI){http_response_code(404);exit;}
$checks=0;$ok=function($v,$m)use(&$checks){$checks++;if(!$v)WP_CLI::error($m);};
$p=get_post(766);$body=require dirname(__DIR__).'/content/pages/766-ev-charger.php';
$ok($p&&$p->post_content===$body,'766 versioned body matches DB');
$ok($p->post_title==='전기차 충전소'&&$p->post_name==='ev-charger'&&$p->post_status==='publish','Identity/publish retained');
$ok(get_post_meta(766,'_yoast_wpseo_meta-robots-noindex',true)==='1','Existing noindex retained');
$ok(str_contains(get_post_meta(766,'_yoast_wpseo_metadesc',true),'수신 시각'),'Description aligned');
$html=do_shortcode('[nalkkul_evcharger]');$d=new DOMDocument();$old=libxml_use_internal_errors(true);$d->loadHTML('<?xml encoding="UTF-8">'.$html,LIBXML_NONET);libxml_clear_errors();libxml_use_internal_errors($old);$x=new DOMXPath($d);
$ok($x->query('//*[@id="nk-ev"]')->length===1,'New tool');
$ok($x->query('//button[@type="submit" and @disabled]')->length===1,'No-JS submit disabled');
$ok($x->query('//noscript//a')->length===1,'JS-off official alternative');
$ok($x->query('//input[@name]|//select[@name]')->length===0,'No native input serialization fallback');
$ok($x->query('//*[@role="status" and @aria-live="polite"]')->length===1,'Accessible feedback');
foreach(['nk-ev-region','nk-ev-district','nk-ev-keyword','nk-ev-output']as$id)$ok($x->query('//label[@for="'.$id.'"]')->length===1,'Associated label '.$id);
$ok($x->query('//h1')->length===0,'No duplicate H1');
$ok(wp_script_is('nalkkul-ev-charger','enqueued'),'Versioned local JS enqueued');
$ok(!function_exists('nalkkul_ev_builtin_data'),'No invented fallback function');
$ok(!function_exists('nalkkul_ev_setup_page'),'No automatic public-page/menu creation');
foreach(['최대 100행','60초','24시간','1분','가상 처리 예시','상태변경 시각','수신 시각','KST','현재 조회한 페이지','충전소/충전기','서버에는 API 응답 캐시','브라우저 안에서','v1.25','공공누리 제1유형','실시간 빈자리','임의 예시 충전소']as$t)$ok(str_contains($body.$html,$t),'Disclosed supported boundary '.$t);
foreach(['서울역 환경부 급속충전소','급속 347.2원','64/50 =','전국에 약 20만','<h1>','onclick=']as$t)$ok(!str_contains($body.$html,$t),'Retired unsupported copy '.$t);
foreach(['/sitemap-page/','/contact/','/개인정보처리방침/']as$path){$t=get_page_by_path(trim($path,'/'));$ok($t&&$t->post_status==='publish'&&str_contains($body,'href="'.$path.'"'),'Published internal target '.$path);}
foreach([693=>'946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5',764=>'50301bda3e3c53c6fc8d3a4b5998df02c4b437da99a52325e1283f6bb861f7f5',772=>'07333185f33a23f14a470eced2b860e00b7fdace81dbe1cf57949771ee1f8952',780=>'d1729688b589c43b66e0bc49e24dddbdb6931b1bf0698c71d016c56ae6c03042',740=>'63c6d0cd0d1199f098a0bb0ea6060d50c6236de827a5821a891f86f6a8cad7e6']as$id=>$hash)$ok(hash('sha256',get_post_field('post_content',$id))===$hash,'Protected/other body '.$id);
$others=get_posts(['post_type'=>['page','post'],'post_status'=>'any','numberposts'=>-1,'suppress_filters'=>true]);$embedded=[];foreach($others as$o)if(str_contains($o->post_content,'[nalkkul_evcharger]'))$embedded[]=$o->ID;sort($embedded);$ok($embedded===[766],'Only766 embeds shortcode');
WP_CLI::success("$checks EV content assertions, no provider query/intentional DB writes.");
