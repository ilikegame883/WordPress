<?php
/** wp eval-file scripts/deploy-qr-password-20261025.php [apply]; guarded one-time body/description update only. */
if(!defined('WP_CLI')||!WP_CLI){http_response_code(404);exit;}
$root=dirname(__DIR__);$expected=array(297=>'976dc4e4f16b9104463dbc99ab35826e999cd252a4753094dc00920ca4c22ac7',410=>'07cf7967feca5687f4a509a0026fa48a4e7d28ceff799e1f7d422463eaea298d',411=>'00c1cc5b66287e955b8d00624343ef77eac45f02bbed24d024c1f2767069605e');
foreach(array('nalkkul-before-qr-password-20261025.sql','qr-password-before-20261025.xml','qr-input-before-20261025.txt','password-input-before-20261025.txt')as$name){
    $path=WP_CONTENT_DIR.'/ai-backups/'.$name;if(!is_file($path)||filesize($path)<1000||(fileperms($path)&0777)!==0600){WP_CLI::error('Private backup required');}
    $r=wp_safe_remote_get(home_url('/wp-content/ai-backups/'.$name),array('timeout'=>15,'redirection'=>0));if(is_wp_error($r)||wp_remote_retrieve_response_code($r)!==403){WP_CLI::error('Ordinary backup403 required');}
}
$xml=simplexml_load_file(WP_CONTENT_DIR.'/ai-backups/qr-password-before-20261025.xml',SimpleXMLElement::class,LIBXML_NONET);if(!$xml||count($xml->channel->item)!==3){WP_CLI::error('Exact three-object backup required');}
$original=array();foreach($xml->channel->item as$item){$w=$item->children('http://wordpress.org/export/1.2/');$id=(int)$w->post_id;$p=get_post($id);$body=(string)$item->children('http://purl.org/rss/1.0/modules/content/')->encoded;
    if(!isset($expected[$id])||!$p||hash('sha256',$body)!==$expected[$id]||$p->post_content!==$body||$p->post_title!==(string)$item->title||$p->post_name!==(string)$w->post_name||$p->post_modified_gmt!==(string)$w->post_modified_gmt||$p->post_status!=='publish'){WP_CLI::error('Original changed; inspect instead of overwriting');}$original[$id]=$body;
}
foreach(array(410,411)as$id){if(get_post_meta($id,'_yoast_wpseo_meta-robots-noindex',true)!=='1'||get_post_meta($id,'_yoast_wpseo_metadesc',true)!==''){WP_CLI::error('Original tool metadata changed');}}
if(get_post_status(693)!=='draft'||hash('sha256',get_post_field('post_content',693))!=='946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5'){WP_CLI::error('Protected693 changed');}
$transform=require $root.'/content/pages/297-qr-password-disclosure.php';$bodies=array(297=>$transform($original[297]),410=>require $root.'/content/pages/410-qr-generator.php',411=>require $root.'/content/pages/411-password-generator.php');
$descriptions=array(410=>'외부 전송 안내를 확인한 뒤 공개 URL·텍스트를 QR PNG로 생성합니다. 입력 전체가 goQR.me로 전달되며 비밀정보는 입력하지 마세요.',411=>'브라우저의 안전한 난수로 길이·문자 집합을 선택해 생성합니다. 난수 기능이 없으면 중단하며 해독 시간·계정 안전을 보장하지 않습니다.');
$snapshot=array();foreach(get_posts(array('post_type'=>array('post','page','nav_menu_item'),'post_status'=>array('publish','draft'),'numberposts'=>-1,'suppress_filters'=>true))as$p){$snapshot[$p->ID]=array($p->post_title,$p->post_name,$p->post_type,$p->post_status,$p->post_content,get_post_meta($p->ID));}
if(!in_array('apply',$args??array(),true)){WP_CLI::success('Dry run:297 scoped disclosure additions;410/411 bodies+descriptions only. Original titles/URLs/status/noindex/menus/storage preserved');return;}
foreach($bodies as$id=>$body){
    $r=wp_update_post(wp_slash(array('ID'=>$id,'post_content'=>$body)),true);if(is_wp_error($r)||get_post_field('post_content',$id)!==$body){WP_CLI::error('Inspect partial apply; do not retry blindly');}
    if(isset($descriptions[$id])){update_post_meta($id,'_yoast_wpseo_metadesc',$descriptions[$id]);}
    if(function_exists('YoastSEO')){$x=YoastSEO()->classes->get(Yoast\WP\SEO\Repositories\Indexable_Repository::class)->find_by_id_and_type($id,'post',false);YoastSEO()->classes->get(Yoast\WP\SEO\Builders\Indexable_Builder::class)->build_for_id_and_type($id,'post',$x?:false);}
    if(function_exists('wp_cache_post_change')){wp_cache_post_change($id);}
    if(function_exists('prune_super_cache')&&function_exists('get_supercache_dir')){$slug=get_post_field('post_name',$id);foreach(array_unique(array($slug,rawurlencode(rawurldecode($slug))))as$variant){prune_super_cache(get_supercache_dir().$variant.'/',true,false);}}
}
foreach($snapshot as$id=>$before){$p=get_post($id);$after=array($p->post_title,$p->post_name,$p->post_type,$p->post_status,$p->post_content,get_post_meta($id));if(isset($bodies[$id])){$before[4]=$bodies[$id];}if(isset($descriptions[$id])){$before[5]['_yoast_wpseo_metadesc']=array($descriptions[$id]);}if($before!==$after){WP_CLI::error('Unexpected object/full-meta change:'.$id);}}
WP_CLI::success('Three scoped bodies/two descriptions applied; all other objects/full metadata retained. No browser records touched. Ordinary cache verification still required');
