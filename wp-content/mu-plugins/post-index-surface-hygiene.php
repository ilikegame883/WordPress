<?php
/**
 * Plugin Name: Nalkkul Post Index Surface Hygiene
 * Description: Keeps noindexed posts out of public adjacent-post navigation.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function nalkkul_post_index_surface_topic_clusters() {
	return array(
		'stock_dashboard' => array( 716, 717, 718, 719, 720, 839 ),
		'public_data_api' => array( 60, 737, 738, 739 ),
		'air_quality'     => array( 1186, 1188, 1069, 737 ),
		'health_tools'    => array( 1193, 738 ),
		'real_estate'     => array( 1199 ),
	);
}

function nalkkul_post_index_surface_cluster_ids_for_post( $post_id ) {
	foreach ( nalkkul_post_index_surface_topic_clusters() as $ids ) {
		if ( in_array( (int) $post_id, $ids, true ) ) {
			return $ids;
		}
	}

	return array();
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

	$post_id     = get_queried_object_id();
	$cluster_ids = $post_id ? nalkkul_post_index_surface_cluster_ids_for_post( $post_id ) : array();

	if ( ! empty( $cluster_ids ) ) {
		$allowed_ids = array_values( array_diff( array_map( 'intval', $cluster_ids ), array( (int) $post_id ) ) );

		if ( empty( $allowed_ids ) ) {
			$where .= ' AND 1 = 0';
		} else {
			$where .= ' AND p.ID IN (' . implode( ',', $allowed_ids ) . ')';
		}
	}

	return $where;
}

add_filter( 'get_previous_post_where', 'nalkkul_post_index_surface_exclude_noindex_where', 10, 5 );
add_filter( 'get_next_post_where', 'nalkkul_post_index_surface_exclude_noindex_where', 10, 5 );
