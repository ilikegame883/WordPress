<?php
/** wp eval-file scripts/deploy-jeonse-784-20261023.php — exact-body guarded one-off. */
if(!defined('WP_CLI')||!WP_CLI){http_response_code(404);exit;}
$backup=ABSPATH.'wp-content/ai-backups/nalkkul-before-jeonse-784-20261023.sql';
if(!is_file($backup)||filesize($backup)<1000||(fileperms($backup)&0777)!==0600)WP_CLI::error('Private backup required.');
$p=get_post(784);if(!$p||$p->post_title!=='전세 안전진단'||$p->post_status!=='publish'||get_post_meta(784,'_yoast_wpseo_meta-robots-noindex',true)!=='1'||hash('sha256',$p->post_content)!=='cca0a8440cae91de9b5ef67aa33142b8bf335555144be312e90f65b94fccd616')WP_CLI::error('Original784 changed.');
$body=require dirname(__DIR__).'/content/pages/784-jeonse-comparison.php';$r=wp_update_post(wp_slash(['ID'=>784,'post_title'=>'전세 보증금·선순위 비교','post_content'=>$body]),true);if(is_wp_error($r)||get_post_field('post_content',784)!==$body)WP_CLI::error('Stored body differs.');
update_post_meta(784,'_yoast_wpseo_title','전세 보증금·선순위 비교 - 날꿀닷컴');
update_post_meta(784,'_yoast_wpseo_metadesc','확인한 전세 보증금·선순위 금액과 두 처분가 가정을 비교합니다. 안전 등급·실제 회수율·보증 가입 심사는 제공하지 않습니다.');
if(class_exists('Yoast\\WP\\SEO\\Repositories\\Indexable_Repository')&&function_exists('YoastSEO')){$repo=YoastSEO()->classes->get(Yoast\WP\SEO\Repositories\Indexable_Repository::class);$indexable=$repo->find_by_id_and_type(784,'post',false);YoastSEO()->classes->get(Yoast\WP\SEO\Builders\Indexable_Builder::class)->build_for_id_and_type(784,'post',$indexable?:false);}
if(function_exists('wp_cache_post_change'))wp_cache_post_change(784);
if(function_exists('prune_super_cache')&&function_exists('get_supercache_dir')){$path=wp_parse_url(get_permalink(784),PHP_URL_PATH);foreach(array_unique([$path,rawurldecode($path),preg_replace_callback('/%[a-f0-9]{2}/',fn($m)=>strtoupper($m[0]),$path)])as$v)if(!str_contains($v,'..')&&$v!=='/')prune_super_cache(get_supercache_dir().ltrim($v,'/'),true,true);}
WP_CLI::success('784 title/body/metadata aligned; existing URL/publish/noindex retained.');
