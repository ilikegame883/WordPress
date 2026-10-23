<?php
if(!defined('WP_CLI')||!WP_CLI){http_response_code(404);exit;}
foreach(['nalkkul-before-parking-772-20261023.sql','parking-772-before-20261023.xml']as$file){$path=ABSPATH.'wp-content/ai-backups/'.$file;if(!is_file($path)||filesize($path)<1000||(fileperms($path)&0777)!==0600)WP_CLI::error('Private backup required.');}
$p=get_post(772);if(!$p||$p->post_title!=='주차장 찾기'||$p->post_name!=='parking'||$p->post_status!=='publish'||get_post_meta(772,'_yoast_wpseo_meta-robots-noindex',true)!=='1'||hash('sha256',$p->post_content)!=='67ecebdcaf2f27c4c63d973f21e12e009816e8b18ce12038ee8fc970ad4e465d')WP_CLI::error('Original772 changed.');
if(hash('sha256',get_post_field('post_content',693))!=='946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5')WP_CLI::error('Protected693 changed.');
$m=nalkkul_pk_manifest();if(is_wp_error($m))WP_CLI::error('Verified official snapshot required.');
$body=require dirname(__DIR__).'/content/pages/772-parking.php';$r=wp_update_post(wp_slash(['ID'=>772,'post_content'=>$body]),true);if(is_wp_error($r)||get_post_field('post_content',772)!==$body)WP_CLI::error('Stored body mismatch.');
update_post_meta(772,'_yoast_wpseo_metadesc','공식 주차장 저장자료의 지역·이름·기준일·단위요금을 검색하고 직접 확인한 요금 가정으로 단일 방문 비용을 계산합니다. 실시간 빈자리·실제 청구액은 판정하지 않습니다.');
if(function_exists('YoastSEO')){$repo=YoastSEO()->classes->get(Yoast\WP\SEO\Repositories\Indexable_Repository::class);$i=$repo->find_by_id_and_type(772,'post',false);YoastSEO()->classes->get(Yoast\WP\SEO\Builders\Indexable_Builder::class)->build_for_id_and_type(772,'post',$i?:false);}
if(function_exists('wp_cache_post_change'))wp_cache_post_change(772);if(function_exists('prune_super_cache')&&function_exists('get_supercache_dir'))prune_super_cache(get_supercache_dir().'parking/',true,true);
WP_CLI::success('772 body/description aligned; title/URL/publish/noindex retained; no global flush.');
