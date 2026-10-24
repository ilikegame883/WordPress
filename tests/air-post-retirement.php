<?php
/** wp eval-file tests/air-post-retirement.php — DB/read-only checks, no provider request. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { http_response_code( 404 ); exit; }
$checks = 0;
$ok = static function ( $condition, $message ) use ( &$checks ) { $checks++; if ( ! $condition ) { WP_CLI::error( $message ); } };
$p = get_post( 1069 );
$ok( $p && $p->post_status === 'draft', '1069 actually unpublished, not merely noindexed' );
$ok( $p->post_title === '서울·인천 초미세먼지 \'나쁨\' — 4월에도 방심 금물, 지역별 대기질 비교', 'Original title retained' );
$ok( hash( 'sha256', $p->post_content ) === '9189e9cb00e23b4409b59ead0370100e64cf6e5b27e6f112b5a32ad3d34ecdfd', 'Original body retained unchanged' );
$ok( get_post_meta( 1069, '_yoast_wpseo_meta-robots-noindex', true ) === '1', 'Original noindex unchanged, not used as withdrawal substitute' );
$ok( rawurldecode( $p->post_name ) === '서울·인천-초미세먼지-나쁨-4월에도-방심-금물-지', 'Original slug preserved' );
$ok( nalkkul_post_index_surface_schema_topic_for_post( 1069 ) === array(), 'No active article topic declaration for withdrawn post' );
foreach ( array( 'nalkkul-before-air-post-1069-20261024.sql', 'air-post-1069-before-20261024.xml' ) as $file ) {
    $path = WP_CONTENT_DIR . '/ai-backups/' . $file;
    $ok( is_file( $path ) && filesize( $path ) > 1000 && ( fileperms( $path ) & 0777 ) === 0600, 'Private original backup: ' . $file );
}
$xml = simplexml_load_file( WP_CONTENT_DIR . '/ai-backups/air-post-1069-before-20261024.xml', SimpleXMLElement::class, LIBXML_NONET );
$saved = array();
foreach ( $xml->channel->item as $item ) {
    $wp = $item->children( 'http://wordpress.org/export/1.2/' );
    if ( (int) $wp->post_id === 1069 ) { $saved[] = $item; }
}
$ok( count( $saved ) === 1, 'One original1069 WXR object' );
$ok( (string) $saved[0]->children( 'http://wordpress.org/export/1.2/' )->status === 'publish', 'Backup preserves pre-withdrawal published status' );
$ok( hash( 'sha256', (string) $saved[0]->children( 'http://purl.org/rss/1.0/modules/content/' )->encoded ) === hash( 'sha256', $p->post_content ), 'Backup body matches retained original' );
foreach ( array(
    693 => '946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5',
    654 => 'a8f3a922445a87d028e157008cf4757064c227437e1aed6c39760ce5800f8098',
    737 => 'e76fe99bc6b4a8f89ab6ff4133ccfa1f6720ad71c3805235e2c62f29e5cf3697',
    1186 => '8196f9a0abb6d5dd4f41a6cf39c91d8d7164582ae529913dca42bfdfb48b76c5',
    1188 => 'd80fe52f3143140f2d36ad51c3180b7bee1239af37f655060dc2925931a25371',
    1092 => 'ec25823cf9fcba209158cd0d0676bb7307302ddff486a8725db58d20f132491c', // Separate backed-up airline correction; see post-1092-content.php.
) as $id => $hash ) {
    $ok( get_post_status( $id ) === ( $id === 693 ? 'draft' : 'publish' ) && hash( 'sha256', get_post_field( 'post_content', $id ) ) === $hash, 'Retained current body;693 authorized draft/1092 separately corrected: ' . $id );
}
$target = rawurldecode( '/' . $p->post_name . '/' ); $references = array(); $anchors = 0;
foreach ( get_posts( array( 'post_type' => array( 'post', 'page' ), 'post_status' => 'publish', 'numberposts' => -1, 'suppress_filters' => true ) ) as $post ) {
    $d = new DOMDocument(); $prior = libxml_use_internal_errors( true ); $d->loadHTML( '<?xml encoding="UTF-8">' . $post->post_content, LIBXML_NONET ); libxml_clear_errors(); libxml_use_internal_errors( $prior );
    foreach ( ( new DOMXPath( $d ) )->query( '//a[@href][not(ancestor::pre) and not(ancestor::code)]' ) as $a ) {
        $url = $a->getAttribute( 'href' ); $host = wp_parse_url( $url, PHP_URL_HOST );
        if ( $host && ! in_array( strtolower( $host ), array( 'nalkkul.com', 'www.nalkkul.com' ), true ) ) { continue; }
        $anchors++; parse_str( wp_parse_url( $url, PHP_URL_QUERY ) ?? '', $query );
        if ( rawurldecode( wp_parse_url( $url, PHP_URL_PATH ) ?? '' ) === $target || in_array( (string) ( $query['p'] ?? $query['page_id'] ?? '' ), array( '1069' ), true ) ) { $references[] = $post->ID; }
    }
}
$ok( $references === array(), 'No published-body path or ID links to1069' );
$menus = array();
foreach ( wp_get_nav_menus() as $nav ) {
    foreach ( wp_get_nav_menu_items( $nav->term_id ) ?: array() as $item ) {
        if ( (int) $item->object_id === 1069 || rawurldecode( wp_parse_url( $item->url, PHP_URL_PATH ) ?? '' ) === $target ) { $menus[] = $item->ID; }
    }
}
$ok( $menus === array(), 'No public menu target1069' );
WP_CLI::success( "$checks editorial withdrawal checks; $anchors related same-site body anchors inspected. No provider query/intentional DB write." );
