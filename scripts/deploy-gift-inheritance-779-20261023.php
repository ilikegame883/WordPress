<?php
/** wp eval-file scripts/deploy-gift-inheritance-779-20261023.php — guarded one-off. */
if(!defined('WP_CLI')||!WP_CLI){http_response_code(404);exit;}
$backup=ABSPATH.'wp-content/ai-backups/nalkkul-before-gift-inheritance-779-20261023.sql';
if(!is_file($backup)||filesize($backup)<1000||(fileperms($backup)&0777)!==0600)WP_CLI::error('Private backup required.');
$p=get_post(779);if(!$p||$p->post_status!=='publish'||get_post_meta(779,'_yoast_wpseo_meta-robots-noindex',true)!=='1'||!in_array(hash('sha256',$p->post_content),['a8b9035b1d68181ff4a52c84b4aeb73cf4e4aa7a188b1897ae33ab121add5b86','3941e37919300b10c034efdb8ab1e8a1c142566e69863afd1dc870f9df45505a'],true))WP_CLI::error('Original/intermediate779 changed.');
$body=require dirname(__DIR__).'/content/pages/779-gift-inheritance-tax.php';$r=wp_update_post(wp_slash(['ID'=>779,'post_content'=>$body]),true);if(is_wp_error($r)||get_post_field('post_content',779)!==$body)WP_CLI::error('Stored body differs.');
update_post_meta(779,'_yoast_wpseo_metadesc','확인한 일반 증여·상속 조건으로 누적 증여, 종전세액, 가족 구성과 재산별 공제를 비교합니다. 지원 범위와 예외를 확인하세요.');
if(class_exists('Yoast\\WP\\SEO\\Repositories\\Indexable_Repository')&&function_exists('YoastSEO')){$repo=YoastSEO()->classes->get(Yoast\WP\SEO\Repositories\Indexable_Repository::class);$indexable=$repo->find_by_id_and_type(779,'post',false);YoastSEO()->classes->get(Yoast\WP\SEO\Builders\Indexable_Builder::class)->build_for_id_and_type(779,'post',$indexable?:false);}
if(function_exists('wp_cache_post_change'))wp_cache_post_change(779);
if(function_exists('prune_super_cache')&&function_exists('get_supercache_dir')){$path=wp_parse_url(get_permalink(779),PHP_URL_PATH);foreach(array_unique([$path,rawurldecode($path),preg_replace_callback('/%[a-f0-9]{2}/',fn($m)=>strtoupper($m[0]),$path)])as$v)if(!str_contains($v,'..')&&$v!=='/')prune_super_cache(get_supercache_dir().ltrim($v,'/'),true,true);}
WP_CLI::success('779 body/description aligned; title/URL/publish/noindex retained.');
