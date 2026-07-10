<?php
/**
 * Plugin Name: Nalkkul Kakao AdFit Monetization
 * Description: Adds a scoped Kakao AdFit unit to selected indexable content pages.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const NALKKUL_KAKAO_ADFIT_UNIT   = 'DAN-aUe4sAAypKItenvD';
const NALKKUL_KAKAO_ADFIT_WIDTH  = 300;
const NALKKUL_KAKAO_ADFIT_HEIGHT = 250;
const NALKKUL_KAKAO_ADFIT_ENABLED = false;

add_filter( 'nalkkul_adsense_review_script_enabled', '__return_false' );

function nalkkul_kakao_adfit_should_show() {
	if ( ! NALKKUL_KAKAO_ADFIT_ENABLED ) {
		return false;
	}

	if ( is_admin() || is_feed() || is_search() || is_404() || is_preview() ) {
		return false;
	}

	if ( ! is_front_page() && ! is_singular( array( 'page', 'post' ) ) ) {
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

	if ( is_front_page() || is_singular( 'post' ) ) {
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

function nalkkul_kakao_adfit_markup() {
	if ( ! nalkkul_kakao_adfit_should_show() ) {
		return '';
	}

	return sprintf(
		'<aside class="nalkkul-kakao-adfit" aria-label="Advertisement"><ins class="kakao_ad_area" style="display:none;" data-ad-unit="%s" data-ad-width="%d" data-ad-height="%d"></ins></aside>',
		esc_attr( NALKKUL_KAKAO_ADFIT_UNIT ),
		(int) NALKKUL_KAKAO_ADFIT_WIDTH,
		(int) NALKKUL_KAKAO_ADFIT_HEIGHT
	);
}

add_filter(
	'the_content',
	static function ( $content ) {
		if ( ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}

		$ad = nalkkul_kakao_adfit_markup();

		if ( '' === $ad ) {
			return $content;
		}

		return $content . $ad;
	},
	30
);

add_action(
	'wp_footer',
	static function () {
		if ( ! nalkkul_kakao_adfit_should_show() ) {
			return;
		}

		echo '<script type="text/javascript" src="https://t1.kakaocdn.net/kas/static/ba.min.js" async></script>' . "\n";
	},
	20
);

add_action(
	'wp_head',
	static function () {
		if ( ! nalkkul_kakao_adfit_should_show() ) {
			return;
		}
		?>
<style>
.nalkkul-kakao-adfit {
	clear: both;
	margin: 32px auto;
	min-height: 250px;
	text-align: center;
}

.nalkkul-kakao-adfit .kakao_ad_area {
	display: inline-block;
	max-width: 100%;
}
</style>
		<?php
	},
	30
);
