<?php
/** One-post evidence-based correction; wp eval-file ... [apply]. Default dry run. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { http_response_code( 404 ); exit; }
foreach ( array( 'nalkkul-before-post-60-20261024.sql', 'post-60-before-20261024.xml' ) as $name ) {
    $path = WP_CONTENT_DIR . '/ai-backups/' . $name;
    if ( ! is_file( $path ) || filesize( $path ) < 1000 || ( fileperms( $path ) & 0777 ) !== 0600 ) { WP_CLI::error( 'Private backup required.' ); }
    $r = wp_safe_remote_get( home_url( '/wp-content/ai-backups/' . $name ), array( 'redirection' => 0, 'timeout' => 15 ) );
    if ( is_wp_error( $r ) || wp_remote_retrieve_response_code( $r ) !== 403 ) { WP_CLI::error( 'Backup access must return403.' ); }
}
$p = get_post( 60 );
if ( ! $p || $p->post_type !== 'post' || $p->post_status !== 'publish'
    || $p->post_title !== 'API란? 비개발자도 이해하는 완벽 가이드 — 일상 속 예시부터 공공데이터 호출까지'
    || $p->post_name !== 'api%eb%9e%80-%eb%b9%84%ea%b0%9c%eb%b0%9c%ec%9e%90%eb%a5%bc-%ec%9c%84%ed%95%9c-%ec%89%ac%ec%9a%b4-%ec%84%a4%eb%aa%85'
    || hash( 'sha256', $p->post_content ) !== '8a54a080c7ce05dcc1e625ff781ec24b64633547941db808f453ff08c4966500'
    || get_post_meta( 60, '_yoast_wpseo_meta-robots-noindex', true ) !== '1'
    || get_post_meta( 60, '_yoast_wpseo_metadesc', true ) !== 'API의 뜻과 요청·응답 구조를 식당 비유와 일상 서비스 사례로 이해하고, 공공데이터 API 호출 방식과 오류 확인법까지 살펴봅니다.' ) { WP_CLI::error( 'Original60 changed; inspect before applying.' ); }
$xml = simplexml_load_file( WP_CONTENT_DIR . '/ai-backups/post-60-before-20261024.xml', SimpleXMLElement::class, LIBXML_NONET );
if ( count( $xml->channel->item ) !== 1 || (int) $xml->channel->item[0]->children( 'http://wordpress.org/export/1.2/' )->post_id !== 60
    || hash( 'sha256', (string) $xml->channel->item[0]->children( 'http://purl.org/rss/1.0/modules/content/' )->encoded ) !== hash( 'sha256', $p->post_content ) ) { WP_CLI::error( 'Original WXR mismatch.' ); }
if ( get_post_status( 693 ) !== 'draft' || hash( 'sha256', get_post_field( 'post_content', 693 ) ) !== '946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5' ) { WP_CLI::error( 'Protected693 changed.' ); }
$body = require dirname( __DIR__ ) . '/content/posts/060-api-guide.php';
$title = 'API란? 날꿀닷컴 도구로 이해하는 공공데이터 요청과 응답';
$description = '약국·미세먼지 도구의 실제 구현과 공개 페이지 조회로 API 요청·응답을 설명합니다. 제공기관, 결과코드, 부분 조회, 캐시와 이용조건을 구분합니다.';
if ( ! is_string( $body ) || ! has_blocks( $body ) || str_contains( $body, '<script' ) || str_contains( $body, '<h1' ) ) { WP_CLI::error( 'Unexpected body artifact.' ); }
if ( ! in_array( 'apply', $args ?? array(), true ) ) { WP_CLI::success( 'Dry run: correct only60 title/body/description; preserve URL/publish/noindex and other objects.' ); return; }
$url = get_permalink( 60 );
$result = wp_update_post( wp_slash( array( 'ID' => 60, 'post_title' => $title, 'post_content' => $body ) ), true );
if ( is_wp_error( $result ) || get_post_field( 'post_content', 60 ) !== $body || get_post_field( 'post_title', 60 ) !== $title ) { WP_CLI::error( 'Stored content mismatch; inspect backups, do not blindly retry.' ); }
update_post_meta( 60, '_yoast_wpseo_metadesc', $description );
if ( function_exists( 'YoastSEO' ) ) {
    $repo = YoastSEO()->classes->get( Yoast\WP\SEO\Repositories\Indexable_Repository::class );
    $indexable = $repo->find_by_id_and_type( 60, 'post', false );
    YoastSEO()->classes->get( Yoast\WP\SEO\Builders\Indexable_Builder::class )->build_for_id_and_type( 60, 'post', $indexable ?: false );
}
if ( function_exists( 'wp_cache_post_change' ) ) { wp_cache_post_change( 60 ); }
if ( function_exists( 'prune_super_cache' ) && function_exists( 'get_supercache_dir' ) ) {
    $path = wp_parse_url( $url, PHP_URL_PATH );
    foreach ( array_unique( array( $path, rawurldecode( $path ), preg_replace_callback( '/%[a-f0-9]{2}/', static fn( $m ) => strtoupper( $m[0] ), $path ) ) ) as $variant ) {
        if ( $variant && $variant !== '/' && ! str_contains( $variant, '..' ) ) { prune_super_cache( get_supercache_dir() . ltrim( $variant, '/' ), true, true ); }
    }
}
WP_CLI::success( '60 corrected; original URL/publish/noindex retained, target Yoast/WP cache aligned. Verify ordinary responses separately.' );
