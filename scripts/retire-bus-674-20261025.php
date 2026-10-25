<?php
/** wp eval-file scripts/retire-bus-674-20261025.php [apply]. Original-state guarded, default dry-run. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { http_response_code( 404 ); exit; }
foreach ( array( 'nalkkul-before-bus-674-20261025.sql', 'bus-674-before-20261025.xml', 'bus-arrival-before-20261025.txt' ) as $name ) {
    $file = WP_CONTENT_DIR . '/ai-backups/' . $name;
    if ( ! is_file( $file ) || filesize( $file ) < 300 || ( fileperms( $file ) & 0777 ) !== 0600 ) { WP_CLI::error( 'Private backup required.' ); }
    $r = wp_safe_remote_get( home_url( '/wp-content/ai-backups/' . $name ), array( 'timeout' => 15, 'redirection' => 0 ) );
    if ( is_wp_error( $r ) || wp_remote_retrieve_response_code( $r ) !== 403 ) { WP_CLI::error( 'Backup403 required.' ); }
}
if ( hash_file( 'sha256', WP_CONTENT_DIR . '/ai-backups/bus-arrival-before-20261025.txt' ) !== '17a4f67e02bb98f00ed79e3982e6dec0cd1d14b1db5bd904025628adc5b5ef83' ) { WP_CLI::error( 'Original module changed.' ); }
$xml = simplexml_load_file( WP_CONTENT_DIR . '/ai-backups/bus-674-before-20261025.xml', SimpleXMLElement::class, LIBXML_NONET );
if ( ! $xml || count( $xml->channel->item ) !== 1 ) { WP_CLI::error( 'Exactly674 original required.' ); }
$item = $xml->channel->item; $wp = $item->children( 'http://wordpress.org/export/1.2/' );
$original = (string) $item->children( 'http://purl.org/rss/1.0/modules/content/' )->encoded;
$p = get_post( 674 );
if ( (int) $wp->post_id !== 674 || hash( 'sha256', $original ) !== '92fae3d8c0fb54c24b28a0bf73a1675e79abb1ce8b800d6c358dc2afb8655ed4'
    || ! $p || $p->post_content !== $original || $p->post_title !== (string) $item->title || $p->post_name !== (string) $wp->post_name
    || $p->post_status !== 'publish' || (string) $wp->status !== 'publish' || get_post_meta( 674, '_yoast_wpseo_meta-robots-noindex', true ) !== '1' ) { WP_CLI::error( 'Original674 changed: inspect before writing.' ); }
$snapshot = array(); $links = array();
foreach ( get_posts( array( 'post_type' => array( 'post', 'page', 'nav_menu_item' ), 'post_status' => array( 'publish', 'draft' ), 'numberposts' => -1, 'suppress_filters' => true ) ) as $post ) {
    $snapshot[$post->ID] = array( $post->post_title, $post->post_name, $post->post_type, $post->post_status, $post->post_content, get_post_meta( $post->ID, '_yoast_wpseo_meta-robots-noindex', true ), get_post_meta( $post->ID, '_yoast_wpseo_metadesc', true ) );
    if ( $post->post_status !== 'publish' || $post->ID === 674 ) { continue; }
    if ( (string) get_post_meta( $post->ID, '_menu_item_object_id', true ) === '674' || str_contains( (string) get_post_meta( $post->ID, '_menu_item_url', true ), '/bus-arrival/' ) || str_contains( $post->post_content, '/bus-arrival/' ) || preg_match( '/[?&](p|page_id)=674\b/', $post->post_content ) ) { $links[] = $post->ID; }
}
if ( $links ) { WP_CLI::error( 'Inspect published referring objects before retirement.' ); }
if ( get_post_status( 693 ) !== 'draft' || hash( 'sha256', get_post_field( 'post_content', 693 ) ) !== '946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5' ) { WP_CLI::error( 'Protected693 changed.' ); }
if ( ! in_array( 'apply', $args ?? array(), true ) ) { WP_CLI::success( 'Dry run:674 status only to draft; originals/metadata/other objects preserved. No referring published body/menu found.' ); return; }
$result = wp_update_post( array( 'ID' => 674, 'post_status' => 'draft' ), true );
if ( is_wp_error( $result ) || get_post_status( 674 ) !== 'draft' ) { WP_CLI::error( 'Inspect partial operation.' ); }
if ( function_exists( 'YoastSEO' ) ) {
    $indexable = YoastSEO()->classes->get( Yoast\WP\SEO\Repositories\Indexable_Repository::class )->find_by_id_and_type( 674, 'post', false );
    YoastSEO()->classes->get( Yoast\WP\SEO\Builders\Indexable_Builder::class )->build_for_id_and_type( 674, 'post', $indexable ?: false );
}
if ( function_exists( 'wp_cache_post_change' ) ) { wp_cache_post_change( 674 ); }
if ( function_exists( 'prune_super_cache' ) && function_exists( 'get_supercache_dir' ) ) { prune_super_cache( get_supercache_dir() . 'bus-arrival/', true, true ); }
foreach ( $snapshot as $id => $before ) {
    $post = get_post( $id );
    $after = array( $post->post_title, $post->post_name, $post->post_type, $post->post_status, $post->post_content, get_post_meta( $id, '_yoast_wpseo_meta-robots-noindex', true ), get_post_meta( $id, '_yoast_wpseo_metadesc', true ) );
    if ( $id === 674 ) { $before[3] = 'draft'; }
    if ( $before !== $after ) { WP_CLI::error( 'Unexpected object change:' . $id ); }
}
WP_CLI::success( 'Only674 publication status changed; original body/title/slug/metadata and all other objects retained. Check ordinary responses separately.' );
