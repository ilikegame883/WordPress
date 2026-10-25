<?php
/** wp eval-file tests/land-price-content.php; no provider queries/intentional writes. */
if(!defined('WP_CLI')||!WP_CLI){http_response_code(404);exit;}
$checks=0;$ok=static function($v,$m)use(&$checks){$checks++;if(!$v){WP_CLI::error($m);}};
$body=require dirname(__DIR__).'/content/pages/770-land-price.php';$p=get_post(770);
$xml=simplexml_load_file(WP_CONTENT_DIR.'/ai-backups/land-price-770-before-20261025.xml',SimpleXMLElement::class,LIBXML_NONET);$item=$xml->channel->item;
$ok(count($xml->channel->item)===1&&(int)$item->children('http://wordpress.org/export/1.2/')->post_id===770,'One original770');
$ok(hash('sha256',(string)$item->children('http://purl.org/rss/1.0/modules/content/')->encoded)==='55967f6a4ed8a17ec1d65c726e9486ce83faf629ace4082eb0cab68020a0fdeb','Full original body preserved');
$ok(hash_file('sha256',WP_CONTENT_DIR.'/ai-backups/land-price-before-20261025.txt')==='4bfd3a5266ad5f226e4aa8d629e326a50ea4a7469bf8d766d5d58ccabc7504f0','Full original runtime retained');
$ok($p->post_content===$body,'Published versioned body');
$ok($p->post_title==='공시지가 조회'&&$p->post_name==='land-price'&&$p->post_status==='publish'&&get_post_meta(770,'_yoast_wpseo_meta-robots-noindex',true)==='1','Original identity/public/noindex retained');
$ok(get_post_meta(770,'_yoast_wpseo_metadesc',true)==='개별공시지가 공식 조회처와 기준일·지번 확인 방법을 안내하고, 직접 입력한 면적과 원/㎡ 단가의 단순 합계를 계산합니다. 시가·세금 추정은 제공하지 않습니다.','Honest description');
$ok(get_option('nalkkul_lp_page_created')==='1'&&get_post_status(810)==='publish'&&get_post_meta(810,'_menu_item_url',true)==='https://nalkkul.com/land-price/','Setup flag/menu retained');
$ok(!function_exists('nalkkul_lp_setup_page'),'No automatic page/menu publisher');
foreach(array('주소별 공시지가를 조회하거나 국토교통부 API 데이터를 수신하지 않습니다','가격기준년도·기준일자·공시일자','법정동·지번','가상 입력 예시','165,000,000원','시가·실거래가·감정평가액·과세표준·납부세액','자동 수집·갱신하지 않습니다','단가의 기준일자를','입력값을 전송하거나 저장하지 않습니다') as $s){$ok(str_contains($body,$s),'Supported scope:'.$s);}
$ok(substr_count($body,'[nalkkul_landprice]')===1&&shortcode_exists('nalkkul_landprice'),'One retained tool');
$source=file_get_contents(WPMU_PLUGIN_DIR.'/land-price.php');$rendered=do_shortcode('[nalkkul_landprice]');
foreach(array('현실화율 (%)','70% (평균)','예상 시가 (시장가)','2024년 공시지가 현실화율 참고','wp_remote_get','wp_create_nonce','add_action( \'init\'') as $s){$ok(!str_contains($source,$s),'Unsupported model/request/autopublisher removed:'.$s);}
foreach(array('BigInt','area100*unit+50n','inputmode="decimal"','type="date"','aria-live="polite"','role="alert"','noscript') as $s){$ok(str_contains($rendered,$s),'Accessible exact calculator:'.$s);}
$twice=do_shortcode('[nalkkul_landprice][nalkkul_landprice]');preg_match_all('/id="(nalkkul-land-\d+)"/',$twice,$m);$ok(count($m[1])===2&&count(array_unique($m[1]))===2,'Instances use unique IDs');
foreach(array(693=>'946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5',659=>'6a06d3902b743e0dd2f9f953ea4a536014e2fc81913c65cf0638a630bce445bf',774=>'b594e32cb3dc5a1f3934ab1fc221bf8ccbf9b2d920347a1f56ef483267f3849d') as $id=>$hash){$ok(hash('sha256',get_post_field('post_content',$id))===$hash,'Protected/prior body retained:'.$id);}
WP_CLI::success("$checks land-price content checks; no provider query or intentional writes. Not official price/publisher/AdSense certification.");
