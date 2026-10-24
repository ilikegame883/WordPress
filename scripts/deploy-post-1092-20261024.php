<?php
/** wp eval-file scripts/deploy-post-1092-20261024.php [apply]; one-object correction, default dry run. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { http_response_code( 404 ); exit; }
foreach ( array( 'nalkkul-before-post-1092-20261024.sql', 'post-1092-before-20261024.xml' ) as $name ) {
    $file = WP_CONTENT_DIR . '/ai-backups/' . $name;
    if ( ! is_file( $file ) || filesize( $file ) < 1000 || ( fileperms( $file ) & 0777 ) !== 0600 ) { WP_CLI::error( 'Private backup required.' ); }
    $r = wp_safe_remote_get( home_url( '/wp-content/ai-backups/' . $name ), array( 'timeout' => 15, 'redirection' => 0 ) );
    if ( is_wp_error( $r ) || wp_remote_retrieve_response_code( $r ) !== 403 ) { WP_CLI::error( 'Private backup must return403.' ); }
}
$p = get_post( 1092 );
if ( ! $p || $p->post_type !== 'post' || $p->post_status !== 'publish' || $p->post_title !== '제주항공 유아 동반 탑승 후기 — 가족관계증명서 준비부터 좌석 배정까지' || $p->post_name !== 'jeju-air-infant-family-cert'
    || hash( 'sha256', $p->post_content ) !== '92a5255945927415a8a679233e3fc2e71d223225d0e1b315539ce0261b3ada3f'
    || get_post_meta( 1092, '_yoast_wpseo_meta-robots-noindex', true ) !== '1' || get_post_meta( 1092, '_yoast_wpseo_metadesc', true ) !== '' ) { WP_CLI::error( 'Original1092 changed.' ); }
$xml = simplexml_load_file( WP_CONTENT_DIR . '/ai-backups/post-1092-before-20261024.xml', SimpleXMLElement::class, LIBXML_NONET ); $items = $xml->channel->item;
if ( count( $items ) !== 1 || (int) $items[0]->children( 'http://wordpress.org/export/1.2/' )->post_id !== 1092 || (string) $items[0]->children( 'http://purl.org/rss/1.0/modules/content/' )->encoded !== $p->post_content ) { WP_CLI::error( 'Original WXR mismatch.' ); }
foreach ( array( 693 => '946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5', 1075 => 'b437842d2ca747ca3bbc89526b57238d0870bec6f67a02503804aa86465e3e2e', 1079 => 'd350c03e36cb38d67995dee68924831f03563c0c910563dbf7104a1c427c29f4', 654 => 'a8f3a922445a87d028e157008cf4757064c227437e1aed6c39760ce5800f8098' ) as $id => $hash ) { if ( hash( 'sha256', get_post_field( 'post_content', $id ) ) !== $hash || get_post_status( $id ) !== ( $id === 693 ? 'draft' : 'publish' ) ) { WP_CLI::error( 'Retained object changed: ' . $id ); } }
$compose = require dirname( __DIR__ ) . '/content/posts/1092-infant-flight-correction.php'; $body = $compose( $p->post_content );
$description = '김해↔제주 유아 동반 탑승 기록을 보존하고 국내선 운임·서류·모바일 탑승권·좌석 안내를 정정했습니다. 개인 좌석 배정 경험과 현재 공식 조건을 구분합니다.';
if ( ! has_blocks( $body ) || str_contains( $body, '<script' ) || str_contains( $body, '<h1' ) ) { WP_CLI::error( 'Unexpected body artifact.' ); }
if ( ! in_array( 'apply', $args ?? array(), true ) ) { WP_CLI::success( 'Dry run:1092 body/description only; preserve actual flight section/title/URL/publish/noindex, no booking action.' ); return; }
$url = get_permalink( 1092 ); $result = wp_update_post( wp_slash( array( 'ID' => 1092, 'post_content' => $body ) ), true );
if ( is_wp_error( $result ) || get_post_field( 'post_content', 1092 ) !== $body ) { WP_CLI::error( 'Stored body mismatch; inspect backups before retry.' ); }
update_post_meta( 1092, '_yoast_wpseo_metadesc', $description );
if ( function_exists( 'YoastSEO' ) ) { $repo = YoastSEO()->classes->get( Yoast\WP\SEO\Repositories\Indexable_Repository::class ); $indexable = $repo->find_by_id_and_type( 1092, 'post', false ); YoastSEO()->classes->get( Yoast\WP\SEO\Builders\Indexable_Builder::class )->build_for_id_and_type( 1092, 'post', $indexable ?: false ); }
if ( function_exists( 'wp_cache_post_change' ) ) { wp_cache_post_change( 1092 ); }
if ( function_exists( 'prune_super_cache' ) && function_exists( 'get_supercache_dir' ) ) { $path = wp_parse_url( $url, PHP_URL_PATH ); if ( $path && $path !== '/' && ! str_contains( $path, '..' ) ) { prune_super_cache( get_supercache_dir() . ltrim( $path, '/' ), true, true ); } }
WP_CLI::success( '1092 corrected, original flight record retained; target Yoast/WP cache aligned. Verify ordinary responses separately.' );
