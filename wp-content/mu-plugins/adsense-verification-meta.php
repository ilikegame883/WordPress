<?php
/**
 * Plugin Name: Nalkkul AdSense Review Mode
 * Description: Outputs AdSense verification and ad code only on indexable content pages during review.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function nalkkul_adsense_client_id() {
	$settings = get_option( 'googlesitekit_adsense_settings' );

	if ( ! is_array( $settings ) ) {
		return '';
	}

	$client_id = isset( $settings['clientID'] ) ? trim( (string) $settings['clientID'] ) : '';

	if ( ! preg_match( '/^ca-pub-\d+$/', $client_id ) ) {
		return '';
	}

	return $client_id;
}

function nalkkul_adsense_is_indexable_content() {
	if ( is_admin() || is_feed() || is_search() || is_404() || is_preview() ) {
		return false;
	}

	if ( is_front_page() ) {
		return true;
	}

	if ( ! is_singular( array( 'page', 'post' ) ) ) {
		return false;
	}

	$post_id = get_queried_object_id();

	if ( ! $post_id || post_password_required( $post_id ) ) {
		return false;
	}

	$noindex = get_post_meta( $post_id, '_yoast_wpseo_meta-robots-noindex', true );

	if ( '1' === (string) $noindex ) {
		return false;
	}

	if ( is_singular( 'post' ) ) {
		return true;
	}

	$content_page_ids = array(
		559, // Tool hub.
		654, // Air quality.
		659, // Real estate.
		660, // Pharmacy.
		665, // Business registration check.
		667, // Company info.
		675, // Hospital.
		685, // Safety.
		693, // Stock analysis dashboard.
		774, // Rent price.
		841, // Real estate dashboard.
	);

	return in_array( $post_id, $content_page_ids, true );
}

function nalkkul_adsense_is_auto_stock_summary_post( $post ) {
	if ( ! $post instanceof WP_Post ) {
		return false;
	}

	if ( 'post' !== $post->post_type ) {
		return false;
	}

	return false !== strpos( $post->post_title, '한국 주식 스크리닝 분석' );
}

function nalkkul_adsense_noindex_review_post( $post_id ) {
	$post = get_post( $post_id );

	if ( ! nalkkul_adsense_is_auto_stock_summary_post( $post ) ) {
		return;
	}

	update_post_meta( $post_id, '_yoast_wpseo_meta-robots-noindex', '1' );
	update_post_meta( $post_id, '_yoast_wpseo_meta-robots-nofollow', '0' );
}

add_action( 'save_post_post', 'nalkkul_adsense_noindex_review_post', 20 );

add_action(
	'wp_head',
	static function () {
		$client_id = nalkkul_adsense_client_id();

		if ( '' === $client_id ) {
			return;
		}

		printf( '<meta name="google-adsense-account" content="%s">' . "\n", esc_attr( $client_id ) );
	},
	1
);

add_action(
	'wp_head',
	static function () {
		$client_id = nalkkul_adsense_client_id();

		if ( '' === $client_id || ! apply_filters( 'nalkkul_adsense_review_script_enabled', true ) || ! nalkkul_adsense_is_indexable_content() ) {
			return;
		}

		printf(
			"<!-- Nalkkul conditional AdSense snippet -->\n" .
			'<script async crossorigin="anonymous" src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=%s"></script>' . "\n" .
			"<!-- End Nalkkul conditional AdSense snippet -->\n",
			esc_attr( $client_id )
		);
	},
	20
);
