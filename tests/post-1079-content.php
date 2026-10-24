<?php
/** wp eval-file tests/post-1079-content.php [published]; no welfare-account/provider action. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { http_response_code( 404 ); exit; }
$checks = 0; $ok = static function ( $v, $label ) use ( &$checks ) { $checks++; if ( ! $v ) { WP_CLI::error( $label ); } };
$xml = simplexml_load_file( WP_CONTENT_DIR . '/ai-backups/post-1079-before-20261024.xml', SimpleXMLElement::class, LIBXML_NONET ); $items = $xml->channel->item; $item = $items[0]; $wp = $item->children( 'http://wordpress.org/export/1.2/' );
$original = (string) $item->children( 'http://purl.org/rss/1.0/modules/content/' )->encoded;
$ok( count( $items ) === 1 && (int) $wp->post_id === 1079 && (string) $wp->status === 'publish' && hash( 'sha256', $original ) === '65b382efa79d2a8ad126b2eff53db9a07846038355c0c287c7276982a65e67b2', 'One original published1079 preserved in WXR' );
$compose = require dirname( __DIR__ ) . '/content/posts/1079-housing-correction.php'; $body = $compose( $original );
$parse = static function ( $html ) { $d = new DOMDocument(); $prior = libxml_use_internal_errors( true ); $d->loadHTML( '<?xml encoding="UTF-8">' . $html, LIBXML_NONET ); libxml_clear_errors(); libxml_use_internal_errors( $prior ); return array( $d, new DOMXPath( $d ) ); };
list( $d, $x ) = $parse( $body ); list( $od, $ox ) = $parse( $original ); $text = $d->textContent;
$ok( has_blocks( $body ) && $x->query( '//script|//iframe|//form|//h1' )->length === 0, 'Native article, no application/personal-data form or extraH1' );
$ok( str_contains( $body, strstr( $original, '<!-- wp:separator -->', true ) ), 'Two original first-person introductory paragraphs retained byte-for-byte' );
$ok( $x->query( '//ul' )->item( 0 )->C14N() === $ox->query( '//ul' )->item( 0 )->C14N(), 'Original five personal conditions retained, not new eligibility testimony' );
preg_match( '~<!-- wp:gallery .*?<!-- /wp:gallery -->~s', $original, $gallery );
$ok( isset( $gallery[0] ) && substr_count( $body, $gallery[0] ) === 1 && $x->query( '//img' )->length === 3, 'Original gallery/photos/attributes preserved byte-for-byte once' );
$old_timeline = $ox->query( '//figure[contains(@class,"wp-block-table")]' )->item( 1 ); $new_timeline = $x->query( '//figure[contains(@class,"wp-block-table")]' )->item( 1 );
$ok( $new_timeline->C14N() === $old_timeline->C14N(), 'Original dates, events and amounts not invented or changed' );
$receipt = $x->query( '//p[starts-with(text(),"위 스크린샷이")]' )->item( 0 );
$ok( $receipt && str_contains( $receipt->textContent, '지급 직전월(11월)' ) && ! str_contains( $receipt->textContent, '신청 시점 전월' ), 'Only erroneous temporal reference corrected in owner receipt paragraph' );
$ok( str_contains( $body, substr( $original, strpos( $original, "<!-- wp:paragraph -->\n<p>제 경험이 다른 부모님들께" ) ) ), 'Original personal closing retained' );
$ok( $x->query( '//table[@id="nalkkul-housing-policy-periods"]/thead/tr/th' )->length === 3 && $x->query( '//table[@id="nalkkul-housing-policy-periods"]/tbody/tr' )->length === 5, 'Side-by-side dated policy comparison, not undated eligibility summary' );
$expected = array(
    array( '접수 기간', '2025.08.01~10.31', '2026.07.01~12.31' ),
    array( '소득 기준', '기준 중위소득 180% 이하', '기준 중위소득 180% 이하' ),
    array( '전세보증금 기준', '3억 원 이하', '5억 원 이하' ),
    array( '월세 주택 기준', '보증금을 월세로 환산한 금액과 월세의 합계 130만 원 이하', '같은 합계 기준 229만 원 이하' ),
    array( '주택 면적', '전용 85㎡ 이하', '전용 85㎡ 이하' ),
);
foreach ( $x->query( '//table[@id="nalkkul-housing-policy-periods"]/tbody/tr' ) as $i => $tr ) { $cells = array(); foreach ( $tr->getElementsByTagName( 'td' ) as $td ) { $cells[] = $td->textContent; } $ok( $cells === $expected[ $i ], 'Reviewed primary-notice comparison row ' . $i ); }
foreach ( array( '출산 후 1년 이내 신청 요건', '실제로 낸 전세·임차보증금 대출이자 또는 월세', '작성자의 계정·입금 내역이나 현재 신청 자격을 새로 검증한 것은 아닙니다', '전체 자격을 판정하는 표가 아닙니다', '2027년 1월 결과 발표, 1~2월 증빙, 2월 지급 예정', '일정이 확정 입금일을 보장하는 것은 아닙니다', '6개월분씩 4회', '모든 가구의 소급 범위로 적용하지 않습니다' ) as $term ) { $ok( str_contains( $text, $term ), 'Historical/current/individual qualification distinction' ); }
foreach ( array( '세 가지 조건을 모두 만족해서 신청 자격이 됐습니다', '일반적으로 출산 후 1년 이내 신청이 권장됩니다', '150~180%', '대부분의 서민 가구는 조건을 만족', '3~5개월 걸리는 편입니다', '금액은 밀리지 않습니다', '동시에 신청 가능한 다른 제도', '출생아 1인당 200만 원 바우처', '소득 기준이 있는 해가 있어' ) as $old ) { $ok( ! str_contains( $text, $old ), 'Unsupported/misleading generalization absent: ' . $old ); }
foreach ( array( 'https://seoul.childcare.go.kr/ccef/community/common/DownloadBoardFile.jsp?ATCHMNFLSEQ=1&BBSGB=47&BID=208824', 'https://www.seoul.go.kr/news/news_notice.do?nttNo=460743', 'https://umppa.seoul.go.kr/hmpg/sprt/bzin/bzmgComtDetail.do?biz_mng_no=197DA8F773AAE8DCE063A6022162FF67' ) as $url ) { $ok( $x->query( '//a[@href="' . $url . '"]' )->length === 1, 'Applicable official notice/source link' ); }
$rejected = false; try { $compose( $original . 'changed' ); } catch ( RuntimeException $e ) { $rejected = true; } $ok( $rejected, 'Reject changed source rather than overwriting unreviewed text' );
$ok( str_contains( $text, '입양 가구는 신청일 기준 아동의 출생 후 48개월 이하' ), 'Adoption age condition not silently treated as childbirth one-year deadline' );
foreach ( array( 'nalkkul-before-post-1079-20261024.sql', 'post-1079-before-20261024.xml' ) as $name ) { $file = WP_CONTENT_DIR . '/ai-backups/' . $name; $ok( is_file( $file ) && filesize( $file ) > 1000 && ( fileperms( $file ) & 0777 ) === 0600, 'Private original backup ' . $name ); }
if ( in_array( 'published', $args ?? array(), true ) ) {
    $p = get_post( 1079 ); $ok( $p->post_content === $body, 'Published source exact readback' );
    $ok( $p->post_title === (string) $item->title && $p->post_name === (string) $wp->post_name && $p->post_status === 'publish', 'Original title/permalink/publish retained' );
    $ok( get_post_meta( 1079, '_yoast_wpseo_meta-robots-noindex', true ) === '1', 'Existing search exclusion retained' );
    $ok( get_post_meta( 1079, '_yoast_wpseo_metadesc', true ) === '2025년 개인 신청·수령 기록을 보존하고 2026년 하반기 공식 공고와 구분합니다. 소득·주택 기준, 신청기한과 증빙·지급 일정을 확인하세요.', 'Description reflects historical/current scope' );
}
//1092 successor keeps the original in its own WXR and exactly preserves its flight section.
foreach ( array( 693 => '946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5', 1075 => 'b437842d2ca747ca3bbc89526b57238d0870bec6f67a02503804aa86465e3e2e', 1092 => 'ec25823cf9fcba209158cd0d0676bb7307302ddff486a8725db58d20f132491c', 60 => '074eec9184288ebf3a83d95b090695447bb9a185d832b59fe4112f383d91ccaf', 654 => 'a8f3a922445a87d028e157008cf4757064c227437e1aed6c39760ce5800f8098' ) as $id => $hash ) { $ok( hash( 'sha256', get_post_field( 'post_content', $id ) ) === $hash && get_post_status( $id ) === ( $id === 693 ? 'draft' : 'publish' ), 'Retained current content ' . $id ); }
WP_CLI::success( "$checks post1079 checks; no account/provider queries or intentional DB writes. Not welfare eligibility/publisher/owner-experience certification." );
