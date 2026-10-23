<?php
/** wp eval-file scripts/deploy-post-740-20261023.php — guarded one-post correction. */
if(!defined('WP_CLI')||!WP_CLI){http_response_code(404);exit;}
$backup=ABSPATH.'wp-content/ai-backups/nalkkul-before-post-740-20261023.sql';
if(!is_file($backup)||filesize($backup)<1000||(fileperms($backup)&0777)!==0600)WP_CLI::error('Private backup required.');
$p=get_post(740);
if(!$p||$p->post_title!=='워드프레스에서 공공데이터 API 활용하기 (4) — 수익화 전략과 운영 노하우'||$p->post_status!=='publish'||get_post_meta(740,'_yoast_wpseo_meta-robots-noindex',true)!=='1'||hash('sha256',$p->post_content)!=='fd2da660e8b78a2235170f6f92ea7f154373debdad1fee74d4b45fb9e579a02c')WP_CLI::error('Original740 changed.');
if(hash('sha256',get_post_field('post_content',693))!=='946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5')WP_CLI::error('Protected693 changed.');
$body=require dirname(__DIR__).'/content/posts/740-tool-operations.php';$r=wp_update_post(wp_slash(['ID'=>740,'post_title'=>'워드프레스에서 공공데이터 API 활용하기 (4) — 도구 운영 점검과 데이터 신뢰성','post_content'=>$body]),true);if(is_wp_error($r)||get_post_field('post_content',740)!==$body)WP_CLI::error('Stored body differs.');
update_post_meta(740,'_yoast_wpseo_metadesc','날꿀닷컴의 측정·수집 시각, 실패·저장 응답, API와 HTML 캐시 차이 및 조회 기록 보관을 실제 구현에 맞춰 정리합니다. 수익·색인·AdSense 승인을 보장하지 않습니다.');
if(function_exists('YoastSEO')){$repo=YoastSEO()->classes->get(Yoast\WP\SEO\Repositories\Indexable_Repository::class);$indexable=$repo->find_by_id_and_type(740,'post',false);YoastSEO()->classes->get(Yoast\WP\SEO\Builders\Indexable_Builder::class)->build_for_id_and_type(740,'post',$indexable?:false);}
if(function_exists('wp_cache_post_change'))wp_cache_post_change(740);
if(function_exists('prune_super_cache')&&function_exists('get_supercache_dir')){$path=wp_parse_url(get_permalink(740),PHP_URL_PATH);foreach(array_unique([$path,rawurldecode($path),preg_replace_callback('/%[a-f0-9]{2}/',fn($m)=>strtoupper($m[0]),$path)])as$v)if(!str_contains($v,'..')&&$v!=='/')prune_super_cache(get_supercache_dir().ltrim($v,'/'),true,true);}
WP_CLI::success('740 title/body/description aligned; URL/publish/noindex retained, no global flush.');
