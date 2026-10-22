<?php
/** Run: wp eval-file tests/post-738-content.php [published] */
if ( PHP_SAPI !== 'cli' ) {
    http_response_code( 404 );
    exit;
}
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
    fwrite( STDERR, "Run with wp eval-file tests/post-738-content.php\n" );
    exit( 1 );
}

$body = require dirname( __DIR__ ) . '/content/posts/738-pharmacy-hospital.php';
$pharmacy = file_get_contents( ABSPATH . 'wp-content/mu-plugins/pharmacy-finder.php' );
$hospital = file_get_contents( ABSPATH . 'wp-content/mu-plugins/hospital-finder.php' );
$passed = 0;
$check = static function ( $condition, $message ) use ( &$passed ) {
    if ( ! $condition ) {
        WP_CLI::error( $message );
    }
    $passed++;
    WP_CLI::log( 'PASS: ' . $message );
};

$dom = new DOMDocument();
$previous = libxml_use_internal_errors( true );
$dom->loadHTML( '<?xml encoding="utf-8" ?>' . $body, LIBXML_NONET );
libxml_clear_errors();
libxml_use_internal_errors( $previous );
$xpath = new DOMXPath( $dom );
$plain = $dom->textContent;
$rows = $xpath->query( '//table[@id="nalkkul-region-code-example"]/tbody/tr' );
$check( 3 === $rows->length, 'three documented region examples are present' );
foreach ( $rows as $row ) {
    $cells = array();
    foreach ( $row->getElementsByTagName( 'td' ) as $cell ) {
        $cells[] = trim( $cell->textContent );
    }
    $check( 4 === count( $cells ), 'region example has four fields' );
    list( $city, $district, $sido, $sggu ) = $cells;
    $check( ( nalkkul_pharm_sido_codes()[ $city ] ?? null ) === $sido, "$city province code matches deployed pharmacy map" );
    $check( ( nalkkul_pharm_sggu_codes()[ $city ][ $district ] ?? null ) === $sggu, "$city $district code matches deployed pharmacy map" );
    $check( ( nalkkul_hosp_sggu_codes()[ $city ][ $district ] ?? null ) === $sggu, "$city $district code matches deployed hospital map" );
}
$check( array( 25, 16, 10 ) === array_values( array_map( 'count', nalkkul_pharm_cities() ) ), 'documented pharmacy coverage matches deployed city lists' );
$check( 17 === count( nalkkul_hosp_cities() ), 'documented hospital province count matches deployed list' );
$check( array( '310601', '310602', '310603', '310604' ) === nalkkul_pharm_sggu_codes()['경기도']['수원시'], 'multi-ward example matches deployed map' );

foreach ( array(
    array( $pharmacy, 'pharmacyInfoService/getParmacyBasisList' ),
    array( $hospital, 'hospInfoServicev2/getHospBasisList' ),
) as list( $source, $path ) ) {
    $check( str_contains( $source, 'https://apis.data.go.kr/B551182/' . $path ) && str_contains( $plain, $path ), 'documented HTTPS endpoint matches deployed source' );
}
foreach ( array( array( $pharmacy, '20' ), array( $hospital, '30' ) ) as list( $source, $limit ) ) {
    $check( (bool) preg_match( "/'numOfRows'\s*=>\s*'" . $limit . "'/", $source ) && str_contains( $plain, '첫 ' . $limit . '건' ), "first-page $limit-row limitation matches source" );
}
$check( str_contains( $pharmacy, "\x24params['yadmNm'] = \x24name" ), 'pharmacy sends API-side name parameter as documented' );
$check( str_contains( $hospital, "\x24params['clCd'] = \x24type" ) && '의원' === nalkkul_hosp_types()['31'], 'hospital type filter and example match source' );
foreach ( array( 'nalkkul_pharm_fetch_alt', 'getParmacyListInfoInqire', 'HmcSearchService', '네트워크 왕복 0ms', '가장 짜증났던', '빈 카드가 20개 렌더링되는 걸 보고' ) as $obsolete ) {
    $check( ! str_contains( $plain, $obsolete ), 'obsolete or unverified claim removed: ' . $obsolete );
}
$check( str_contains( $plain, '로그인 인증이나 호출 횟수 제한이 아닙니다' ), 'nonce limitations stated explicitly' );
$check( str_contains( $plain, '기본목록 조회에서 값이 항상 오는 것은 아닙니다' ), 'opening-hours uncertainty stated explicitly' );
$check( str_contains( $plain, '지금 문을 열었는지' ) && str_contains( $plain, '직접 방문이나 전화 확인 결과가 아닙니다' ), 'directory results are not presented as verified live opening status or visits' );
$check( str_contains( $plain, 'PHP_QUERY_RFC3986' ), 'query construction no longer falsely prohibits http_build_query' );
$blocks = parse_blocks( $body );
$check( has_blocks( $body ) && count( $blocks ) > 10, 'article uses parsed WordPress blocks' );
$check( 0 === $xpath->query( '//script|//iframe|//h1' )->length, 'no injected scripts, embeds or extra H1 in article body' );
foreach ( array( '/pharmacy/', '/hospital/', '/weekend-holiday-hospital-pharmacy-guide/', '/sitemap-page/' ) as $link ) {
    $check( $xpath->query( '//a[@href="' . $link . '"]' )->length > 0, 'useful internal link present: ' . $link );
}
if ( isset( $args[0] ) && 'published' === $args[0] ) {
    $post = get_post( 738 );
    $check( $post && 'publish' === $post->post_status, 'existing article remains published' );
    $check( $post->post_content === $body, 'published article exactly matches versioned source' );
    $check( '1' !== get_post_meta( 738, '_yoast_wpseo_meta-robots-noindex', true ), 'existing indexing permission preserved' );
}
WP_CLI::success( "$passed assertions passed; no live API calls or database writes performed." );
