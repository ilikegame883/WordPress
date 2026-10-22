<?php
/** One-off guarded deployment. wp eval-file scripts/remediate-eight-tools-20261022.php [apply] */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { http_response_code( 404 ); exit; }
$expected = array(
    564 => '5817015548851329f32278683b2159dcea6dad25078dcc6ff7350e145d8ff739',
    565 => 'ad2a29e977a95d90e1e695389a34fac073d87a097db20253ddc006a0c5750050',
    566 => '4a33e05f2ac3ac0ea33f152f6ee3212b58fef41c3386f0e2b985ed38a8c756a0',
    669 => '433b19b70121d4f06fff20878d187fe183ab6e41bc6afed4064d14f0ddb12456',
    673 => 'b5e0be01af99dd2a9980028cb89bdd5c9a22422b23543218588db5b8ad9e2129',
    679 => '20c0722f848da2b828fa138d68be184fd5a05fcb77294be0fbcfa27949ac519c',
    681 => '08130a1c85fd25ea2dd8f29a0b1888c42cb35e18344536e2e179edf27f34186b',
    687 => 'de58d29e29530d8e686d1f28ea5ecfa83d4f4af7f835206e4e4315d9d6da907d',
    1092 => 'e25de95fd9d816deb0c95f341fa50e5c6b4f46311eee7d50ac88584cdb6bc70c',
);
$restored = array(
    669 => array( 'file' => '669-stock-price.php', 'tag' => 'nalkkul_stockprice', 'description' => '금융위원회 기준일별 주식 종가·거래량 조회. 첫 20건 범위와 기준일을 확인하며 장중 실시간 시세가 아닙니다.' ),
    673 => array( 'file' => '673-zipcode.php', 'tag' => 'nalkkul_address', 'description' => 'Kakao 우편번호 검색창에서 주소를 선택하고 우편번호·도로명·지번·영문주소를 확인해 복사합니다.' ),
);
$drafts = array( 564, 565, 566, 679, 681, 687 );
$changes = array();
$old_urls = array();
foreach ( $expected as $id => $hash ) {
    $post = get_post( $id );
    if ( ! $post || 'publish' !== $post->post_status || hash( 'sha256', $post->post_content ) !== $hash ) {
        WP_CLI::error( "Object $id changed since review; abort before writes." );
    }
    if ( 1092 !== $id && '1' !== get_post_meta( $id, '_yoast_wpseo_meta-robots-noindex', true ) ) {
        WP_CLI::error( "Unexpected indexing setting on $id; abort." );
    }
    $old_urls[ $id ] = get_permalink( $id );
    if ( isset( $restored[ $id ] ) ) {
        if ( ! shortcode_exists( $restored[ $id ]['tag'] ) ) WP_CLI::error( "Missing implementation $id." );
        $body = require dirname( __DIR__ ) . '/content/pages/' . $restored[ $id ]['file'];
        $changes[ $id ] = array( 'ID' => $id, 'post_content' => $body );
    } elseif ( in_array( $id, $drafts, true ) ) {
        $changes[ $id ] = array( 'ID' => $id, 'post_status' => 'draft' );
    } else {
        $body = str_replace( 'href="https://nalkkul.com/travel-safety/">해외여행 안전정보</a>', 'href="https://www.0404.go.kr/">외교부 해외안전여행</a>', $post->post_content, $count );
        if ( 1 !== $count ) WP_CLI::error( 'Unexpected travel-link count; abort.' );
        $changes[ $id ] = array( 'ID' => $id, 'post_content' => $body );
    }
}
if ( ! in_array( 'apply', $args ?? array(), true ) ) {
    WP_CLI::success( 'Dry run: restore 669/673; draft 564/565/566/679/681/687; replace one link on 1092. No writes.' );
    return;
}
foreach ( array( 'nalkkul-before-tool-recovery-20261022.sql', 'pages-eight-before-20261022.xml', 'post-1092-link-before-20261022.xml' ) as $file ) {
    $path = WP_CONTENT_DIR . '/ai-backups/' . $file;
    if ( ! is_file( $path ) || filesize( $path ) < 100 || ( fileperms( $path ) & 0077 ) ) {
        WP_CLI::error( 'Required private backup missing/unsafe; abort.' );
    }
}
foreach ( $changes as $id => $data ) {
    $result = wp_update_post( wp_slash( $data ), true );
    if ( is_wp_error( $result ) ) WP_CLI::error( "Update $id failed; restore using backup before retrying." );
    if ( isset( $restored[ $id ] ) ) update_post_meta( $id, '_yoast_wpseo_metadesc', $restored[ $id ]['description'] );
    if ( class_exists( 'Yoast\WP\SEO\Repositories\Indexable_Repository' ) && function_exists( 'YoastSEO' ) ) {
        $repository = YoastSEO()->classes->get( Yoast\WP\SEO\Repositories\Indexable_Repository::class );
        $indexable = $repository->find_by_id_and_type( $id, 'post', false );
        YoastSEO()->classes->get( Yoast\WP\SEO\Builders\Indexable_Builder::class )->build_for_id_and_type( $id, 'post', $indexable ?: false );
    }
    if ( function_exists( 'wp_cache_post_change' ) ) wp_cache_post_change( $id );
    // Post-status hooks can skip draft URLs; purge the former public permalink explicitly.
    if ( function_exists( 'prune_super_cache' ) && function_exists( 'get_supercache_dir' ) ) {
        $path = wp_parse_url( $old_urls[ $id ], PHP_URL_PATH );
        $variants = array( $path, rawurldecode( $path ), preg_replace_callback( '/%[a-f0-9]{2}/', fn( $m ) => strtoupper( $m[0] ), $path ) );
        foreach ( array_unique( $variants ) as $variant ) {
            if ( ! str_contains( $variant, '..' ) && '/' !== $variant ) {
                // Exact path only. Rebuild helpers may retain stale files; a draft needs pruning.
                prune_super_cache( get_supercache_dir() . ltrim( $variant, '/' ), true, true );
            }
        }
    }
    WP_CLI::log( "Updated $id." );
}
WP_CLI::success( 'Scoped recovery applied. Check live responses and cached HTML separately.' );
