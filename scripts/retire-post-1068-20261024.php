<?php
/** Guarded one-article withdrawal; no protected dashboard/code/provider change. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { http_response_code( 404 ); exit; }
foreach ( array( 'nalkkul-before-post-1068-20261024.sql', 'post-1068-before-20261024.xml' ) as $file ) {
    $path = WP_CONTENT_DIR . '/ai-backups/' . $file;
    if ( ! is_file( $path ) || filesize( $path ) < 1000 || ( fileperms( $path ) & 0777 ) !== 0600 ) { WP_CLI::error( 'Private original backup required.' ); }
}
$p = get_post( 1068 ); $original = '9914a1318487016af72180f3a2abf53704444c290b3871fbc588bb8e94764098';
if ( ! $p || $p->post_type !== 'post' || $p->post_status !== 'publish'
    || $p->post_title !== '4월 14일 KOSPI 2.74% 급등 — 삼성전자·SK하이닉스 기술적 분석과 향후 전망'
    || get_post_meta( 1068, '_yoast_wpseo_meta-robots-noindex', true ) !== '1'
    || hash( 'sha256', $p->post_content ) !== $original ) { WP_CLI::error( 'Original1068 changed.' ); }
foreach ( array(
    693 => '946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5',
    16 => 'fd66733c6325b28425a39780dc0a466858b46854d44a265ff645c436e065c975',
    654 => 'a8f3a922445a87d028e157008cf4757064c227437e1aed6c39760ce5800f8098',
) as $id => $hash ) {
    if ( get_post_status( $id ) !== 'publish' || hash( 'sha256', get_post_field( 'post_content', $id ) ) !== $hash ) { WP_CLI::error( 'Protected/retained object changed: ' . $id ); }
}
if ( ! in_array( 'apply', $args ?? array(), true ) ) { WP_CLI::success( 'Dry run: draft1068 only, retain original. Protected693 and sources unchanged.' ); return; }
$url = get_permalink( 1068 );
$result = wp_update_post( array( 'ID' => 1068, 'post_status' => 'draft' ), true );
if ( is_wp_error( $result ) || get_post_status( 1068 ) !== 'draft' || hash( 'sha256', get_post_field( 'post_content', 1068 ) ) !== $original ) { WP_CLI::error( 'Withdrawal readback mismatch; inspect original backup before retry.' ); }
if ( function_exists( 'YoastSEO' ) ) {
    $repo = YoastSEO()->classes->get( Yoast\WP\SEO\Repositories\Indexable_Repository::class );
    $indexable = $repo->find_by_id_and_type( 1068, 'post', false );
    YoastSEO()->classes->get( Yoast\WP\SEO\Builders\Indexable_Builder::class )->build_for_id_and_type( 1068, 'post', $indexable ?: false );
}
if ( function_exists( 'wp_cache_post_change' ) ) { wp_cache_post_change( 1068 ); }
if ( function_exists( 'prune_super_cache' ) && function_exists( 'get_supercache_dir' ) ) {
    $path = wp_parse_url( $url, PHP_URL_PATH );
    foreach ( array_unique( array( $path, rawurldecode( $path ), preg_replace_callback( '/%[a-f0-9]{2}/', static fn( $m ) => strtoupper( $m[0] ), $path ) ) ) as $variant ) {
        if ( $variant && $variant !== '/' && ! str_contains( $variant, '..' ) ) { prune_super_cache( get_supercache_dir() . ltrim( $variant, '/' ), true, true ); }
    }
}
WP_CLI::success( 'Only1068 drafted; original retained, target Yoast/WP cache aligned. No provider call, dashboard change or global purge.' );
