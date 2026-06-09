<?php
/**
 * Plugin Name: Nalkkul Affiliate Disclosure
 * Description: Adds disclosure and safe link attributes for affiliate links.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function nalkkul_affiliate_is_coupang_url( $url ) {
	$host = wp_parse_url( $url, PHP_URL_HOST );

	if ( ! is_string( $host ) || '' === $host ) {
		return false;
	}

	$host = strtolower( $host );
	$host = preg_replace( '/^www\./', '', $host );

	return in_array(
		$host,
		array(
			'coupang.com',
			'link.coupang.com',
			'coupa.ng',
		),
		true
	);
}

function nalkkul_affiliate_merge_rel( $current_rel ) {
	$tokens = preg_split( '/\s+/', strtolower( (string) $current_rel ), -1, PREG_SPLIT_NO_EMPTY );
	$tokens = array_unique( array_merge( $tokens, array( 'sponsored', 'nofollow', 'noopener', 'noreferrer' ) ) );

	return implode( ' ', $tokens );
}

function nalkkul_affiliate_disclosure_html() {
	return '<div class="nalkkul-affiliate-disclosure" role="note"><strong>광고/제휴 안내</strong> 이 페이지에는 제휴 링크가 포함될 수 있습니다. 링크를 통해 구매가 이루어지면 날꿀닷컴이 일정 수수료를 받을 수 있으며, 이용자에게 추가 비용은 발생하지 않습니다.</div>';
}

function nalkkul_affiliate_process_html( $html ) {
	if ( false === stripos( $html, 'coupang' ) && false === stripos( $html, 'coupa.ng' ) ) {
		return $html;
	}

	if ( ! class_exists( 'DOMDocument' ) || ! class_exists( 'DOMXPath' ) ) {
		return $html;
	}

	$document = new DOMDocument();
	$previous = libxml_use_internal_errors( true );
	$wrapped  = '<?xml encoding="utf-8" ?><div id="nalkkul-affiliate-fragment">' . $html . '</div>';

	if ( ! $document->loadHTML( $wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD ) ) {
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );
		return $html;
	}

	libxml_clear_errors();
	libxml_use_internal_errors( $previous );

	$xpath     = new DOMXPath( $document );
	$has_links = false;

	foreach ( $xpath->query( '//a[@href]' ) as $link ) {
		$href = $link->getAttribute( 'href' );

		if ( ! nalkkul_affiliate_is_coupang_url( $href ) ) {
			continue;
		}

		$has_links = true;
		$link->setAttribute( 'rel', nalkkul_affiliate_merge_rel( $link->getAttribute( 'rel' ) ) );
		$link->setAttribute( 'target', '_blank' );
	}

	if ( ! $has_links ) {
		return $html;
	}

	$root = $document->getElementById( 'nalkkul-affiliate-fragment' );

	if ( ! $root ) {
		return $html;
	}

	$output = '';
	foreach ( $root->childNodes as $child ) {
		$output .= $document->saveHTML( $child );
	}

	if ( false === stripos( $output, 'nalkkul-affiliate-disclosure' ) ) {
		$output = nalkkul_affiliate_disclosure_html() . $output;
	}

	return $output;
}

function nalkkul_affiliate_should_print_styles() {
	if ( is_admin() || is_feed() || is_search() || is_404() || is_preview() ) {
		return false;
	}

	if ( function_exists( 'nalkkul_coupang_current_slot' ) && ! empty( nalkkul_coupang_current_slot() ) ) {
		return true;
	}

	if ( ! is_singular( array( 'page', 'post' ) ) ) {
		return false;
	}

	$post = get_queried_object();

	if ( ! $post instanceof WP_Post ) {
		return false;
	}

	return false !== stripos( $post->post_content, 'coupang' ) || false !== stripos( $post->post_content, 'coupa.ng' );
}

add_filter(
	'the_content',
	static function ( $content ) {
		return nalkkul_affiliate_process_html( $content );
	},
	12
);

add_action(
	'wp_head',
	static function () {
		if ( ! nalkkul_affiliate_should_print_styles() ) {
			return;
		}
		?>
<style>
.nalkkul-affiliate-disclosure {
	margin: 18px 0;
	padding: 12px 14px;
	border: 1px solid #d7e2ef;
	border-radius: 6px;
	background: #f6f9fc;
	color: #2f3742;
	font-size: 0.92rem;
	line-height: 1.65;
}
</style>
		<?php
	},
	31
);
