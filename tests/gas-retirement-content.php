<?php
/** wp eval-file tests/gas-retirement-content.php — read-only, no provider calls. */
if (!defined('WP_CLI') || !WP_CLI) { http_response_code(404); exit; }
$checks=0;$ok=function($v,$label)use(&$checks){$checks++;if(!$v)WP_CLI::error($label);};
$p=get_post(764);$menu=get_post(821);$article=get_post(1092);
$ok($p->post_status==='draft','764 not public');$ok($p->post_name==='gas-price'&&$p->post_title==='주유소 가격 비교','Original title/slug retained');
$ok(hash('sha256',$p->post_content)==='50301bda3e3c53c6fc8d3a4b5998df02c4b437da99a52325e1283f6bb861f7f5','Original body retained privately');
$ok(get_post_meta(764,'_yoast_wpseo_meta-robots-noindex',true)==='1','Existing noindex retained, not the withdrawal mechanism');
$ok($menu->post_status==='draft'&&get_post_meta(821,'_menu_item_url',true)==='https://nalkkul.com/gas-price/','Menu retained as draft');
$ok($article->post_status==='publish'&&hash('sha256',$article->post_content)==='92a5255945927415a8a679233e3fc2e71d223225d0e1b315539ce0261b3ada3f','Only one owner-article recommendation removed');
foreach(['wp_ajax_','wp_ajax_nopriv_']as$prefix)foreach(['nalkkul_gas_avg','nalkkul_gas_low10']as$action)$ok(has_action($prefix.$action,'nalkkul_gas_retired_response')!==false,'Retired request handler '.$prefix.$action);
$ok(do_shortcode('[nalkkul_gasstation]')==='<p role="status">주유소 가격 비교 서비스는 현재 제공하지 않습니다.</p>','Old embed inert notice');
foreach(['nalkkul_gas_fetch_avg_all','nalkkul_gas_fetch_low10','nalkkul_gas_demo_avg_data','nalkkul_gas_demo_low10_data']as$f)$ok(!function_exists($f),'Removed active fetch/demo '.$f);
$ok(!class_exists('Nalkkul\\Gas\\Contract',false),'Offline preparation remains disconnected');
$posts=get_posts(['post_type'=>['page','post'],'post_status'=>'publish','numberposts'=>-1,'suppress_filters'=>true]);
$ok(count($posts)===101&&get_post_status(1069)==='draft'&&get_post_status(1068)==='draft','Current public inventory after separate editorial/stock withdrawals');$ok(count(array_filter($posts,fn($p)=>get_post_meta($p->ID,'_yoast_wpseo_meta-robots-noindex',true)==='1'))===81,'Current noindex inventory after separate editorial/stock withdrawals');
$references=[];
foreach($posts as$post){if(str_contains($post->post_content,'[nalkkul_gasstation'))$references[]=[$post->ID,'embed'];
    $d=new DOMDocument();$old=libxml_use_internal_errors(true);$d->loadHTML('<?xml encoding="UTF-8">'.$post->post_content,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);libxml_clear_errors();libxml_use_internal_errors($old);
    foreach((new DOMXPath($d))->query('//a[@href][not(ancestor::pre) and not(ancestor::code)]')as$a){$u=$a->getAttribute('href');$host=wp_parse_url($u,PHP_URL_HOST);if($host&&!in_array(strtolower($host),['nalkkul.com','www.nalkkul.com'],true))continue;$path=rawurldecode(wp_parse_url($u,PHP_URL_PATH)??'');parse_str(wp_parse_url($u,PHP_URL_QUERY)??'',$q);if(strtolower(rtrim($path,'/'))==='/gas-price'||in_array((string)($q['page_id']??$q['p']??''),['764'],true))$references[]=[$post->ID,'link'];}}
$ok($references===[],'No public body gas link/embed');
$visibleMenus=[];foreach(wp_get_nav_menus()as$nav)foreach(wp_get_nav_menu_items($nav->term_id)?:[]as$item)if($item->ID===821||str_contains($item->url,'gas-price')||(int)$item->object_id===764)$visibleMenus[]=$item->ID;
$ok($visibleMenus===[],'No public nav item for retired service');
$schema=file_get_contents(WPMU_PLUGIN_DIR.'/seo-schema.php');$ok(!str_contains($schema,"'url' => '/gas-price/'"),'No active tool schema registration');
$sanitizer=file_get_contents(WPMU_PLUGIN_DIR.'/adsense-review-link-sanitizer.php');$ok(!str_contains($sanitizer,"'/gas-price/'"),'No retired-link fragment masking');
foreach([693=>'946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5',766=>'89ecd340c14ced79fe484b6d5a692473d2f5881bc6751ff00b2a704f83e051a7',772=>'07333185f33a23f14a470eced2b860e00b7fdace81dbe1cf57949771ee1f8952',740=>'63c6d0cd0d1199f098a0bb0ea6060d50c6236de827a5821a891f86f6a8cad7e6',780=>'d1729688b589c43b66e0bc49e24dddbdb6931b1bf0698c71d016c56ae6c03042']as$id=>$hash){$ok(hash('sha256',get_post_field('post_content',$id))===$hash,'Other body preserved '.$id);$ok(get_post_status($id)===($id===693?'draft':'publish'),'Owner-authorized disposition retained '.$id);}
foreach(['nalkkul-before-gas-retirement-764-20261024.sql','gas-764-menu-821-before-20261024.xml','gas-link-1092-before-20261024.xml','gas-station-before-retirement-20261024.txt']as$file){$path=WP_CONTENT_DIR.'/ai-backups/'.$file;$ok(is_file($path)&&filesize($path)>1000&&(fileperms($path)&0777)===0600,'Private backup '.$file);}
WP_CLI::success("$checks gas-withdrawal content/runtime checks; no intentional DB/API writes.");
