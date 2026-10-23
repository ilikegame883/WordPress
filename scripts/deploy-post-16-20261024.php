<?php
/** Guarded one-post correction. wp eval-file ... [apply]; default dry run. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { http_response_code( 404 ); exit; }
foreach ( array( 'nalkkul-before-post-16-20261024.sql', 'post-16-before-20261024.xml' ) as $name ) {
    $path = WP_CONTENT_DIR . '/ai-backups/' . $name;
    if ( ! is_file( $path ) || filesize( $path ) < 1000 || ( fileperms( $path ) & 0777 ) !== 0600 ) { WP_CLI::error( 'Private backup required.' ); }
}
$p = get_post( 16 );
if ( ! $p || $p->post_type !== 'post' || $p->post_status !== 'publish' || $p->post_name !== 'google-search-console-setup'
    || $p->post_title !== 'Google Search Console 등록 및 사이트맵 제출 방법'
    || hash( 'sha256', $p->post_content ) !== '266441b2c9e3c4314f74d3fc408eda61b06cf126bbe6f12b48a459e7f667b699'
    || get_post_meta( 16, '_yoast_wpseo_meta-robots-noindex', true ) !== '1'
    || get_post_meta( 16, '_yoast_wpseo_metadesc', true ) !== '' ) { WP_CLI::error( 'Original16 changed; inspect before editing.' ); }
foreach ( array(
    693 => '946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5',
    654 => 'a8f3a922445a87d028e157008cf4757064c227437e1aed6c39760ce5800f8098',
    737 => 'e76fe99bc6b4a8f89ab6ff4133ccfa1f6720ad71c3805235e2c62f29e5cf3697',
    1188 => 'd80fe52f3143140f2d36ad51c3180b7bee1239af37f655060dc2925931a25371',
) as $id => $hash ) {
    if ( get_post_status( $id ) !== 'publish' || hash( 'sha256', get_post_field( 'post_content', $id ) ) !== $hash ) { WP_CLI::error( 'Retained object changed: ' . $id ); }
}
if ( get_post_status( 1069 ) !== 'draft' || get_post_status( 764 ) !== 'draft' ) { WP_CLI::error( 'Prior withdrawals changed.' ); }
$body = require dirname( __DIR__ ) . '/content/posts/016-search-console.php';
$description = '날꿀닷컴의 직접 사이트맵 주소와 속성·소유권 확인, 저장된 검사와 실제 URL 테스트의 차이를 정리합니다. 색인 요청은 등록·AdSense 승인을 보장하지 않습니다.';
if ( ! is_string( $body ) || ! has_blocks( $body ) || str_contains( $body, '<script' ) || str_contains( $body, '<h1' ) ) { WP_CLI::error( 'Unexpected body artifact.' ); }
if ( ! in_array( 'apply', $args ?? array(), true ) ) { WP_CLI::success( 'Dry run: correct only16 body/description; retain title/URL/publish/noindex and other objects.' ); return; }
$url = get_permalink( 16 );
$result = wp_update_post( wp_slash( array( 'ID' => 16, 'post_content' => $body ) ), true );
if ( is_wp_error( $result ) || get_post_field( 'post_content', 16 ) !== $body ) { WP_CLI::error( 'Stored body mismatch; inspect backups before retry.' ); }
update_post_meta( 16, '_yoast_wpseo_metadesc', $description );
if ( function_exists( 'YoastSEO' ) ) {
    $repo = YoastSEO()->classes->get( Yoast\WP\SEO\Repositories\Indexable_Repository::class );
    $indexable = $repo->find_by_id_and_type( 16, 'post', false );
    YoastSEO()->classes->get( Yoast\WP\SEO\Builders\Indexable_Builder::class )->build_for_id_and_type( 16, 'post', $indexable ?: false );
}
if ( function_exists( 'wp_cache_post_change' ) ) { wp_cache_post_change( 16 ); }
if ( function_exists( 'prune_super_cache' ) && function_exists( 'get_supercache_dir' ) ) {
    $path = wp_parse_url( $url, PHP_URL_PATH );
    if ( $path && $path !== '/' && ! str_contains( $path, '..' ) ) { prune_super_cache( get_supercache_dir() . ltrim( $path, '/' ), true, true ); }
}
WP_CLI::success( '16 body/description corrected; title/URL/publish/noindex retained. Target cache only; no account submission.' );
