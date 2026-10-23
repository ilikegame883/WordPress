<?php
/** wp eval-file scripts/deploy-compound-781-20261023.php — guarded one-object publication. */
if(!defined('WP_CLI')||!WP_CLI){http_response_code(404);exit;}
$backup=ABSPATH.'wp-content/ai-backups/nalkkul-before-compound-781-20261023.sql';
if(!is_file($backup)||filesize($backup)<1000||(fileperms($backup)&0777)!==0600)WP_CLI::error('Private backup required.');
$p=get_post(781);if(!$p||$p->post_title!=='적립식 투자 복리 시뮬레이터'||$p->post_status!=='publish'||get_post_meta(781,'_yoast_wpseo_meta-robots-noindex',true)!=='1'||hash('sha256',$p->post_content)!=='c336e1ace6c6c929cf010f6e5c433b56f84dfb80bc28ca7433e4aff3267ad789')WP_CLI::error('Original781 changed.');
if(hash('sha256',get_post_field('post_content',693))!=='946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5')WP_CLI::error('Protected693 changed.');
$body=require dirname(__DIR__).'/content/pages/781-compound-invest.php';$r=wp_update_post(wp_slash(['ID'=>781,'post_content'=>$body]),true);if(is_wp_error($r)||get_post_field('post_content',781)!==$body)WP_CLI::error('Stored body differs.');
update_post_meta(781,'_yoast_wpseo_metadesc','고정 가격변동·적립·배당 가정으로 투자 잔액과 보유 현금을 비교합니다. 배당 재투자와 현금 수령, 세전과 직접 차감 가정을 분리하며 실제 세금·상품 추천은 제공하지 않습니다.');
if(class_exists('Yoast\\WP\\SEO\\Repositories\\Indexable_Repository')&&function_exists('YoastSEO')){$repo=YoastSEO()->classes->get(Yoast\WP\SEO\Repositories\Indexable_Repository::class);$indexable=$repo->find_by_id_and_type(781,'post',false);YoastSEO()->classes->get(Yoast\WP\SEO\Builders\Indexable_Builder::class)->build_for_id_and_type(781,'post',$indexable?:false);}
if(function_exists('wp_cache_post_change'))wp_cache_post_change(781);
if(function_exists('prune_super_cache')&&function_exists('get_supercache_dir')){$path=wp_parse_url(get_permalink(781),PHP_URL_PATH);foreach(array_unique([$path,rawurldecode($path),preg_replace_callback('/%[a-f0-9]{2}/',fn($m)=>strtoupper($m[0]),$path)])as$v)if(!str_contains($v,'..')&&$v!=='/')prune_super_cache(get_supercache_dir().ltrim($v,'/'),true,true);}
WP_CLI::success('781 body/description aligned; title/URL/publish/noindex unchanged.');
