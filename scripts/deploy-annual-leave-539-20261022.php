<?php
/** wp eval-file scripts/deploy-annual-leave-539-20261022.php — one-off guarded update. */
if(!defined('WP_CLI')||!WP_CLI){http_response_code(404);exit;}
$backup=ABSPATH.'wp-content/ai-backups/nalkkul-before-annual-leave-539-20261022.sql';
if(!is_file($backup)||filesize($backup)<1000||(fileperms($backup)&0777)!==0600)WP_CLI::error('Private SQL backup required.');
$p=get_post(539);
if(!$p||$p->post_status!=='publish'||get_post_meta(539,'_yoast_wpseo_meta-robots-noindex',true)!=='1'||hash('sha256',$p->post_content)!=='6cf240767a11989d15008d8f702b62bf9e4d63b1903f93e7382c8676f1d8d52b')WP_CLI::error('Original page changed.');
$body=require dirname(__DIR__).'/content/pages/539-annual-leave-calculator.php';
$r=wp_update_post(wp_slash(['ID'=>539,'post_content'=>$body]),true);
if(is_wp_error($r)||get_post_field('post_content',539)!==$body)WP_CLI::error('Stored body differs.');
update_post_meta(539,'_yoast_wpseo_metadesc','입사일 기준 현재 부여기간과 확인한 출근 조건으로 연차 부여분·사용분을 점검합니다. 실제 잔여·이월·수당·회계연도 기준·퇴직 정산은 확정하지 않습니다.');
if(class_exists('Yoast\\WP\\SEO\\Repositories\\Indexable_Repository')&&function_exists('YoastSEO')){
 $repo=YoastSEO()->classes->get(Yoast\WP\SEO\Repositories\Indexable_Repository::class);
 $indexable=$repo->find_by_id_and_type(539,'post',false);
 YoastSEO()->classes->get(Yoast\WP\SEO\Builders\Indexable_Builder::class)->build_for_id_and_type(539,'post',$indexable?:false);
}
if(function_exists('wp_cache_post_change'))wp_cache_post_change(539);
if(function_exists('prune_super_cache')&&function_exists('get_supercache_dir'))prune_super_cache(get_supercache_dir().'annual-leave-calculator/',true,true);
WP_CLI::success('539 body/description aligned; title/URL/publish/noindex preserved.');
