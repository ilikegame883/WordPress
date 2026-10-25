<?php
/** wp eval-file scripts/deploy-land-price-770-20261025.php [apply]; guarded, default dry-run. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { http_response_code(404);exit; }
$body=require dirname(__DIR__).'/content/pages/770-land-price.php';
$description='개별공시지가 공식 조회처와 기준일·지번 확인 방법을 안내하고, 직접 입력한 면적과 원/㎡ 단가의 단순 합계를 계산합니다. 시가·세금 추정은 제공하지 않습니다.';
foreach(array('nalkkul-before-land-price-770-20261025.sql','land-price-770-before-20261025.xml','land-price-before-20261025.txt') as $name){
    $path=WP_CONTENT_DIR.'/ai-backups/'.$name;
    if(!is_file($path)||filesize($path)<1000||(fileperms($path)&0777)!==0600){WP_CLI::error('Private backup required');}
    $r=wp_safe_remote_get(home_url('/wp-content/ai-backups/'.$name),array('timeout'=>15,'redirection'=>0));
    if(is_wp_error($r)||wp_remote_retrieve_response_code($r)!==403){WP_CLI::error('Backup403 required');}
}
if(hash_file('sha256',WP_CONTENT_DIR.'/ai-backups/land-price-before-20261025.txt')!=='4bfd3a5266ad5f226e4aa8d629e326a50ea4a7469bf8d766d5d58ccabc7504f0'||hash_file('sha256',WPMU_PLUGIN_DIR.'/land-price.php')!=='ee600338a051039036f8dd6d4182f7f09d627aa036d9a978c91e2b8344650c93'){WP_CLI::error('Reviewed source changed');}
$xml=simplexml_load_file(WP_CONTENT_DIR.'/ai-backups/land-price-770-before-20261025.xml',SimpleXMLElement::class,LIBXML_NONET);
if(!$xml||count($xml->channel->item)!==1){WP_CLI::error('One original770 required');}
$item=$xml->channel->item;$wp=$item->children('http://wordpress.org/export/1.2/');$original=(string)$item->children('http://purl.org/rss/1.0/modules/content/')->encoded;$p=get_post(770);
if((int)$wp->post_id!==770||hash('sha256',$original)!=='55967f6a4ed8a17ec1d65c726e9486ce83faf629ace4082eb0cab68020a0fdeb'||!$p||$p->post_content!==$original||$p->post_status!=='publish'||$p->post_title!==(string)$item->title||$p->post_name!==(string)$wp->post_name||$p->post_modified_gmt!=='2026-04-14 02:08:50'||get_post_meta(770,'_yoast_wpseo_meta-robots-noindex',true)!=='1'||get_post_meta(770,'_yoast_wpseo_metadesc',true)!==''){WP_CLI::error('Original770 changed; inspect instead of reapplying');}
$snapshot=array();foreach(get_posts(array('post_type'=>array('page','post','nav_menu_item'),'post_status'=>array('publish','draft'),'numberposts'=>-1,'suppress_filters'=>true)) as $p){$snapshot[$p->ID]=array($p->post_title,$p->post_name,$p->post_type,$p->post_status,$p->post_content,get_post_meta($p->ID));}
if(hash('sha256',get_post_field('post_content',693))!=='946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5'||get_post_status(693)!=='draft'||get_option('nalkkul_lp_page_created')!=='1'||get_post_status(810)!=='publish'||get_post_meta(810,'_menu_item_url',true)!=='https://nalkkul.com/land-price/'){WP_CLI::error('Protected page or original setup/menu changed');}
if(!in_array('apply',$args??array(),true)){WP_CLI::success('Dry run:770 body/description only; title/URL/publish/noindex/menu retained');return;}
$r=wp_update_post(wp_slash(array('ID'=>770,'post_content'=>$body)),true);
if(is_wp_error($r)||get_post_field('post_content',770)!==$body){WP_CLI::error('Inspect partial operation before retry');}
update_post_meta(770,'_yoast_wpseo_metadesc',$description);
if(function_exists('YoastSEO')){$x=YoastSEO()->classes->get(Yoast\WP\SEO\Repositories\Indexable_Repository::class)->find_by_id_and_type(770,'post',false);YoastSEO()->classes->get(Yoast\WP\SEO\Builders\Indexable_Builder::class)->build_for_id_and_type(770,'post',$x?:false);}
if(function_exists('wp_cache_post_change')){wp_cache_post_change(770);}
if(function_exists('prune_super_cache')&&function_exists('get_supercache_dir')){prune_super_cache(get_supercache_dir().'land-price/',true,true);}
foreach($snapshot as $id=>$before){$p=get_post($id);$after=array($p->post_title,$p->post_name,$p->post_type,$p->post_status,$p->post_content,get_post_meta($id));if($id===770){$before[4]=$body;$before[5]['_yoast_wpseo_metadesc']=array($description);}if($before!==$after){WP_CLI::error('Unexpected object/meta change:'.$id);}}
WP_CLI::success('770 body/description applied; other content/menu/full metadata retained. Verify ordinary HTML cache separately');
