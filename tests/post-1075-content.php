<?php
/** wp eval-file tests/post-1075-content.php [published]; local source/DB, no medical/provider query. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { http_response_code( 404 ); exit; }
$checks = 0; $ok = static function ( $v, $label ) use ( &$checks ) { $checks++; if ( ! $v ) { WP_CLI::error( $label ); } };
$xml = simplexml_load_file( WP_CONTENT_DIR . '/ai-backups/post-1075-before-20261024.xml', SimpleXMLElement::class, LIBXML_NONET );
$items = $xml->channel->item; $item = $items[0]; $wp = $item->children( 'http://wordpress.org/export/1.2/' );
$original = (string) $item->children( 'http://purl.org/rss/1.0/modules/content/' )->encoded;
$ok( count( $items ) === 1 && (int) $wp->post_id === 1075 && (string) $wp->status === 'publish', 'Original single published1075 WXR' );
$ok( hash( 'sha256', $original ) === '0c888da9a4f3cc00614403beec43093bc1ac31a89963272e7b425abb46e82028', 'Complete original, including removed AI conversation, preserved privately' );
$marker = "<!-- wp:paragraph -->\n<p>아래는 제미나이에게 물어본 답변내용이다.</p>";
$prefix = explode( $marker, $original, 2 )[0];
$compose = require dirname( __DIR__ ) . '/content/posts/1075-review-correction.php'; $body = $compose( $original );
$ok( strlen( $prefix ) === 2075 && hash( 'sha256', $prefix ) === '245b8bc60e5f98d3341a513957787147ead0a96f060f0ae46414893bb02fce40', 'Exact original experience/gallery boundary' );
$ok( substr_count( $body, $prefix ) === 1, 'Complete photos and original first-person account retained byte-for-byte once' );
$ok( strpos( $body, 'nalkkul-review-1075-correction' ) < strpos( $body, $prefix ), 'Correction/scope visible before the review' );
$rejected = false; try { $compose( $original . '\nchanged' ); } catch ( RuntimeException $e ) { $rejected = true; } $ok( $rejected, 'Transformer rejects unexpected source rather than truncating by weak text match' );
$d = new DOMDocument(); $prior = libxml_use_internal_errors( true ); $d->loadHTML( '<?xml encoding="UTF-8">' . $body, LIBXML_NONET ); libxml_clear_errors(); libxml_use_internal_errors( $prior ); $x = new DOMXPath( $d ); $text = $d->textContent;
$ok( has_blocks( $body ) && $x->query( '//script|//iframe|//form|//h1' )->length === 0, 'Native article; no extra H1/ad/medical consultation form' );
$ok( $x->query( '//img' )->length === 2 && $x->query( '//img[contains(@class,"wp-image-1077")]|//img[contains(@class,"wp-image-1076")]' )->length === 2, 'Two original gallery photos retained' );
foreach ( array( '노원 보룡약국에서 노비프록스를 7천원 주고 샀는데', '여전히 간지럽다', '바르는약은 두피앤과 데옥신을 처방 받았다', '제미나이에게 물어보았는데' ) as $term ) { $ok( str_contains( $text, $term ), 'Existing owner account preserved, not replaced with fabricated successful treatment' ); }
foreach ( array( '아래는 제미나이에게 물어본 답변내용이다', '만성 민감성 상태', '맞춤 처방', '하루 1~2회', '강력히 추천', '오늘 당장 약국에', '안전하게 검증된', '두피에 써도 괜찮은 성분인지 제가 봐', '두피앤만 계속 바르는 건', '주 2회 사용', '3~4일만 집중 관리', '44세 가장' ) as $term ) { $ok( ! str_contains( $text, $term ), 'Unverified AI diagnosis/dosing/purchase claim removed: ' . $term ); }
foreach ( array( '개인 기록은 치료 효과를 검증한 자료나', '진료 내용이나 구매 내역을 새로 확인했다는 뜻도 아닙니다', '현재 가격이나 다른 약국의 판매가를 나타내지 않습니다', '새 진단이나 개인별 사용 횟수·치료 기간을 제시하지 않습니다' ) as $term ) { $ok( str_contains( $text, $term ), 'Source/experience limitations clearly separated' ); }
foreach ( array( 'https://www.taiguk.co.kr/product/view.jsp?pid=AHG72261', 'https://nedrug.mfds.go.kr/' ) as $url ) { $ok( $x->query( '//a[@href="' . $url . '"]' )->length === 1, 'Primary manufacturer/official search destination' ); }
foreach ( array( 'nalkkul-before-post-1075-20261024.sql', 'post-1075-before-20261024.xml' ) as $name ) { $file = WP_CONTENT_DIR . '/ai-backups/' . $name; $ok( is_file( $file ) && filesize( $file ) > 1000 && ( fileperms( $file ) & 0777 ) === 0600, 'Private original ' . $name ); }
if ( in_array( 'published', $args ?? array(), true ) ) {
    $p = get_post( 1075 );
    $ok( $p->post_content === $body, 'Published body equals exact guarded correction' );
    $ok( $p->post_status === 'publish' && $p->post_name === (string) $wp->post_name && $p->post_title === (string) $item->title, 'Existing title/permalink/published status retained' );
    $ok( get_post_meta( 1075, '_yoast_wpseo_meta-robots-noindex', true ) === '1', 'Existing noindex retained, no sitemap promotion' );
    $ok( get_post_meta( 1075, '_yoast_wpseo_metadesc', true ) === '기존 사진과 구매·사용감 기록을 보존하고, 확인되지 않은 AI 상담의 진단·병용·용법 권고를 제외했습니다. 개인 후기는 치료 효과나 약 선택의 근거가 아닙니다.', 'New description does not advertise a treatment recommendation' );
}
//1092 is now the separately reviewed airline correction; original/experience continuity is checked in post-1092-content.php.
foreach ( array( 693 => '946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5', 1092 => 'ec25823cf9fcba209158cd0d0676bb7307302ddff486a8725db58d20f132491c', 60 => '074eec9184288ebf3a83d95b090695447bb9a185d832b59fe4112f383d91ccaf', 654 => 'a8f3a922445a87d028e157008cf4757064c227437e1aed6c39760ce5800f8098' ) as $id => $hash ) { $ok( hash( 'sha256', get_post_field( 'post_content', $id ) ) === $hash && get_post_status( $id ) === ( $id === 693 ? 'draft' : 'publish' ), 'Retained current body/status ' . $id ); }
//1079 was subsequently corrected as a separate, backed-up task; do not freeze its old policy errors.
$housing = simplexml_load_file( WP_CONTENT_DIR . '/ai-backups/post-1079-before-20261024.xml', SimpleXMLElement::class, LIBXML_NONET );
$housing_before = (string) $housing->channel->item[0]->children( 'http://purl.org/rss/1.0/modules/content/' )->encoded;
$ok( count( $housing->channel->item ) === 1 && (int) $housing->channel->item[0]->children( 'http://wordpress.org/export/1.2/' )->post_id === 1079 && hash( 'sha256', $housing_before ) === '65b382efa79d2a8ad126b2eff53db9a07846038355c0c287c7276982a65e67b2', 'Unchanged1079 original at1075 task preserved before separate policy correction' );
$housing_compose = require dirname( __DIR__ ) . '/content/posts/1079-housing-correction.php';
$ok( get_post_status( 1079 ) === 'publish' && get_post_field( 'post_content', 1079 ) === $housing_compose( $housing_before ), '1079 now has separately validated policy correction; original experience covered by post-1079-content.php' );
WP_CLI::success( "$checks post1075 checks; no medical provider queries/account actions/intentional DB writes. Not clinical or owner-experience certification." );
