<?php
/** One-post editorial withdrawal, original retained. Default: dry run. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { http_response_code( 404 ); exit; }
foreach ( array( 'nalkkul-before-air-post-1069-20261024.sql', 'air-post-1069-before-20261024.xml' ) as $file ) {
    $path = WP_CONTENT_DIR . '/ai-backups/' . $file;
    if ( ! is_file( $path ) || filesize( $path ) < 1000 || ( fileperms( $path ) & 0777 ) !== 0600 ) {
        WP_CLI::error( 'Private backup missing or unsafe.' );
    }
}
$post = get_post( 1069 );
$original_hash = '9189e9cb00e23b4409b59ead0370100e64cf6e5b27e6f112b5a32ad3d34ecdfd';
if ( ! $post || $post->post_type !== 'post' || $post->post_status !== 'publish'
    || $post->post_title !== '서울·인천 초미세먼지 \'나쁨\' — 4월에도 방심 금물, 지역별 대기질 비교'
    || hash( 'sha256', $post->post_content ) !== $original_hash
    || get_post_meta( 1069, '_yoast_wpseo_meta-robots-noindex', true ) !== '1' ) {
    WP_CLI::error( 'Original1069 differs; inspect before changing.' );
}
foreach ( array(
    693 => '946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5',
    654 => 'a8f3a922445a87d028e157008cf4757064c227437e1aed6c39760ce5800f8098',
    737 => 'e76fe99bc6b4a8f89ab6ff4133ccfa1f6720ad71c3805235e2c62f29e5cf3697',
    1186 => '8196f9a0abb6d5dd4f41a6cf39c91d8d7164582ae529913dca42bfdfb48b76c5',
    1188 => 'd80fe52f3143140f2d36ad51c3180b7bee1239af37f655060dc2925931a25371',
) as $id => $hash ) {
    if ( get_post_status( $id ) !== 'publish' || hash( 'sha256', get_post_field( 'post_content', $id ) ) !== $hash ) {
        WP_CLI::error( 'Protected/retained object changed: ' . $id );
    }
}
if ( ! in_array( 'apply', $args ?? array(), true ) ) {
    WP_CLI::success( 'Dry run: draft only1069; retain title, slug, body and existing noindex. Private backups and retained objects checked.' );
    return;
}
$old_url = get_permalink( $post );
$result = wp_update_post( array( 'ID' => 1069, 'post_status' => 'draft' ), true );
if ( is_wp_error( $result ) ) { WP_CLI::error( 'Withdrawal failed; inspect state before retry.' ); }
if ( get_post_status( 1069 ) !== 'draft' || hash( 'sha256', get_post_field( 'post_content', 1069 ) ) !== $original_hash ) {
    WP_CLI::error( 'Readback mismatch; inspect backups without a full-database restore.' );
}
if ( function_exists( 'YoastSEO' ) ) {
    $repo = YoastSEO()->classes->get( Yoast\WP\SEO\Repositories\Indexable_Repository::class );
    $indexable = $repo->find_by_id_and_type( 1069, 'post', false );
    YoastSEO()->classes->get( Yoast\WP\SEO\Builders\Indexable_Builder::class )->build_for_id_and_type( 1069, 'post', $indexable ?: false );
}
if ( function_exists( 'wp_cache_post_change' ) ) { wp_cache_post_change( 1069 ); }
if ( function_exists( 'prune_super_cache' ) && function_exists( 'get_supercache_dir' ) ) {
    $path = wp_parse_url( $old_url, PHP_URL_PATH );
    foreach ( array_unique( array( $path, rawurldecode( $path ), preg_replace_callback( '/%[a-f0-9]{2}/', static fn( $m ) => strtoupper( $m[0] ), $path ) ) ) as $variant ) {
        if ( $variant && $variant !== '/' && ! str_contains( $variant, '..' ) ) {
            prune_super_cache( get_supercache_dir() . ltrim( $variant, '/' ), true, true );
        }
    }
}
WP_CLI::success( '1069 withdrawn with original retained; target Yoast/WP cache only. Verify anonymous URLs separately.' );
