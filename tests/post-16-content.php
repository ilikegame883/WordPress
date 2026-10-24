<?php
/** wp eval-file tests/post-16-content.php [published]; no provider/account action. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { http_response_code( 404 ); exit; }
$body = require dirname( __DIR__ ) . '/content/posts/016-search-console.php';
$checks = 0; $ok = static function ( $v, $label ) use ( &$checks ) { $checks++; if ( ! $v ) { WP_CLI::error( $label ); } };
$d = new DOMDocument(); $prior = libxml_use_internal_errors( true ); $d->loadHTML( '<?xml encoding="UTF-8">' . $body, LIBXML_NONET ); libxml_clear_errors(); libxml_use_internal_errors( $prior ); $x = new DOMXPath( $d ); $text = $d->textContent;
$ok( has_blocks( $body ) && $x->query( '//script|//iframe|//form|//h1' )->length === 0, 'Native content, no extra H1 or account-action form' );
$ok( $x->query( '//table[@id="nalkkul-gsc-property-types"]/tbody/tr' )->length === 2, 'Two distinct property scopes' );
$ok( $x->query( '//table[@id="nalkkul-gsc-inspection-fields"]/tbody/tr' )->length === 5, 'Five inspection/discovery fields separated' );
foreach ( array( 'DNS 확인이 필요합니다', '경로 접두어 아래 URL', 'HTML 태그만 넣어 도메인 속성을 확인할 수는 없습니다', '플러그인을 설치했다는 사실만으로 확인이 완료된 것은 아닙니다', 'Google에서 선택한 표준 URL', '참조 페이지는 검사 대상이나 표준 URL과 같은 항목이 아닙니다', '2026-10-23 24:00', '측정소 40곳', '현재 계정의 심사·색인 상태를 대신 보여주는 보고서는 아닙니다', '같은 URL을 반복 제출해도 더 빨리 크롤링되지는 않습니다', 'Google이 요구하는 정해진 횟수나 대기 기간이 아닙니다', 'Google 검색 색인, AdSense 사이트 심사는 서로 다른 판단' ) as $term ) {
    $ok( str_contains( $text, $term ), 'Explicit reviewed distinction: ' . $term );
}
foreach ( array( '반드시 등록해야 하는 서비스', '사이트맵 제출로 빠른 인덱싱', '구글 봇이 사이트의 모든 글을 크롤링하기 시작', '빠르게 구글에 등록할 수 있습니다', '새 글을 발행할 때마다 URL 검사에서 인덱싱을 요청하면' ) as $obsolete ) { $ok( ! str_contains( $text, $obsolete ), 'Removed unsupported promise: ' . $obsolete ); }
foreach ( array(
    'https://support.google.com/webmasters/answer/9128668?hl=ko',
    'https://support.google.com/webmasters/answer/9008080?hl=ko',
    'https://developers.google.com/search/docs/crawling-indexing/sitemaps/overview?hl=ko',
    'https://support.google.com/webmasters/answer/9012289?hl=ko',
    'https://developers.google.com/search/docs/crawling-indexing/ask-google-to-recrawl?hl=ko',
    'https://support.google.com/adsense/answer/9724?hl=ko',
    'https://nalkkul.com/sitemap_index.xml',
) as $url ) { $ok( $x->query( '//a[@href="' . $url . '"]' )->length === 1, 'Relevant source/direct sitemap: ' . $url ); }
$ok( $x->query( '//a[@href="https://nalkkul.com/sitemap.xml"]' )->length === 0, 'Redirected alias not promoted as submission target' );
foreach ( array( '/air-quality/', '/sitemap-page/', '/about/' ) as $path ) { $ok( get_page_by_path( trim( $path, '/' ) )->post_status === 'publish' && $x->query( '//a[@href="' . $path . '"]' )->length > 0, 'Useful existing internal destination ' . $path ); }
if ( in_array( 'published', $args ?? array(), true ) ) {
    $post = get_post( 16 );
    $ok( $post->post_content === $body, 'Published source exact readback' );
    $ok( $post->post_status === 'publish' && $post->post_title === 'Google Search Console 등록 및 사이트맵 제출 방법' && $post->post_name === 'google-search-console-setup', 'Original title/slug/visibility retained' );
    $ok( get_post_meta( 16, '_yoast_wpseo_meta-robots-noindex', true ) === '1', 'Existing noindex retained, not a request to index this guide' );
    $ok( get_post_meta( 16, '_yoast_wpseo_metadesc', true ) === '날꿀닷컴의 직접 사이트맵 주소와 속성·소유권 확인, 저장된 검사와 실제 URL 테스트의 차이를 정리합니다. 색인 요청은 등록·AdSense 승인을 보장하지 않습니다.', 'Description aligned with corrected claims' );
    foreach ( array( 'nalkkul-before-post-16-20261024.sql', 'post-16-before-20261024.xml' ) as $file ) { $path = WP_CONTENT_DIR . '/ai-backups/' . $file; $ok( is_file( $path ) && filesize( $path ) > 1000 && ( fileperms( $path ) & 0777 ) === 0600, 'Private original backup ' . $file ); }
    $xml = simplexml_load_file( WP_CONTENT_DIR . '/ai-backups/post-16-before-20261024.xml', SimpleXMLElement::class, LIBXML_NONET );
    $items = $xml->channel->item; $saved = $items[0];
    $ok( count( $items ) === 1 && (int) $saved->children( 'http://wordpress.org/export/1.2/' )->post_id === 16, 'Backup is only target post' );
    $ok( hash( 'sha256', (string) $saved->children( 'http://purl.org/rss/1.0/modules/content/' )->encoded ) === '266441b2c9e3c4314f74d3fc408eda61b06cf126bbe6f12b48a459e7f667b699', 'Original pre-correction body preserved' );
    foreach ( array( 693 => '946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5', 654 => 'a8f3a922445a87d028e157008cf4757064c227437e1aed6c39760ce5800f8098', 737 => 'e76fe99bc6b4a8f89ab6ff4133ccfa1f6720ad71c3805235e2c62f29e5cf3697', 1188 => 'd80fe52f3143140f2d36ad51c3180b7bee1239af37f655060dc2925931a25371' ) as $id => $hash ) { $ok( get_post_status( $id ) === ( $id === 693 ? 'draft' : 'publish' ) && hash( 'sha256', get_post_field( 'post_content', $id ) ) === $hash, 'Original body retained;693 now authorized draft ' . $id ); }
    $ok( get_post_status( 1069 ) === 'draft' && get_post_status( 764 ) === 'draft', 'Prior withdrawals remain in effect' );
}
WP_CLI::success( "$checks content assertions; no provider/account calls or intentional DB writes." );
