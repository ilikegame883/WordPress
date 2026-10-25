<?php
/** wp eval-file scripts/deploy-whois-671-20261025.php [apply]; original-state guarded, default dry-run. */
if(!defined('WP_CLI')||!WP_CLI){http_response_code(404);exit;}
$body=require dirname(__DIR__).'/content/pages/671-whois.php';
$description='.kr·.한국 도메인의 등록기관·네임서버와 공인 IPv4 할당기관 정보를 조회합니다. 수신 시각·캐시·지원 범위를 표시하며 소유자 신원·위치·안전성은 판단하지 않습니다.';
foreach(array('nalkkul-before-whois-671-20261025.sql','whois-671-before-20261025.xml','whois-lookup-before-20261025.txt') as $name){
    $path=WP_CONTENT_DIR.'/ai-backups/'.$name;
    if(!is_file($path)||filesize($path)<1000||(fileperms($path)&0777)!==0600){WP_CLI::error('Private backup required');}
    $r=wp_safe_remote_get(home_url('/wp-content/ai-backups/'.$name),array('timeout'=>15,'redirection'=>0));
    if(is_wp_error($r)||wp_remote_retrieve_response_code($r)!==403){WP_CLI::error('Backup403 required');}
}
if(hash_file('sha256',WP_CONTENT_DIR.'/ai-backups/whois-lookup-before-20261025.txt')!=='aba079c2f9dc7a7b686be83c3749aaafd126d9c8784d26d57156c220df0f9b76'){WP_CLI::error('Original module changed');}
foreach(array('whois-lookup.php'=>'a070319b35e70035235bb813d83b55e42c4e92e18d5b3365b71d26134785004a','includes/whois-view.php'=>'4489c5b708536b46ccc536d582939ac4b89202a405af2ba63bb83dd898e192c1','assets/whois.js'=>'ab9906cd1c59d9996636e27ae77a179b6254e0caa4e98cab6ed97e95a3f36327') as $file=>$sha){if(hash_file('sha256',WPMU_PLUGIN_DIR.'/'.$file)!==$sha){WP_CLI::error('Reviewed runtime changed:'.$file);}}
$xml=simplexml_load_file(WP_CONTENT_DIR.'/ai-backups/whois-671-before-20261025.xml',SimpleXMLElement::class,LIBXML_NONET);
if(!$xml||count($xml->channel->item)!==1){WP_CLI::error('One original671 required');}
$item=$xml->channel->item;$wp=$item->children('http://wordpress.org/export/1.2/');$original=(string)$item->children('http://purl.org/rss/1.0/modules/content/')->encoded;$p=get_post(671);
if((int)$wp->post_id!==671||hash('sha256',$original)!=='79d2d9984f4f9d6aa2d0e3d30b88ed0c20d59756d2f65b9730aa7def4461d0b7'||!$p||$p->post_content!==$original||$p->post_status!=='publish'||$p->post_title!==(string)$item->title||$p->post_name!==(string)$wp->post_name||$p->post_modified_gmt!=='2026-04-14 02:08:42'||get_post_meta(671,'_yoast_wpseo_meta-robots-noindex',true)!=='1'||get_post_meta(671,'_yoast_wpseo_metadesc',true)!==''){WP_CLI::error('Original671 changed; inspect instead of reapplying');}
$snapshot=array();foreach(get_posts(array('post_type'=>array('page','post','nav_menu_item'),'post_status'=>array('publish','draft'),'numberposts'=>-1,'suppress_filters'=>true)) as $p){$snapshot[$p->ID]=array($p->post_title,$p->post_name,$p->post_type,$p->post_status,$p->post_content,get_post_meta($p->ID));}
if(hash('sha256',get_post_field('post_content',693))!=='946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5'||get_post_status(693)!=='draft'||get_post_status(835)!=='publish'||get_post_meta(835,'_menu_item_url',true)!=='https://nalkkul.com/whois/'){WP_CLI::error('Protected page/menu changed');}
if(!in_array('apply',$args??array(),true)){WP_CLI::success('Dry run:671 body/description only, original title/URL/publish/noindex/menu retained');return;}
$r=wp_update_post(wp_slash(array('ID'=>671,'post_content'=>$body)),true);if(is_wp_error($r)||get_post_field('post_content',671)!==$body){WP_CLI::error('Inspect partial apply before retry');}
update_post_meta(671,'_yoast_wpseo_metadesc',$description);
if(function_exists('YoastSEO')){$x=YoastSEO()->classes->get(Yoast\WP\SEO\Repositories\Indexable_Repository::class)->find_by_id_and_type(671,'post',false);YoastSEO()->classes->get(Yoast\WP\SEO\Builders\Indexable_Builder::class)->build_for_id_and_type(671,'post',$x?:false);}
if(function_exists('wp_cache_post_change')){wp_cache_post_change(671);}
if(function_exists('prune_super_cache')&&function_exists('get_supercache_dir')){prune_super_cache(get_supercache_dir().'whois/',true,true);}
foreach($snapshot as $id=>$before){$p=get_post($id);$after=array($p->post_title,$p->post_name,$p->post_type,$p->post_status,$p->post_content,get_post_meta($id));if($id===671){$before[4]=$body;$before[5]['_yoast_wpseo_metadesc']=array($description);}if($before!==$after){WP_CLI::error('Unexpected object/meta change:'.$id);}}
WP_CLI::success('671 body/description applied; other objects/full metadata retained. Check ordinary cached HTML separately');
