<?php
/** wp eval-file scripts/deploy-real-estate-659-20261024.php [apply]; default dry run. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { http_response_code( 404 ); exit; }
foreach ( array( 'nalkkul-before-real-estate-659-20261024.sql', 'real-estate-659-before-20261024.xml', 'real-estate-before-20261024.txt' ) as $name ) {
    $file = WP_CONTENT_DIR . '/ai-backups/' . $name;
    if ( ! is_file( $file ) || filesize( $file ) < 1000 || ( fileperms( $file ) & 0777 ) !== 0600 ) { WP_CLI::error( 'Private backup required.' ); }
    $r = wp_safe_remote_get( home_url( '/wp-content/ai-backups/' . $name ), array( 'timeout' => 15, 'redirection' => 0 ) );
    if ( is_wp_error( $r ) || wp_remote_retrieve_response_code( $r ) !== 403 ) { WP_CLI::error( 'Backup must return403.' ); }
}
if ( hash_file( 'sha256', WP_CONTENT_DIR . '/ai-backups/real-estate-before-20261024.txt' ) !== '44087896fd6be6f9ac3b9d1bb61f6721b67fe54e98d21fca546666583e81916f' ) { WP_CLI::error( 'Original runtime archive changed.' ); }
$originals = array( 659 => 'c42474e69e3e0624daa983724eb0b3d625ea034fd63ea6c4232ab124f2d74e96', 1199 => 'ce6bc5f181966a397f05995ef2bc43e9d5b0feab2166f627395ddee977ff2fe4' );
$xml = simplexml_load_file( WP_CONTENT_DIR . '/ai-backups/real-estate-659-before-20261024.xml', SimpleXMLElement::class, LIBXML_NONET );
$saved = array(); foreach ( $xml->channel->item as $item ) { $saved[(int) $item->children( 'http://wordpress.org/export/1.2/' )->post_id] = $item; }
if ( count( $saved ) !== 2 || array_diff( array_keys( $saved ), array_keys( $originals ) ) ) { WP_CLI::error( 'Expected exactly659/1199 originals.' ); }
foreach ( $originals as $id => $hash ) {
    $p = get_post( $id ); $wp = $saved[$id]->children( 'http://wordpress.org/export/1.2/' ); $meta = array(); foreach ( $wp->postmeta as $m ) { $meta[(string) $m->meta_key] = (string) $m->meta_value; }
    if ( ! $p || $p->post_status !== 'publish' || hash( 'sha256', $p->post_content ) !== $hash || $p->post_title !== (string) $saved[$id]->title || $p->post_name !== (string) $wp->post_name
        || (string) $wp->status !== 'publish' || (string) $saved[$id]->children( 'http://purl.org/rss/1.0/modules/content/' )->encoded !== $p->post_content
        || get_post_meta( $id, '_yoast_wpseo_metadesc', true ) !== ( $meta['_yoast_wpseo_metadesc'] ?? '' ) || '1' === get_post_meta( $id, '_yoast_wpseo_meta-robots-noindex', true ) ) { WP_CLI::error( 'Original object changed: ' . $id ); }
}
if ( get_post_status( 693 ) !== 'draft' || hash( 'sha256', get_post_field( 'post_content', 693 ) ) !== '946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5' ) { WP_CLI::error( 'Protected693 changed.' ); }
$bodies = array( 659 => require dirname( __DIR__ ) . '/content/pages/659-real-estate.php', 1199 => require dirname( __DIR__ ) . '/content/posts/1199-real-estate-comparison.php' );
$descriptions = array( 659 => '서울 자치구·계약월별 아파트 매매 신고 자료를 100건씩 조회하고 단지·전용면적·계약일·해제 표식을 비교합니다. 표본·저장 응답의 한계를 구분합니다.', 1199 => '서울 매매·전월세 조회의 범위, 페이지 제한, 단지·면적·계약일 대조 순서를 안내합니다. 실제 거래가 아닌 가상 비율 예시와 판정 한계를 구분합니다.' );
$snapshot = array();
foreach ( get_posts( array( 'post_type' => array( 'post', 'page' ), 'post_status' => array( 'publish', 'draft' ), 'numberposts' => -1, 'suppress_filters' => true ) ) as $p ) { $snapshot[$p->ID] = array( $p->post_title, $p->post_name, $p->post_status, hash( 'sha256', $p->post_content ), get_post_meta( $p->ID, '_yoast_wpseo_meta-robots-noindex', true ), get_post_meta( $p->ID, '_yoast_wpseo_metadesc', true ) ); }
if ( ! in_array( 'apply', $args ?? array(), true ) ) { WP_CLI::success( 'Dry run:659/1199 bodies/descriptions only; same title/URL/public/index permission. Backups verified.' ); return; }
foreach ( $bodies as $id => $body ) {
    $url = get_permalink( $id ); $result = wp_update_post( wp_slash( array( 'ID' => $id, 'post_content' => $body ) ), true );
    if ( is_wp_error( $result ) || get_post_field( 'post_content', $id ) !== $body ) { WP_CLI::error( 'Partial apply; inspect original backup before retry: ' . $id ); }
    update_post_meta( $id, '_yoast_wpseo_metadesc', $descriptions[$id] );
    if ( function_exists( 'YoastSEO' ) ) { $repo = YoastSEO()->classes->get( Yoast\WP\SEO\Repositories\Indexable_Repository::class ); $indexable = $repo->find_by_id_and_type( $id, 'post', false ); YoastSEO()->classes->get( Yoast\WP\SEO\Builders\Indexable_Builder::class )->build_for_id_and_type( $id, 'post', $indexable ?: false ); }
    if ( function_exists( 'wp_cache_post_change' ) ) { wp_cache_post_change( $id ); }
    if ( function_exists( 'prune_super_cache' ) && function_exists( 'get_supercache_dir' ) ) { $path = wp_parse_url( $url, PHP_URL_PATH ); if ( $path && $path !== '/' && ! str_contains( $path, '..' ) ) { prune_super_cache( get_supercache_dir() . ltrim( $path, '/' ), true, true ); } }
}
foreach ( $snapshot as $id => $before ) {
    $p = get_post( $id ); $after = array( $p->post_title, $p->post_name, $p->post_status, hash( 'sha256', $p->post_content ), get_post_meta( $id, '_yoast_wpseo_meta-robots-noindex', true ), get_post_meta( $id, '_yoast_wpseo_metadesc', true ) );
    if ( isset( $bodies[$id] ) ) { $before[3] = hash( 'sha256', $bodies[$id] ); $before[5] = $descriptions[$id]; }
    if ( $before !== $after ) { WP_CLI::error( 'Unexpected object change: ' . $id ); }
}
WP_CLI::success( '659/1199 body/description aligned; other public/draft content retained. Target Yoast/WPcache only; ordinary responses still require verification.' );
