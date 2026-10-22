<?php
/** wp eval-file scripts/deploy-year-end-777-20261023.php — guarded one-off body alignment. */
if(!defined('WP_CLI')||!WP_CLI){http_response_code(404);exit;}
$backup=ABSPATH.'wp-content/ai-backups/nalkkul-before-year-end-777-20261023.sql';
if(!is_file($backup)||filesize($backup)<1000||(fileperms($backup)&0777)!==0600)WP_CLI::error('Private SQL backup required.');
// Original body or this pass's first deployed body, before clarifying sub-item medical limits.
$allowed=['6657794742f3bd77ff2072ba4af20ef9045ca4163cf996e880bf503d1eacb51a','d1cf553dd7f9086af5e127330b5bbdd8bded4e7cbc9c788184992560d3038ff6'];
$p=get_post(777);if(!$p||$p->post_status!=='publish'||get_post_meta(777,'_yoast_wpseo_meta-robots-noindex',true)!=='1'||!in_array(hash('sha256',$p->post_content),$allowed,true))WP_CLI::error('Original777 changed.');
$body=require dirname(__DIR__).'/content/pages/777-year-end-tax.php';
$r=wp_update_post(wp_slash(['ID'=>777,'post_content'=>$body]),true);if(is_wp_error($r)||get_post_field('post_content',777)!==$body)WP_CLI::error('Stored body differs.');
update_post_meta(777,'_yoast_wpseo_metadesc','2025년 귀속 일반 근로소득의 연봉·적격 지출과 실제 기납부 소득세로 두 공제 선택을 비교합니다. 지방세·특례·신고용 단수처리는 제외하며 환급을 보장하지 않습니다.');
if(class_exists('Yoast\\WP\\SEO\\Repositories\\Indexable_Repository')&&function_exists('YoastSEO')){$repo=YoastSEO()->classes->get(Yoast\WP\SEO\Repositories\Indexable_Repository::class);$indexable=$repo->find_by_id_and_type(777,'post',false);YoastSEO()->classes->get(Yoast\WP\SEO\Builders\Indexable_Builder::class)->build_for_id_and_type(777,'post',$indexable?:false);}
if(function_exists('wp_cache_post_change'))wp_cache_post_change(777);
if(function_exists('prune_super_cache')&&function_exists('get_supercache_dir')){$path=wp_parse_url(get_permalink(777),PHP_URL_PATH);foreach(array_unique([$path,rawurldecode($path),preg_replace_callback('/%[a-f0-9]{2}/',fn($m)=>strtoupper($m[0]),$path)])as$v)if(!str_contains($v,'..')&&$v!=='/')prune_super_cache(get_supercache_dir().ltrim($v,'/'),true,true);}
WP_CLI::success('777 body/description aligned; title/URL/publish/noindex retained.');
