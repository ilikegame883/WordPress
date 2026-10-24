<?php
/** wp eval-file tests/post-60-content.php [published]; no provider or account action. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { http_response_code( 404 ); exit; }
$body = require dirname( __DIR__ ) . '/content/posts/060-api-guide.php';
$checks = 0; $ok = static function ( $value, $label ) use ( &$checks ) { $checks++; if ( ! $value ) { WP_CLI::error( $label ); } };
$d = new DOMDocument(); $previous = libxml_use_internal_errors( true ); $d->loadHTML( '<?xml encoding="UTF-8">' . $body, LIBXML_NONET ); libxml_clear_errors(); libxml_use_internal_errors( $previous ); $x = new DOMXPath( $d ); $text = $d->textContent;
$ok( has_blocks( $body ) && $x->query( '//script|//iframe|//form|//h1' )->length === 0, 'Native article, no account/provider action or extraH1' );
$ok( $x->query( '//table[@id="nalkkul-api-terms"]/tbody/tr' )->length === 5, 'Five request/response/rights distinctions' );
$ok( $x->query( '//table[@id="nalkkul-api-result-checks"]/tbody/tr' )->length === 4, 'Transport, business error, empty and cached states distinct' );
foreach ( array( '건강보험심사평가원', 'REST는 JSON의 다른 이름이 아닙니다', '측정값을 조회하거나 공공데이터 API 키를 시험하는 명령이 아닙니다', '전국 또는 해당 지역의 모든 약국을 빠짐없이 받은 것은 아닙니다', '실시간 영업 여부나 특정 약의 재고를 확인한 결과가 아니므로', '측정 시각, 서버 수신 시각, 화면을 연 시각은 서로 다릅니다', '개별 계정의 승인 범위를 확인한 결과가 아닙니다', '출처표시·변경금지 제3유형', '모든 API에 공통인 성공 코드로 가정해서는 안 됩니다', '모든 지역의 현재 조회 성공을 인증하는 글은 아닙니다' ) as $term ) { $ok( str_contains( $text, $term ), 'Evidence/scope distinction: ' . $term ); }
foreach ( array( '80% 이상', '보건복지부 의료기관 API', 'base_date=20260420', 'getUltraSrtNcst', '1~2일', '2~4주', '보통 1만~10만', '완전 무료', '6개월에 한 번 재발급', 'REST는 "글 정보 주세요"', '키 관리가 전부' ) as $old ) { $ok( ! str_contains( $text, $old ), 'Obsolete unsupported statement removed: ' . $old ); }
foreach ( array(
    'https://developer.wordpress.org/rest-api/',
    'https://developer.wordpress.org/rest-api/reference/pages/',
    'https://developer.wordpress.org/rest-api/using-the-rest-api/global-parameters/',
    'https://www.data.go.kr/data/15001673/openapi.do',
    'https://www.data.go.kr/data/15073861/openapi.do',
    'https://www.data.go.kr/ugs/selectPortalPolicyView.do',
) as $url ) { $ok( $x->query( '//a[@href="' . $url . '"]' )->length === 1, 'Relevant primary source: ' . $url ); }
$code = $x->query( '//pre/code' ); $ok( $code->length === 2, 'Exactly one read-only request and one observed response' );
$command = $code->item( 0 )->textContent;
$ok( $command === "curl --fail --show-error --silent 'https://nalkkul.com/wp-json/wp/v2/pages/654?_fields=id,link,title'", 'Executable single-line public-only request with no key' );
$sample = json_decode( $code->item( 1 )->textContent, true, 512, JSON_THROW_ON_ERROR );
$ok( $sample === array( 'id' => 654, 'link' => 'https://nalkkul.com/air-quality/', 'title' => array( 'rendered' => '전국 미세먼지 측정소 비교' ) ), 'Observed JSON is valid, restricted to page metadata' );
$request = new WP_REST_Request( 'GET', '/wp/v2/pages/654' ); $request->set_param( '_fields', 'id,link,title' );
$response = rest_do_request( $request );
$ok( $response->get_status() === 200 && $response->get_data() === $sample, 'Current public REST controller matches recorded sample, no content/tool render' );
foreach ( array( '/pharmacy/', '/hospital/', '/air-quality/', '/contact/' ) as $path ) { $p = get_page_by_path( trim( $path, '/' ) ); $ok( $p && $p->post_status === 'publish' && $x->query( '//a[@href="' . $path . '"]' )->length > 0, 'Useful live internal destination ' . $path ); }
$pharmacy = file_get_contents( WPMU_PLUGIN_DIR . '/pharmacy-finder.php' ); $air = file_get_contents( WPMU_PLUGIN_DIR . '/air-quality.php' );
foreach ( array( 'pharmacyInfoService/getParmacyBasisList', "'pageNo'     => '1'", "'numOfRows'  => '20'", "\$params['yadmNm'] = \$name;", "\$item['sidoCd']", 'if ( isset( $seen[ $identity ] ) )' ) as $term ) { $ok( str_contains( $pharmacy, $term ), 'Current pharmacy implementation supports stated behavior' ); }
foreach ( array( "'00' !== \$result_code", "min( 1800, (int) NALKKUL_CACHE_AIR )", 'nalkkul_aq_get_last_success', "'fetched_at_ts' => time()", "'dataTime'   => \$item['dataTime'] ?? ''" ) as $term ) { $ok( str_contains( $air, $term ), 'Current air implementation supports stated behavior' ); }
if ( in_array( 'published', $args ?? array(), true ) ) {
    $p = get_post( 60 );
    $ok( $p->post_content === $body && $p->post_title === 'API란? 날꿀닷컴 도구로 이해하는 공공데이터 요청과 응답', 'Published corrected body/title exact readback' );
    $ok( $p->post_status === 'publish' && $p->post_name === 'api%eb%9e%80-%eb%b9%84%ea%b0%9c%eb%b0%9c%ec%9e%90%eb%a5%bc-%ec%9c%84%ed%95%9c-%ec%89%ac%ec%9a%b4-%ec%84%a4%eb%aa%85' && get_post_meta( 60, '_yoast_wpseo_meta-robots-noindex', true ) === '1', 'Existing permalink/publish/noindex retained' );
    $ok( get_post_meta( 60, '_yoast_wpseo_metadesc', true ) === '약국·미세먼지 도구의 실제 구현과 공개 페이지 조회로 API 요청·응답을 설명합니다. 제공기관, 결과코드, 부분 조회, 캐시와 이용조건을 구분합니다.', 'Description matches corrected scope' );
    foreach ( array( 'nalkkul-before-post-60-20261024.sql', 'post-60-before-20261024.xml' ) as $name ) { $file = WP_CONTENT_DIR . '/ai-backups/' . $name; $ok( is_file( $file ) && filesize( $file ) > 1000 && ( fileperms( $file ) & 0777 ) === 0600, 'Private original ' . $name ); }
    $xml = simplexml_load_file( WP_CONTENT_DIR . '/ai-backups/post-60-before-20261024.xml', SimpleXMLElement::class, LIBXML_NONET );
    $ok( count( $xml->channel->item ) === 1 && (int) $xml->channel->item[0]->children( 'http://wordpress.org/export/1.2/' )->post_id === 60 && hash( 'sha256', (string) $xml->channel->item[0]->children( 'http://purl.org/rss/1.0/modules/content/' )->encoded ) === '8a54a080c7ce05dcc1e625ff781ec24b64633547941db808f453ff08c4966500', 'Pre-correction60 after prior stock-link cleanup preserved' );
    foreach ( array( 693 => '946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5', 654 => 'a8f3a922445a87d028e157008cf4757064c227437e1aed6c39760ce5800f8098', 16 => 'fd66733c6325b28425a39780dc0a466858b46854d44a265ff645c436e065c975' ) as $id => $hash ) { $ok( get_post_status( $id ) === ( $id === 693 ? 'draft' : 'publish' ) && hash( 'sha256', get_post_field( 'post_content', $id ) ) === $hash, 'Unrelated retained content ' . $id ); }
    $ok( get_post_status( 669 ) === 'draft' && get_post_status( 764 ) === 'draft' && get_post_status( 1068 ) === 'draft' && get_post_status( 1069 ) === 'draft', 'Prior withdrawals remain in effect' );
}
WP_CLI::success( "$checks post60 checks; local REST metadata only, no provider/account calls or intentional DB writes." );
