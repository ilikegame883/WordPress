<?php
/** Remove only generated HTML cache artifacts exposing withdrawn stock links or quote widget. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { http_response_code( 404 ); exit; }
if ( get_post_status( 693 ) !== 'draft' || get_post_status( 669 ) !== 'draft' || str_contains( get_option( 'widget_block' )[7]['content'], '/stock-analysis/' ) ) { WP_CLI::error( 'Withdraw service and fix actual widget source first.' ); }
if ( ! function_exists( 'get_supercache_dir' ) || ! function_exists( 'prune_super_cache' ) ) { WP_CLI::error( 'WP cache helper required.' ); }
$root = realpath( get_supercache_dir() );
if ( ! $root || ! str_starts_with( $root . '/', WP_CONTENT_DIR . '/cache/' ) ) { WP_CLI::error( 'Unexpected generated cache root.' ); }
$targets = array();
foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) ) as $file ) {
    if ( ! $file->isFile() || $file->isLink() || ! preg_match( '~^index(?:-https)?(?:-mobile)?\.html(?:\.gz)?(?:\.needs-rebuild)?$~', $file->getFilename() ) ) { continue; }
    $path = $file->getRealPath(); if ( ! str_starts_with( $path, $root . '/' ) ) { continue; }
    $html = file_get_contents( $path );
    if ( str_contains( $file->getFilename(), '.gz' ) ) { $html = gzdecode( $html ); }
    if ( is_string( $html ) && ( preg_match( '~href=["\'](?:https?://(?:www\.)?nalkkul\.com)?/stock-(?:analysis|price)/["\']~i', $html ) || str_contains( $html, 'class="widget inner-padding widget_nalkkul_stock"' ) ) ) { $targets[] = $path; }
}
$apply = in_array( 'apply', $args ?? array(), true );
foreach ( $targets as $file ) {
    if ( $apply ) { prune_super_cache( $file, true, false ); if ( is_file( $file ) ) { WP_CLI::error( 'Target cache file still present.' ); } }
}
WP_CLI::success( ( $apply ? 'Removed ' : 'Dry run: ' ) . count( $targets ) . ' generated HTML/gzip artifacts containing retired stock links/widget. No global/root-directory purge, source/DB/provider/server changes.' );
