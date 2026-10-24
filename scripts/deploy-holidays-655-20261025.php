<?php
/** wp eval-file scripts/deploy-holidays-655-20261025.php [apply]; never reapply by bypassing original guards. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { http_response_code( 404 ); exit; }
foreach ( array( 'nalkkul-before-holidays-655-20261025.sql', 'holidays-655-before-20261025.xml', 'holidays-before-20261025.txt' ) as $name ) {
    $path = WP_CONTENT_DIR . '/ai-backups/' . $name;
    if ( ! is_file( $path ) || filesize( $path ) < 1000 || ( fileperms( $path ) & 0777 ) !== 0600 ) { WP_CLI::error( 'Private backup required.' ); }
    $response = wp_safe_remote_get( home_url( '/wp-content/ai-backups/' . $name ), array( 'timeout' => 15, 'redirection' => 0 ) );
    if ( is_wp_error( $response ) || wp_remote_retrieve_response_code( $response ) !== 403 ) { WP_CLI::error( 'Backup403 required.' ); }
}
if ( hash_file( 'sha256', WP_CONTENT_DIR . '/ai-backups/holidays-before-20261025.txt' ) !== '4717f1c465a2460f08cc2106d8673f73c066963d6badb9745d06be02abf366f1' ) { WP_CLI::error( 'Original module changed.' ); }
$xml = simplexml_load_file( WP_CONTENT_DIR . '/ai-backups/holidays-655-before-20261025.xml', SimpleXMLElement::class, LIBXML_NONET );
if ( ! $xml || count( $xml->channel->item ) !== 1 ) { WP_CLI::error( 'Exactly one655 original required.' ); }
$item = $xml->channel->item; $wp = $item->children( 'http://wordpress.org/export/1.2/' );
$original = (string) $item->children( 'http://purl.org/rss/1.0/modules/content/' )->encoded;
$p = get_post( 655 );
if ( (int) $wp->post_id !== 655 || hash( 'sha256', $original ) !== 'a163334e5faf1e9ff43e15daf79937e6235f475aeef3445855517c7c18c6b4a2'
    || ! $p || $p->post_content !== $original || $p->post_title !== (string) $item->title || $p->post_name !== (string) $wp->post_name
    || $p->post_status !== 'publish' || get_post_meta( 655, '_yoast_wpseo_meta-robots-noindex', true ) !== '1'
    || get_post_meta( 655, '_yoast_wpseo_metadesc', true ) !== '' ) { WP_CLI::error( 'Original655 changed: inspect rather than overwrite.' ); }
$snapshot = array();
foreach ( get_posts( array( 'post_type' => array( 'post', 'page' ), 'post_status' => array( 'publish', 'draft' ), 'numberposts' => -1, 'suppress_filters' => true ) ) as $post ) {
    $snapshot[$post->ID] = array( $post->post_title, $post->post_name, $post->post_status, $post->post_content, get_post_meta( $post->ID, '_yoast_wpseo_meta-robots-noindex', true ), get_post_meta( $post->ID, '_yoast_wpseo_metadesc', true ) );
}
if ( get_post_status( 693 ) !== 'draft' || hash( 'sha256', get_post_field( 'post_content', 693 ) ) !== '946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5' ) { WP_CLI::error( 'Protected693 changed.' ); }
$body = require dirname( __DIR__ ) . '/content/pages/655-holidays.php';
$title = '공휴일 달력';
$description = '한국천문연구원 공휴일 응답을 달력과 날짜 목록으로 확인합니다. 한국시간 기준일·서버 수신 시각·저장 응답 여부와 토·일 휴무 가정의 연속 구간을 구분합니다.';
if ( ! in_array( 'apply', $args ?? array(), true ) ) { WP_CLI::success( 'Dry run:655 title/body/description only; same URL/publish/noindex. Other objects preserved.' ); return; }
$r = wp_update_post( wp_slash( array( 'ID' => 655, 'post_title' => $title, 'post_content' => $body ) ), true );
if ( is_wp_error( $r ) || get_post_field( 'post_content', 655 ) !== $body ) { WP_CLI::error( 'Partial apply: inspect before retry.' ); }
update_post_meta( 655, '_yoast_wpseo_metadesc', $description );
if ( function_exists( 'YoastSEO' ) ) {
    $indexable = YoastSEO()->classes->get( Yoast\WP\SEO\Repositories\Indexable_Repository::class )->find_by_id_and_type( 655, 'post', false );
    YoastSEO()->classes->get( Yoast\WP\SEO\Builders\Indexable_Builder::class )->build_for_id_and_type( 655, 'post', $indexable ?: false );
}
if ( function_exists( 'wp_cache_post_change' ) ) { wp_cache_post_change( 655 ); }
if ( function_exists( 'prune_super_cache' ) && function_exists( 'get_supercache_dir' ) ) { prune_super_cache( get_supercache_dir() . 'holidays/', true, true ); }
foreach ( $snapshot as $id => $before ) {
    $post = get_post( $id ); $after = array( $post->post_title, $post->post_name, $post->post_status, $post->post_content, get_post_meta( $id, '_yoast_wpseo_meta-robots-noindex', true ), get_post_meta( $id, '_yoast_wpseo_metadesc', true ) );
    if ( $id === 655 ) { $before[0] = $title; $before[3] = $body; $before[5] = $description; }
    if ( $before !== $after ) { WP_CLI::error( 'Unexpected object change:' . $id ); }
}
WP_CLI::success( '655 title/body/description updated; original URL/publish/noindex and all other bodies/state retained. Verify ordinary responses separately.' );
