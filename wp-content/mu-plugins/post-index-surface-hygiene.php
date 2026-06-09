<?php
/**
 * Plugin Name: Nalkkul Post Index Surface Hygiene
 * Description: Keeps noindexed posts and broad archive links out of public post index surfaces.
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

function nalkkul_post_index_surface_noindex_meta_query() {
	return array(
		'relation' => 'OR',
		array(
			'key'     => '_yoast_wpseo_meta-robots-noindex',
			'compare' => 'NOT EXISTS',
		),
		array(
			'key'     => '_yoast_wpseo_meta-robots-noindex',
			'value'   => '1',
			'compare' => '!=',
		),
	);
}

function nalkkul_post_index_surface_limit_public_lists( $query ) {
	if ( is_admin() || ! $query instanceof WP_Query || ! $query->is_main_query() ) {
		return;
	}

	if ( ! ( $query->is_home() || $query->is_archive() || $query->is_search() ) ) {
		return;
	}

	$existing_meta_query = $query->get( 'meta_query' );

	if ( ! is_array( $existing_meta_query ) ) {
		$query->set( 'meta_query', nalkkul_post_index_surface_noindex_meta_query() );
		return;
	}

	$query->set(
		'meta_query',
		array(
			'relation' => 'AND',
			$existing_meta_query,
			nalkkul_post_index_surface_noindex_meta_query(),
		)
	);
}

add_action( 'pre_get_posts', 'nalkkul_post_index_surface_limit_public_lists' );

function nalkkul_post_index_surface_generate_header_meta_items( $items ) {
	if ( is_admin() ) {
		return $items;
	}

	return array_values( array_intersect( (array) $items, array( 'date' ) ) );
}

function nalkkul_post_index_surface_generate_footer_meta_items( $items ) {
	if ( is_admin() ) {
		return $items;
	}

	if ( is_singular( 'post' ) ) {
		return array_values( array_intersect( (array) $items, array( 'post-navigation' ) ) );
	}

	return array();
}

add_filter( 'generate_header_entry_meta_items', 'nalkkul_post_index_surface_generate_header_meta_items', 20 );
add_filter( 'generate_footer_entry_meta_items', 'nalkkul_post_index_surface_generate_footer_meta_items', 20 );

function nalkkul_post_index_surface_close_public_comments( $open ) {
	if ( is_admin() ) {
		return $open;
	}

	return false;
}

function nalkkul_post_index_surface_hide_public_comments( $comments ) {
	if ( is_admin() ) {
		return $comments;
	}

	return array();
}

add_filter( 'comments_open', 'nalkkul_post_index_surface_close_public_comments', 20 );
add_filter( 'pings_open', 'nalkkul_post_index_surface_close_public_comments', 20 );
add_filter( 'comments_array', 'nalkkul_post_index_surface_hide_public_comments', 20 );
add_filter( 'feed_links_show_comments_feed', '__return_false', 20 );

function nalkkul_post_index_surface_remove_comment_schema( $data ) {
	unset( $data['commentCount'] );

	if ( empty( $data['potentialAction'] ) || ! is_array( $data['potentialAction'] ) ) {
		return $data;
	}

	$data['potentialAction'] = array_values(
		array_filter(
			$data['potentialAction'],
			static function ( $action ) {
				return ! is_array( $action ) || 'CommentAction' !== ( $action['@type'] ?? '' );
			}
		)
	);

	if ( empty( $data['potentialAction'] ) ) {
		unset( $data['potentialAction'] );
	}

	return $data;
}

add_filter( 'wpseo_schema_article', 'nalkkul_post_index_surface_remove_comment_schema', 20 );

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
