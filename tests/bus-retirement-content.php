<?php
/** wp eval-file tests/bus-retirement-content.php; no direct provider calls or intentional writes. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { http_response_code( 404 ); exit; }
$checks = 0; $ok = static function ( $v, $label ) use ( &$checks ) { if ( ! $v ) { WP_CLI::error( $label ); } $checks++; };
$xml = simplexml_load_file( WP_CONTENT_DIR . '/ai-backups/bus-674-before-20261025.xml', SimpleXMLElement::class, LIBXML_NONET );
$ok( $xml && count( $xml->channel->item ) === 1, 'Exactly one original674' );
$item = $xml->channel->item; $wp = $item->children( 'http://wordpress.org/export/1.2/' ); $p = get_post( 674 );
$ok( (int) $wp->post_id === 674 && (string) $wp->status === 'publish', 'Actual prechange publication retained' );
$ok( hash( 'sha256', (string) $item->children( 'http://purl.org/rss/1.0/modules/content/' )->encoded ) === '92fae3d8c0fb54c24b28a0bf73a1675e79abb1ce8b800d6c358dc2afb8655ed4', 'Original body preserved privately' );
$ok( $p->post_status === 'draft' && $p->post_content === (string) $item->children( 'http://purl.org/rss/1.0/modules/content/' )->encoded && $p->post_title === (string) $item->title && $p->post_name === (string) $wp->post_name, 'Status only changed; title/URL/body retained' );
$ok( get_post_meta( 674, '_yoast_wpseo_meta-robots-noindex', true ) === '1', 'Original search setting retained, but actual withdrawal not noindex-only' );
$ok( hash_file( 'sha256', WP_CONTENT_DIR . '/ai-backups/bus-arrival-before-20261025.txt' ) === '17a4f67e02bb98f00ed79e3982e6dec0cd1d14b1db5bd904025628adc5b5ef83', 'Full original runtime archived' );
foreach ( array( 'nalkkul-before-bus-674-20261025.sql', 'bus-674-before-20261025.xml', 'bus-arrival-before-20261025.txt' ) as $name ) { $file = WP_CONTENT_DIR . '/ai-backups/' . $name; $ok( is_file( $file ) && filesize( $file ) > 300 && ( fileperms( $file ) & 0777 ) === 0600, 'Private backup600:' . $name ); }
foreach ( array( 'nalkkul_bus_search_stops', 'nalkkul_bus_arrival' ) as $action ) {
    foreach ( array( 'wp_ajax_', 'wp_ajax_nopriv_' ) as $prefix ) {
        global $wp_filter; $registered = array();
        foreach ( $wp_filter[$prefix . $action]->callbacks ?? array() as $priority ) { foreach ( $priority as $callback ) { $registered[] = $callback['function']; } }
        $ok( $registered === array( 'nalkkul_bus_retired_response' ), 'Only410 registered:' . $prefix . $action );
    }
}
$attempts = 0;
$block = static function () use ( &$attempts ) { $attempts++; return new WP_Error( 'test_blocked', 'No provider request permitted' ); };
add_filter( 'pre_http_request', $block, -100 );
$ok( do_shortcode( '[nalkkul_bus]' ) === '<p role="status">버스 도착정보 서비스는 현재 제공하지 않습니다.</p>', 'Legacy embed inert' );
remove_filter( 'pre_http_request', $block, -100 );
$ok( $attempts === 0 && ! function_exists( 'nalkkul_bus_ajax_search_stops' ) && ! function_exists( 'nalkkul_bus_ajax_arrival' ), 'Original callable provider handlers removed from runtime' );
$posts = get_posts( array( 'post_type'=>array( 'post','page' ), 'post_status'=>'publish', 'numberposts'=>-1, 'suppress_filters'=>true ) );
$ok( count( $posts ) === 99 && count( array_filter( $posts, static fn( $post ) => get_post_meta( $post->ID, '_yoast_wpseo_meta-robots-noindex', true ) === '1' ) ) === 79 && get_post_status( 768 ) === 'draft' && get_post_meta( 768, '_yoast_wpseo_meta-robots-noindex', true ) === '1', 'Current published99/noindex79 after separate768 withdrawal, not Google counts' );
$references = array();
foreach ( $posts as $post ) {
    $dom = new DOMDocument(); $prev = libxml_use_internal_errors( true ); $dom->loadHTML( '<?xml encoding="utf-8" ?>' . $post->post_content, LIBXML_NONET ); libxml_clear_errors(); libxml_use_internal_errors( $prev );
    foreach ( ( new DOMXPath( $dom ) )->query( '//a[@href][not(ancestor::pre) and not(ancestor::code)]' ) as $link ) {
        $href = $link->getAttribute( 'href' ); $host = wp_parse_url( $href, PHP_URL_HOST ); if ( $host && ! in_array( strtolower( $host ), array( 'nalkkul.com','www.nalkkul.com' ), true ) ) { continue; }
        parse_str( wp_parse_url( $href, PHP_URL_QUERY ) ?? '', $q );
        if ( rtrim( rawurldecode( wp_parse_url( $href, PHP_URL_PATH ) ?? '' ), '/' ) === '/bus-arrival' || in_array( (string) ( $q['p'] ?? $q['page_id'] ?? '' ), array( '674' ), true ) ) { $references[] = $post->ID; }
    }
    if ( has_shortcode( $post->post_content, 'nalkkul_bus' ) ) { $references[] = $post->ID; }
}
$ok( $references === array(), 'No public-body retired links/IDs/embeds' );
$menus = array(); foreach ( wp_get_nav_menus() as $menu ) { foreach ( wp_get_nav_menu_items( $menu->term_id ) ?: array() as $link ) { if ( (int) $link->object_id === 674 || str_contains( $link->url, '/bus-arrival/' ) ) { $menus[] = $link->ID; } } }
$ok( $menus === array(), 'No menu recommends retired bus page' );
$ok( get_post_status( 825 ) === 'draft' && get_post_meta( 825, '_menu_item_url', true ) === 'https://nalkkul.com/bus-arrival/', 'Custom menu825 withdrawn with original URL retained' );
$menu_xml = simplexml_load_file( WP_CONTENT_DIR . '/ai-backups/bus-menu-825-before-20261025.xml', SimpleXMLElement::class, LIBXML_NONET );
$ok( $menu_xml && count( $menu_xml->channel->item ) === 1 && (int) $menu_xml->channel->item->children( 'http://wordpress.org/export/1.2/' )->post_id === 825 && (string) $menu_xml->channel->item->children( 'http://wordpress.org/export/1.2/' )->status === 'publish', 'Original published custom menu825 backed up before change' );
foreach ( array( 693=>'946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5',655=>'7ab656fa62527f4122bb731c5ae51b6e602551acb83581372fba1bdccabf9894',660=>'bf935884e651553d70dbc056e917b63aa737fa3458797e0cb3708f527d2de5fc',659=>'6a06d3902b743e0dd2f9f953ea4a536014e2fc81913c65cf0638a630bce445bf' ) as $id => $hash ) { $ok( hash( 'sha256', get_post_field( 'post_content', $id ) ) === $hash, 'Protected/prior body retained:' . $id ); }
$ok( get_post_status( 693 ) === 'draft' && get_post_status( 655 ) === 'publish', 'Protected dispositions retained' );
WP_CLI::success( "$checks bus retirement content checks; no provider calls/intentional writes. Not source-account or AdSense certification." );
