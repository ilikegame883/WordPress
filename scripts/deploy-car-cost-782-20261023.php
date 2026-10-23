<?php
/** wp eval-file scripts/deploy-car-cost-782-20261023.php — guarded one-page alignment. */
if(!defined('WP_CLI')||!WP_CLI){http_response_code(404);exit;}
$backup=ABSPATH.'wp-content/ai-backups/nalkkul-before-car-cost-782-20261023.sql';
if(!is_file($backup)||filesize($backup)<1000||(fileperms($backup)&0777)!==0600)WP_CLI::error('Private backup required.');
$p=get_post(782);
if(!$p||$p->post_title!=='자동차 총비용 비교 계산기'||$p->post_status!=='publish'||get_post_meta(782,'_yoast_wpseo_meta-robots-noindex',true)!=='1'||hash('sha256',$p->post_content)!=='b0da075a87c31c983a38ff115e43e302c516fbb95b93107855c6fba86d1f3c0e')WP_CLI::error('Original782 changed.');
if(hash('sha256',get_post_field('post_content',693))!=='946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5')WP_CLI::error('Protected693 changed.');
$body=require dirname(__DIR__).'/content/pages/782-car-cost.php';
$r=wp_update_post(wp_slash(['ID'=>782,'post_content'=>$body]),true);if(is_wp_error($r)||get_post_field('post_content',782)!==$body)WP_CLI::error('Stored body differs.');
update_post_meta(782,'_yoast_wpseo_metadesc','같은 기간의 차량대금·유지비·입력 세금·금융비용·연말 매각가 가정으로 1~3대의 총 소유비용과 연도별 비용 차이를 비교합니다. 실제 가격·정책·구매 추천은 제공하지 않습니다.');
if(class_exists('Yoast\\WP\\SEO\\Repositories\\Indexable_Repository')&&function_exists('YoastSEO')){$repo=YoastSEO()->classes->get(Yoast\WP\SEO\Repositories\Indexable_Repository::class);$indexable=$repo->find_by_id_and_type(782,'post',false);YoastSEO()->classes->get(Yoast\WP\SEO\Builders\Indexable_Builder::class)->build_for_id_and_type(782,'post',$indexable?:false);}
if(function_exists('wp_cache_post_change'))wp_cache_post_change(782);
if(function_exists('prune_super_cache')&&function_exists('get_supercache_dir')){$path=wp_parse_url(get_permalink(782),PHP_URL_PATH);foreach(array_unique([$path,rawurldecode($path),preg_replace_callback('/%[a-f0-9]{2}/',fn($m)=>strtoupper($m[0]),$path)])as$v)if(!str_contains($v,'..')&&$v!=='/')prune_super_cache(get_supercache_dir().ltrim($v,'/'),true,true);}
WP_CLI::success('782 body/description aligned; title/URL/publish/noindex retained.');
