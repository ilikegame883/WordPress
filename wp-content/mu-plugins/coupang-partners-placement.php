<?php
/**
 * Plugin Name: Nalkkul Coupang Partners Slot Manager
 * Description: Adds scoped Coupang Partners widgets to relevant public-data tool pages.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const NALKKUL_COUPANG_PARTNERS_ENABLED = false;

function nalkkul_coupang_slots() {
	$slots = array(
		'air_quality' => array(
			'page_ids'    => array( 654 ),
			'title'       => '미세먼지 관련 생활용품',
			'aria_label'  => '미세먼지 관련 생활용품 제휴 광고',
			'max_banners' => 3,
			'banners'     => array(
				array(
					'src'   => 'https://coupa.ng/cnc3wE',
					'title' => '쿠팡 파트너스 미세먼지 관련 생활용품 배너 1',
				),
				array(
					'src'   => 'https://coupa.ng/cnc3Bs',
					'title' => '쿠팡 파트너스 미세먼지 관련 생활용품 배너 2',
				),
				array(
					'src'   => 'https://coupa.ng/cnc3D0',
					'title' => '쿠팡 파트너스 미세먼지 관련 생활용품 배너 3',
				),
			),
		),
		'real_estate' => array(
			'page_ids'    => array( 659, 774, 841 ),
			'title'       => '부동산·이사 준비 관련 생활용품',
			'aria_label'  => '부동산과 이사 준비 관련 제휴 광고',
			'max_banners' => 3,
			'banners'     => array(),
		),
	);

	return apply_filters( 'nalkkul_coupang_slots', $slots );
}

function nalkkul_coupang_is_safe_surface() {
	if ( ! NALKKUL_COUPANG_PARTNERS_ENABLED ) {
		return false;
	}

	if ( is_admin() || is_feed() || is_search() || is_404() || is_preview() ) {
		return false;
	}

	if ( ! is_singular( array( 'page', 'post' ) ) ) {
		return false;
	}

	$post_id = get_queried_object_id();

	if ( ! $post_id || post_password_required( $post_id ) ) {
		return false;
	}

	$noindex = get_post_meta( $post_id, '_yoast_wpseo_meta-robots-noindex', true );

	return '1' !== (string) $noindex;
}

function nalkkul_coupang_current_slot() {
	if ( ! nalkkul_coupang_is_safe_surface() ) {
		return array();
	}

	$post_id = get_queried_object_id();

	foreach ( nalkkul_coupang_slots() as $key => $slot ) {
		$page_ids = isset( $slot['page_ids'] ) && is_array( $slot['page_ids'] ) ? array_map( 'intval', $slot['page_ids'] ) : array();

		if ( in_array( (int) $post_id, $page_ids, true ) ) {
			$slot['key'] = $key;
			return $slot;
		}
	}

	return array();
}

function nalkkul_coupang_normalize_banners( $slot ) {
	if ( empty( $slot['banners'] ) || ! is_array( $slot['banners'] ) ) {
		return array();
	}

	$max_banners = isset( $slot['max_banners'] ) ? max( 1, min( 3, (int) $slot['max_banners'] ) ) : 3;
	$banners     = array();

	foreach ( $slot['banners'] as $banner ) {
		if ( ! is_array( $banner ) || empty( $banner['src'] ) ) {
			continue;
		}

		$host = wp_parse_url( $banner['src'], PHP_URL_HOST );
		$host = is_string( $host ) ? strtolower( preg_replace( '/^www\./', '', $host ) ) : '';

		if ( 'coupa.ng' !== $host ) {
			continue;
		}

		$banners[] = array(
			'src'    => esc_url_raw( $banner['src'] ),
			'title'  => isset( $banner['title'] ) ? (string) $banner['title'] : '쿠팡 파트너스 배너',
			'width'  => isset( $banner['width'] ) ? (int) $banner['width'] : 120,
			'height' => isset( $banner['height'] ) ? (int) $banner['height'] : 240,
		);

		if ( count( $banners ) >= $max_banners ) {
			break;
		}
	}

	return $banners;
}

function nalkkul_coupang_slot_widget() {
	$slot    = nalkkul_coupang_current_slot();
	$banners = nalkkul_coupang_normalize_banners( $slot );

	if ( empty( $slot ) || empty( $banners ) ) {
		return '';
	}

	$banner_html = '';
	foreach ( $banners as $banner ) {
		$banner_html .= sprintf(
			'<iframe src="%s" width="%d" height="%d" frameborder="0" scrolling="no" referrerpolicy="unsafe-url" browsingtopics loading="lazy" title="%s"></iframe>',
			esc_url( $banner['src'] ),
			(int) $banner['width'],
			(int) $banner['height'],
			esc_attr( $banner['title'] )
		);
	}

	return '<aside class="nalkkul-coupang-widget nalkkul-coupang-slot-' . esc_attr( $slot['key'] ) . '" aria-label="' . esc_attr( $slot['aria_label'] ?? '쿠팡 파트너스 제휴 광고' ) . '">' .
		'<div class="nalkkul-affiliate-disclosure nalkkul-coupang-disclosure" role="note"><strong>광고/제휴 안내</strong> 이 포스팅은 쿠팡 파트너스 활동의 일환으로, 이에 따른 일정액의 수수료를 제공받을 수 있습니다. 이용자에게 추가 비용은 발생하지 않습니다.</div>' .
		'<div class="nalkkul-coupang-widget-title">' . esc_html( $slot['title'] ?? '관련 생활용품' ) . '</div>' .
		'<div class="nalkkul-coupang-banner-row">' . $banner_html . '</div>' .
		'</aside>';
}

add_filter(
	'the_content',
	static function ( $content ) {
		if ( ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}

		$widget = nalkkul_coupang_slot_widget();

		if ( '' === $widget ) {
			return $content;
		}

		return $content . $widget;
	},
	28
);

add_action(
	'wp_head',
	static function () {
		$slot = nalkkul_coupang_current_slot();

		if ( empty( $slot ) || empty( nalkkul_coupang_normalize_banners( $slot ) ) ) {
			return;
		}
		?>
<style>
.nalkkul-coupang-widget {
	clear: both;
	margin: 30px 0;
	padding: 18px 16px;
	border: 1px solid #e3e9f2;
	border-radius: 6px;
	background: #fbfcfe;
	text-align: center;
}

.nalkkul-coupang-widget-title {
	margin: 12px 0 14px;
	color: #28323f;
	font-size: 1rem;
	font-weight: 700;
}

.nalkkul-coupang-widget iframe {
	display: inline-block;
	max-width: 100%;
}

.nalkkul-coupang-banner-row {
	display: flex;
	flex-wrap: wrap;
	justify-content: center;
	gap: 14px;
}
</style>
		<?php
	},
	32
);
