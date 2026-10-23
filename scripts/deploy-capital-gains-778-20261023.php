<?php
/** wp eval-file scripts/deploy-capital-gains-778-20261023.php — exact-body guarded one-off. */
if(!defined('WP_CLI')||!WP_CLI){http_response_code(404);exit;}
$backup=ABSPATH.'wp-content/ai-backups/nalkkul-before-capital-gains-778-20261023.sql';
if(!is_file($backup)||filesize($backup)<1000||(fileperms($backup)&0777)!==0600)WP_CLI::error('Private backup required.');
$p=get_post(778);if(!$p||$p->post_status!=='publish'||get_post_meta(778,'_yoast_wpseo_meta-robots-noindex',true)!=='1'||hash('sha256',$p->post_content)!=='38d8d34bbce0e2c1430d43193ed16e3fc7d535f15e60c1813cf9137771a72f08')WP_CLI::error('Original778 changed.');
$body=require dirname(__DIR__).'/content/pages/778-capital-gains-tax.php';$r=wp_update_post(wp_slash(['ID'=>778,'post_content'=>$body]),true);if(is_wp_error($r)||get_post_field('post_content',778)!==$body)WP_CLI::error('Stored body differs.');
update_post_meta(778,'_yoast_wpseo_metadesc','확인한 과세유형으로 등록주택·일반 해외상장주식의 차익·공제·세율을 비교합니다. 비과세 자동 판정·특례·신고 확정 세액은 제공하지 않습니다.');
if(class_exists('Yoast\\WP\\SEO\\Repositories\\Indexable_Repository')&&function_exists('YoastSEO')){$repo=YoastSEO()->classes->get(Yoast\WP\SEO\Repositories\Indexable_Repository::class);$indexable=$repo->find_by_id_and_type(778,'post',false);YoastSEO()->classes->get(Yoast\WP\SEO\Builders\Indexable_Builder::class)->build_for_id_and_type(778,'post',$indexable?:false);}
if(function_exists('wp_cache_post_change'))wp_cache_post_change(778);
if(function_exists('prune_super_cache')&&function_exists('get_supercache_dir')){$path=wp_parse_url(get_permalink(778),PHP_URL_PATH);foreach(array_unique([$path,rawurldecode($path),preg_replace_callback('/%[a-f0-9]{2}/',fn($m)=>strtoupper($m[0]),$path)])as$v)if(!str_contains($v,'..')&&$v!=='/')prune_super_cache(get_supercache_dir().ltrim($v,'/'),true,true);}
WP_CLI::success('778 body/description aligned; title/URL/publish/noindex retained.');
