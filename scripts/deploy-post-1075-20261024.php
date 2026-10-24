<?php
/** wp eval-file scripts/deploy-post-1075-20261024.php [apply]; one-object correction, default dry run. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { http_response_code( 404 ); exit; }
foreach ( array( 'nalkkul-before-post-1075-20261024.sql', 'post-1075-before-20261024.xml' ) as $name ) {
    $file = WP_CONTENT_DIR . '/ai-backups/' . $name;
    if ( ! is_file( $file ) || filesize( $file ) < 1000 || ( fileperms( $file ) & 0777 ) !== 0600 ) { WP_CLI::error( 'Private backup required.' ); }
    $r = wp_safe_remote_get( home_url( '/wp-content/ai-backups/' . $name ), array( 'timeout' => 15, 'redirection' => 0 ) );
    if ( is_wp_error( $r ) || wp_remote_retrieve_response_code( $r ) !== 403 ) { WP_CLI::error( 'Original backup must return403.' ); }
}
$p = get_post( 1075 );
if ( ! $p || $p->post_type !== 'post' || $p->post_status !== 'publish' || $p->post_title !== '노비프록스 (지루성피부염, 비듬치료제)후기'
    || $p->post_name !== '%eb%85%b8%eb%b9%84%ed%94%84%eb%a1%9d%ec%8a%a4-%ec%a7%80%eb%a3%a8%ec%84%b1%ed%94%bc%eb%b6%80%ec%97%bc-%eb%b9%84%eb%93%ac%ec%b9%98%eb%a3%8c%ec%a0%9c%ed%9b%84%ea%b8%b0'
    || hash( 'sha256', $p->post_content ) !== '0c888da9a4f3cc00614403beec43093bc1ac31a89963272e7b425abb46e82028'
    || get_post_meta( 1075, '_yoast_wpseo_meta-robots-noindex', true ) !== '1'
    || get_post_meta( 1075, '_yoast_wpseo_metadesc', true ) !== '' ) { WP_CLI::error( 'Original1075 changed; inspect before editing.' ); }
$xml = simplexml_load_file( WP_CONTENT_DIR . '/ai-backups/post-1075-before-20261024.xml', SimpleXMLElement::class, LIBXML_NONET );
$items = $xml->channel->item;
if ( count( $items ) !== 1 || (int) $items[0]->children( 'http://wordpress.org/export/1.2/' )->post_id !== 1075
    || (string) $items[0]->children( 'http://purl.org/rss/1.0/modules/content/' )->encoded !== $p->post_content ) { WP_CLI::error( 'Original WXR mismatch.' ); }
$retained = array( 693 => '946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5', 1079 => '65b382efa79d2a8ad126b2eff53db9a07846038355c0c287c7276982a65e67b2', 1092 => '92a5255945927415a8a679233e3fc2e71d223225d0e1b315539ce0261b3ada3f' );
foreach ( $retained as $id => $hash ) { if ( get_post_status( $id ) !== ( $id === 693 ? 'draft' : 'publish' ) || hash( 'sha256', get_post_field( 'post_content', $id ) ) !== $hash ) { WP_CLI::error( 'Retained object changed: ' . $id ); } }
$compose = require dirname( __DIR__ ) . '/content/posts/1075-review-correction.php';
$body = $compose( $p->post_content );
$description = '기존 사진과 구매·사용감 기록을 보존하고, 확인되지 않은 AI 상담의 진단·병용·용법 권고를 제외했습니다. 개인 후기는 치료 효과나 약 선택의 근거가 아닙니다.';
if ( ! has_blocks( $body ) || str_contains( $body, '<script' ) || str_contains( $body, '<h1' ) ) { WP_CLI::error( 'Unexpected body artifact.' ); }
if ( ! in_array( 'apply', $args ?? array(), true ) ) { WP_CLI::success( 'Dry run: preserve original experience/photos; replace only appended AI medical advice with correction/source notes. Title/URL/publish/noindex retained.' ); return; }
$url = get_permalink( 1075 );
$result = wp_update_post( wp_slash( array( 'ID' => 1075, 'post_content' => $body ) ), true );
if ( is_wp_error( $result ) || get_post_field( 'post_content', 1075 ) !== $body ) { WP_CLI::error( 'Stored body mismatch; inspect backups before retry.' ); }
update_post_meta( 1075, '_yoast_wpseo_metadesc', $description );
if ( function_exists( 'YoastSEO' ) ) {
    $repo = YoastSEO()->classes->get( Yoast\WP\SEO\Repositories\Indexable_Repository::class );
    $indexable = $repo->find_by_id_and_type( 1075, 'post', false );
    YoastSEO()->classes->get( Yoast\WP\SEO\Builders\Indexable_Builder::class )->build_for_id_and_type( 1075, 'post', $indexable ?: false );
}
if ( function_exists( 'wp_cache_post_change' ) ) { wp_cache_post_change( 1075 ); }
if ( function_exists( 'prune_super_cache' ) && function_exists( 'get_supercache_dir' ) ) {
    $path = wp_parse_url( $url, PHP_URL_PATH );
    foreach ( array_unique( array( $path, rawurldecode( $path ), preg_replace_callback( '/%[a-f0-9]{2}/', static fn( $m ) => strtoupper( $m[0] ), $path ) ) ) as $variant ) {
        if ( $variant && $variant !== '/' && ! str_contains( $variant, '..' ) ) { prune_super_cache( get_supercache_dir() . ltrim( $variant, '/' ), true, true ); }
    }
}
WP_CLI::success( '1075 corrected; exact experience/photos retained, no new diagnosis/dosing. Verify ordinary cache separately.' );
