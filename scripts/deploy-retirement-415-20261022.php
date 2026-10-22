<?php
/** wp eval-file scripts/deploy-retirement-415-20261022.php — one-off guarded update. */
if(!defined('WP_CLI')||!WP_CLI){http_response_code(404);exit;}
$backup=ABSPATH.'wp-content/ai-backups/nalkkul-before-retirement-415-20261022.sql';
if(!is_file($backup)||filesize($backup)<1000||(fileperms($backup)&0777)!==0600)WP_CLI::error('Private SQL backup required.');
$p=get_post(415);
$body=require dirname(__DIR__).'/content/pages/415-retirement-calculator.php';
$firstPass=str_replace('href="/sitemap-page/"','href="/tools/"',$body);
$expected=['a9bff8f159ae4c73d852bffdc98b99dfbad48ae274a64c945ce369f8bc7f9a82',hash('sha256',$firstPass)];
if(!$p||$p->post_status!=='publish'||get_post_meta(415,'_yoast_wpseo_meta-robots-noindex',true)!=='1'||!in_array(hash('sha256',$p->post_content),$expected,true))WP_CLI::error('Original page changed.');
$r=wp_update_post(wp_slash(['ID'=>415,'post_content'=>$body]),true);
if(is_wp_error($r)||get_post_field('post_content',415)!==$body)WP_CLI::error('Stored body differs.');
update_post_meta(415,'_yoast_wpseo_metadesc','실제 산정기간의 일수와 임금 합계, 확인한 1일 통상임금으로 일반 퇴직금의 세전 참고액을 계산합니다. 휴직·중간정산·DC 적립금·세금은 계산하지 않습니다.');
if(class_exists('Yoast\\WP\\SEO\\Repositories\\Indexable_Repository')&&function_exists('YoastSEO')){
 $repo=YoastSEO()->classes->get(Yoast\WP\SEO\Repositories\Indexable_Repository::class);
 $indexable=$repo->find_by_id_and_type(415,'post',false);
 YoastSEO()->classes->get(Yoast\WP\SEO\Builders\Indexable_Builder::class)->build_for_id_and_type(415,'post',$indexable?:false);
}
if(function_exists('wp_cache_post_change'))wp_cache_post_change(415);
if(function_exists('prune_super_cache')&&function_exists('get_supercache_dir'))prune_super_cache(get_supercache_dir().'retirement-calculator/',true,true);
WP_CLI::success('415 body/description aligned; title/URL/publish/noindex preserved.');
