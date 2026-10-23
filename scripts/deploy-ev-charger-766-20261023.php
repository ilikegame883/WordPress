<?php
/** wp eval-file scripts/deploy-ev-charger-766-20261023.php — one guarded object. */
if (!defined('WP_CLI') || !WP_CLI) { http_response_code(404); exit; }
foreach(['nalkkul-before-ev-charger-766-20261023.sql','ev-charger-766-before-20261023.xml'] as $file) {
    $path=ABSPATH.'wp-content/ai-backups/'.$file;
    if (!is_file($path) || filesize($path)<1000 || (fileperms($path)&0777)!==0600) WP_CLI::error('Private backup required.');
}
$p=get_post(766);
if (!$p || $p->post_title!=='전기차 충전소' || $p->post_name!=='ev-charger' || $p->post_status!=='publish'
    || get_post_meta(766,'_yoast_wpseo_meta-robots-noindex',true)!=='1'
    || hash('sha256',$p->post_content)!=='cb4f927247bd4644aee4d8baf00eabd0c07c5610e98aa4028cf3d34fa2f57c41') WP_CLI::error('Original766 changed.');
if (hash('sha256',get_post_field('post_content',693))!=='946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5') WP_CLI::error('Protected693 changed.');
$body=require dirname(__DIR__).'/content/pages/766-ev-charger.php';
$r=wp_update_post(wp_slash(['ID'=>766,'post_content'=>$body]),true);
if (is_wp_error($r) || get_post_field('post_content',766)!==$body) WP_CLI::error('Stored body mismatch.');
update_post_meta(766,'_yoast_wpseo_metadesc','지역·시군구별 충전소와 충전기 정보를 페이지 단위로 조회하고 출처·수신 시각·이용 제한을 대조합니다. 실제 충전 가능·예약·요금을 보장하지 않습니다.');
if (function_exists('YoastSEO')) {
    $repo=YoastSEO()->classes->get(Yoast\WP\SEO\Repositories\Indexable_Repository::class);
    $indexable=$repo->find_by_id_and_type(766,'post',false);
    YoastSEO()->classes->get(Yoast\WP\SEO\Builders\Indexable_Builder::class)->build_for_id_and_type(766,'post',$indexable?:false);
}
if (function_exists('wp_cache_post_change')) wp_cache_post_change(766);
if (function_exists('prune_super_cache') && function_exists('get_supercache_dir')) prune_super_cache(get_supercache_dir().'ev-charger/',true,true);
WP_CLI::success('766 body/description aligned; title/URL/publish/noindex retained; no global cache flush.');
