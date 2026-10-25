<?php
/** wp eval-file scripts/deploy-expense-844-20261025.php [apply]; default guarded dry-run. */
if(!defined('WP_CLI')||!WP_CLI){http_response_code(404);exit;}
$body=require dirname(__DIR__).'/content/pages/844-expense-tracker.php';
$description='회원가입 없는 브라우저 저장형 가계부입니다. 수입·지출·월 예산·고정 지출을 기록하고 전체 JSON 백업·복원 또는 거래 CSV 열람을 이용하세요. 계정 동기화·서버 백업은 없습니다.';
foreach(array('nalkkul-before-expense-844-20261025.sql','expense-844-before-20261025.xml','expense-tracker-before-844-20261025.txt')as$name){
    $path=WP_CONTENT_DIR.'/ai-backups/'.$name;if(!is_file($path)||filesize($path)<1000||(fileperms($path)&0777)!==0600){WP_CLI::error('Private backup required');}
    $r=wp_safe_remote_get(home_url('/wp-content/ai-backups/'.$name),array('timeout'=>15,'redirection'=>0));if(is_wp_error($r)||wp_remote_retrieve_response_code($r)!==403){WP_CLI::error('Backup403 required');}
}
if(hash_file('sha256',WP_CONTENT_DIR.'/ai-backups/expense-tracker-before-844-20261025.txt')!=='cfdb9031faa6f5cd41c19ccac47ba38256b51f3cf5adbd3ee001c942c247a9c3'){WP_CLI::error('Original runtime backup changed');}
foreach(array('expense-tracker.php'=>'45df69bdd100ae6b17e91bcf9a6009433d5063ae09b5d8a7e4ad923bb43250e6','assets/expense-tracker-core.js'=>'67899799e8d75d0bbf7a682de2f9b990a6448d72714ad244e21b0f9a4f646928','assets/expense-tracker.js'=>'909311411802aa17cf17db6e033ddc4e6b63b731a9c45e10f5cf1b51673ad81e')as$file=>$sha){if(hash_file('sha256',WP_CONTENT_DIR.'/mu-plugins/'.$file)!==$sha){WP_CLI::error('Reviewed runtime changed:'.$file);}}
$xml=simplexml_load_file(WP_CONTENT_DIR.'/ai-backups/expense-844-before-20261025.xml',SimpleXMLElement::class,LIBXML_NONET);if(!$xml||count($xml->channel->item)!==1){WP_CLI::error('One original844 required');}
$item=$xml->channel->item;$wp=$item->children('http://wordpress.org/export/1.2/');$original=(string)$item->children('http://purl.org/rss/1.0/modules/content/')->encoded;$p=get_post(844);
if((int)$wp->post_id!==844||hash('sha256',$original)!=='83ba1f80442e8a029f40f02231dc030decf3289b63b90f81e8e07d732890e7e5'||!$p||$p->post_content!==$original||$p->post_title!==(string)$item->title||$p->post_name!==(string)$wp->post_name||$p->post_status!=='publish'||$p->post_modified_gmt!=='2026-04-14 02:09:05'||get_post_meta(844,'_yoast_wpseo_meta-robots-noindex',true)!=='1'||get_post_meta(844,'_yoast_wpseo_metadesc',true)!==''){WP_CLI::error('Original844 changed; inspect instead of overwriting');}
if(get_post_status(693)!=='draft'||hash('sha256',get_post_field('post_content',693))!=='946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5'){WP_CLI::error('Protected693 changed');}
$snapshot=array();foreach(get_posts(array('post_type'=>array('post','page','nav_menu_item'),'post_status'=>array('publish','draft'),'numberposts'=>-1,'suppress_filters'=>true))as$p){$snapshot[$p->ID]=array($p->post_title,$p->post_name,$p->post_type,$p->post_status,$p->post_content,get_post_meta($p->ID));}
if(!in_array('apply',$args??array(),true)){WP_CLI::success('Dry run:844 body/description only, original title/URL/publish/noindex/menu and browser records retained');return;}
$r=wp_update_post(wp_slash(array('ID'=>844,'post_content'=>$body)),true);if(is_wp_error($r)||get_post_field('post_content',844)!==$body){WP_CLI::error('Inspect partial apply before retry');}update_post_meta(844,'_yoast_wpseo_metadesc',$description);
if(function_exists('YoastSEO')){$x=YoastSEO()->classes->get(Yoast\WP\SEO\Repositories\Indexable_Repository::class)->find_by_id_and_type(844,'post',false);YoastSEO()->classes->get(Yoast\WP\SEO\Builders\Indexable_Builder::class)->build_for_id_and_type(844,'post',$x?:false);}
if(function_exists('wp_cache_post_change')){wp_cache_post_change(844);}
if(function_exists('prune_super_cache')&&function_exists('get_supercache_dir')){
    $slug=get_post_field('post_name',844);
    foreach(array_unique(array($slug,rawurlencode(rawurldecode($slug))))as$variant){prune_super_cache(get_supercache_dir().$variant.'/',true,false);}
}
foreach($snapshot as$id=>$before){$p=get_post($id);$after=array($p->post_title,$p->post_name,$p->post_type,$p->post_status,$p->post_content,get_post_meta($id));if($id===844){$before[4]=$body;$before[5]['_yoast_wpseo_metadesc']=array($description);}if($before!==$after){WP_CLI::error('Unexpected object/meta change:'.$id);}}
WP_CLI::success('844 body/description applied, all other page/post/menu/full metadata preserved. Browser storage untouched. Verify ordinary cached responses separately');
