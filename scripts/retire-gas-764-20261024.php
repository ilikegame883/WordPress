<?php
/** Guarded retirement of764, menu821, one1092 recommendation. Default dry run. */
if (!defined('WP_CLI') || !WP_CLI) { http_response_code(404); exit; }
$backupFiles = [
    'nalkkul-before-gas-retirement-764-20261024.sql',
    'gas-764-menu-821-before-20261024.xml',
    'gas-link-1092-before-20261024.xml',
    'gas-station-before-retirement-20261024.txt',
];
foreach ($backupFiles as $file) {
    $path = WP_CONTENT_DIR.'/ai-backups/'.$file;
    if (!is_file($path) || filesize($path) < 1000 || (fileperms($path) & 0777) !== 0600) WP_CLI::error('Private backup missing/unsafe.');
}
if (hash_file('sha256',WP_CONTENT_DIR.'/ai-backups/gas-station-before-retirement-20261024.txt') !== '3311d22260378c8d94e0f674ff76d4d762a9460fe35583085ba1cabb39f9ac27') WP_CLI::error('Original plugin archive mismatch.');
if (!shortcode_exists('nalkkul_gasstation') || do_shortcode('[nalkkul_gasstation]') !== '<p role="status">주유소 가격 비교 서비스는 현재 제공하지 않습니다.</p>' ||
    function_exists('nalkkul_gas_fetch_avg_all') || function_exists('nalkkul_gas_demo_low10_data')) WP_CLI::error('Retired runtime required before DB change.');
$p = get_post(764); $m = get_post(821); $article = get_post(1092);
if (!$p || $p->post_type !== 'page' || $p->post_status !== 'publish' || $p->post_name !== 'gas-price' ||
    $p->post_title !== '주유소 가격 비교' || get_post_meta(764,'_yoast_wpseo_meta-robots-noindex',true) !== '1' ||
    hash('sha256',$p->post_content) !== '50301bda3e3c53c6fc8d3a4b5998df02c4b437da99a52325e1283f6bb861f7f5') WP_CLI::error('Original764 changed.');
if (!$m || $m->post_type !== 'nav_menu_item' || $m->post_status !== 'publish' || $m->post_title !== '주유소 가격 비교' ||
    get_post_meta(821,'_menu_item_url',true) !== 'https://nalkkul.com/gas-price/' ||
    get_post_meta(821,'_menu_item_menu_item_parent',true) !== '797' ||
    wp_get_object_terms(821,'nav_menu',['fields'=>'ids']) !== [15]) WP_CLI::error('Original menu821 changed.');
if (get_posts(['post_type'=>'nav_menu_item','post_status'=>'any','numberposts'=>1,'meta_key'=>'_menu_item_menu_item_parent','meta_value'=>821])) WP_CLI::error('Unexpected menu children.');
if (!$article || $article->post_status !== 'publish' || hash('sha256',$article->post_content) !== 'b0d26382554a29938d3d2c623301c7c3724268dfedd491e2ec920165efb45d30') WP_CLI::error('Original1092 changed.');
if (hash('sha256',get_post_field('post_content',693)) !== '946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5') WP_CLI::error('Protected693 changed.');
$old = '<li>⛽ <a href="https://nalkkul.com/gas-price/">전국 주유소 가격 비교</a> — 제주 렌터카 주유 전 필수 확인</li>';
if (substr_count($article->post_content,$old) !== 1) WP_CLI::error('Expected exactly one recommendation.');
$newBody = str_replace($old,'',$article->post_content);
if (hash('sha256',$newBody) !== '92a5255945927415a8a679233e3fc2e71d223225d0e1b315539ce0261b3ada3f') WP_CLI::error('Unexpected replacement.');
if (!in_array('apply',$args ?? [],true)) { WP_CLI::success('Dry run: draft764/menu821, remove one recommendation from1092. Backups/runtime/originals checked.'); return; }
$oldUrls = [764=>get_permalink(764),1092=>get_permalink(1092)];
foreach ([['ID'=>764,'post_status'=>'draft'],['ID'=>821,'post_status'=>'draft'],['ID'=>1092,'post_content'=>$newBody]] as $change) {
    $id = $change['ID']; $result = wp_update_post(wp_slash($change),true);
    if (is_wp_error($result)) WP_CLI::error('Update failed; inspect backups before retry.');
    if ($id !== 821 && function_exists('YoastSEO')) {
        $repo=YoastSEO()->classes->get(Yoast\WP\SEO\Repositories\Indexable_Repository::class);
        $i=$repo->find_by_id_and_type($id,'post',false);
        YoastSEO()->classes->get(Yoast\WP\SEO\Builders\Indexable_Builder::class)->build_for_id_and_type($id,'post',$i ?: false);
    }
    if (function_exists('wp_cache_post_change')) wp_cache_post_change($id);
}
// Scoped WP cache invalidation, not a global/server cache purge.
if (function_exists('prune_super_cache') && function_exists('get_supercache_dir')) {
    foreach ($oldUrls as $url) {
        $path=wp_parse_url($url,PHP_URL_PATH);
        if ($path && $path !== '/' && !str_contains($path,'..')) prune_super_cache(get_supercache_dir().ltrim($path,'/'),true,true);
    }
}
// Delete only retired-service transients, preserving unrelated API data and keys.
global $wpdb;
$names=$wpdb->get_col($wpdb->prepare("SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",$wpdb->esc_like('_transient_nalkkul_gas_').'%'));
$deleted=0;
foreach ($names as $name) { $key=substr($name,strlen('_transient_')); if (str_starts_with($key,'nalkkul_gas_')) { delete_transient($key); $deleted++; } }
if (get_post_status(764) !== 'draft' || get_post_status(821) !== 'draft' || get_post_field('post_content',1092) !== $newBody) WP_CLI::error('Retirement readback mismatch.');
WP_CLI::success('764/menu821 drafted, one1092 link removed; retired-service transients removed: '.$deleted.'. Check ordinary public routes separately.');
