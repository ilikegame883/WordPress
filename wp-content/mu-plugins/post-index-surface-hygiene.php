<?php
/**
 * Plugin Name: Nalkkul Post Index Surface Hygiene
 * Description: Keeps noindexed posts out of public adjacent-post navigation.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function nalkkul_post_index_surface_exclude_noindex_where( $where ) {
	global $wpdb;

	$meta_key = '_yoast_wpseo_meta-robots-noindex';

	$where .= $wpdb->prepare(
		" AND p.ID NOT IN (
			SELECT post_id
			FROM {$wpdb->postmeta}
			WHERE meta_key = %s
			AND meta_value = '1'
		)",
		$meta_key
	);

	return $where;
}

add_filter( 'get_previous_post_where', 'nalkkul_post_index_surface_exclude_noindex_where', 10, 5 );
add_filter( 'get_next_post_where', 'nalkkul_post_index_surface_exclude_noindex_where', 10, 5 );
