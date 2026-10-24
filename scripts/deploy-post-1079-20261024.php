<?php
/** One-post historical/current policy correction. wp eval-file ... [apply], default dry run. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { http_response_code( 404 ); exit; }
foreach ( array( 'nalkkul-before-post-1079-20261024.sql', 'post-1079-before-20261024.xml' ) as $name ) {
    $file = WP_CONTENT_DIR . '/ai-backups/' . $name;
    if ( ! is_file( $file ) || filesize( $file ) < 1000 || ( fileperms( $file ) & 0777 ) !== 0600 ) { WP_CLI::error( 'Private backup required.' ); }
    $r = wp_safe_remote_get( home_url( '/wp-content/ai-backups/' . $name ), array( 'timeout' => 15, 'redirection' => 0 ) );
    if ( is_wp_error( $r ) || wp_remote_retrieve_response_code( $r ) !== 403 ) { WP_CLI::error( 'Backup must return403.' ); }
}
$p = get_post( 1079 );
$original_hash = '65b382efa79d2a8ad126b2eff53db9a07846038355c0c287c7276982a65e67b2';
$intermediate_hash = '1f1434d464793f4ba0bd02912974f4506ab5a4f843b6d8f6c04d998ab6402e9a';
$description = '2025년 개인 신청·수령 기록을 보존하고 2026년 하반기 공식 공고와 구분합니다. 소득·주택 기준, 신청기한과 증빙·지급 일정을 확인하세요.';
$is_intermediate = $p && hash( 'sha256', $p->post_content ) === $intermediate_hash;
if ( ! $p || $p->post_type !== 'post' || $p->post_status !== 'publish' || $p->post_title !== '서울시 자녀출산 무주택가구 주거비 지원 후기 — 신청부터 수령까지 4개월 기록'
    || $p->post_name !== '%ec%84%9c%ec%9a%b8%ec%8b%9c-%ec%9e%90%eb%85%80%ec%b6%9c%ec%82%b0-%eb%ac%b4%ec%a3%bc%ed%83%9d%ea%b0%80%ea%b5%ac-%ec%a3%bc%ea%b1%b0%eb%b9%84-%ec%a7%80%ec%9b%90-%ed%9b%84%ea%b8%b0'
    || ! in_array( hash( 'sha256', $p->post_content ), array( $original_hash, $intermediate_hash ), true )
    || get_post_meta( 1079, '_yoast_wpseo_meta-robots-noindex', true ) !== '1'
    || get_post_meta( 1079, '_yoast_wpseo_metadesc', true ) !== ( $is_intermediate ? $description : '' ) ) { WP_CLI::error( 'Reviewed1079 state changed.' ); }
$xml = simplexml_load_file( WP_CONTENT_DIR . '/ai-backups/post-1079-before-20261024.xml', SimpleXMLElement::class, LIBXML_NONET );
$items = $xml->channel->item;
$original_body = (string) $items[0]->children( 'http://purl.org/rss/1.0/modules/content/' )->encoded;
if ( count( $items ) !== 1 || (int) $items[0]->children( 'http://wordpress.org/export/1.2/' )->post_id !== 1079 || hash( 'sha256', $original_body ) !== $original_hash ) { WP_CLI::error( 'Original WXR mismatch.' ); }
foreach ( array( 693 => '946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5', 1075 => 'b437842d2ca747ca3bbc89526b57238d0870bec6f67a02503804aa86465e3e2e', 1092 => '92a5255945927415a8a679233e3fc2e71d223225d0e1b315539ce0261b3ada3f' ) as $id => $hash ) { if ( hash( 'sha256', get_post_field( 'post_content', $id ) ) !== $hash || get_post_status( $id ) !== ( $id === 693 ? 'draft' : 'publish' ) ) { WP_CLI::error( 'Retained object changed: ' . $id ); } }
$compose = require dirname( __DIR__ ) . '/content/posts/1079-housing-correction.php'; $body = $compose( $original_body );
if ( ! has_blocks( $body ) || str_contains( $body, '<script' ) || str_contains( $body, '<h1' ) ) { WP_CLI::error( 'Unexpected body artifact.' ); }
if ( ! in_array( 'apply', $args ?? array(), true ) ) { WP_CLI::success( 'Dry run:1079 body/description only; retain title/URL/publish/noindex and original experience/photos.' ); return; }
$url = get_permalink( 1079 ); $result = wp_update_post( wp_slash( array( 'ID' => 1079, 'post_content' => $body ) ), true );
if ( is_wp_error( $result ) || get_post_field( 'post_content', 1079 ) !== $body ) { WP_CLI::error( 'Stored body mismatch; inspect backups before retry.' ); }
update_post_meta( 1079, '_yoast_wpseo_metadesc', $description );
if ( function_exists( 'YoastSEO' ) ) { $repo = YoastSEO()->classes->get( Yoast\WP\SEO\Repositories\Indexable_Repository::class ); $indexable = $repo->find_by_id_and_type( 1079, 'post', false ); YoastSEO()->classes->get( Yoast\WP\SEO\Builders\Indexable_Builder::class )->build_for_id_and_type( 1079, 'post', $indexable ?: false ); }
if ( function_exists( 'wp_cache_post_change' ) ) { wp_cache_post_change( 1079 ); }
if ( function_exists( 'prune_super_cache' ) && function_exists( 'get_supercache_dir' ) ) { $path = wp_parse_url( $url, PHP_URL_PATH ); foreach ( array_unique( array( $path, rawurldecode( $path ), preg_replace_callback( '/%[a-f0-9]{2}/', static fn( $m ) => strtoupper( $m[0] ), $path ) ) ) as $variant ) { if ( $variant && $variant !== '/' && ! str_contains( $variant, '..' ) ) { prune_super_cache( get_supercache_dir() . ltrim( $variant, '/' ), true, true ); } } }
WP_CLI::success( '1079 corrected with original experience/photos preserved; target Yoast/WP cache aligned. Verify ordinary responses.' );
