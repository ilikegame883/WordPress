<?php
/** wp eval-file tests/pharmacy-guidance-content.php [published]; no data queries or intentional DB writes. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { http_response_code( 404 ); exit; }
$body = require dirname( __DIR__ ) . '/content/pages/660-pharmacy.php';
$checks = 0;
$ok = static function ( $value, $label ) use ( &$checks ) { if ( ! $value ) { WP_CLI::error( $label ); } $checks++; };
$xml = simplexml_load_file( WP_CONTENT_DIR . '/ai-backups/pharmacy-660-before-20261025.xml', SimpleXMLElement::class, LIBXML_NONET );
$ok( $xml && count( $xml->channel->item ) === 1, 'One original object preserved' );
$item = $xml->channel->item; $wp = $item->children( 'http://wordpress.org/export/1.2/' );
$original = (string) $item->children( 'http://purl.org/rss/1.0/modules/content/' )->encoded;
$ok( (int) $wp->post_id === 660 && hash( 'sha256', $original ) === '29c5b25ced25b02e07b914727526ff0aa738023f3810b6f6b53ce8adfc29639a', 'Original660 body/hash retained' );
$source = file_get_contents( WPMU_PLUGIN_DIR . '/pharmacy-finder.php' );
$ok( hash( 'sha256', $source ) === 'b87286c01874fc6291a518ead91dfcafd2c5e09435785bf607fb50447a4d10bd', 'Runtime unchanged by content correction' );
$ok( array_keys( nalkkul_pharm_cities() ) === array( '서울특별시', '부산광역시', '경기도' ) && array_values( array_map( 'count', nalkkul_pharm_cities() ) ) === array( 25, 16, 10 ), 'Actual51 supported districts/cities' );
foreach ( nalkkul_pharm_cities()['경기도'] as $city ) { $ok( str_contains( $body, mb_substr( $city, 0, -1 ) ), 'Named supported Gyeonggi city ' . $city ); }
$ok( (bool) preg_match( "/'pageNo'\s*=>\s*'1'/", $source ) && (bool) preg_match( "/'numOfRows'\s*=>\s*'20'/", $source ), 'Actual first20 fixed query contract' );
$ok( count( nalkkul_pharm_sggu_codes()['경기도']['수원시'] ) === 4, 'Multiward explanation based on actual map' );
$ok( str_contains( $source, "\$params['yadmNm'] = \$name" ) && str_contains( $source, 'mb_stripos' ), 'Server name request/recheck unchanged' );
$ok( defined( 'NALKKUL_CACHE_PHARMACY' ) && NALKKUL_CACHE_PHARMACY === 3600, 'Documented configured one-hour cache' );
$dom = new DOMDocument(); $prev = libxml_use_internal_errors( true ); $dom->loadHTML( '<?xml encoding="utf-8" ?>' . $body, LIBXML_NONET ); libxml_clear_errors(); libxml_use_internal_errors( $prev ); $xp = new DOMXPath( $dom );
$ok( $xp->query( '//h1|//script|//iframe|//style' )->length === 0, 'No extraH1/script/style/embed' );
$ok( substr_count( $body, '[nalkkul_pharmacy]' ) === 1 && shortcode_exists( 'nalkkul_pharmacy' ), 'Working shortcode retained exactly once' );
$ok( strpos( $body, 'id="pharmacy-coverage"' ) < strpos( $body, '[nalkkul_pharmacy]' ), 'Partial coverage immediately before tool, not buried' );
foreach ( array( '현재 영업 여부·의약품 재고·현재 위치 기준 거리순 검색은 제공하지 않습니다', '지역 전체 약국 수가 아닙니다', '다음 페이지 조회와 거리순 정렬은 지원하지 않습니다', '실제 방문 후기가 아닌 검색 절차', '동 이름을 약국명 칸에 넣어 주소 검색으로 사용하지 마세요', '현재 카드에는 원자료 수정 시각·서버 수신 시각이 표시되지 않으므로', '영업시간 필드가 없으면 카드에 시간 항목이 나오지 않습니다', '진료과목 검색이나 현재 진료 여부 확인은 지원하지 않습니다', '정상 0건과 구분', '1시간' ) as $term ) { $ok( str_contains( $body, $term ), 'Supported scope/limit ' . $term ); }
foreach ( array( '주변 행정동 이름을 바꿔', '진료과목과 지역 기준', '운영 가능성이 있는 약국', '아이 감기약', '미세먼지 나쁨인 날 약국', '가장 안전합니다', '등록 정보와 운영 정보를 바탕으로 보여주지만' ) as $term ) { $ok( ! str_contains( $body, $term ), 'Unsupported/unnecessary claim removed ' . $term ); }
foreach ( array( '/hospital/', '/sitemap-page/', '/weekend-holiday-hospital-pharmacy-guide/', 'https://www.data.go.kr/data/15001673/openapi.do', 'https://www.e-gen.or.kr/egen/holiday_medical.do' ) as $href ) { $ok( $xp->query( '//a[@href="' . $href . '"]' )->length === 1, 'Distinct useful destination ' . $href ); }
$ok( $xp->query( '//a[@href="/pharmacy/"]' )->length === 0, 'Redundant self link removed' );
if ( in_array( 'published', $args ?? array(), true ) ) {
    $p = get_post( 660 );
    $ok( $p->post_content === $body, 'Published exact source' );
    $ok( $p->post_title === (string) $item->title && $p->post_name === (string) $wp->post_name && $p->post_status === 'publish' && '1' !== get_post_meta( 660, '_yoast_wpseo_meta-robots-noindex', true ), 'Original title/URL/public/index permission retained' );
    $ok( get_post_meta( 660, '_yoast_wpseo_metadesc', true ) === '서울·부산·경기 10개 도시의 약국 주소와 연락처 후보를 조회합니다. 코드별 첫 20건 기준이며 거리순·현재 영업·약 재고는 확인하지 않습니다.', 'Current description matches actual scope' );
}
foreach ( array( 659 => '6a06d3902b743e0dd2f9f953ea4a536014e2fc81913c65cf0638a630bce445bf', 1199 => 'cd055a2657c8639adc770d791cdba747ea3fb6a2580adf37306a72c9dec73974', 675 => 'e5191625a4b4effae2bef8607ecf1c9936887015f721f518bca5f9c25fd8d22c', 693 => '946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5' ) as $id => $hash ) { $ok( hash( 'sha256', get_post_field( 'post_content', $id ) ) === $hash, 'Other/protected body unchanged ' . $id ); }
WP_CLI::success( "$checks pharmacy guidance checks. No provider calls or intentional DB writes; not whole-tool, publisher or AdSense certification." );
