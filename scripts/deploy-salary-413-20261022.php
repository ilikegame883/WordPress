<?php
/** One-off scoped update: wp eval-file scripts/deploy-salary-413-20261022.php */
if(!defined('WP_CLI')||!WP_CLI){http_response_code(404);exit;}
$backup=ABSPATH.'wp-content/ai-backups/nalkkul-before-salary-413-20261022.sql';
if(!is_file($backup)||filesize($backup)<1000||(fileperms($backup)&0777)!==0600)WP_CLI::error('Private DB backup required.');
$p=get_post(413);
if(!$p||$p->post_status!=='publish'||hash('sha256',$p->post_content)!=='108ff04ac39dfa9bb9041a6c938e5bc10ab7286222946d012d286588a3686538'||get_post_meta(413,'_yoast_wpseo_meta-robots-noindex',true)!=='1')WP_CLI::error('Original page/status/noindex changed.');
$body=require dirname(__DIR__).'/content/pages/413-salary-calculator.php';
$result=wp_update_post(wp_slash(['ID'=>413,'post_content'=>$body]),true);
if(is_wp_error($result)||get_post_field('post_content',413)!==$body)WP_CLI::error('Page update failed.');
update_post_meta(413,'_yoast_wpseo_metadesc','2026년 적용월별 공식 근로소득 간이세액표와 보험료 가정으로 연봉의 월 실수령액을 추정합니다. 가족·자녀·원천징수 비율과 명세서 보험료 직접 입력을 지원합니다.');
if(class_exists('Yoast\\WP\\SEO\\Repositories\\Indexable_Repository')&&function_exists('YoastSEO')){
 $repo=YoastSEO()->classes->get(Yoast\WP\SEO\Repositories\Indexable_Repository::class);
 $indexable=$repo->find_by_id_and_type(413,'post',false);
 YoastSEO()->classes->get(Yoast\WP\SEO\Builders\Indexable_Builder::class)->build_for_id_and_type(413,'post',$indexable?:false);
}
if(function_exists('wp_cache_post_change'))wp_cache_post_change(413);
if(function_exists('prune_super_cache')&&function_exists('get_supercache_dir'))prune_super_cache(get_supercache_dir().'salary-calculator/',true,true);
WP_CLI::success('Page 413 body/description aligned. Title, URL, publish, noindex preserved; verify ordinary cache separately.');
