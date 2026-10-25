<?php
/** wp eval-file scripts/retire-bus-menu-825-20261025.php [apply]; one custom menu item only. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { http_response_code( 404 ); exit; }
$name = 'bus-menu-825-before-20261025.xml'; $file = WP_CONTENT_DIR . '/ai-backups/' . $name;
if ( ! is_file( $file ) || filesize( $file ) < 1000 || ( fileperms( $file ) & 0777 ) !== 0600 ) { WP_CLI::error( 'Private menu backup required.' ); }
$r = wp_safe_remote_get( home_url( '/wp-content/ai-backups/' . $name ), array( 'timeout'=>15, 'redirection'=>0 ) );
if ( is_wp_error( $r ) || wp_remote_retrieve_response_code( $r ) !== 403 ) { WP_CLI::error( 'Menu backup403 required.' ); }
$xml = simplexml_load_file( $file, SimpleXMLElement::class, LIBXML_NONET );
if ( ! $xml || count( $xml->channel->item ) !== 1 ) { WP_CLI::error( 'Exactly825 required.' ); }
$item = $xml->channel->item; $wp = $item->children( 'http://wordpress.org/export/1.2/' ); $p = get_post( 825 ); $saved = array();
foreach ( $wp->postmeta as $meta ) { $saved[(string)$meta->meta_key] = (string)$meta->meta_value; }
if ( (int)$wp->post_id !== 825 || (string)$wp->status !== 'publish' || ! $p || $p->post_type !== 'nav_menu_item' || $p->post_status !== 'publish' || $p->post_title !== (string)$item->title || $p->post_content !== ''
    || get_post_meta( 825, '_menu_item_url', true ) !== 'https://nalkkul.com/bus-arrival/' || $saved['_menu_item_url'] !== 'https://nalkkul.com/bus-arrival/' ) { WP_CLI::error( 'Original menu changed.' ); }
if ( ! in_array( 'apply', $args??array(), true ) ) { WP_CLI::success( 'Dry run:825 custom menu status only; original settings preserved.' ); return; }
$before = get_post_meta( 825 ); $title = $p->post_title;
$r = wp_update_post( array( 'ID'=>825, 'post_status'=>'draft' ), true );
if ( is_wp_error( $r ) || get_post_status( 825 ) !== 'draft' || get_post_meta( 825 ) !== $before || get_post_field( 'post_title',825 ) !== $title ) { WP_CLI::error( 'Inspect partial menu operation.' ); }
if ( function_exists( 'wp_cache_post_change' ) ) { wp_cache_post_change( 825 ); }
WP_CLI::success( 'Only custom menu825 publication status changed; original metadata/title retained. Verify actual HTML separately.' );
