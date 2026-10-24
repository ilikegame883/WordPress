<?php
/** Owner authorized the previously specified693/related stock withdrawal. Default dry run. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { http_response_code( 404 ); exit; }
$plan = require __DIR__ . '/includes/stock-retirement-20261024.php';
foreach ( array( 'nalkkul-before-stock-retirement-20261024.sql', 'stock-retirement-before-20261024.xml', 'stock-analysis-before-retirement-20261024.txt', 'stock-price-before-retirement-20261024.txt', 'stock-advanced-before-retirement-20261024.txt' ) as $file ) {
    $path = WP_CONTENT_DIR . '/ai-backups/' . $file;
    if ( ! is_file( $path ) || filesize( $path ) < 1000 || ( fileperms( $path ) & 0777 ) !== 0600 ) { WP_CLI::error( 'Private original backup required.' ); }
    $response = wp_safe_remote_get( home_url( '/wp-content/ai-backups/' . $file ), array( 'timeout' => 15, 'redirection' => 0 ) );
    if ( is_wp_error( $response ) || wp_remote_retrieve_response_code( $response ) !== 403 ) { WP_CLI::error( 'Backup must not be publicly retrievable.' ); }
}
$xml = simplexml_load_file( WP_CONTENT_DIR . '/ai-backups/stock-retirement-before-20261024.xml', SimpleXMLElement::class, LIBXML_NONET );
$saved = array();
foreach ( $xml->channel->item as $item ) {
    $wp = $item->children( 'http://wordpress.org/export/1.2/' );
    $saved[ (int) $wp->post_id ] = $item;
}
if ( count( $saved ) !== count( $plan['original_hashes'] ) ) { WP_CLI::error( 'Unexpected WXR scope.' ); }
if ( ! defined( 'NALKKUL_STOCK_SERVICE_WITHDRAWN' ) || ! NALKKUL_STOCK_SERVICE_WITHDRAWN || has_action( 'nalkkul_sa_cron_screening' ) || has_action( 'nalkkul_sa_cron_cleanup' ) ) { WP_CLI::error( 'Closed runtime required first.' ); }
$changes = array(); $old_urls = array();
foreach ( $plan['original_hashes'] as $id => $hash ) {
    $p = get_post( $id ); $item = $saved[ $id ] ?? null;
    if ( ! $p || ! $item || $p->post_status !== 'publish' || hash( 'sha256', $p->post_content ) !== $hash || hash( 'sha256', (string) $item->children( 'http://purl.org/rss/1.0/modules/content/' )->encoded ) !== $hash || (string) $item->children( 'http://wordpress.org/export/1.2/' )->status !== 'publish' ) { WP_CLI::error( 'Original/WXR mismatch: ' . $id ); }
    $wp = $item->children( 'http://wordpress.org/export/1.2/' );
    if ( (string) $wp->post_name !== $p->post_name || (string) $item->title !== $p->post_title ) { WP_CLI::error( 'Original title/slug mismatch.' ); }
    if ( in_array( $id, $plan['retire_ids'], true ) ) {
        $changes[] = array( 'ID' => $id, 'post_status' => 'draft' );
    } else {
        $changes[] = array( 'ID' => $id, 'post_content' => $plan['rewrite']( $id, $p->post_content, $plan['notice'] ) );
    }
    if ( $p->post_type !== 'nav_menu_item' ) { $old_urls[] = get_permalink( $id ); }
}
foreach ( array( 806 => '/stock-price/', 807 => '/stock-analysis/' ) as $id => $path ) {
    if ( get_post_meta( $id, '_menu_item_url', true ) !== home_url( $path ) || get_posts( array( 'post_type' => 'nav_menu_item', 'post_status' => 'any', 'numberposts' => 1, 'meta_key' => '_menu_item_menu_item_parent', 'meta_value' => $id ) ) ) { WP_CLI::error( 'Menu scope/children changed.' ); }
}
if ( ! in_array( 'apply', $args ?? array(), true ) ) { WP_CLI::success( 'Dry run:4 drafts,9 exact content updates, stock cron removal. No DB writes.' ); return; }
foreach ( $changes as $change ) {
    $id = $change['ID']; $result = wp_update_post( wp_slash( $change ), true );
    if ( is_wp_error( $result ) ) { WP_CLI::error( 'Update failed; inspect originals before retry.' ); }
    if ( isset( $change['post_content'] ) && get_post_field( 'post_content', $id ) !== $change['post_content'] ) { WP_CLI::error( 'Content readback mismatch.' ); }
    if ( isset( $change['post_status'] ) && get_post_status( $id ) !== 'draft' ) { WP_CLI::error( 'Draft readback mismatch.' ); }
    if ( get_post_type( $id ) !== 'nav_menu_item' && function_exists( 'YoastSEO' ) ) {
        $repo = YoastSEO()->classes->get( Yoast\WP\SEO\Repositories\Indexable_Repository::class );
        $indexable = $repo->find_by_id_and_type( $id, 'post', false );
        YoastSEO()->classes->get( Yoast\WP\SEO\Builders\Indexable_Builder::class )->build_for_id_and_type( $id, 'post', $indexable ?: false );
    }
    if ( function_exists( 'wp_cache_post_change' ) ) { wp_cache_post_change( $id ); }
}
foreach ( array( 'nalkkul_sa_cron_screening', 'nalkkul_sa_cron_cleanup' ) as $hook ) {
    $r = wp_clear_scheduled_hook( $hook, array(), true );
    if ( is_wp_error( $r ) || wp_next_scheduled( $hook ) ) { WP_CLI::error( 'Stock cron removal failed.' ); }
}
update_option( 'nalkkul_sa_auto_post_enabled', '0' );
// Scoped WP cache alignment for changed content plus affected navigation/home representations.
if ( function_exists( 'prune_super_cache' ) && function_exists( 'get_supercache_dir' ) ) {
    foreach ( array_unique( $old_urls ) as $url ) {
        $path = wp_parse_url( $url, PHP_URL_PATH );
        foreach ( array_unique( array( $path, rawurldecode( $path ), preg_replace_callback( '/%[a-f0-9]{2}/', static fn( $m ) => strtoupper( $m[0] ), $path ) ) ) as $variant ) {
            if ( $variant && $variant !== '/' && ! str_contains( $variant, '..' ) ) { prune_super_cache( get_supercache_dir() . ltrim( $variant, '/' ), true, true ); }
        }
    }
}
WP_CLI::success( '693/669/menu806/807 drafted;9 exact content updates;2 stock cron events removed/autopost off. Originals, historical data and unrelated services retained.' );
