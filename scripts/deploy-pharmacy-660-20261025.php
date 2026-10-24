<?php
/** wp eval-file scripts/deploy-pharmacy-660-20261025.php [apply]. Original-state guarded. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { http_response_code( 404 ); exit; }
$body = require dirname( __DIR__ ) . '/content/pages/660-pharmacy.php';
$description = '서울·부산·경기 10개 도시의 약국 주소와 연락처 후보를 조회합니다. 코드별 첫 20건 기준이며 거리순·현재 영업·약 재고는 확인하지 않습니다.';
foreach ( array( 'nalkkul-before-pharmacy-660-20261025.sql', 'pharmacy-660-before-20261025.xml' ) as $name ) {
    $path = WP_CONTENT_DIR . '/ai-backups/' . $name;
    if ( ! is_file( $path ) || filesize( $path ) < 1000 || ( fileperms( $path ) & 0777 ) !== 0600 ) { WP_CLI::error( 'Private backup required.' ); }
    $r = wp_safe_remote_get( home_url( '/wp-content/ai-backups/' . $name ), array( 'timeout' => 15, 'redirection' => 0 ) );
    if ( is_wp_error( $r ) || wp_remote_retrieve_response_code( $r ) !== 403 ) { WP_CLI::error( 'Backup must return403.' ); }
}
$xml = simplexml_load_file( WP_CONTENT_DIR . '/ai-backups/pharmacy-660-before-20261025.xml', SimpleXMLElement::class, LIBXML_NONET );
if ( ! $xml || count( $xml->channel->item ) !== 1 ) { WP_CLI::error( 'Expected one original660.' ); }
$item = $xml->channel->item; $wp = $item->children( 'http://wordpress.org/export/1.2/' ); $p = get_post( 660 );
$original = (string) $item->children( 'http://purl.org/rss/1.0/modules/content/' )->encoded;
if ( (int) $wp->post_id !== 660 || hash( 'sha256', $original ) !== '29c5b25ced25b02e07b914727526ff0aa738023f3810b6f6b53ce8adfc29639a'
    || ! $p || $p->post_content !== $original || $p->post_title !== (string) $item->title || $p->post_name !== (string) $wp->post_name
    || $p->post_status !== 'publish' || (string) $wp->status !== 'publish' || '1' === get_post_meta( 660, '_yoast_wpseo_meta-robots-noindex', true )
    || get_post_meta( 660, '_yoast_wpseo_metadesc', true ) !== '건강보험심사평가원 데이터로 서울, 부산, 경기도 10개 도시의 약국 주소와 연락처를 조회합니다. 영업 여부와 약 재고는 방문 전 전화로 확인하세요.' ) { WP_CLI::error( 'Original660 changed; inspect rather than overwrite.' ); }
if ( hash_file( 'sha256', WPMU_PLUGIN_DIR . '/pharmacy-finder.php' ) !== 'b87286c01874fc6291a518ead91dfcafd2c5e09435785bf607fb50447a4d10bd' ) { WP_CLI::error( 'Reviewed runtime changed.' ); }
$snapshot = array();
foreach ( get_posts( array( 'post_type' => array( 'post', 'page' ), 'post_status' => array( 'publish', 'draft' ), 'numberposts' => -1, 'suppress_filters' => true ) ) as $post ) {
    $snapshot[$post->ID] = array( $post->post_title, $post->post_name, $post->post_type, $post->post_status, $post->post_content, get_post_meta( $post->ID, '_yoast_wpseo_meta-robots-noindex', true ), get_post_meta( $post->ID, '_yoast_wpseo_metadesc', true ) );
}
if ( get_post_status( 693 ) !== 'draft' || hash( 'sha256', get_post_field( 'post_content', 693 ) ) !== '946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5' ) { WP_CLI::error( 'Protected693 changed.' ); }
if ( ! in_array( 'apply', $args ?? array(), true ) ) { WP_CLI::success( 'Dry run:660 body/description only, runtime/title/URL/visibility retained.' ); return; }
$url = get_permalink( 660 );
$r = wp_update_post( wp_slash( array( 'ID' => 660, 'post_content' => $body ) ), true );
if ( is_wp_error( $r ) || get_post_field( 'post_content', 660 ) !== $body ) { WP_CLI::error( 'Partial apply: inspect original backup before retry.' ); }
update_post_meta( 660, '_yoast_wpseo_metadesc', $description );
if ( function_exists( 'YoastSEO' ) ) {
    $indexable = YoastSEO()->classes->get( Yoast\WP\SEO\Repositories\Indexable_Repository::class )->find_by_id_and_type( 660, 'post', false );
    YoastSEO()->classes->get( Yoast\WP\SEO\Builders\Indexable_Builder::class )->build_for_id_and_type( 660, 'post', $indexable ?: false );
}
if ( function_exists( 'wp_cache_post_change' ) ) { wp_cache_post_change( 660 ); }
if ( function_exists( 'prune_super_cache' ) && function_exists( 'get_supercache_dir' ) ) { prune_super_cache( get_supercache_dir() . 'pharmacy/', true, true ); }
foreach ( $snapshot as $id => $before ) {
    $post = get_post( $id );
    $after = array( $post->post_title, $post->post_name, $post->post_type, $post->post_status, $post->post_content, get_post_meta( $id, '_yoast_wpseo_meta-robots-noindex', true ), get_post_meta( $id, '_yoast_wpseo_metadesc', true ) );
    if ( $id === 660 ) { $before[4] = $body; $before[6] = $description; }
    if ( $before !== $after ) { WP_CLI::error( 'Unexpected content/state change:' . $id ); }
}
WP_CLI::success( '660 body/description applied. All other published/draft bodies/state retained. Check ordinary caches separately.' );
