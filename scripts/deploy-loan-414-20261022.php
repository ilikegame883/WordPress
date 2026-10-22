<?php
/** wp eval-file scripts/deploy-loan-414-20261022.php — one-off guarded update. */
if(!defined('WP_CLI')||!WP_CLI){http_response_code(404);exit;}
$backup=ABSPATH.'wp-content/ai-backups/nalkkul-before-loan-414-20261022.sql';
if(!is_file($backup)||filesize($backup)<1000||(fileperms($backup)&0777)!==0600)WP_CLI::error('Private SQL backup required.');
$p=get_post(414);
if(!$p||$p->post_status!=='publish'||get_post_meta(414,'_yoast_wpseo_meta-robots-noindex',true)!=='1'||hash('sha256',$p->post_content)!=='11d8b40a147a994548c097bc83a1c10dc0675f32bd38a3f7e389d3bb3d0338e4')WP_CLI::error('Original page changed.');
$body=require dirname(__DIR__).'/content/pages/414-loan-calculator.php';
$r=wp_update_post(wp_slash(['ID'=>414,'post_content'=>$body]),true);
if(is_wp_error($r)||get_post_field('post_content',414)!==$body)WP_CLI::error('Stored body differs.');
update_post_meta(414,'_yoast_wpseo_metadesc','고정금리 월 계산 모형으로 세 상환 방식의 첫 회차·마지막 납부액·총 이자와 원 단위 상환표를 비교합니다. 실제 대출의 일수·수수료·승인 심사는 반영하지 않습니다.');
if(class_exists('Yoast\\WP\\SEO\\Repositories\\Indexable_Repository')&&function_exists('YoastSEO')){
 $repo=YoastSEO()->classes->get(Yoast\WP\SEO\Repositories\Indexable_Repository::class);
 $indexable=$repo->find_by_id_and_type(414,'post',false);
 YoastSEO()->classes->get(Yoast\WP\SEO\Builders\Indexable_Builder::class)->build_for_id_and_type(414,'post',$indexable?:false);
}
if(function_exists('wp_cache_post_change'))wp_cache_post_change(414);
if(function_exists('prune_super_cache')&&function_exists('get_supercache_dir'))prune_super_cache(get_supercache_dir().'loan-calculator/',true,true);
WP_CLI::success('414 body/description aligned, original title/URL/publish/noindex preserved. Check ordinary cache separately.');
