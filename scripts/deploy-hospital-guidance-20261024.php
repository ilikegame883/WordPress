<?php
/** wp eval-file scripts/deploy-hospital-guidance-20261024.php [apply]; default dry run. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { http_response_code( 404 ); exit; }
$plan = require dirname( __DIR__ ) . '/content/hospital-guidance-correction.php';
foreach ( array( 'nalkkul-before-hospital-guidance-20261024.sql', 'hospital-guidance-before-20261024.xml' ) as $name ) {
    $path = WP_CONTENT_DIR . '/ai-backups/' . $name;
    if ( ! is_file( $path ) || filesize( $path ) < 1000 || ( fileperms( $path ) & 0777 ) !== 0600 ) { WP_CLI::error( 'Private backup required.' ); }
    $r = wp_safe_remote_get( home_url( '/wp-content/ai-backups/' . $name ), array( 'timeout' => 15, 'redirection' => 0 ) );
    if ( is_wp_error( $r ) || wp_remote_retrieve_response_code( $r ) !== 403 ) { WP_CLI::error( 'Backup must return403.' ); }
}
$xml = simplexml_load_file( WP_CONTENT_DIR . '/ai-backups/hospital-guidance-before-20261024.xml', SimpleXMLElement::class, LIBXML_NONET );
$saved = array();
foreach ( $xml->channel->item as $item ) { $saved[(int) $item->children( 'http://wordpress.org/export/1.2/' )->post_id] = $item; }
if ( array_diff( array_keys( $saved ), array_keys( $plan['original_hashes'] ) ) || count( $saved ) !== 3 ) { WP_CLI::error( 'Expected exactly three original objects.' ); }
$bodies = array();
foreach ( $plan['original_hashes'] as $id => $hash ) {
    $p = get_post( $id ); $wp = $saved[$id]->children( 'http://wordpress.org/export/1.2/' );
    if ( ! $p || $p->post_status !== 'publish' || '1' === get_post_meta( $id, '_yoast_wpseo_meta-robots-noindex', true ) || hash( 'sha256', $p->post_content ) !== $hash
        || $p->post_title !== (string) $saved[$id]->title || $p->post_name !== (string) $wp->post_name || (string) $wp->status !== 'publish'
        || (string) $saved[$id]->children( 'http://purl.org/rss/1.0/modules/content/' )->encoded !== $p->post_content ) { WP_CLI::error( 'Original changed: ' . $id ); }
    $bodies[$id] = $plan['compose']( $id, $p->post_content );
    if ( str_contains( $bodies[$id], '<script' ) || str_contains( $bodies[$id], '<h1' ) ) { WP_CLI::error( 'Unexpected content.' ); }
}
if ( get_post_meta( 675, '_yoast_wpseo_metadesc', true ) !== '건강보험심사평가원 등 공공 의료 데이터를 바탕으로 지역별 병원, 진료과목, 주소, 연락처를 찾아보고 방문 전 확인할 수 있는 무료 도구입니다.' ) { WP_CLI::error( 'Original675 description changed.' ); }
$snapshot = array();
foreach ( get_posts( array( 'post_type' => array( 'post', 'page' ), 'post_status' => array( 'publish', 'draft' ), 'numberposts' => -1, 'suppress_filters' => true ) ) as $p ) {
    $snapshot[$p->ID] = array( $p->post_title, $p->post_name, $p->post_type, $p->post_status, $p->post_content, get_post_meta( $p->ID, '_yoast_wpseo_meta-robots-noindex', true ), get_post_meta( $p->ID, '_yoast_wpseo_metadesc', true ) );
}
if ( get_post_status( 693 ) !== 'draft' || hash( 'sha256', get_post_field( 'post_content', 693 ) ) !== '946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5' ) { WP_CLI::error( 'Protected693 changed.' ); }
if ( ! in_array( 'apply', $args ?? array(), true ) ) { WP_CLI::success( 'Dry run:350/675/1193 bodies and675 description only; no tool/runtime/visibility changes.' ); return; }
foreach ( $bodies as $id => $body ) {
    $url = get_permalink( $id );
    $result = wp_update_post( wp_slash( array( 'ID' => $id, 'post_content' => $body ) ), true );
    if ( is_wp_error( $result ) || get_post_field( 'post_content', $id ) !== $body ) { WP_CLI::error( 'Partial apply; inspect object/backups before retry: ' . $id ); }
    if ( isset( $plan['descriptions'][$id] ) ) { update_post_meta( $id, '_yoast_wpseo_metadesc', $plan['descriptions'][$id] ); }
    if ( function_exists( 'YoastSEO' ) ) {
        $repo = YoastSEO()->classes->get( Yoast\WP\SEO\Repositories\Indexable_Repository::class );
        $indexable = $repo->find_by_id_and_type( $id, 'post', false );
        YoastSEO()->classes->get( Yoast\WP\SEO\Builders\Indexable_Builder::class )->build_for_id_and_type( $id, 'post', $indexable ?: false );
    }
    if ( function_exists( 'wp_cache_post_change' ) ) { wp_cache_post_change( $id ); }
    if ( function_exists( 'prune_super_cache' ) && function_exists( 'get_supercache_dir' ) ) { $path = wp_parse_url( $url, PHP_URL_PATH ); if ( $path && $path !== '/' && ! str_contains( $path, '..' ) ) { prune_super_cache( get_supercache_dir() . ltrim( $path, '/' ), true, true ); } }
}
foreach ( $snapshot as $id => $before ) {
    $p = get_post( $id );
    $after = array( $p->post_title, $p->post_name, $p->post_type, $p->post_status, $p->post_content, get_post_meta( $id, '_yoast_wpseo_meta-robots-noindex', true ), get_post_meta( $id, '_yoast_wpseo_metadesc', true ) );
    if ( isset( $bodies[$id] ) ) { $before[4] = $bodies[$id]; }
    if ( isset( $plan['descriptions'][$id] ) ) { $before[6] = $plan['descriptions'][$id]; }
    if ( $before !== $after ) { WP_CLI::error( 'Unexpected content/state change: ' . $id ); }
}
WP_CLI::success( 'Three guidance bodies/one description aligned; other draft/published bodies and visibility retained. Verify ordinary caches separately.' );
