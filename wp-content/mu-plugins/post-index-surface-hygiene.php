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

function nalkkul_post_index_surface_schema_topic_for_post( $post_id ) {
	$topics = array(
		60   => array(
			'section'  => '공공데이터 API 기초',
			'keywords' => array( '공공데이터 API', '생활 정보 API', '무료 생활 도구', '데이터 조회 도구' ),
		),
		716  => array(
			'section'  => '주식 분석 도구 제작기',
			'keywords' => array( '주식 분석 대시보드', '기술적 분석', '공공데이터 기반 금융 도구', '무료 생활 도구' ),
		),
		717  => array(
			'section'  => '주식 분석 도구 제작기',
			'keywords' => array( '주식 분석 대시보드', '기술적 지표', 'RSI', '볼린저 밴드', '무료 금융 도구' ),
		),
		718  => array(
			'section'  => '주식 분석 도구 제작기',
			'keywords' => array( '주식 스크리닝', '주식 분석 대시보드', '공공데이터 기반 금융 도구', '무료 금융 도구' ),
		),
		719  => array(
			'section'  => '주식 분석 도구 제작기',
			'keywords' => array( '캔들스틱 차트', '주식 차트', '주식 분석 대시보드', '무료 금융 도구' ),
		),
		720  => array(
			'section'  => '주식 분석 도구 제작기',
			'keywords' => array( '주식 분석 대시보드', '실시간 주식 조회', '무료 금융 도구', '공공데이터 기반 금융 도구' ),
		),
		737  => array(
			'section'  => '대기질 공공데이터 도구 제작기',
			'keywords' => array( '미세먼지 조회', '대기질 데이터', '에어코리아', '공공데이터 API', '무료 생활 도구' ),
		),
		738  => array(
			'section'  => '병원·약국 공공데이터 도구 제작기',
			'keywords' => array( '병원 찾기', '약국 찾기', '보건의료 데이터', '공공데이터 API', '무료 생활 도구' ),
		),
		739  => array(
			'section'  => '사업자·기업 공공데이터 도구 제작기',
			'keywords' => array( '사업자등록 상태조회', '기업정보 조회', '공공데이터 API', '무료 생활 도구' ),
		),
		839  => array(
			'section'  => '주식 분석 도구 운영 노트',
			'keywords' => array( '주식 분석 대시보드', 'MACD', '종목 비교', 'AI 분석', '무료 금융 도구' ),
		),
		1069 => array(
			'section'  => '대기질 생활 데이터',
			'keywords' => array( '미세먼지', '초미세먼지', '대기질', '에어코리아', '공공데이터 생활 도구' ),
		),
		1186 => array(
			'section'  => '대기질 생활 데이터',
			'keywords' => array( '미세먼지 조회', 'PM10', 'PM2.5', '대기질', '공공데이터 생활 도구' ),
		),
		1188 => array(
			'section'  => '대기질 생활 데이터',
			'keywords' => array( '미세먼지 나쁨', '환기 기준', '마스크 기준', 'PM2.5', '공공데이터 생활 도구' ),
		),
		1193 => array(
			'section'  => '병원·약국 생활 데이터',
			'keywords' => array( '주말 병원 찾기', '공휴일 약국 찾기', '응급의료 정보', '보건의료 공공데이터', '무료 생활 도구' ),
		),
		1199 => array(
			'section'  => '부동산 실거래가 데이터',
			'keywords' => array( '아파트 실거래가', '전월세 실거래가', '전세가율', '국토교통부 실거래가', '부동산 공공데이터' ),
		),
	);

	return $topics[ (int) $post_id ] ?? array();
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

	if ( ! ( $query->is_home() || $query->is_archive() || $query->is_search() || $query->is_feed() ) ) {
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

function nalkkul_post_index_surface_limit_rest_post_lists( $args, $request ) {
	if ( $request instanceof WP_REST_Request && 'edit' === $request->get_param( 'context' ) ) {
		return $args;
	}

	$existing_meta_query = $args['meta_query'] ?? array();

	if ( empty( $existing_meta_query ) || ! is_array( $existing_meta_query ) ) {
		$args['meta_query'] = nalkkul_post_index_surface_noindex_meta_query();
		return $args;
	}

	$args['meta_query'] = array(
		'relation' => 'AND',
		$existing_meta_query,
		nalkkul_post_index_surface_noindex_meta_query(),
	);

	return $args;
}

add_filter( 'rest_post_query', 'nalkkul_post_index_surface_limit_rest_post_lists', 20, 2 );

function nalkkul_post_index_surface_noindex_feed() {
	if ( ! is_feed() || headers_sent() ) {
		return;
	}

	header( 'X-Robots-Tag: noindex, follow', true );
}

add_action( 'template_redirect', 'nalkkul_post_index_surface_noindex_feed', 0 );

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

function nalkkul_post_index_surface_normalize_article_schema_topics( $data ) {
	if ( is_admin() || ! is_singular( 'post' ) ) {
		return $data;
	}

	$topic = nalkkul_post_index_surface_schema_topic_for_post( get_queried_object_id() );

	if ( empty( $topic ) ) {
		unset( $data['keywords'], $data['articleSection'] );
		return $data;
	}

	$data['articleSection'] = array( $topic['section'] );
	$data['keywords']       = $topic['keywords'];

	return $data;
}

add_filter( 'wpseo_schema_article', 'nalkkul_post_index_surface_normalize_article_schema_topics', 30 );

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
