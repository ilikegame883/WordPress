<?php
/** wp eval-file scripts/deploy-home-buying-780-20261023.php — guarded one-page update. */
if(!defined('WP_CLI')||!WP_CLI){http_response_code(404);exit;}
$backup=ABSPATH.'wp-content/ai-backups/nalkkul-before-home-buying-780-20261023.sql';
if(!is_file($backup)||filesize($backup)<1000||(fileperms($backup)&0777)!==0600)WP_CLI::error('Private backup required.');
$p=get_post(780);
if(!$p||$p->post_title!=='내집마련 종합 시뮬레이터'||$p->post_status!=='publish'||get_post_meta(780,'_yoast_wpseo_meta-robots-noindex',true)!=='1'||hash('sha256',$p->post_content)!=='14e15738e445f105b895fd09a299976bf5e23b3f16fc798bcae2133a179fbcf6')WP_CLI::error('Original780 changed.');
if(hash('sha256',get_post_field('post_content',693))!=='946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5')WP_CLI::error('Protected693 changed.');
$body=require dirname(__DIR__).'/content/pages/780-home-buying.php';
$r=wp_update_post(wp_slash(['ID'=>780,'post_content'=>$body]),true);if(is_wp_error($r)||get_post_field('post_content',780)!==$body)WP_CLI::error('Stored body differs.');
update_post_meta(780,'_yoast_wpseo_metadesc','입력 세금·중개보수·추가비용으로 매입 자금 부족액을 대조하고 고정금리 세 상환 방식과 조건부 청약 가점을 계산합니다. 실제 세액·대출 승인·당첨 판정은 하지 않습니다.');
if(function_exists('YoastSEO')){$repo=YoastSEO()->classes->get(Yoast\WP\SEO\Repositories\Indexable_Repository::class);$indexable=$repo->find_by_id_and_type(780,'post',false);YoastSEO()->classes->get(Yoast\WP\SEO\Builders\Indexable_Builder::class)->build_for_id_and_type(780,'post',$indexable?:false);}
if(function_exists('wp_cache_post_change'))wp_cache_post_change(780);
if(function_exists('prune_super_cache')&&function_exists('get_supercache_dir')){$path=wp_parse_url(get_permalink(780),PHP_URL_PATH);foreach(array_unique([$path,rawurldecode($path),preg_replace_callback('/%[a-f0-9]{2}/',fn($m)=>strtoupper($m[0]),$path)])as$v)if(!str_contains($v,'..')&&$v!=='/')prune_super_cache(get_supercache_dir().ltrim($v,'/'),true,true);}
WP_CLI::success('780 aligned; title/URL/publish/noindex retained; no global cache flush.');
