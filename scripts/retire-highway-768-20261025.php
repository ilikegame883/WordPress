<?php
/** wp eval-file scripts/retire-highway-768-20261025.php [apply]; original-state guard/default dry-run. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { http_response_code(404);exit; }
foreach ( array('nalkkul-before-highway-768-20261025.sql','highway-768-before-20261025.xml','highway-traffic-before-20261025.txt') as $name ) {
    $path=WP_CONTENT_DIR.'/ai-backups/'.$name;
    if(!is_file($path)||filesize($path)<400||(fileperms($path)&0777)!==0600){WP_CLI::error('Private backup required');}
    $r=wp_safe_remote_get(home_url('/wp-content/ai-backups/'.$name),array('timeout'=>15,'redirection'=>0));
    if(is_wp_error($r)||wp_remote_retrieve_response_code($r)!==403){WP_CLI::error('Backup403 required');}
}
if(hash_file('sha256',WP_CONTENT_DIR.'/ai-backups/highway-traffic-before-20261025.txt')!=='276ad6ac75e22ba0e4c211f728b255a0ea7f6e8df75cea3d0f001b720a5d4f72'){WP_CLI::error('Original module changed');}
$xml=simplexml_load_file(WP_CONTENT_DIR.'/ai-backups/highway-768-before-20261025.xml',SimpleXMLElement::class,LIBXML_NONET);
$saved=array();foreach($xml->channel->item as $item){$saved[(int)$item->children('http://wordpress.org/export/1.2/')->post_id]=$item;}
if(count($saved)!==2||array_diff(array_keys($saved),array(768,823))){WP_CLI::error('Exactly768/823 required');}
foreach($saved as $id=>$item){
    $p=get_post($id);$wp=$item->children('http://wordpress.org/export/1.2/');$original=(string)$item->children('http://purl.org/rss/1.0/modules/content/')->encoded;
    if(!$p||$p->post_status!=='publish'||(string)$wp->status!=='publish'||$p->post_title!==(string)$item->title||$p->post_name!==(string)$wp->post_name||$p->post_content!==$original){WP_CLI::error('Original object changed:'.$id);}
}
if(hash('sha256',get_post_field('post_content',768))!=='254d1dbc01aa08b6dc1e500bbe9511d746eb46140e304f1433dd84a8d7c648b2'||get_post_meta(768,'_yoast_wpseo_meta-robots-noindex',true)!=='1'||get_post_meta(823,'_menu_item_url',true)!=='https://nalkkul.com/highway/'||get_post(823)->post_type!=='nav_menu_item'){WP_CLI::error('Original scope/meta changed');}
$snapshot=array();foreach(get_posts(array('post_type'=>array('post','page','nav_menu_item'),'post_status'=>array('publish','draft'),'numberposts'=>-1,'suppress_filters'=>true)) as $p){
    $snapshot[$p->ID]=array($p->post_title,$p->post_name,$p->post_type,$p->post_status,$p->post_content,get_post_meta($p->ID));
    if($p->post_status==='publish'&&!in_array($p->ID,array(768,823),true)&&(str_contains($p->post_content,'/highway/')||preg_match('/[?&](?:p|page_id)=768\b/',$p->post_content)||str_contains((string)get_post_meta($p->ID,'_menu_item_url',true),'/highway/'))){WP_CLI::error('Additional published reference requires inspection:'.$p->ID);}
}
if(get_post_status(693)!=='draft'||hash('sha256',get_post_field('post_content',693))!=='946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5'){WP_CLI::error('Protected693 changed');}
if(!in_array('apply',$args??array(),true)){WP_CLI::success('Dry run:768/823 publication status only; original bodies/titles/slugs/meta retained');return;}
foreach(array(768,823) as $id){
    $r=wp_update_post(array('ID'=>$id,'post_status'=>'draft'),true);
    if(is_wp_error($r)||get_post_status($id)!=='draft'){WP_CLI::error('Inspect partial operation:'.$id);}
    if($id===768&&function_exists('YoastSEO')){$x=YoastSEO()->classes->get(Yoast\WP\SEO\Repositories\Indexable_Repository::class)->find_by_id_and_type($id,'post',false);YoastSEO()->classes->get(Yoast\WP\SEO\Builders\Indexable_Builder::class)->build_for_id_and_type($id,'post',$x?:false);}
    if(function_exists('wp_cache_post_change')){wp_cache_post_change($id);}
}
if(function_exists('prune_super_cache')&&function_exists('get_supercache_dir')){prune_super_cache(get_supercache_dir().'highway/',true,true);}
foreach($snapshot as $id=>$before){$p=get_post($id);$after=array($p->post_title,$p->post_name,$p->post_type,$p->post_status,$p->post_content,get_post_meta($p->ID));if(in_array($id,array(768,823),true)){$before[3]='draft';}if($before!==$after){WP_CLI::error('Unexpected object/meta change:'.$id);}}
WP_CLI::success('Only768/823 statuses changed; originals/settings/other content retained. Verify ordinary caches separately');
